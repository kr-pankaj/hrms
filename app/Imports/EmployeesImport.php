<?php

namespace App\Imports;

use App\Models\User;
use App\Models\Department;
use App\Models\Designation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Spatie\Permission\Models\Role;

class EmployeesImport implements ToCollection, WithHeadingRow
{
    protected $rowCount = 0;
    protected $errors = [];

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $this->rowCount++;
            
            try {
                $this->processRow($row, $index + 2); // +2 because of heading row and 0-based index
            } catch (\Exception $e) {
                $this->errors[] = [
                    'row' => $index + 2,
                    'error' => $e->getMessage()
                ];
            }
        }
    }

    protected function processRow($row, $rowNumber)
    {
        // Validate row data
        $validator = Validator::make($row->toArray(), [
            'employee_id' => 'required|string|unique:users,employee_id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'address' => 'nullable|string',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:20',
            'joining_date' => 'required|date',
            'salary' => 'nullable|numeric|min:0',
            'department' => 'required|string',
            'designation' => 'required|string',
            'manager_employee_id' => 'nullable|string|exists:users,employee_id',
            'role' => 'required|string|exists:roles,name',
        ]);

        if ($validator->fails()) {
            throw new \Exception("Row {$rowNumber}: " . implode(', ', $validator->errors()->all()));
        }

        // Find department
        $department = Department::where('name', $row['department'])->first();
        if (!$department) {
            throw new \Exception("Row {$rowNumber}: Department '{$row['department']}' not found");
        }

        // Find designation
        $designation = Designation::where('name', $row['designation'])
            ->where('department_id', $department->id)
            ->first();
        if (!$designation) {
            throw new \Exception("Row {$rowNumber}: Designation '{$row['designation']}' not found in department '{$row['department']}'");
        }

        // Find manager if specified
        $managerId = null;
        if (!empty($row['manager_employee_id'])) {
            $manager = User::where('employee_id', $row['manager_employee_id'])->first();
            if (!$manager) {
                throw new \Exception("Row {$rowNumber}: Manager with employee ID '{$row['manager_employee_id']}' not found");
            }
            $managerId = $manager->id;
        }

        // Check if role exists
        $role = Role::where('name', $row['role'])->first();
        if (!$role) {
            throw new \Exception("Row {$rowNumber}: Role '{$row['role']}' not found");
        }

        // Create user
        $userData = [
            'employee_id' => $row['employee_id'],
            'name' => $row['name'],
            'email' => $row['email'],
            'password' => Hash::make('password123'), // Default password
            'phone' => $row['phone'],
            'date_of_birth' => !empty($row['date_of_birth']) ? \Carbon\Carbon::parse($row['date_of_birth']) : null,
            'gender' => $row['gender'],
            'address' => $row['address'],
            'emergency_contact' => $row['emergency_contact'],
            'emergency_phone' => $row['emergency_phone'],
            'joining_date' => \Carbon\Carbon::parse($row['joining_date']),
            'salary' => $row['salary'],
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'manager_id' => $managerId,
            'is_active' => true,
        ];

        $user = User::create($userData);
        
        // Assign role
        $user->assignRole($row['role']);
    }

    public function getRowCount(): int
    {
        return $this->rowCount;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function headingRow(): int
    {
        return 1;
    }
}

