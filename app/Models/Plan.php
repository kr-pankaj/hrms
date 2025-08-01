<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'billing_cycle',
        'features',
        'max_employees',
        'max_storage_gb',
        'is_active',
        'is_popular',
        'stripe_price_id',
        'trial_days',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'features' => 'array',
        'is_active' => 'boolean',
        'is_popular' => 'boolean',
        'max_employees' => 'integer',
        'max_storage_gb' => 'integer',
        'trial_days' => 'integer',
        'sort_order' => 'integer',
    ];

    const BILLING_MONTHLY = 'monthly';
    const BILLING_YEARLY = 'yearly';

    /**
     * Get the subscriptions for this plan.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get active subscriptions for this plan.
     */
    public function activeSubscriptions()
    {
        return $this->subscriptions()->where('status', 'active');
    }

    /**
     * Check if plan is monthly.
     */
    public function isMonthly()
    {
        return $this->billing_cycle === self::BILLING_MONTHLY;
    }

    /**
     * Check if plan is yearly.
     */
    public function isYearly()
    {
        return $this->billing_cycle === self::BILLING_YEARLY;
    }

    /**
     * Get formatted price.
     */
    public function getFormattedPriceAttribute()
    {
        return '$' . number_format($this->price, 2);
    }

    /**
     * Get price per month for yearly plans.
     */
    public function getPricePerMonthAttribute()
    {
        if ($this->isYearly()) {
            return $this->price / 12;
        }
        return $this->price;
    }

    /**
     * Get formatted price per month.
     */
    public function getFormattedPricePerMonthAttribute()
    {
        return '$' . number_format($this->price_per_month, 2);
    }

    /**
     * Get billing cycle label.
     */
    public function getBillingCycleLabelAttribute()
    {
        return match($this->billing_cycle) {
            self::BILLING_MONTHLY => 'Monthly',
            self::BILLING_YEARLY => 'Yearly',
            default => 'Unknown'
        };
    }

    /**
     * Check if plan has feature.
     */
    public function hasFeature($feature)
    {
        return in_array($feature, $this->features ?? []);
    }

    /**
     * Get plan limits.
     */
    public function getLimitsAttribute()
    {
        return [
            'employees' => $this->max_employees,
            'storage' => $this->max_storage_gb,
            'features' => $this->features ?? []
        ];
    }

    /**
     * Scope to get active plans.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get popular plans.
     */
    public function scopePopular($query)
    {
        return $query->where('is_popular', true);
    }

    /**
     * Scope to get plans by billing cycle.
     */
    public function scopeByBillingCycle($query, $cycle)
    {
        return $query->where('billing_cycle', $cycle);
    }

    /**
     * Scope to get monthly plans.
     */
    public function scopeMonthly($query)
    {
        return $query->where('billing_cycle', self::BILLING_MONTHLY);
    }

    /**
     * Scope to get yearly plans.
     */
    public function scopeYearly($query)
    {
        return $query->where('billing_cycle', self::BILLING_YEARLY);
    }

    /**
     * Scope to order by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('price');
    }
}

