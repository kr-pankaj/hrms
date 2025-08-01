<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    /**
     * Display a listing of attendance records
     */
    public function index(Request $request)
    {
        $query = Attendance::with(['user.department', 'user.designation', 'approver']);

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->get('user_id'));
        }

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->forDateRange($request->get('start_date'), $request->get('end_date'));
        } elseif ($request->has('date')) {
            $query->forDate($request->get('date'));
        } else {
            // Default to current month
            $query->currentMonth();
        }

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->get('status'));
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
        $sortBy = $request->get('sort_by', 'date');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $attendances = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $attendances
        ]);
    }

    /**
     * Check in
     */
    public function checkIn(Request $request)
    {
        $user = $request->user();
        $today = today();

        // Check if already checked in today
        $existingAttendance = Attendance::where('user_id', $user->id)
            ->forDate($today)
            ->first();

        if ($existingAttendance && $existingAttendance->check_in_time) {
            return response()->json([
                'success' => false,
                'message' => 'Already checked in today',
                'data' => $existingAttendance
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'location' => 'nullable|string',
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
            $checkInTime = now();
            $ip = $request->ip();
            $device = $request->userAgent();
            $location = $request->get('location');

            // Determine status based on shift timing
            $status = Attendance::STATUS_PRESENT;
            if ($user->shift && $user->shift->isLate($checkInTime)) {
                $status = Attendance::STATUS_LATE;
            }

            $attendance = Attendance::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'date' => $today
                ],
                [
                    'check_in_time' => $checkInTime,
                    'check_in_ip' => $ip,
                    'check_in_device' => $device,
                    'check_in_location' => $location,
                    'status' => $status,
                    'notes' => $request->get('notes'),
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Checked in successfully',
                'data' => $attendance->load(['user', 'approver'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to check in',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check out
     */
    public function checkOut(Request $request)
    {
        $user = $request->user();
        $today = today();

        $attendance = Attendance::where('user_id', $user->id)
            ->forDate($today)
            ->first();

        if (!$attendance || !$attendance->check_in_time) {
            return response()->json([
                'success' => false,
                'message' => 'No check-in record found for today'
            ], 400);
        }

        if ($attendance->check_out_time) {
            return response()->json([
                'success' => false,
                'message' => 'Already checked out today',
                'data' => $attendance
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'location' => 'nullable|string',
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
            $checkOutTime = now();
            $ip = $request->ip();
            $device = $request->userAgent();
            $location = $request->get('location');

            $attendance->update([
                'check_out_time' => $checkOutTime,
                'check_out_ip' => $ip,
                'check_out_device' => $device,
                'check_out_location' => $location,
                'notes' => $request->get('notes', $attendance->notes),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Checked out successfully',
                'data' => $attendance->load(['user', 'approver'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to check out',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Start break
     */
    public function startBreak(Request $request)
    {
        $user = $request->user();
        $today = today();

        $attendance = Attendance::where('user_id', $user->id)
            ->forDate($today)
            ->first();

        if (!$attendance || !$attendance->check_in_time) {
            return response()->json([
                'success' => false,
                'message' => 'No check-in record found for today'
            ], 400);
        }

        if ($attendance->isOnBreak()) {
            return response()->json([
                'success' => false,
                'message' => 'Already on break'
            ], 400);
        }

        try {
            $attendance->update([
                'break_start_time' => now(),
                'status' => Attendance::STATUS_ON_BREAK
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Break started successfully',
                'data' => $attendance
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to start break',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * End break
     */
    public function endBreak(Request $request)
    {
        $user = $request->user();
        $today = today();

        $attendance = Attendance::where('user_id', $user->id)
            ->forDate($today)
            ->first();

        if (!$attendance || !$attendance->isOnBreak()) {
            return response()->json([
                'success' => false,
                'message' => 'No active break found'
            ], 400);
        }

        try {
            $breakEndTime = now();
            $breakDuration = $breakEndTime->diffInMinutes($attendance->break_start_time);
            
            $attendance->update([
                'break_end_time' => $breakEndTime,
                'total_break_time' => ($attendance->total_break_time ?? 0) + $breakDuration,
                'status' => Attendance::STATUS_PRESENT,
                'break_start_time' => null // Reset for next break
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Break ended successfully',
                'data' => $attendance
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to end break',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get current attendance status
     */
    public function status(Request $request)
    {
        $user = $request->user();
        $today = today();

        $attendance = Attendance::where('user_id', $user->id)
            ->forDate($today)
            ->first();

        $status = [
            'date' => $today->format('Y-m-d'),
            'is_checked_in' => false,
            'is_on_break' => false,
            'check_in_time' => null,
            'check_out_time' => null,
            'total_work_time' => '00:00',
            'total_break_time' => '00:00',
            'status' => 'absent',
            'attendance' => null
        ];

        if ($attendance) {
            $status = [
                'date' => $today->format('Y-m-d'),
                'is_checked_in' => $attendance->isCheckedIn(),
                'is_on_break' => $attendance->isOnBreak(),
                'check_in_time' => $attendance->check_in_time?->format('H:i:s'),
                'check_out_time' => $attendance->check_out_time?->format('H:i:s'),
                'total_work_time' => $attendance->formatted_work_time,
                'total_break_time' => $attendance->formatted_break_time,
                'status' => $attendance->status,
                'attendance' => $attendance
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $status
        ]);
    }

    /**
     * Get attendance summary
     */
    public function summary(Request $request)
    {
        $userId = $request->get('user_id', $request->user()->id);
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $attendances = Attendance::where('user_id', $userId)
            ->forDateRange($startDate, $endDate)
            ->get();

        $summary = [
            'total_days' => $attendances->count(),
            'present_days' => $attendances->where('status', Attendance::STATUS_PRESENT)->count(),
            'absent_days' => $attendances->where('status', Attendance::STATUS_ABSENT)->count(),
            'late_days' => $attendances->where('status', Attendance::STATUS_LATE)->count(),
            'half_days' => $attendances->where('status', Attendance::STATUS_HALF_DAY)->count(),
            'total_work_hours' => $attendances->sum('total_work_time') / 60,
            'total_break_hours' => $attendances->sum('total_break_time') / 60,
            'total_overtime_hours' => $attendances->sum('overtime_hours'),
            'average_work_hours' => $attendances->avg('total_work_time') / 60,
        ];

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }

    /**
     * Approve attendance
     */
    public function approve(Request $request, Attendance $attendance)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:present,absent,late,half_day',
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
            $attendance->update([
                'status' => $request->status,
                'notes' => $request->get('notes', $attendance->notes),
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Attendance approved successfully',
                'data' => $attendance->load(['user', 'approver'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve attendance',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get attendance statistics
     */
    public function stats(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth());
        $endDate = $request->get('end_date', now()->endOfMonth());

        $query = Attendance::forDateRange($startDate, $endDate);

        $stats = [
            'total_records' => $query->count(),
            'present_count' => $query->byStatus(Attendance::STATUS_PRESENT)->count(),
            'absent_count' => $query->byStatus(Attendance::STATUS_ABSENT)->count(),
            'late_count' => $query->byStatus(Attendance::STATUS_LATE)->count(),
            'half_day_count' => $query->byStatus(Attendance::STATUS_HALF_DAY)->count(),
            'pending_approvals' => $query->pendingApproval()->count(),
            'total_work_hours' => $query->sum('total_work_time') / 60,
            'total_overtime_hours' => $query->sum('overtime_hours'),
            'average_work_hours' => $query->avg('total_work_time') / 60,
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Export attendance records
     */
    public function export(Request $request)
    {
        // Implementation for exporting attendance data
        // Similar to employee export functionality
        
        return response()->json([
            'success' => true,
            'message' => 'Export functionality to be implemented'
        ]);
    }
}

