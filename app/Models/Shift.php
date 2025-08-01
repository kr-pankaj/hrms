<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Shift extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'start_time',
        'end_time',
        'break_duration',
        'grace_period',
        'is_flexible',
        'is_active',
        'working_days',
    ];

    protected $casts = [
        'start_time' => 'datetime:H:i:s',
        'end_time' => 'datetime:H:i:s',
        'break_duration' => 'integer', // minutes
        'grace_period' => 'integer', // minutes
        'is_flexible' => 'boolean',
        'is_active' => 'boolean',
        'working_days' => 'array', // [1,2,3,4,5] for Mon-Fri
    ];

    /**
     * Get the users assigned to this shift.
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get the shift duration in hours.
     */
    public function getDurationHoursAttribute()
    {
        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);
        
        // Handle overnight shifts
        if ($end->lt($start)) {
            $end->addDay();
        }
        
        $duration = $end->diffInMinutes($start);
        $breakTime = $this->break_duration ?? 0;
        
        return ($duration - $breakTime) / 60;
    }

    /**
     * Get formatted shift time.
     */
    public function getFormattedTimeAttribute()
    {
        return Carbon::parse($this->start_time)->format('H:i') . ' - ' . 
               Carbon::parse($this->end_time)->format('H:i');
    }

    /**
     * Get working days as string.
     */
    public function getWorkingDaysStringAttribute()
    {
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $workingDays = $this->working_days ?? [1, 2, 3, 4, 5]; // Default Mon-Fri
        
        return collect($workingDays)->map(function ($day) use ($days) {
            return $days[$day] ?? '';
        })->filter()->implode(', ');
    }

    /**
     * Check if a given time is within shift hours.
     */
    public function isWithinShiftHours($time)
    {
        $checkTime = Carbon::parse($time);
        $shiftStart = Carbon::parse($this->start_time);
        $shiftEnd = Carbon::parse($this->end_time);
        
        // Handle overnight shifts
        if ($shiftEnd->lt($shiftStart)) {
            return $checkTime->gte($shiftStart) || $checkTime->lte($shiftEnd);
        }
        
        return $checkTime->between($shiftStart, $shiftEnd);
    }

    /**
     * Check if user is late based on grace period.
     */
    public function isLate($checkInTime)
    {
        $checkIn = Carbon::parse($checkInTime);
        $shiftStart = Carbon::parse($this->start_time);
        $gracePeriod = $this->grace_period ?? 0;
        
        $allowedTime = $shiftStart->addMinutes($gracePeriod);
        
        return $checkIn->gt($allowedTime);
    }

    /**
     * Check if today is a working day for this shift.
     */
    public function isTodayWorkingDay()
    {
        $today = now()->dayOfWeek; // 0 = Sunday, 1 = Monday, etc.
        $workingDays = $this->working_days ?? [1, 2, 3, 4, 5];
        
        return in_array($today, $workingDays);
    }

    /**
     * Scope to get active shifts.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get flexible shifts.
     */
    public function scopeFlexible($query)
    {
        return $query->where('is_flexible', true);
    }

    /**
     * Scope to get fixed shifts.
     */
    public function scopeFixed($query)
    {
        return $query->where('is_flexible', false);
    }
}

