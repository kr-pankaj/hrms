<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'asset_tag',
        'category',
        'brand',
        'model',
        'serial_number',
        'purchase_date',
        'purchase_cost',
        'warranty_expiry',
        'condition',
        'status',
        'location',
        'description',
        'specifications',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'warranty_expiry' => 'date',
        'purchase_cost' => 'decimal:2',
        'specifications' => 'array',
    ];

    const STATUS_AVAILABLE = 'available';
    const STATUS_ASSIGNED = 'assigned';
    const STATUS_MAINTENANCE = 'maintenance';
    const STATUS_RETIRED = 'retired';
    const STATUS_LOST = 'lost';

    const CONDITION_NEW = 'new';
    const CONDITION_GOOD = 'good';
    const CONDITION_FAIR = 'fair';
    const CONDITION_POOR = 'poor';
    const CONDITION_DAMAGED = 'damaged';

    /**
     * Get the asset assignments.
     */
    public function assignments()
    {
        return $this->hasMany(AssetAssignment::class);
    }

    /**
     * Get the current assignment.
     */
    public function currentAssignment()
    {
        return $this->hasOne(AssetAssignment::class)->whereNull('returned_at');
    }

    /**
     * Get the currently assigned user.
     */
    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'user_id')
            ->through('currentAssignment');
    }

    /**
     * Check if asset is available.
     */
    public function isAvailable()
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    /**
     * Check if asset is assigned.
     */
    public function isAssigned()
    {
        return $this->status === self::STATUS_ASSIGNED;
    }

    /**
     * Check if asset is under maintenance.
     */
    public function isUnderMaintenance()
    {
        return $this->status === self::STATUS_MAINTENANCE;
    }

    /**
     * Check if warranty is valid.
     */
    public function isWarrantyValid()
    {
        return $this->warranty_expiry && $this->warranty_expiry->isFuture();
    }

    /**
     * Get warranty status.
     */
    public function getWarrantyStatusAttribute()
    {
        if (!$this->warranty_expiry) {
            return 'No warranty';
        }

        if ($this->warranty_expiry->isPast()) {
            return 'Expired';
        }

        $daysLeft = now()->diffInDays($this->warranty_expiry);
        
        if ($daysLeft <= 30) {
            return "Expires in {$daysLeft} days";
        }

        return 'Valid';
    }

    /**
     * Get status badge color.
     */
    public function getStatusColorAttribute()
    {
        return match($this->status) {
            self::STATUS_AVAILABLE => 'success',
            self::STATUS_ASSIGNED => 'primary',
            self::STATUS_MAINTENANCE => 'warning',
            self::STATUS_RETIRED => 'secondary',
            self::STATUS_LOST => 'danger',
            default => 'primary'
        };
    }

    /**
     * Get condition badge color.
     */
    public function getConditionColorAttribute()
    {
        return match($this->condition) {
            self::CONDITION_NEW => 'success',
            self::CONDITION_GOOD => 'primary',
            self::CONDITION_FAIR => 'warning',
            self::CONDITION_POOR => 'danger',
            self::CONDITION_DAMAGED => 'danger',
            default => 'secondary'
        };
    }

    /**
     * Scope to get assets by status.
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get available assets.
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', self::STATUS_AVAILABLE);
    }

    /**
     * Scope to get assigned assets.
     */
    public function scopeAssigned($query)
    {
        return $query->where('status', self::STATUS_ASSIGNED);
    }

    /**
     * Scope to get assets by category.
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope to get assets by condition.
     */
    public function scopeByCondition($query, $condition)
    {
        return $query->where('condition', $condition);
    }

    /**
     * Scope to get assets with expiring warranty.
     */
    public function scopeWarrantyExpiring($query, $days = 30)
    {
        return $query->whereNotNull('warranty_expiry')
                    ->where('warranty_expiry', '>', now())
                    ->where('warranty_expiry', '<=', now()->addDays($days));
    }

    /**
     * Scope to get assets with expired warranty.
     */
    public function scopeWarrantyExpired($query)
    {
        return $query->whereNotNull('warranty_expiry')
                    ->where('warranty_expiry', '<', now());
    }
}

