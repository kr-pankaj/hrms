<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\Asset;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Get dashboard statistics
     */
    public function stats(Request $request)
    {
        $user = $request->user();
        
        try {
            $stats = [
                'total_employees' => User::active()->count(),
                'present_today' => $this->getPresentTodayCount(),
                'pending_leaves' => $this->getPendingLeavesCount($user),
                'monthly_payroll' => $this->getMonthlyPayrollTotal(),
                'my_leave_balance' => $this->getUserLeaveBalance($user),
                'my_attendance_this_month' => $this->getUserAttendanceThisMonth($user),
                'upcoming_holidays' => $this->getUpcomingHolidays(),
                'asset_assignments' => $this->getAssetAssignmentStats(),
                'recent_announcements_count' => Announcement::published()->recent(7)->count(),
                'department_stats' => $this->getDepartmentStats(),
                'attendance_overview' => $this->getAttendanceOverview(),
                'leave_overview' => $this->getLeaveOverview(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load dashboard statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get recent activities
     */
    public function activities(Request $request)
    {
        $user = $request->user();
        $limit = $request->get('limit', 10);
        
        try {
            $activities = [];

            // Recent leave requests
            $recentLeaves = LeaveRequest::with(['user', 'leaveType'])
                ->latest()
                ->limit(5)
                ->get();

            foreach ($recentLeaves as $leave) {
                $activities[] = [
                    'id' => 'leave_' . $leave->id,
                    'type' => 'leave_request',
                    'title' => 'Leave Request ' . ucfirst($leave->status),
                    'description' => "{$leave->user->name} requested {$leave->leaveType->name} from {$leave->start_date->format('M d')} to {$leave->end_date->format('M d')}",
                    'icon' => 'calendar-check',
                    'color' => $this->getLeaveStatusColor($leave->status),
                    'created_at' => $leave->created_at,
                    'url' => "/leaves/{$leave->id}"
                ];
            }

            // Recent attendance
            $recentAttendance = Attendance::with(['user'])
                ->whereDate('date', today())
                ->latest()
                ->limit(5)
                ->get();

            foreach ($recentAttendance as $attendance) {
                $activities[] = [
                    'id' => 'attendance_' . $attendance->id,
                    'type' => 'attendance',
                    'title' => 'Check-in Recorded',
                    'description' => "{$attendance->user->name} checked in at {$attendance->check_in_time->format('H:i')}",
                    'icon' => 'clock',
                    'color' => 'success',
                    'created_at' => $attendance->created_at,
                    'url' => "/attendance"
                ];
            }

            // Recent payroll processing
            $recentPayrolls = Payroll::with(['user'])
                ->where('status', '!=', 'draft')
                ->latest()
                ->limit(3)
                ->get();

            foreach ($recentPayrolls as $payroll) {
                $activities[] = [
                    'id' => 'payroll_' . $payroll->id,
                    'type' => 'payroll',
                    'title' => 'Payroll ' . ucfirst($payroll->status),
                    'description' => "Payroll for {$payroll->user->name} ({$payroll->pay_period}) - ${$payroll->net_salary}",
                    'icon' => 'cash-stack',
                    'color' => $this->getPayrollStatusColor($payroll->status),
                    'created_at' => $payroll->updated_at,
                    'url' => "/payroll/{$payroll->id}"
                ];
            }

            // Recent asset assignments
            $recentAssets = \App\Models\AssetAssignment::with(['asset', 'user'])
                ->latest()
                ->limit(3)
                ->get();

            foreach ($recentAssets as $assignment) {
                $activities[] = [
                    'id' => 'asset_' . $assignment->id,
                    'type' => 'asset',
                    'title' => $assignment->returned_at ? 'Asset Returned' : 'Asset Assigned',
                    'description' => "{$assignment->asset->name} " . ($assignment->returned_at ? 'returned by' : 'assigned to') . " {$assignment->user->name}",
                    'icon' => 'laptop',
                    'color' => $assignment->returned_at ? 'warning' : 'info',
                    'created_at' => $assignment->returned_at ?? $assignment->assigned_at,
                    'url' => "/assets/{$assignment->asset->id}"
                ];
            }

            // Sort activities by date and limit
            $activities = collect($activities)
                ->sortByDesc('created_at')
                ->take($limit)
                ->values()
                ->all();

            return response()->json([
                'success' => true,
                'data' => $activities
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load recent activities',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get present today count
     */
    private function getPresentTodayCount()
    {
        return Attendance::whereDate('date', today())
            ->whereNotNull('check_in_time')
            ->distinct('user_id')
            ->count();
    }

    /**
     * Get pending leaves count
     */
    private function getPendingLeavesCount($user)
    {
        $query = LeaveRequest::where('status', 'pending');
        
        // If user is not admin/hr, only show their own pending leaves
        if (!$user->hasRole(['admin', 'hr'])) {
            $query->where('user_id', $user->id);
        }
        
        return $query->count();
    }

    /**
     * Get monthly payroll total
     */
    private function getMonthlyPayrollTotal()
    {
        return Payroll::whereMonth('pay_period_start', now()->month)
            ->whereYear('pay_period_start', now()->year)
            ->sum('net_salary');
    }

    /**
     * Get user leave balance
     */
    private function getUserLeaveBalance($user)
    {
        $currentYear = now()->year;
        $totalLeaves = 30; // Default annual leave
        $usedLeaves = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereYear('start_date', $currentYear)
            ->sum('days_requested');

        return [
            'total' => $totalLeaves,
            'used' => $usedLeaves,
            'remaining' => $totalLeaves - $usedLeaves
        ];
    }

    /**
     * Get user attendance this month
     */
    private function getUserAttendanceThisMonth($user)
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();
        
        $attendanceCount = Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->whereNotNull('check_in_time')
            ->count();

        $workingDays = $this->getWorkingDaysInMonth($startOfMonth, $endOfMonth);

        return [
            'present_days' => $attendanceCount,
            'working_days' => $workingDays,
            'attendance_percentage' => $workingDays > 0 ? round(($attendanceCount / $workingDays) * 100, 1) : 0
        ];
    }

    /**
     * Get upcoming holidays
     */
    private function getUpcomingHolidays()
    {
        // This would typically come from a holidays table
        // For now, return some sample holidays
        return [
            [
                'name' => 'New Year',
                'date' => '2025-01-01',
                'days_away' => Carbon::parse('2025-01-01')->diffInDays(now())
            ],
            [
                'name' => 'Independence Day',
                'date' => '2025-07-04',
                'days_away' => Carbon::parse('2025-07-04')->diffInDays(now())
            ]
        ];
    }

    /**
     * Get asset assignment statistics
     */
    private function getAssetAssignmentStats()
    {
        return [
            'total_assets' => Asset::count(),
            'assigned_assets' => Asset::where('status', 'assigned')->count(),
            'available_assets' => Asset::where('status', 'available')->count(),
            'maintenance_assets' => Asset::where('status', 'maintenance')->count()
        ];
    }

    /**
     * Get department statistics
     */
    private function getDepartmentStats()
    {
        return \App\Models\Department::withCount('users')
            ->get()
            ->map(function ($dept) {
                return [
                    'name' => $dept->name,
                    'employee_count' => $dept->users_count
                ];
            });
    }

    /**
     * Get attendance overview
     */
    private function getAttendanceOverview()
    {
        $today = today();
        $totalEmployees = User::active()->count();
        $presentToday = $this->getPresentTodayCount();
        $lateToday = Attendance::whereDate('date', $today)
            ->where('status', 'late')
            ->count();

        return [
            'total_employees' => $totalEmployees,
            'present_today' => $presentToday,
            'absent_today' => $totalEmployees - $presentToday,
            'late_today' => $lateToday,
            'on_time_today' => $presentToday - $lateToday
        ];
    }

    /**
     * Get leave overview
     */
    private function getLeaveOverview()
    {
        return [
            'pending_requests' => LeaveRequest::where('status', 'pending')->count(),
            'approved_this_month' => LeaveRequest::where('status', 'approved')
                ->whereMonth('created_at', now()->month)
                ->count(),
            'on_leave_today' => LeaveRequest::where('status', 'approved')
                ->where('start_date', '<=', today())
                ->where('end_date', '>=', today())
                ->count()
        ];
    }

    /**
     * Get working days in month
     */
    private function getWorkingDaysInMonth($startDate, $endDate)
    {
        $workingDays = 0;
        $current = $startDate->copy();

        while ($current->lte($endDate)) {
            if ($current->isWeekday()) {
                $workingDays++;
            }
            $current->addDay();
        }

        return $workingDays;
    }

    /**
     * Get leave status color
     */
    private function getLeaveStatusColor($status)
    {
        return match($status) {
            'pending' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            'cancelled' => 'secondary',
            default => 'primary'
        };
    }

    /**
     * Get payroll status color
     */
    private function getPayrollStatusColor($status)
    {
        return match($status) {
            'draft' => 'secondary',
            'processed' => 'warning',
            'paid' => 'success',
            'cancelled' => 'danger',
            default => 'primary'
        };
    }
}

