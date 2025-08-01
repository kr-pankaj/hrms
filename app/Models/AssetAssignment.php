<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_id',
        'user_id',
        'assigned_by',
        'assigned_at',
        'returned_at',
        'return_condition',
        'assignment_notes',
        'return_notes',
        'is_active',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'returned_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Get the asset.
     */
    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * Get the assigned user.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user who assigned the asset.
     */
    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * Check if assignment is active.
     */
    public function isActive()
    {
        return $this->is_active && !$this->returned_at;
    }

    /**
     * Check if asset is returned.
     */
    public function isReturned()
    {
        return !is_null($this->returned_at);
    }

    /**
     * Get assignment duration.
     */
    public function getDurationAttribute()
    {
        $endDate = $this->returned_at ?? now();
        return $this->assigned_at->diffForHumans($endDate, true);
    }

    /**
     * Get assignment duration in days.
     */
    public function getDurationDaysAttribute()
    {
        $endDate = $this->returned_at ?? now();
        return $this->assigned_at->diffInDays($endDate);
    }

    /**
     * Scope to get active assignments.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->whereNull('returned_at');
    }

    /**
     * Scope to get returned assignments.
     */
    public function scopeReturned($query)
    {
        return $query->whereNotNull('returned_at');
    }

    /**
     * Scope to get assignments by user.
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to get assignments by asset.
     */
    public function scopeByAsset($query, $assetId)
    {
        return $query->where('asset_id', $assetId);
    }

    /**
     * Scope to get assignments for a date range.
     */
    public function scopeForDateRange($query, $startDate, $endDate)
    {
        return $query->where('assigned_at', '>=', $startDate)
                    ->where('assigned_at', '<=', $endDate);
    }

    /**
     * Auto-update asset status when assignment changes.
     */
    protected static function boot()
    {
        parent::boot();

        static::created(function ($assignment) {
            $assignment->asset->update(['status' => Asset::STATUS_ASSIGNED]);
        });

        static::updated(function ($assignment) {
            if ($assignment->returned_at && $assignment->getOriginal('returned_at') === null) {
                // Asset was just returned
                $assignment->asset->update(['status' => Asset::STATUS_AVAILABLE]);
                $assignment->update(['is_active' => false]);
            }
        });

        static::deleted(function ($assignment) {
            if ($assignment->isActive()) {
                $assignment->asset->update(['status' => Asset::STATUS_AVAILABLE]);
            }
        });
    }
}

