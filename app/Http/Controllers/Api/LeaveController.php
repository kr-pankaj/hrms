<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\UserLeaveBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class LeaveController extends Controller
{
    /**
     * Display a listing of leave requests
     */
    public function index(Request $request)
    {
        $query = LeaveRequest::with(['user.department', 'user.designation', 'leaveType', 'approver']);

        // Filter by user
        if ($request->has('user_id')) {
            $query->byUser($request->get('user_id'));
        }

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->get('status'));
        }

        // Filter by leave type
        if ($request->has('leave_type_id')) {
            $query->byLeaveType($request->get('leave_type_id'));
        }

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->forDateRange($request->get('start_date'), $request->get('end_date'));
        } elseif ($request->has('month') && $request->has('year')) {
            $startDate = Carbon::create($request->get('year'), $request->get('month'), 1)->startOfMonth();
            $endDate = $startDate->copy()->endOfMonth();
            $query->forDateRange($startDate, $endDate);
        } else {
            // Default to current month
            $query->currentMonth();
        }

        // Filter by department
        if ($request->has('department_id')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('department_id', $request->get('department_id'));
            });
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        // Sort options
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $leaveRequests = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $leaveRequests
        ]);
    }

    /**
     * Store a newly created leave request
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'is_half_day' => 'boolean',
            'half_day_period' => 'required_if:is_half_day,true|in:morning,afternoon',
            'reason' => 'required|string|max:1000',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:20',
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
            $user = $request->user();
            $leaveType = LeaveType::findOrFail($request->leave_type_id);
            
            // Check advance notice requirement
            $startDate = Carbon::parse($request->start_date);
            $advanceNoticeDays = $leaveType->advance_notice_days ?? 1;
            
            if ($startDate->diffInDays(now()) < $advanceNoticeDays) {
                return response()->json([
                    'success' => false,
                    'message' => "Leave request requires {$advanceNoticeDays} days advance notice"
                ], 400);
            }

            // Calculate days requested
            $isHalfDay = $request->get('is_half_day', false);
            $daysRequested = $isHalfDay ? 0.5 : $this->calculateLeaveDays($startDate, Carbon::parse($request->end_date));

            // Check leave balance if it's a paid leave
            if ($leaveType->is_paid) {
                $leaveBalance = UserLeaveBalance::where('user_id', $user->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->where('year', $startDate->year)
                    ->first();

                if (!$leaveBalance || !$leaveBalance->hasSufficientBalance($daysRequested)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient leave balance'
                    ], 400);
                }
            }

            // Check for overlapping leave requests
            $overlapping = LeaveRequest::where('user_id', $user->id)
                ->where('status', '!=', LeaveRequest::STATUS_REJECTED)
                ->where('status', '!=', LeaveRequest::STATUS_CANCELLED)
                ->forDateRange($request->start_date, $request->end_date)
                ->exists();

            if ($overlapping) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have overlapping leave requests for the selected dates'
                ], 400);
            }

            // Handle file attachments
            $attachments = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('leave_attachments', 'public');
                    $attachments[] = [
                        'name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'size' => $file->getSize(),
                        'type' => $file->getMimeType()
                    ];
                }
            }

            $leaveRequest = LeaveRequest::create([
                'user_id' => $user->id,
                'leave_type_id' => $request->leave_type_id,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'is_half_day' => $isHalfDay,
                'half_day_period' => $request->half_day_period,
                'reason' => $request->reason,
                'emergency_contact' => $request->emergency_contact,
                'emergency_phone' => $request->emergency_phone,
                'attachments' => $attachments,
                'status' => $leaveType->requires_approval ? LeaveRequest::STATUS_PENDING : LeaveRequest::STATUS_APPROVED,
            ]);

            // If auto-approved, deduct from balance
            if (!$leaveType->requires_approval && $leaveType->is_paid) {
                $leaveBalance->deductDays($daysRequested);
            }

            return response()->json([
                'success' => true,
                'message' => 'Leave request submitted successfully',
                'data' => $leaveRequest->load(['user', 'leaveType', 'approver'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit leave request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified leave request
     */
    public function show(LeaveRequest $leave)
    {
        return response()->json([
            'success' => true,
            'data' => $leave->load(['user.department', 'user.designation', 'leaveType', 'approver'])
        ]);
    }

    /**
     * Update the specified leave request
     */
    public function update(Request $request, LeaveRequest $leave)
    {
        // Only allow updates for pending requests
        if (!$leave->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending leave requests can be updated'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'leave_type_id' => 'sometimes|required|exists:leave_types,id',
            'start_date' => 'sometimes|required|date|after_or_equal:today',
            'end_date' => 'sometimes|required|date|after_or_equal:start_date',
            'is_half_day' => 'sometimes|boolean',
            'half_day_period' => 'required_if:is_half_day,true|in:morning,afternoon',
            'reason' => 'sometimes|required|string|max:1000',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $leave->update($request->only([
                'leave_type_id',
                'start_date',
                'end_date',
                'is_half_day',
                'half_day_period',
                'reason',
                'emergency_contact',
                'emergency_phone'
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Leave request updated successfully',
                'data' => $leave->load(['user', 'leaveType', 'approver'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update leave request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel leave request
     */
    public function cancel(LeaveRequest $leave)
    {
        if (!$leave->canBeCancelled()) {
            return response()->json([
                'success' => false,
                'message' => 'This leave request cannot be cancelled'
            ], 400);
        }

        try {
            // If it was approved and paid, add days back to balance
            if ($leave->isApproved() && $leave->leaveType->is_paid) {
                $leaveBalance = UserLeaveBalance::where('user_id', $leave->user_id)
                    ->where('leave_type_id', $leave->leave_type_id)
                    ->where('year', $leave->start_date->year)
                    ->first();

                if ($leaveBalance) {
                    $leaveBalance->addDays($leave->days_requested);
                }
            }

            $leave->update(['status' => LeaveRequest::STATUS_CANCELLED]);

            return response()->json([
                'success' => true,
                'message' => 'Leave request cancelled successfully',
                'data' => $leave
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel leave request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Approve leave request
     */
    public function approve(Request $request, LeaveRequest $leave)
    {
        if (!$leave->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending leave requests can be approved'
            ], 400);
        }

        try {
            // Deduct from balance if it's a paid leave
            if ($leave->leaveType->is_paid) {
                $leaveBalance = UserLeaveBalance::where('user_id', $leave->user_id)
                    ->where('leave_type_id', $leave->leave_type_id)
                    ->where('year', $leave->start_date->year)
                    ->first();

                if ($leaveBalance && !$leaveBalance->hasSufficientBalance($leave->days_requested)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Employee has insufficient leave balance'
                    ], 400);
                }

                if ($leaveBalance) {
                    $leaveBalance->deductDays($leave->days_requested);
                }
            }

            $leave->update([
                'status' => LeaveRequest::STATUS_APPROVED,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Leave request approved successfully',
                'data' => $leave->load(['user', 'leaveType', 'approver'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve leave request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reject leave request
     */
    public function reject(Request $request, LeaveRequest $leave)
    {
        if (!$leave->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending leave requests can be rejected'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'rejected_reason' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $leave->update([
                'status' => LeaveRequest::STATUS_REJECTED,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'rejected_reason' => $request->rejected_reason,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Leave request rejected successfully',
                'data' => $leave->load(['user', 'leaveType', 'approver'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reject leave request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get leave calendar
     */
    public function calendar(Request $request)
    {
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);
        $departmentId = $request->get('department_id');

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $query = LeaveRequest::with(['user', 'leaveType'])
            ->approved()
            ->forDateRange($startDate, $endDate);

        if ($departmentId) {
            $query->whereHas('user', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $leaves = $query->get();

        return response()->json([
            'success' => true,
            'data' => $leaves
        ]);
    }

    /**
     * Get leave balance
     */
    public function balance(Request $request)
    {
        $userId = $request->get('user_id', $request->user()->id);
        $year = $request->get('year', now()->year);

        $balances = UserLeaveBalance::with('leaveType')
            ->where('user_id', $userId)
            ->where('year', $year)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $balances
        ]);
    }

    /**
     * Get leave statistics
     */
    public function stats(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfYear());
        $endDate = $request->get('end_date', now()->endOfYear());

        $query = LeaveRequest::forDateRange($startDate, $endDate);

        $stats = [
            'total_requests' => $query->count(),
            'pending_requests' => $query->pending()->count(),
            'approved_requests' => $query->approved()->count(),
            'rejected_requests' => $query->byStatus(LeaveRequest::STATUS_REJECTED)->count(),
            'cancelled_requests' => $query->byStatus(LeaveRequest::STATUS_CANCELLED)->count(),
            'total_days_taken' => $query->approved()->sum('days_requested'),
            'by_leave_type' => LeaveType::withCount(['leaveRequests' => function ($q) use ($startDate, $endDate) {
                $q->approved()->forDateRange($startDate, $endDate);
            }])->get(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Calculate leave days excluding weekends
     */
    private function calculateLeaveDays($startDate, $endDate)
    {
        $days = 0;
        $current = $startDate->copy();

        while ($current <= $endDate) {
            if (!$current->isWeekend()) {
                $days++;
            }
            $current->addDay();
        }

        return $days;
    }
}

