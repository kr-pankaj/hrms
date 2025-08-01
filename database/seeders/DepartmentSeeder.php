<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Department;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Human Resources',
                'description' => 'Manages employee relations, recruitment, and HR policies',
                'is_active' => true,
            ],
            [
                'name' => 'Information Technology',
                'description' => 'Handles all technology infrastructure and software development',
                'is_active' => true,
            ],
            [
                'name' => 'Finance & Accounting',
                'description' => 'Manages financial operations, budgeting, and accounting',
                'is_active' => true,
            ],
            [
                'name' => 'Marketing',
                'description' => 'Handles marketing campaigns, branding, and customer outreach',
                'is_active' => true,
            ],
            [
                'name' => 'Sales',
                'description' => 'Manages sales operations and customer relationships',
                'is_active' => true,
            ],
            [
                'name' => 'Operations',
                'description' => 'Oversees daily operations and process management',
                'is_active' => true,
            ],
            [
                'name' => 'Customer Support',
                'description' => 'Provides customer service and technical support',
                'is_active' => true,
            ],
            [
                'name' => 'Legal',
                'description' => 'Handles legal matters, compliance, and contracts',
                'is_active' => true,
            ],
        ];

        foreach ($departments as $department) {
            Department::create($department);
        }
    }
}

