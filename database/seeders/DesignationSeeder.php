<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Department;
use App\Models\Designation;

class DesignationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = Department::all();

        $designations = [
            'Human Resources' => [
                ['name' => 'HR Director', 'level' => 5, 'description' => 'Head of Human Resources department'],
                ['name' => 'HR Manager', 'level' => 4, 'description' => 'Manages HR operations and policies'],
                ['name' => 'HR Specialist', 'level' => 3, 'description' => 'Handles specific HR functions'],
                ['name' => 'Recruiter', 'level' => 3, 'description' => 'Manages recruitment and hiring processes'],
                ['name' => 'HR Assistant', 'level' => 2, 'description' => 'Provides administrative support to HR team'],
            ],
            'Information Technology' => [
                ['name' => 'CTO', 'level' => 6, 'description' => 'Chief Technology Officer'],
                ['name' => 'IT Director', 'level' => 5, 'description' => 'Head of IT department'],
                ['name' => 'Senior Software Engineer', 'level' => 4, 'description' => 'Senior level software development'],
                ['name' => 'Software Engineer', 'level' => 3, 'description' => 'Software development and maintenance'],
                ['name' => 'Junior Developer', 'level' => 2, 'description' => 'Entry level software development'],
                ['name' => 'DevOps Engineer', 'level' => 4, 'description' => 'Infrastructure and deployment management'],
                ['name' => 'QA Engineer', 'level' => 3, 'description' => 'Quality assurance and testing'],
                ['name' => 'System Administrator', 'level' => 3, 'description' => 'System and network administration'],
            ],
            'Finance & Accounting' => [
                ['name' => 'CFO', 'level' => 6, 'description' => 'Chief Financial Officer'],
                ['name' => 'Finance Director', 'level' => 5, 'description' => 'Head of Finance department'],
                ['name' => 'Senior Accountant', 'level' => 4, 'description' => 'Senior accounting and financial analysis'],
                ['name' => 'Accountant', 'level' => 3, 'description' => 'General accounting and bookkeeping'],
                ['name' => 'Financial Analyst', 'level' => 3, 'description' => 'Financial planning and analysis'],
                ['name' => 'Accounts Payable Clerk', 'level' => 2, 'description' => 'Manages accounts payable'],
                ['name' => 'Accounts Receivable Clerk', 'level' => 2, 'description' => 'Manages accounts receivable'],
            ],
            'Marketing' => [
                ['name' => 'Marketing Director', 'level' => 5, 'description' => 'Head of Marketing department'],
                ['name' => 'Marketing Manager', 'level' => 4, 'description' => 'Manages marketing campaigns and strategies'],
                ['name' => 'Digital Marketing Specialist', 'level' => 3, 'description' => 'Handles digital marketing channels'],
                ['name' => 'Content Marketing Specialist', 'level' => 3, 'description' => 'Creates and manages content marketing'],
                ['name' => 'Social Media Manager', 'level' => 3, 'description' => 'Manages social media presence'],
                ['name' => 'Marketing Coordinator', 'level' => 2, 'description' => 'Coordinates marketing activities'],
            ],
            'Sales' => [
                ['name' => 'Sales Director', 'level' => 5, 'description' => 'Head of Sales department'],
                ['name' => 'Sales Manager', 'level' => 4, 'description' => 'Manages sales team and operations'],
                ['name' => 'Senior Sales Representative', 'level' => 3, 'description' => 'Senior level sales and client management'],
                ['name' => 'Sales Representative', 'level' => 2, 'description' => 'Direct sales and customer acquisition'],
                ['name' => 'Sales Development Representative', 'level' => 2, 'description' => 'Lead generation and qualification'],
                ['name' => 'Account Manager', 'level' => 3, 'description' => 'Manages existing client accounts'],
            ],
            'Operations' => [
                ['name' => 'Operations Director', 'level' => 5, 'description' => 'Head of Operations department'],
                ['name' => 'Operations Manager', 'level' => 4, 'description' => 'Manages daily operations'],
                ['name' => 'Process Improvement Specialist', 'level' => 3, 'description' => 'Optimizes business processes'],
                ['name' => 'Operations Coordinator', 'level' => 2, 'description' => 'Coordinates operational activities'],
                ['name' => 'Administrative Assistant', 'level' => 1, 'description' => 'Provides administrative support'],
            ],
            'Customer Support' => [
                ['name' => 'Customer Support Director', 'level' => 5, 'description' => 'Head of Customer Support'],
                ['name' => 'Customer Support Manager', 'level' => 4, 'description' => 'Manages support team and operations'],
                ['name' => 'Senior Support Specialist', 'level' => 3, 'description' => 'Handles complex customer issues'],
                ['name' => 'Customer Support Specialist', 'level' => 2, 'description' => 'Provides customer support and assistance'],
                ['name' => 'Technical Support Specialist', 'level' => 3, 'description' => 'Provides technical support and troubleshooting'],
            ],
            'Legal' => [
                ['name' => 'General Counsel', 'level' => 6, 'description' => 'Chief Legal Officer'],
                ['name' => 'Legal Director', 'level' => 5, 'description' => 'Head of Legal department'],
                ['name' => 'Senior Legal Counsel', 'level' => 4, 'description' => 'Senior legal advisor'],
                ['name' => 'Legal Counsel', 'level' => 3, 'description' => 'Legal advisor and contract management'],
                ['name' => 'Paralegal', 'level' => 2, 'description' => 'Legal research and document preparation'],
            ],
        ];

        foreach ($departments as $department) {
            if (isset($designations[$department->name])) {
                foreach ($designations[$department->name] as $designation) {
                    Designation::create([
                        'name' => $designation['name'],
                        'description' => $designation['description'],
                        'department_id' => $department->id,
                        'level' => $designation['level'],
                        'is_active' => true,
                    ]);
                }
            }
        }
    }
}

