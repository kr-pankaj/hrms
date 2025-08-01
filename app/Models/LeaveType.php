<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'days_per_year',
        'max_consecutive_days',
        'is_paid',
        'requires_approval',
        'requires_attachment',
        'advance_notice_days',
        'is_active',
        'color',
    ];

    protected $casts = [
        'is_paid' => 'boolean',
        'requires_approval' => 'boolean',
        'requires_attachment' => 'boolean',
        'is_active' => 'boolean',
        'days_per_year' => 'integer',
        'max_consecutive_days' => 'integer',
        'advance_notice_days' => 'integer',
    ];

    /**
     * Get the leave requests for this leave type.
     */
    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Get the user leave balances for this leave type.
     */
    public function userLeaveBalances()
    {
        return $this->hasMany(UserLeaveBalance::class);
    }

    /**
     * Scope to get active leave types.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get paid leave types.
     */
    public function scopePaid($query)
    {
        return $query->where('is_paid', true);
    }

    /**
     * Scope to get unpaid leave types.
     */
    public function scopeUnpaid($query)
    {
        return $query->where('is_paid', false);
    }

    /**
     * Get total leave requests count for this type.
     */
    public function getTotalRequestsAttribute()
    {
        return $this->leaveRequests()->count();
    }

    /**
     * Get approved leave requests count for this type.
     */
    public function getApprovedRequestsAttribute()
    {
        return $this->leaveRequests()->approved()->count();
    }

    /**
     * Get pending leave requests count for this type.
     */
    public function getPendingRequestsAttribute()
    {
        return $this->leaveRequests()->pending()->count();
    }
}

