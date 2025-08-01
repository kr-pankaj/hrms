<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Plan;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            // Monthly Plans
            [
                'name' => 'Starter',
                'slug' => 'starter-monthly',
                'description' => 'Perfect for small teams getting started with HR management',
                'price' => 29.00,
                'billing_cycle' => 'monthly',
                'features' => [
                    'Employee Management',
                    'Basic Attendance Tracking',
                    'Leave Management',
                    'Basic Reporting',
                    'Email Support'
                ],
                'max_employees' => 10,
                'max_storage_gb' => 5,
                'is_active' => true,
                'is_popular' => false,
                'trial_days' => 14,
                'sort_order' => 1,
            ],
            [
                'name' => 'Professional',
                'slug' => 'professional-monthly',
                'description' => 'Advanced features for growing businesses',
                'price' => 59.00,
                'billing_cycle' => 'monthly',
                'features' => [
                    'Employee Management',
                    'Advanced Attendance Tracking',
                    'Leave Management',
                    'Payroll Processing',
                    'Asset Management',
                    'Advanced Reporting',
                    'API Access',
                    'Priority Support'
                ],
                'max_employees' => 50,
                'max_storage_gb' => 25,
                'is_active' => true,
                'is_popular' => true,
                'trial_days' => 14,
                'sort_order' => 2,
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise-monthly',
                'description' => 'Complete HR solution for large organizations',
                'price' => 99.00,
                'billing_cycle' => 'monthly',
                'features' => [
                    'Employee Management',
                    'Advanced Attendance Tracking',
                    'Leave Management',
                    'Payroll Processing',
                    'Asset Management',
                    'Advanced Reporting',
                    'API Access',
                    'Custom Integrations',
                    'Multi-location Support',
                    'Advanced Security',
                    'Dedicated Support',
                    'Custom Branding'
                ],
                'max_employees' => 500,
                'max_storage_gb' => 100,
                'is_active' => true,
                'is_popular' => false,
                'trial_days' => 30,
                'sort_order' => 3,
            ],

            // Yearly Plans (with discount)
            [
                'name' => 'Starter',
                'slug' => 'starter-yearly',
                'description' => 'Perfect for small teams getting started with HR management (Save 20%)',
                'price' => 278.40, // $29 * 12 * 0.8 (20% discount)
                'billing_cycle' => 'yearly',
                'features' => [
                    'Employee Management',
                    'Basic Attendance Tracking',
                    'Leave Management',
                    'Basic Reporting',
                    'Email Support'
                ],
                'max_employees' => 10,
                'max_storage_gb' => 5,
                'is_active' => true,
                'is_popular' => false,
                'trial_days' => 14,
                'sort_order' => 4,
            ],
            [
                'name' => 'Professional',
                'slug' => 'professional-yearly',
                'description' => 'Advanced features for growing businesses (Save 20%)',
                'price' => 566.40, // $59 * 12 * 0.8 (20% discount)
                'billing_cycle' => 'yearly',
                'features' => [
                    'Employee Management',
                    'Advanced Attendance Tracking',
                    'Leave Management',
                    'Payroll Processing',
                    'Asset Management',
                    'Advanced Reporting',
                    'API Access',
                    'Priority Support'
                ],
                'max_employees' => 50,
                'max_storage_gb' => 25,
                'is_active' => true,
                'is_popular' => true,
                'trial_days' => 14,
                'sort_order' => 5,
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise-yearly',
                'description' => 'Complete HR solution for large organizations (Save 20%)',
                'price' => 950.40, // $99 * 12 * 0.8 (20% discount)
                'billing_cycle' => 'yearly',
                'features' => [
                    'Employee Management',
                    'Advanced Attendance Tracking',
                    'Leave Management',
                    'Payroll Processing',
                    'Asset Management',
                    'Advanced Reporting',
                    'API Access',
                    'Custom Integrations',
                    'Multi-location Support',
                    'Advanced Security',
                    'Dedicated Support',
                    'Custom Branding'
                ],
                'max_employees' => 500,
                'max_storage_gb' => 100,
                'is_active' => true,
                'is_popular' => false,
                'trial_days' => 30,
                'sort_order' => 6,
            ],

            // Free Plan
            [
                'name' => 'Free',
                'slug' => 'free',
                'description' => 'Basic features for very small teams',
                'price' => 0.00,
                'billing_cycle' => 'monthly',
                'features' => [
                    'Employee Management (up to 3 employees)',
                    'Basic Attendance Tracking',
                    'Basic Leave Management',
                    'Basic Reporting'
                ],
                'max_employees' => 3,
                'max_storage_gb' => 1,
                'is_active' => true,
                'is_popular' => false,
                'trial_days' => 0,
                'sort_order' => 0,
            ],
        ];

        foreach ($plans as $planData) {
            Plan::create($planData);
        }

        $this->command->info('Plans seeded successfully!');
    }
}

