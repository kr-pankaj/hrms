<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'content',
        'type',
        'priority',
        'target_audience',
        'department_ids',
        'role_names',
        'is_active',
        'published_at',
        'expires_at',
        'created_by',
        'attachments',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'department_ids' => 'array',
        'role_names' => 'array',
        'attachments' => 'array',
    ];

    const TYPE_GENERAL = 'general';
    const TYPE_POLICY = 'policy';
    const TYPE_EVENT = 'event';
    const TYPE_URGENT = 'urgent';
    const TYPE_HOLIDAY = 'holiday';

    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    const AUDIENCE_ALL = 'all';
    const AUDIENCE_DEPARTMENT = 'department';
    const AUDIENCE_ROLE = 'role';
    const AUDIENCE_SPECIFIC = 'specific';

    /**
     * Get the user who created the announcement.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if announcement is published.
     */
    public function isPublished()
    {
        return $this->is_active && 
               $this->published_at && 
               $this->published_at->isPast() &&
               (!$this->expires_at || $this->expires_at->isFuture());
    }

    /**
     * Check if announcement is expired.
     */
    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Get priority badge color.
     */
    public function getPriorityColorAttribute()
    {
        return match($this->priority) {
            self::PRIORITY_LOW => 'secondary',
            self::PRIORITY_MEDIUM => 'primary',
            self::PRIORITY_HIGH => 'warning',
            self::PRIORITY_URGENT => 'danger',
            default => 'primary'
        };
    }

    /**
     * Get type badge color.
     */
    public function getTypeColorAttribute()
    {
        return match($this->type) {
            self::TYPE_GENERAL => 'primary',
            self::TYPE_POLICY => 'info',
            self::TYPE_EVENT => 'success',
            self::TYPE_URGENT => 'danger',
            self::TYPE_HOLIDAY => 'warning',
            default => 'primary'
        };
    }

    /**
     * Scope to get published announcements.
     */
    public function scopePublished($query)
    {
        return $query->where('is_active', true)
                    ->where('published_at', '<=', now())
                    ->where(function ($q) {
                        $q->whereNull('expires_at')
                          ->orWhere('expires_at', '>', now());
                    });
    }

    /**
     * Scope to get active announcements.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get announcements by type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to get announcements by priority.
     */
    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope to get urgent announcements.
     */
    public function scopeUrgent($query)
    {
        return $query->where('priority', self::PRIORITY_URGENT);
    }

    /**
     * Scope to get announcements for a specific user.
     */
    public function scopeForUser($query, User $user)
    {
        return $query->where(function ($q) use ($user) {
            // All users
            $q->where('target_audience', self::AUDIENCE_ALL)
              // Department specific
              ->orWhere(function ($q2) use ($user) {
                  $q2->where('target_audience', self::AUDIENCE_DEPARTMENT)
                     ->whereJsonContains('department_ids', $user->department_id);
              })
              // Role specific
              ->orWhere(function ($q3) use ($user) {
                  $userRoles = $user->roles->pluck('name')->toArray();
                  $q3->where('target_audience', self::AUDIENCE_ROLE)
                     ->where(function ($q4) use ($userRoles) {
                         foreach ($userRoles as $role) {
                             $q4->orWhereJsonContains('role_names', $role);
                         }
                     });
              });
        });
    }

    /**
     * Scope to get recent announcements.
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('published_at', '>=', now()->subDays($days));
    }

    /**
     * Get excerpt of content.
     */
    public function getExcerptAttribute($length = 150)
    {
        return strlen($this->content) > $length 
            ? substr($this->content, 0, $length) . '...'
            : $this->content;
    }
}

