<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Subscription extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'status',
        'stripe_subscription_id',
        'stripe_customer_id',
        'current_period_start',
        'current_period_end',
        'trial_ends_at',
        'ends_at',
        'quantity',
        'metadata',
    ];

    protected $casts = [
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'trial_ends_at' => 'datetime',
        'ends_at' => 'datetime',
        'quantity' => 'integer',
        'metadata' => 'array',
    ];

    const STATUS_ACTIVE = 'active';
    const STATUS_TRIALING = 'trialing';
    const STATUS_PAST_DUE = 'past_due';
    const STATUS_CANCELED = 'canceled';
    const STATUS_UNPAID = 'unpaid';
    const STATUS_INCOMPLETE = 'incomplete';
    const STATUS_INCOMPLETE_EXPIRED = 'incomplete_expired';

    /**
     * Get the tenant that owns the subscription.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the plan for this subscription.
     */
    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Check if subscription is active.
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if subscription is on trial.
     */
    public function onTrial()
    {
        return $this->status === self::STATUS_TRIALING || 
               ($this->trial_ends_at && $this->trial_ends_at->isFuture());
    }

    /**
     * Check if subscription is canceled.
     */
    public function isCanceled()
    {
        return $this->status === self::STATUS_CANCELED;
    }

    /**
     * Check if subscription is past due.
     */
    public function isPastDue()
    {
        return $this->status === self::STATUS_PAST_DUE;
    }

    /**
     * Check if subscription has ended.
     */
    public function hasEnded()
    {
        return $this->ends_at && $this->ends_at->isPast();
    }

    /**
     * Check if subscription is valid (active or on trial).
     */
    public function isValid()
    {
        return $this->isActive() || $this->onTrial();
    }

    /**
     * Get days remaining in current period.
     */
    public function getDaysRemainingAttribute()
    {
        if (!$this->current_period_end) {
            return 0;
        }

        return max(0, now()->diffInDays($this->current_period_end, false));
    }

    /**
     * Get trial days remaining.
     */
    public function getTrialDaysRemainingAttribute()
    {
        if (!$this->trial_ends_at) {
            return 0;
        }

        return max(0, now()->diffInDays($this->trial_ends_at, false));
    }

    /**
     * Get subscription status label.
     */
    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_TRIALING => 'Trial',
            self::STATUS_PAST_DUE => 'Past Due',
            self::STATUS_CANCELED => 'Canceled',
            self::STATUS_UNPAID => 'Unpaid',
            self::STATUS_INCOMPLETE => 'Incomplete',
            self::STATUS_INCOMPLETE_EXPIRED => 'Incomplete Expired',
            default => 'Unknown'
        };
    }

    /**
     * Get subscription status color.
     */
    public function getStatusColorAttribute()
    {
        return match($this->status) {
            self::STATUS_ACTIVE => 'success',
            self::STATUS_TRIALING => 'info',
            self::STATUS_PAST_DUE => 'warning',
            self::STATUS_CANCELED => 'danger',
            self::STATUS_UNPAID => 'danger',
            self::STATUS_INCOMPLETE => 'warning',
            self::STATUS_INCOMPLETE_EXPIRED => 'danger',
            default => 'secondary'
        };
    }

    /**
     * Get next billing date.
     */
    public function getNextBillingDateAttribute()
    {
        if ($this->onTrial()) {
            return $this->trial_ends_at;
        }

        return $this->current_period_end;
    }

    /**
     * Check if subscription can be canceled.
     */
    public function canBeCanceled()
    {
        return in_array($this->status, [
            self::STATUS_ACTIVE,
            self::STATUS_TRIALING,
            self::STATUS_PAST_DUE
        ]);
    }

    /**
     * Check if subscription can be resumed.
     */
    public function canBeResumed()
    {
        return $this->status === self::STATUS_CANCELED && !$this->hasEnded();
    }

    /**
     * Scope to get active subscriptions.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope to get trial subscriptions.
     */
    public function scopeOnTrial($query)
    {
        return $query->where('status', self::STATUS_TRIALING)
                    ->orWhere(function ($q) {
                        $q->whereNotNull('trial_ends_at')
                          ->where('trial_ends_at', '>', now());
                    });
    }

    /**
     * Scope to get canceled subscriptions.
     */
    public function scopeCanceled($query)
    {
        return $query->where('status', self::STATUS_CANCELED);
    }

    /**
     * Scope to get past due subscriptions.
     */
    public function scopePastDue($query)
    {
        return $query->where('status', self::STATUS_PAST_DUE);
    }

    /**
     * Scope to get valid subscriptions.
     */
    public function scopeValid($query)
    {
        return $query->where(function ($q) {
            $q->where('status', self::STATUS_ACTIVE)
              ->orWhere('status', self::STATUS_TRIALING)
              ->orWhere(function ($q2) {
                  $q2->whereNotNull('trial_ends_at')
                     ->where('trial_ends_at', '>', now());
              });
        });
    }

    /**
     * Scope to get expiring subscriptions.
     */
    public function scopeExpiring($query, $days = 7)
    {
        return $query->where('current_period_end', '<=', now()->addDays($days))
                    ->where('current_period_end', '>', now());
    }

    /**
     * Cancel subscription.
     */
    public function cancel($immediately = false)
    {
        $this->status = self::STATUS_CANCELED;
        
        if ($immediately) {
            $this->ends_at = now();
        } else {
            $this->ends_at = $this->current_period_end;
        }
        
        $this->save();
        
        return $this;
    }

    /**
     * Resume subscription.
     */
    public function resume()
    {
        if ($this->canBeResumed()) {
            $this->status = self::STATUS_ACTIVE;
            $this->ends_at = null;
            $this->save();
        }
        
        return $this;
    }
}

