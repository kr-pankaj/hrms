<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DepartmentController extends Controller
{
    /**
     * Display a listing of departments
     */
    public function index(Request $request)
    {
        $query = Department::with(['head', 'users', 'designations']);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->get('is_active'));
        }

        // Include employee count
        $query->withCount('users');

        // Sort options
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        if ($request->get('paginate', true)) {
            $departments = $query->paginate($request->get('per_page', 15));
        } else {
            $departments = $query->get();
        }

        return response()->json([
            'success' => true,
            'data' => $departments
        ]);
    }

    /**
     * Store a newly created department
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:departments',
            'description' => 'nullable|string',
            'head_id' => 'nullable|exists:users,id',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $department = Department::create([
                'name' => $request->name,
                'description' => $request->description,
                'head_id' => $request->head_id,
                'is_active' => $request->get('is_active', true),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Department created successfully',
                'data' => $department->load(['head', 'users', 'designations'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create department',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified department
     */
    public function show(Department $department)
    {
        return response()->json([
            'success' => true,
            'data' => $department->load([
                'head', 
                'users.designation', 
                'designations',
                'users.roles'
            ])
        ]);
    }

    /**
     * Update the specified department
     */
    public function update(Request $request, Department $department)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255|unique:departments,name,' . $department->id,
            'description' => 'nullable|string',
            'head_id' => 'nullable|exists:users,id',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $department->update($request->only([
                'name',
                'description',
                'head_id',
                'is_active'
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Department updated successfully',
                'data' => $department->load(['head', 'users', 'designations'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update department',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified department
     */
    public function destroy(Department $department)
    {
        try {
            // Check if department has employees
            if ($department->users()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete department with existing employees'
                ], 400);
            }

            $department->delete();

            return response()->json([
                'success' => true,
                'message' => 'Department deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete department',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle department status
     */
    public function toggleStatus(Department $department)
    {
        $department->update(['is_active' => !$department->is_active]);

        $status = $department->is_active ? 'activated' : 'deactivated';

        return response()->json([
            'success' => true,
            'message' => "Department {$status} successfully",
            'data' => $department
        ]);
    }

    /**
     * Get department employees
     */
    public function employees(Request $request, Department $department)
    {
        $query = $department->users()->with(['designation', 'roles']);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        // Filter by designation
        if ($request->has('designation_id')) {
            $query->where('designation_id', $request->get('designation_id'));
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
     * Get department statistics
     */
    public function stats(Department $department)
    {
        $stats = [
            'total_employees' => $department->users()->count(),
            'active_employees' => $department->users()->active()->count(),
            'inactive_employees' => $department->users()->where('is_active', false)->count(),
            'designations' => $department->designations()->withCount('users')->get(),
            'roles_breakdown' => [
                'managers' => $department->users()->role('manager')->count(),
                'employees' => $department->users()->role('employee')->count(),
            ],
            'recent_joinings' => $department->users()
                ->where('joining_date', '>=', now()->subDays(30))
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get available department heads
     */
    public function availableHeads()
    {
        $heads = User::active()
            ->whereHas('roles', function ($query) {
                $query->whereIn('name', ['admin', 'hr', 'manager']);
            })
            ->select('id', 'name', 'email', 'employee_id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $heads
        ]);
    }
}

