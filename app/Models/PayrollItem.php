<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_id',
        'name',
        'type',
        'amount',
        'is_taxable',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_taxable' => 'boolean',
    ];

    const TYPE_EARNING = 'earning';
    const TYPE_DEDUCTION = 'deduction';

    /**
     * Get the payroll that owns the item.
     */
    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }

    /**
     * Check if item is an earning.
     */
    public function isEarning()
    {
        return $this->type === self::TYPE_EARNING;
    }

    /**
     * Check if item is a deduction.
     */
    public function isDeduction()
    {
        return $this->type === self::TYPE_DEDUCTION;
    }

    /**
     * Get formatted amount with sign.
     */
    public function getFormattedAmountAttribute()
    {
        $sign = $this->isDeduction() ? '-' : '+';
        return $sign . number_format($this->amount, 2);
    }

    /**
     * Scope to get earnings.
     */
    public function scopeEarnings($query)
    {
        return $query->where('type', self::TYPE_EARNING);
    }

    /**
     * Scope to get deductions.
     */
    public function scopeDeductions($query)
    {
        return $query->where('type', self::TYPE_DEDUCTION);
    }

    /**
     * Scope to get taxable items.
     */
    public function scopeTaxable($query)
    {
        return $query->where('is_taxable', true);
    }

    /**
     * Scope to get non-taxable items.
     */
    public function scopeNonTaxable($query)
    {
        return $query->where('is_taxable', false);
    }
}

