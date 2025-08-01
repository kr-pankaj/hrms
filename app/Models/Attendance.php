<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'check_in_time',
        'check_out_time',
        'check_in_ip',
        'check_out_ip',
        'check_in_location',
        'check_out_location',
        'check_in_device',
        'check_out_device',
        'break_start_time',
        'break_end_time',
        'total_break_time',
        'total_work_time',
        'overtime_hours',
        'status',
        'notes',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
        'break_start_time' => 'datetime',
        'break_end_time' => 'datetime',
        'approved_at' => 'datetime',
        'total_break_time' => 'integer', // minutes
        'total_work_time' => 'integer', // minutes
        'overtime_hours' => 'decimal:2',
    ];

    const STATUS_PRESENT = 'present';
    const STATUS_ABSENT = 'absent';
    const STATUS_LATE = 'late';
    const STATUS_HALF_DAY = 'half_day';
    const STATUS_ON_BREAK = 'on_break';
    const STATUS_PENDING = 'pending';

    /**
     * Get the user that owns the attendance.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the approver of the attendance.
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Check if user is currently checked in.
     */
    public function isCheckedIn()
    {
        return $this->check_in_time && !$this->check_out_time;
    }

    /**
     * Check if user is on break.
     */
    public function isOnBreak()
    {
        return $this->break_start_time && !$this->break_end_time;
    }

    /**
     * Calculate total work time in minutes.
     */
    public function calculateWorkTime()
    {
        if (!$this->check_in_time || !$this->check_out_time) {
            return 0;
        }

        $workTime = $this->check_out_time->diffInMinutes($this->check_in_time);
        $breakTime = $this->total_break_time ?? 0;

        return max(0, $workTime - $breakTime);
    }

    /**
     * Calculate overtime hours.
     */
    public function calculateOvertime($standardWorkHours = 8)
    {
        $workHours = $this->calculateWorkTime() / 60;
        return max(0, $workHours - $standardWorkHours);
    }

    /**
     * Get formatted work time.
     */
    public function getFormattedWorkTimeAttribute()
    {
        $minutes = $this->total_work_time ?? $this->calculateWorkTime();
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        
        return sprintf('%02d:%02d', $hours, $mins);
    }

    /**
     * Get formatted break time.
     */
    public function getFormattedBreakTimeAttribute()
    {
        $minutes = $this->total_break_time ?? 0;
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        
        return sprintf('%02d:%02d', $hours, $mins);
    }

    /**
     * Scope to get attendance for a specific date.
     */
    public function scopeForDate($query, $date)
    {
        return $query->whereDate('date', $date);
    }

    /**
     * Scope to get attendance for a date range.
     */
    public function scopeForDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope to get attendance for current month.
     */
    public function scopeCurrentMonth($query)
    {
        return $query->whereMonth('date', now()->month)
                    ->whereYear('date', now()->year);
    }

    /**
     * Scope to get attendance by status.
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get pending approvals.
     */
    public function scopePendingApproval($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Auto-update work time when saving.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($attendance) {
            if ($attendance->check_in_time && $attendance->check_out_time) {
                $attendance->total_work_time = $attendance->calculateWorkTime();
                $attendance->overtime_hours = $attendance->calculateOvertime();
            }
        });
    }
}

