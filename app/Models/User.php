<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'employee_id',
        'phone',
        'date_of_birth',
        'gender',
        'address',
        'emergency_contact',
        'emergency_phone',
        'joining_date',
        'salary',
        'department_id',
        'designation_id',
        'manager_id',
        'shift_id',
        'is_active',
        'profile_photo',
        'last_login_at',
        'last_login_ip',
        'last_login_device',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'date_of_birth' => 'date',
        'joining_date' => 'date',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
        'salary' => 'decimal:2',
    ];

    /**
     * Get the department that the user belongs to.
     */
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the designation of the user.
     */
    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    /**
     * Get the manager of the user.
     */
    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Get the subordinates of the user.
     */
    public function subordinates()
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    /**
     * Get the attendance records for the user.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get the leave requests for the user.
     */
    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Get the payslips for the user.
     */
    public function payslips()
    {
        return $this->hasMany(Payslip::class);
    }

    /**
     * Get the assets assigned to the user.
     */
    public function assets()
    {
        return $this->hasMany(Asset::class);
    }

    /**
     * Get the notifications for the user.
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Check if user is an admin.
     */
    public function isAdmin()
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user is an HR.
     */
    public function isHR()
    {
        return $this->hasRole('hr');
    }

    /**
     * Check if user is a manager.
     */
    public function isManager()
    {
        return $this->hasRole('manager') || $this->subordinates()->exists();
    }

    /**
     * Get full name attribute.
     */
    public function getFullNameAttribute()
    {
        return $this->name;
    }

    /**
     * Get profile photo URL.
     */
    public function getProfilePhotoUrlAttribute()
    {
        if ($this->profile_photo) {
            return asset('storage/' . $this->profile_photo);
        }
        
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&color=7F9CF5&background=EBF4FF';
    }

    /**
     * Scope to get active users.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get users by department.
     */
    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope to get users by role.
     */
    public function scopeByRole($query, $role)
    {
        return $query->role($role);
    }
}


    /**
     * Get the shift assigned to the user.
     */
    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * Get the leave balances for the user.
     */
    public function leaveBalances()
    {
        return $this->hasMany(UserLeaveBalance::class);
    }

    /**
     * Get current year leave balances.
     */
    public function currentYearLeaveBalances()
    {
        return $this->leaveBalances()->currentYear()->with('leaveType');
    }

    /**
     * Get leave balance for a specific leave type.
     */
    public function getLeaveBalance($leaveTypeId, $year = null)
    {
        $year = $year ?? now()->year;
        
        return $this->leaveBalances()
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->first();
    }

    /**
     * Check if user can take leave.
     */
    public function canTakeLeave($leaveTypeId, $days, $year = null)
    {
        $balance = $this->getLeaveBalance($leaveTypeId, $year);
        
        return $balance && $balance->hasSufficientBalance($days);
    }

    /**
     * Get today's attendance.
     */
    public function todayAttendance()
    {
        return $this->attendances()->forDate(today())->first();
    }

    /**
     * Check if user is checked in today.
     */
    public function isCheckedInToday()
    {
        $attendance = $this->todayAttendance();
        return $attendance && $attendance->isCheckedIn();
    }

    /**
     * Check if user is on break.
     */
    public function isOnBreak()
    {
        $attendance = $this->todayAttendance();
        return $attendance && $attendance->isOnBreak();
    }


    /**
     * Get the payrolls for the user.
     */
    public function payrolls()
    {
        return $this->hasMany(Payroll::class);
    }

    /**
     * Get current year payrolls.
     */
    public function currentYearPayrolls()
    {
        return $this->payrolls()->whereYear('pay_period_start', now()->year);
    }

    /**
     * Get latest payroll.
     */
    public function latestPayroll()
    {
        return $this->hasOne(Payroll::class)->latest('pay_period_start');
    }

    /**
     * Get asset assignments for the user.
     */
    public function assetAssignments()
    {
        return $this->hasMany(AssetAssignment::class);
    }

    /**
     * Get currently assigned assets.
     */
    public function currentAssets()
    {
        return $this->assetAssignments()->active()->with('asset');
    }

    /**
     * Get all assigned assets (including returned).
     */
    public function allAssignedAssets()
    {
        return $this->assetAssignments()->with('asset')->orderBy('assigned_at', 'desc');
    }

    /**
     * Check if user has any assigned assets.
     */
    public function hasAssignedAssets()
    {
        return $this->currentAssets()->exists();
    }

