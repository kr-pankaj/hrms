<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class AnnouncementController extends Controller
{
    /**
     * Display a listing of announcements
     */
    public function index(Request $request)
    {
        $query = Announcement::with(['creator']);

        // For regular users, only show published announcements they can see
        if (!$request->user()->hasRole(['admin', 'hr'])) {
            $query->published()->forUser($request->user());
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        // Filter by type
        if ($request->has('type')) {
            $query->byType($request->get('type'));
        }

        // Filter by priority
        if ($request->has('priority')) {
            $query->byPriority($request->get('priority'));
        }

        // Filter by status
        if ($request->has('status')) {
            if ($request->get('status') === 'published') {
                $query->published();
            } elseif ($request->get('status') === 'active') {
                $query->active();
            }
        }

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('published_at', [$request->get('start_date'), $request->get('end_date')]);
        }

        // Sort options
        $sortBy = $request->get('sort_by', 'published_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $announcements = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $announcements
        ]);
    }

    /**
     * Store a newly created announcement
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:general,policy,event,urgent,holiday',
            'priority' => 'required|in:low,medium,high,urgent',
            'target_audience' => 'required|in:all,department,role,specific',
            'department_ids' => 'required_if:target_audience,department|array',
            'department_ids.*' => 'exists:departments,id',
            'role_names' => 'required_if:target_audience,role|array',
            'role_names.*' => 'exists:roles,name',
            'published_at' => 'nullable|date|after_or_equal:now',
            'expires_at' => 'nullable|date|after:published_at',
            'attachments.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120', // 5MB max
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Handle file attachments
            $attachments = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('announcement_attachments', 'public');
                    $attachments[] = [
                        'name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'size' => $file->getSize(),
                        'type' => $file->getMimeType()
                    ];
                }
            }

            $announcement = Announcement::create([
                'title' => $request->title,
                'content' => $request->content,
                'type' => $request->type,
                'priority' => $request->priority,
                'target_audience' => $request->target_audience,
                'department_ids' => $request->department_ids,
                'role_names' => $request->role_names,
                'published_at' => $request->published_at ?? now(),
                'expires_at' => $request->expires_at,
                'created_by' => $request->user()->id,
                'attachments' => $attachments,
                'is_active' => true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Announcement created successfully',
                'data' => $announcement->load(['creator'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create announcement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified announcement
     */
    public function show(Announcement $announcement)
    {
        // Check if user can view this announcement
        if (!$announcement->isPublished() && !auth()->user()->hasRole(['admin', 'hr'])) {
            return response()->json([
                'success' => false,
                'message' => 'Announcement not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $announcement->load(['creator'])
        ]);
    }

    /**
     * Update the specified announcement
     */
    public function update(Request $request, Announcement $announcement)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
            'type' => 'sometimes|required|in:general,policy,event,urgent,holiday',
            'priority' => 'sometimes|required|in:low,medium,high,urgent',
            'target_audience' => 'sometimes|required|in:all,department,role,specific',
            'department_ids' => 'required_if:target_audience,department|array',
            'department_ids.*' => 'exists:departments,id',
            'role_names' => 'required_if:target_audience,role|array',
            'role_names.*' => 'exists:roles,name',
            'published_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after:published_at',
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
            $announcement->update($request->only([
                'title',
                'content',
                'type',
                'priority',
                'target_audience',
                'department_ids',
                'role_names',
                'published_at',
                'expires_at',
                'is_active'
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Announcement updated successfully',
                'data' => $announcement->load(['creator'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update announcement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified announcement
     */
    public function destroy(Announcement $announcement)
    {
        try {
            // Delete attachments if any
            if ($announcement->attachments) {
                foreach ($announcement->attachments as $attachment) {
                    Storage::disk('public')->delete($attachment['path']);
                }
            }

            $announcement->delete();

            return response()->json([
                'success' => true,
                'message' => 'Announcement deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete announcement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get recent announcements for dashboard
     */
    public function recent(Request $request)
    {
        $limit = $request->get('limit', 5);
        
        $announcements = Announcement::published()
            ->forUser($request->user())
            ->recent()
            ->with(['creator'])
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $announcements
        ]);
    }

    /**
     * Get urgent announcements
     */
    public function urgent(Request $request)
    {
        $announcements = Announcement::published()
            ->forUser($request->user())
            ->urgent()
            ->with(['creator'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $announcements
        ]);
    }

    /**
     * Toggle announcement status
     */
    public function toggleStatus(Announcement $announcement)
    {
        $announcement->update(['is_active' => !$announcement->is_active]);

        $status = $announcement->is_active ? 'activated' : 'deactivated';

        return response()->json([
            'success' => true,
            'message' => "Announcement {$status} successfully",
            'data' => $announcement
        ]);
    }

    /**
     * Get announcement statistics
     */
    public function stats()
    {
        $stats = [
            'total_announcements' => Announcement::count(),
            'published_announcements' => Announcement::published()->count(),
            'active_announcements' => Announcement::active()->count(),
            'urgent_announcements' => Announcement::urgent()->count(),
            'by_type' => Announcement::select('type')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('type')
                ->get()
                ->mapWithKeys(function ($item) {
                    return [$item->type => $item->count];
                }),
            'by_priority' => Announcement::select('priority')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('priority')
                ->get()
                ->mapWithKeys(function ($item) {
                    return [$item->priority => $item->count];
                }),
            'recent_count' => Announcement::recent(7)->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get available departments for targeting
     */
    public function departments()
    {
        $departments = Department::active()
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $departments
        ]);
    }

    /**
     * Get available roles for targeting
     */
    public function roles()
    {
        $roles = Role::select('name')
            ->orderBy('name')
            ->pluck('name');

        return response()->json([
            'success' => true,
            'data' => $roles
        ]);
    }
}

