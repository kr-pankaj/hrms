<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Department;
use App\Models\Designation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\EmployeesExport;
use App\Imports\EmployeesImport;

class EmployeeController extends Controller
{
    /**
     * Display a listing of employees
     */
    public function index(Request $request)
    {
        $query = User::with(['department', 'designation', 'manager', 'roles']);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter by department
        if ($request->has('department_id')) {
            $query->where('department_id', $request->get('department_id'));
        }

        // Filter by designation
        if ($request->has('designation_id')) {
            $query->where('designation_id', $request->get('designation_id'));
        }

        // Filter by status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->get('is_active'));
        }

        // Filter by role
        if ($request->has('role')) {
            $query->role($request->get('role'));
        }

        // Sort options
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $employees = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $employees
        ]);
    }

    /**
     * Store a newly created employee
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'employee_id' => 'required|string|unique:users',
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'address' => 'nullable|string',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:20',
            'joining_date' => 'required|date',
            'salary' => 'nullable|numeric|min:0',
            'department_id' => 'required|exists:departments,id',
            'designation_id' => 'required|exists:designations,id',
            'manager_id' => 'nullable|exists:users,id',
            'role' => 'required|exists:roles,name',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $employeeData = $request->except(['password', 'role', 'profile_photo']);
            $employeeData['password'] = Hash::make($request->password);
            $employeeData['is_active'] = true;

            // Handle profile photo upload
            if ($request->hasFile('profile_photo')) {
                $path = $request->file('profile_photo')->store('profile_photos', 'public');
                $employeeData['profile_photo'] = $path;
            }

            $employee = User::create($employeeData);

            // Assign role
            $employee->assignRole($request->role);

            return response()->json([
                'success' => true,
                'message' => 'Employee created successfully',
                'data' => $employee->load(['department', 'designation', 'manager', 'roles'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create employee',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified employee
     */
    public function show(User $employee)
    {
        return response()->json([
            'success' => true,
            'data' => $employee->load([
                'department', 
                'designation', 
                'manager', 
                'subordinates', 
                'roles', 
                'permissions'
            ])
        ]);
    }

    /**
     * Update the specified employee
     */
    public function update(Request $request, User $employee)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $employee->id,
            'employee_id' => 'sometimes|required|string|unique:users,employee_id,' . $employee->id,
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'address' => 'nullable|string',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:20',
            'joining_date' => 'sometimes|required|date',
            'salary' => 'nullable|numeric|min:0',
            'department_id' => 'sometimes|required|exists:departments,id',
            'designation_id' => 'sometimes|required|exists:designations,id',
            'manager_id' => 'nullable|exists:users,id',
            'is_active' => 'sometimes|boolean',
            'role' => 'sometimes|exists:roles,name',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $updateData = $request->except(['role', 'profile_photo']);

            // Handle profile photo upload
            if ($request->hasFile('profile_photo')) {
                // Delete old photo if exists
                if ($employee->profile_photo) {
                    Storage::disk('public')->delete($employee->profile_photo);
                }
                
                $path = $request->file('profile_photo')->store('profile_photos', 'public');
                $updateData['profile_photo'] = $path;
            }

            $employee->update($updateData);

            // Update role if provided
            if ($request->has('role')) {
                $employee->syncRoles([$request->role]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Employee updated successfully',
                'data' => $employee->load(['department', 'designation', 'manager', 'roles'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update employee',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified employee
     */
    public function destroy(User $employee)
    {
        try {
            // Delete profile photo if exists
            if ($employee->profile_photo) {
                Storage::disk('public')->delete($employee->profile_photo);
            }

            $employee->delete();

            return response()->json([
                'success' => true,
                'message' => 'Employee deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete employee',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Activate/Deactivate employee
     */
    public function toggleStatus(User $employee)
    {
        $employee->update(['is_active' => !$employee->is_active]);

        $status = $employee->is_active ? 'activated' : 'deactivated';

        return response()->json([
            'success' => true,
            'message' => "Employee {$status} successfully",
            'data' => $employee
        ]);
    }

    /**
     * Get employee statistics
     */
    public function stats()
    {
        $stats = [
            'total_employees' => User::count(),
            'active_employees' => User::active()->count(),
            'inactive_employees' => User::where('is_active', false)->count(),
            'departments' => [
                'total' => Department::count(),
                'breakdown' => Department::withCount('users')->get()
            ],
            'roles' => [
                'admins' => User::role('admin')->count(),
                'hrs' => User::role('hr')->count(),
                'managers' => User::role('manager')->count(),
                'employees' => User::role('employee')->count(),
            ],
            'recent_joinings' => User::where('joining_date', '>=', now()->subDays(30))->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Export employees to Excel
     */
    public function export(Request $request)
    {
        try {
            $filename = 'employees_' . now()->format('Y_m_d_H_i_s') . '.xlsx';
            
            return Excel::download(new EmployeesExport($request->all()), $filename);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to export employees',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Import employees from Excel
     */
    public function import(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv|max:10240', // 10MB max
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $import = new EmployeesImport();
            Excel::import($import, $request->file('file'));

            return response()->json([
                'success' => true,
                'message' => 'Employees imported successfully',
                'data' => [
                    'imported_count' => $import->getRowCount(),
                    'errors' => $import->getErrors()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to import employees',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get employee profile
     */
    public function profile(Request $request)
    {
        $user = $request->user();
        
        return response()->json([
            'success' => true,
            'data' => $user->load([
                'department', 
                'designation', 
                'manager', 
                'subordinates', 
                'roles', 
                'permissions'
            ])
        ]);
    }

    /**
     * Update employee profile
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'address' => 'nullable|string',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:20',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $updateData = $request->except(['profile_photo']);

            // Handle profile photo upload
            if ($request->hasFile('profile_photo')) {
                // Delete old photo if exists
                if ($user->profile_photo) {
                    Storage::disk('public')->delete($user->profile_photo);
                }
                
                $path = $request->file('profile_photo')->store('profile_photos', 'public');
                $updateData['profile_photo'] = $path;
            }

            $user->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => $user->load(['department', 'designation', 'manager', 'roles'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

