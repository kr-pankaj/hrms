<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserLeaveBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'leave_type_id',
        'year',
        'allocated_days',
        'used_days',
        'carried_forward',
        'remaining_days',
    ];

    protected $casts = [
        'allocated_days' => 'decimal:1',
        'used_days' => 'decimal:1',
        'carried_forward' => 'decimal:1',
        'remaining_days' => 'decimal:1',
        'year' => 'integer',
    ];

    /**
     * Get the user that owns the leave balance.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the leave type.
     */
    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }

    /**
     * Calculate remaining days.
     */
    public function calculateRemainingDays()
    {
        return $this->allocated_days + $this->carried_forward - $this->used_days;
    }

    /**
     * Check if user has sufficient balance.
     */
    public function hasSufficientBalance($requestedDays)
    {
        return $this->remaining_days >= $requestedDays;
    }

    /**
     * Deduct days from balance.
     */
    public function deductDays($days)
    {
        $this->used_days += $days;
        $this->remaining_days = $this->calculateRemainingDays();
        $this->save();
    }

    /**
     * Add days back to balance (for cancelled/rejected leaves).
     */
    public function addDays($days)
    {
        $this->used_days = max(0, $this->used_days - $days);
        $this->remaining_days = $this->calculateRemainingDays();
        $this->save();
    }

    /**
     * Scope to get balance for current year.
     */
    public function scopeCurrentYear($query)
    {
        return $query->where('year', now()->year);
    }

    /**
     * Scope to get balance by user.
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to get balance by leave type.
     */
    public function scopeByLeaveType($query, $leaveTypeId)
    {
        return $query->where('leave_type_id', $leaveTypeId);
    }

    /**
     * Auto-calculate remaining days when saving.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($balance) {
            $balance->remaining_days = $balance->calculateRemainingDays();
        });
    }
}

