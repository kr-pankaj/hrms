<?php

namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class EmployeesExport implements FromQuery, WithHeadings, WithMapping, WithColumnFormatting, ShouldAutoSize
{
    protected $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $query = User::with(['department', 'designation', 'manager', 'roles']);

        // Apply filters
        if (isset($this->filters['search'])) {
            $search = $this->filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        if (isset($this->filters['department_id'])) {
            $query->where('department_id', $this->filters['department_id']);
        }

        if (isset($this->filters['designation_id'])) {
            $query->where('designation_id', $this->filters['designation_id']);
        }

        if (isset($this->filters['is_active'])) {
            $query->where('is_active', $this->filters['is_active']);
        }

        if (isset($this->filters['role'])) {
            $query->role($this->filters['role']);
        }

        return $query->orderBy('name');
    }

    public function headings(): array
    {
        return [
            'Employee ID',
            'Name',
            'Email',
            'Phone',
            'Date of Birth',
            'Gender',
            'Address',
            'Emergency Contact',
            'Emergency Phone',
            'Joining Date',
            'Salary',
            'Department',
            'Designation',
            'Manager',
            'Role',
            'Status',
            'Last Login',
        ];
    }

    public function map($user): array
    {
        return [
            $user->employee_id,
            $user->name,
            $user->email,
            $user->phone,
            $user->date_of_birth ? $user->date_of_birth->format('Y-m-d') : '',
            $user->gender,
            $user->address,
            $user->emergency_contact,
            $user->emergency_phone,
            $user->joining_date ? $user->joining_date->format('Y-m-d') : '',
            $user->salary,
            $user->department ? $user->department->name : '',
            $user->designation ? $user->designation->name : '',
            $user->manager ? $user->manager->name : '',
            $user->roles->pluck('name')->implode(', '),
            $user->is_active ? 'Active' : 'Inactive',
            $user->last_login_at ? $user->last_login_at->format('Y-m-d H:i:s') : '',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'E' => NumberFormat::FORMAT_DATE_YYYYMMDD, // Date of Birth
            'J' => NumberFormat::FORMAT_DATE_YYYYMMDD, // Joining Date
            'K' => NumberFormat::FORMAT_CURRENCY_USD,  // Salary
            'Q' => NumberFormat::FORMAT_DATE_DATETIME, // Last Login
        ];
    }
}

