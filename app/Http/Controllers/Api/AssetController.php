<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class AssetController extends Controller
{
    /**
     * Display a listing of assets
     */
    public function index(Request $request)
    {
        $query = Asset::with(['currentAssignment.user']);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('asset_tag', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->get('status'));
        }

        // Filter by category
        if ($request->has('category')) {
            $query->byCategory($request->get('category'));
        }

        // Filter by condition
        if ($request->has('condition')) {
            $query->byCondition($request->get('condition'));
        }

        // Filter by assigned user
        if ($request->has('assigned_to')) {
            $query->whereHas('currentAssignment', function ($q) use ($request) {
                $q->where('user_id', $request->get('assigned_to'));
            });
        }

        // Filter by warranty status
        if ($request->has('warranty_status')) {
            $status = $request->get('warranty_status');
            if ($status === 'expiring') {
                $query->warrantyExpiring();
            } elseif ($status === 'expired') {
                $query->warrantyExpired();
            } elseif ($status === 'valid') {
                $query->whereNotNull('warranty_expiry')
                      ->where('warranty_expiry', '>', now());
            }
        }

        // Sort options
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $assets = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $assets
        ]);
    }

    /**
     * Store a newly created asset
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'asset_tag' => 'required|string|unique:assets',
            'category' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|unique:assets',
            'purchase_date' => 'nullable|date',
            'purchase_cost' => 'nullable|numeric|min:0',
            'warranty_expiry' => 'nullable|date|after:purchase_date',
            'condition' => 'required|in:new,good,fair,poor,damaged',
            'status' => 'required|in:available,assigned,maintenance,retired,lost',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'specifications' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $asset = Asset::create($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Asset created successfully',
                'data' => $asset
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create asset',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified asset
     */
    public function show(Asset $asset)
    {
        return response()->json([
            'success' => true,
            'data' => $asset->load(['assignments.user', 'assignments.assignedBy', 'currentAssignment.user'])
        ]);
    }

    /**
     * Update the specified asset
     */
    public function update(Request $request, Asset $asset)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'asset_tag' => 'sometimes|required|string|unique:assets,asset_tag,' . $asset->id,
            'category' => 'sometimes|required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|unique:assets,serial_number,' . $asset->id,
            'purchase_date' => 'nullable|date',
            'purchase_cost' => 'nullable|numeric|min:0',
            'warranty_expiry' => 'nullable|date',
            'condition' => 'sometimes|required|in:new,good,fair,poor,damaged',
            'status' => 'sometimes|required|in:available,assigned,maintenance,retired,lost',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'specifications' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $asset->update($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Asset updated successfully',
                'data' => $asset
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update asset',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified asset
     */
    public function destroy(Asset $asset)
    {
        try {
            // Check if asset is currently assigned
            if ($asset->isAssigned()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete asset that is currently assigned'
                ], 400);
            }

            $asset->delete();

            return response()->json([
                'success' => true,
                'message' => 'Asset deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete asset',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Assign asset to user
     */
    public function assign(Request $request, Asset $asset)
    {
        if (!$asset->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Asset is not available for assignment'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'assignment_notes' => 'nullable|string',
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

            $assignment = AssetAssignment::create([
                'asset_id' => $asset->id,
                'user_id' => $request->user_id,
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
                'assignment_notes' => $request->assignment_notes,
                'is_active' => true,
            ]);

            // Asset status will be updated automatically by the model observer

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Asset assigned successfully',
                'data' => $assignment->load(['asset', 'user', 'assignedBy'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign asset',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Return asset from user
     */
    public function returnAsset(Request $request, Asset $asset)
    {
        $currentAssignment = $asset->currentAssignment;

        if (!$currentAssignment) {
            return response()->json([
                'success' => false,
                'message' => 'Asset is not currently assigned'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'return_condition' => 'required|in:new,good,fair,poor,damaged',
            'return_notes' => 'nullable|string',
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

            $currentAssignment->update([
                'returned_at' => now(),
                'return_condition' => $request->return_condition,
                'return_notes' => $request->return_notes,
                'is_active' => false,
            ]);

            // Update asset condition if it has changed
            if ($request->return_condition !== $asset->condition) {
                $asset->update(['condition' => $request->return_condition]);
            }

            // Asset status will be updated automatically by the model observer

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Asset returned successfully',
                'data' => $currentAssignment->load(['asset', 'user', 'assignedBy'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to return asset',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get asset assignments
     */
    public function assignments(Request $request, Asset $asset)
    {
        $query = $asset->assignments()->with(['user', 'assignedBy']);

        // Filter by status
        if ($request->has('status')) {
            if ($request->get('status') === 'active') {
                $query->active();
            } elseif ($request->get('status') === 'returned') {
                $query->returned();
            }
        }

        // Sort by assignment date
        $query->orderBy('assigned_at', 'desc');

        $assignments = $query->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data' => $assignments
        ]);
    }

    /**
     * Get user's assigned assets
     */
    public function userAssets(Request $request, User $user)
    {
        $query = AssetAssignment::with(['asset'])
            ->where('user_id', $user->id);

        // Filter by status
        if ($request->has('status')) {
            if ($request->get('status') === 'active') {
                $query->active();
            } elseif ($request->get('status') === 'returned') {
                $query->returned();
            }
        }

        $query->orderBy('assigned_at', 'desc');

        $assignments = $query->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data' => $assignments
        ]);
    }

    /**
     * Get asset categories
     */
    public function categories()
    {
        $categories = Asset::select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }

    /**
     * Get asset statistics
     */
    public function stats()
    {
        $stats = [
            'total_assets' => Asset::count(),
            'available_assets' => Asset::available()->count(),
            'assigned_assets' => Asset::assigned()->count(),
            'maintenance_assets' => Asset::byStatus(Asset::STATUS_MAINTENANCE)->count(),
            'retired_assets' => Asset::byStatus(Asset::STATUS_RETIRED)->count(),
            'by_category' => Asset::select('category')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('category')
                ->orderBy('category')
                ->get(),
            'by_condition' => Asset::select('condition')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('condition')
                ->orderBy('condition')
                ->get(),
            'warranty_expiring' => Asset::warrantyExpiring()->count(),
            'warranty_expired' => Asset::warrantyExpired()->count(),
            'total_value' => Asset::sum('purchase_cost'),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get assets with expiring warranty
     */
    public function warrantyExpiring(Request $request)
    {
        $days = $request->get('days', 30);
        
        $assets = Asset::warrantyExpiring($days)
            ->with(['currentAssignment.user'])
            ->orderBy('warranty_expiry')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $assets
        ]);
    }

    /**
     * Update asset status
     */
    public function updateStatus(Request $request, Asset $asset)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:available,assigned,maintenance,retired,lost',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // If changing to maintenance or retired, return the asset if it's assigned
            if (in_array($request->status, [Asset::STATUS_MAINTENANCE, Asset::STATUS_RETIRED]) && $asset->isAssigned()) {
                $currentAssignment = $asset->currentAssignment;
                if ($currentAssignment) {
                    $currentAssignment->update([
                        'returned_at' => now(),
                        'return_notes' => $request->notes ?? 'Asset status changed to ' . $request->status,
                        'is_active' => false,
                    ]);
                }
            }

            $asset->update(['status' => $request->status]);

            return response()->json([
                'success' => true,
                'message' => 'Asset status updated successfully',
                'data' => $asset
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update asset status',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

