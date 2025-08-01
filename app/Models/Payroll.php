<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payroll extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'pay_period_start',
        'pay_period_end',
        'pay_date',
        'basic_salary',
        'gross_salary',
        'total_deductions',
        'net_salary',
        'overtime_amount',
        'bonus_amount',
        'status',
        'processed_by',
        'processed_at',
        'notes',
    ];

    protected $casts = [
        'pay_period_start' => 'date',
        'pay_period_end' => 'date',
        'pay_date' => 'date',
        'processed_at' => 'datetime',
        'basic_salary' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'overtime_amount' => 'decimal:2',
        'bonus_amount' => 'decimal:2',
    ];

    const STATUS_DRAFT = 'draft';
    const STATUS_PROCESSED = 'processed';
    const STATUS_PAID = 'paid';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the user that owns the payroll.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the processor of the payroll.
     */
    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Get the payroll items.
     */
    public function items()
    {
        return $this->hasMany(PayrollItem::class);
    }

    /**
     * Get earnings items.
     */
    public function earnings()
    {
        return $this->items()->where('type', PayrollItem::TYPE_EARNING);
    }

    /**
     * Get deduction items.
     */
    public function deductions()
    {
        return $this->items()->where('type', PayrollItem::TYPE_DEDUCTION);
    }

    /**
     * Check if payroll is processed.
     */
    public function isProcessed()
    {
        return $this->status === self::STATUS_PROCESSED || $this->status === self::STATUS_PAID;
    }

    /**
     * Check if payroll is paid.
     */
    public function isPaid()
    {
        return $this->status === self::STATUS_PAID;
    }

    /**
     * Check if payroll can be edited.
     */
    public function canBeEdited()
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Calculate gross salary.
     */
    public function calculateGrossSalary()
    {
        $earnings = $this->earnings()->sum('amount');
        return $this->basic_salary + $earnings + $this->overtime_amount + $this->bonus_amount;
    }

    /**
     * Calculate total deductions.
     */
    public function calculateTotalDeductions()
    {
        return $this->deductions()->sum('amount');
    }

    /**
     * Calculate net salary.
     */
    public function calculateNetSalary()
    {
        return $this->calculateGrossSalary() - $this->calculateTotalDeductions();
    }

    /**
     * Get pay period description.
     */
    public function getPayPeriodAttribute()
    {
        return $this->pay_period_start->format('M d') . ' - ' . $this->pay_period_end->format('M d, Y');
    }

    /**
     * Get status badge color.
     */
    public function getStatusColorAttribute()
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'secondary',
            self::STATUS_PROCESSED => 'warning',
            self::STATUS_PAID => 'success',
            self::STATUS_CANCELLED => 'danger',
            default => 'primary'
        };
    }

    /**
     * Scope to get payroll by status.
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get draft payrolls.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    /**
     * Scope to get processed payrolls.
     */
    public function scopeProcessed($query)
    {
        return $query->where('status', self::STATUS_PROCESSED);
    }

    /**
     * Scope to get paid payrolls.
     */
    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    /**
     * Scope to get payroll for a specific period.
     */
    public function scopeForPeriod($query, $startDate, $endDate)
    {
        return $query->where('pay_period_start', '>=', $startDate)
                    ->where('pay_period_end', '<=', $endDate);
    }

    /**
     * Scope to get current month payrolls.
     */
    public function scopeCurrentMonth($query)
    {
        return $query->whereMonth('pay_period_start', now()->month)
                    ->whereYear('pay_period_start', now()->year);
    }

    /**
     * Auto-calculate amounts when saving.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($payroll) {
            $payroll->gross_salary = $payroll->calculateGrossSalary();
            $payroll->total_deductions = $payroll->calculateTotalDeductions();
            $payroll->net_salary = $payroll->calculateNetSalary();
        });
    }
}

