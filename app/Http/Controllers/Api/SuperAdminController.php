<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SuperAdminController extends Controller
{
    /**
     * Get platform overview statistics
     */
    public function overview(Request $request)
    {
        try {
            $stats = [
                'total_tenants' => Tenant::count(),
                'active_tenants' => Tenant::count(), // Assuming all are active for now
                'total_subscriptions' => Subscription::count(),
                'active_subscriptions' => Subscription::active()->count(),
                'trial_subscriptions' => Subscription::onTrial()->count(),
                'canceled_subscriptions' => Subscription::canceled()->count(),
                'total_revenue' => $this->calculateTotalRevenue(),
                'monthly_revenue' => $this->calculateMonthlyRevenue(),
                'total_users' => User::count(),
                'new_tenants_this_month' => Tenant::whereMonth('created_at', now()->month)->count(),
                'subscription_by_plan' => $this->getSubscriptionsByPlan(),
                'revenue_trend' => $this->getRevenueTrend(),
                'tenant_growth' => $this->getTenantGrowth(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load platform overview',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all tenants with pagination
     */
    public function tenants(Request $request)
    {
        $query = Tenant::with(['subscription.plan']);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('domain', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%");
            });
        }

        // Filter by subscription status
        if ($request->has('subscription_status')) {
            $status = $request->get('subscription_status');
            $query->whereHas('subscription', function ($q) use ($status) {
                $q->where('status', $status);
            });
        }

        // Filter by plan
        if ($request->has('plan_id')) {
            $query->whereHas('subscription', function ($q) use ($request) {
                $q->where('plan_id', $request->get('plan_id'));
            });
        }

        // Sort options
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $tenants = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $tenants
        ]);
    }

    /**
     * Create new tenant
     */
    public function createTenant(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'domain' => 'required|string|unique:tenants,domain',
            'plan_id' => 'required|exists:plans,id',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Create tenant
            $tenant = Tenant::create([
                'name' => $request->name,
                'domain' => $request->domain,
                'plan' => $request->plan_id,
                'data' => [
                    'admin_name' => $request->admin_name,
                    'admin_email' => $request->admin_email,
                ]
            ]);

            // Create subscription
            $plan = Plan::findOrFail($request->plan_id);
            $subscription = Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => 'trialing',
                'trial_ends_at' => now()->addDays($plan->trial_days),
                'current_period_start' => now(),
                'current_period_end' => now()->addDays($plan->trial_days),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Tenant created successfully',
                'data' => $tenant->load(['subscription.plan'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create tenant',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update tenant
     */
    public function updateTenant(Request $request, Tenant $tenant)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'domain' => 'sometimes|required|string|unique:tenants,domain,' . $tenant->id,
            'plan_id' => 'sometimes|required|exists:plans,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $tenant->update($request->only(['name', 'domain']));

            // Update subscription plan if changed
            if ($request->has('plan_id') && $tenant->subscription) {
                $tenant->subscription->update(['plan_id' => $request->plan_id]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Tenant updated successfully',
                'data' => $tenant->load(['subscription.plan'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update tenant',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete tenant
     */
    public function deleteTenant(Tenant $tenant)
    {
        try {
            DB::beginTransaction();

            // Cancel subscription if exists
            if ($tenant->subscription) {
                $tenant->subscription->cancel(true);
            }

            $tenant->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Tenant deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete tenant',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all plans
     */
    public function plans(Request $request)
    {
        $query = Plan::withCount(['subscriptions', 'activeSubscriptions']);

        if ($request->has('billing_cycle')) {
            $query->byBillingCycle($request->get('billing_cycle'));
        }

        $plans = $query->ordered()->get();

        return response()->json([
            'success' => true,
            'data' => $plans
        ]);
    }

    /**
     * Create new plan
     */
    public function createPlan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:plans,slug',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:monthly,yearly',
            'features' => 'array',
            'max_employees' => 'required|integer|min:1',
            'max_storage_gb' => 'required|integer|min:1',
            'trial_days' => 'required|integer|min:0',
            'is_popular' => 'boolean',
            'sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $plan = Plan::create($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Plan created successfully',
                'data' => $plan
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create plan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update plan
     */
    public function updatePlan(Request $request, Plan $plan)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|unique:plans,slug,' . $plan->id,
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'billing_cycle' => 'sometimes|required|in:monthly,yearly',
            'features' => 'array',
            'max_employees' => 'sometimes|required|integer|min:1',
            'max_storage_gb' => 'sometimes|required|integer|min:1',
            'trial_days' => 'sometimes|required|integer|min:0',
            'is_active' => 'boolean',
            'is_popular' => 'boolean',
            'sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $plan->update($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Plan updated successfully',
                'data' => $plan
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update plan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all subscriptions
     */
    public function subscriptions(Request $request)
    {
        $query = Subscription::with(['tenant', 'plan']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        // Filter by plan
        if ($request->has('plan_id')) {
            $query->where('plan_id', $request->get('plan_id'));
        }

        // Filter expiring subscriptions
        if ($request->has('expiring')) {
            $days = $request->get('expiring', 7);
            $query->expiring($days);
        }

        $subscriptions = $query->latest()->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $subscriptions
        ]);
    }

    /**
     * Calculate total revenue
     */
    private function calculateTotalRevenue()
    {
        return Subscription::join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->where('subscriptions.status', 'active')
            ->sum('plans.price');
    }

    /**
     * Calculate monthly revenue
     */
    private function calculateMonthlyRevenue()
    {
        return Subscription::join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->where('subscriptions.status', 'active')
            ->whereMonth('subscriptions.current_period_start', now()->month)
            ->sum('plans.price');
    }

    /**
     * Get subscriptions by plan
     */
    private function getSubscriptionsByPlan()
    {
        return Plan::withCount(['activeSubscriptions'])
            ->get()
            ->map(function ($plan) {
                return [
                    'plan_name' => $plan->name,
                    'count' => $plan->active_subscriptions_count,
                    'revenue' => $plan->active_subscriptions_count * $plan->price
                ];
            });
    }

    /**
     * Get revenue trend for last 12 months
     */
    private function getRevenueTrend()
    {
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $revenue = Subscription::join('plans', 'subscriptions.plan_id', '=', 'plans.id')
                ->where('subscriptions.status', 'active')
                ->whereYear('subscriptions.current_period_start', $date->year)
                ->whereMonth('subscriptions.current_period_start', $date->month)
                ->sum('plans.price');

            $months[] = [
                'month' => $date->format('M Y'),
                'revenue' => $revenue
            ];
        }

        return $months;
    }

    /**
     * Get tenant growth for last 12 months
     */
    private function getTenantGrowth()
    {
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = Tenant::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();

            $months[] = [
                'month' => $date->format('M Y'),
                'tenants' => $count
            ];
        }

        return $months;
    }
}

