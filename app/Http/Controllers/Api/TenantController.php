<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    /**
     * Display a listing of tenants
     */
    public function index(Request $request)
    {
        $query = Tenant::query();

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by subscription status
        if ($request->has('subscription_status')) {
            $query->where('subscription_status', $request->get('subscription_status'));
        }

        // Filter by subscription plan
        if ($request->has('subscription_plan')) {
            $query->where('subscription_plan', $request->get('subscription_plan'));
        }

        $tenants = $query->with('domains')
                        ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $tenants
        ]);
    }

    /**
     * Store a newly created tenant
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:tenants',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'subscription_plan' => 'required|in:trial,basic,premium,enterprise',
            'domain' => 'required|string|unique:domains,domain',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Create tenant
            $tenant = Tenant::create([
                'id' => Str::uuid(),
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'address' => $request->address,
                'subscription_plan' => $request->subscription_plan,
                'subscription_status' => 'trial',
                'trial_ends_at' => now()->addDays(14), // 14-day trial
            ]);

            // Create domain for tenant
            $tenant->domains()->create([
                'domain' => $request->domain
            ]);

            // Initialize tenant database
            $tenant->run(function () {
                // Run tenant-specific migrations
                \Artisan::call('migrate', [
                    '--database' => 'tenant',
                    '--path' => 'database/migrations/tenant'
                ]);

                // Seed default data
                \Artisan::call('db:seed', [
                    '--database' => 'tenant',
                    '--class' => 'TenantSeeder'
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Tenant created successfully',
                'data' => $tenant->load('domains')
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create tenant',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified tenant
     */
    public function show(Tenant $tenant)
    {
        return response()->json([
            'success' => true,
            'data' => $tenant->load('domains')
        ]);
    }

    /**
     * Update the specified tenant
     */
    public function update(Request $request, Tenant $tenant)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:tenants,email,' . $tenant->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'subscription_plan' => 'sometimes|required|in:trial,basic,premium,enterprise',
            'subscription_status' => 'sometimes|required|in:trial,active,suspended,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $tenant->update($request->only([
            'name',
            'email',
            'phone',
            'address',
            'subscription_plan',
            'subscription_status'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Tenant updated successfully',
            'data' => $tenant->load('domains')
        ]);
    }

    /**
     * Remove the specified tenant
     */
    public function destroy(Tenant $tenant)
    {
        try {
            $tenant->delete();

            return response()->json([
                'success' => true,
                'message' => 'Tenant deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete tenant',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Suspend tenant
     */
    public function suspend(Tenant $tenant)
    {
        $tenant->update(['subscription_status' => 'suspended']);

        return response()->json([
            'success' => true,
            'message' => 'Tenant suspended successfully',
            'data' => $tenant
        ]);
    }

    /**
     * Activate tenant
     */
    public function activate(Tenant $tenant)
    {
        $tenant->update(['subscription_status' => 'active']);

        return response()->json([
            'success' => true,
            'message' => 'Tenant activated successfully',
            'data' => $tenant
        ]);
    }

    /**
     * Get tenant statistics
     */
    public function stats()
    {
        $stats = [
            'total_tenants' => Tenant::count(),
            'active_tenants' => Tenant::where('subscription_status', 'active')->count(),
            'trial_tenants' => Tenant::where('subscription_status', 'trial')->count(),
            'suspended_tenants' => Tenant::where('subscription_status', 'suspended')->count(),
            'cancelled_tenants' => Tenant::where('subscription_status', 'cancelled')->count(),
            'plans' => [
                'trial' => Tenant::where('subscription_plan', 'trial')->count(),
                'basic' => Tenant::where('subscription_plan', 'basic')->count(),
                'premium' => Tenant::where('subscription_plan', 'premium')->count(),
                'enterprise' => Tenant::where('subscription_plan', 'enterprise')->count(),
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}

