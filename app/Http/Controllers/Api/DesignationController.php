<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DesignationController extends Controller
{
    /**
     * Display a listing of designations
     */
    public function index(Request $request)
    {
        $query = Designation::with(['department', 'users']);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by department
        if ($request->has('department_id')) {
            $query->where('department_id', $request->get('department_id'));
        }

        // Filter by status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->get('is_active'));
        }

        // Filter by level
        if ($request->has('level')) {
            $query->where('level', $request->get('level'));
        }

        // Include employee count
        $query->withCount('users');

        // Sort options
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        if ($request->get('paginate', true)) {
            $designations = $query->paginate($request->get('per_page', 15));
        } else {
            $designations = $query->get();
        }

        return response()->json([
            'success' => true,
            'data' => $designations
        ]);
    }

    /**
     * Store a newly created designation
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'department_id' => 'required|exists:departments,id',
            'level' => 'required|integer|min:1|max:10',
            'is_active' => 'boolean',
        ]);

        // Check for unique name within department
        $validator->after(function ($validator) use ($request) {
            $exists = Designation::where('name', $request->name)
                ->where('department_id', $request->department_id)
                ->exists();
            
            if ($exists) {
                $validator->errors()->add('name', 'Designation name already exists in this department.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $designation = Designation::create([
                'name' => $request->name,
                'description' => $request->description,
                'department_id' => $request->department_id,
                'level' => $request->level,
                'is_active' => $request->get('is_active', true),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Designation created successfully',
                'data' => $designation->load(['department', 'users'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create designation',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified designation
     */
    public function show(Designation $designation)
    {
        return response()->json([
            'success' => true,
            'data' => $designation->load([
                'department', 
                'users.roles'
            ])
        ]);
    }

    /**
     * Update the specified designation
     */
    public function update(Request $request, Designation $designation)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'department_id' => 'sometimes|required|exists:departments,id',
            'level' => 'sometimes|required|integer|min:1|max:10',
            'is_active' => 'sometimes|boolean',
        ]);

        // Check for unique name within department
        $validator->after(function ($validator) use ($request, $designation) {
            if ($request->has('name') || $request->has('department_id')) {
                $name = $request->get('name', $designation->name);
                $departmentId = $request->get('department_id', $designation->department_id);
                
                $exists = Designation::where('name', $name)
                    ->where('department_id', $departmentId)
                    ->where('id', '!=', $designation->id)
                    ->exists();
                
                if ($exists) {
                    $validator->errors()->add('name', 'Designation name already exists in this department.');
                }
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $designation->update($request->only([
                'name',
                'description',
                'department_id',
                'level',
                'is_active'
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Designation updated successfully',
                'data' => $designation->load(['department', 'users'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update designation',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified designation
     */
    public function destroy(Designation $designation)
    {
        try {
            // Check if designation has employees
            if ($designation->users()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete designation with existing employees'
                ], 400);
            }

            $designation->delete();

            return response()->json([
                'success' => true,
                'message' => 'Designation deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete designation',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle designation status
     */
    public function toggleStatus(Designation $designation)
    {
        $designation->update(['is_active' => !$designation->is_active]);

        $status = $designation->is_active ? 'activated' : 'deactivated';

        return response()->json([
            'success' => true,
            'message' => "Designation {$status} successfully",
            'data' => $designation
        ]);
    }

    /**
     * Get designation employees
     */
    public function employees(Request $request, Designation $designation)
    {
        $query = $designation->users()->with(['department', 'roles']);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->get('is_active'));
        }

        $employees = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $employees
        ]);
    }

    /**
     * Get designations by department
     */
    public function byDepartment(Department $department)
    {
        $designations = $department->designations()
            ->active()
            ->withCount('users')
            ->orderBy('level', 'desc')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $designations
        ]);
    }

    /**
     * Get designation hierarchy
     */
    public function hierarchy(Request $request)
    {
        $departmentId = $request->get('department_id');
        
        $query = Designation::with(['department', 'users'])
            ->withCount('users');

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        $designations = $query->orderBy('level', 'desc')
            ->orderBy('name')
            ->get()
            ->groupBy('department.name');

        return response()->json([
            'success' => true,
            'data' => $designations
        ]);
    }

    /**
     * Get designation statistics
     */
    public function stats(Designation $designation)
    {
        $stats = [
            'total_employees' => $designation->users()->count(),
            'active_employees' => $designation->users()->active()->count(),
            'inactive_employees' => $designation->users()->where('is_active', false)->count(),
            'average_salary' => $designation->users()->avg('salary'),
            'roles_breakdown' => [
                'managers' => $designation->users()->role('manager')->count(),
                'employees' => $designation->users()->role('employee')->count(),
            ],
            'recent_joinings' => $designation->users()
                ->where('joining_date', '>=', now()->subDays(30))
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}

