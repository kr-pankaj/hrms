<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // User Management
            'view users',
            'create users',
            'edit users',
            'delete users',
            'manage user roles',
            
            // Department Management
            'view departments',
            'create departments',
            'edit departments',
            'delete departments',
            
            // Designation Management
            'view designations',
            'create designations',
            'edit designations',
            'delete designations',
            
            // Attendance Management
            'view attendance',
            'create attendance',
            'edit attendance',
            'delete attendance',
            'view all attendance',
            'approve attendance',
            
            // Leave Management
            'view leaves',
            'create leaves',
            'edit leaves',
            'delete leaves',
            'view all leaves',
            'approve leaves',
            'reject leaves',
            
            // Payroll Management
            'view payroll',
            'create payroll',
            'edit payroll',
            'delete payroll',
            'view all payroll',
            'process payroll',
            
            // Asset Management
            'view assets',
            'create assets',
            'edit assets',
            'delete assets',
            'assign assets',
            'return assets',
            
            // Reports
            'view reports',
            'export reports',
            
            // Settings
            'view settings',
            'edit settings',
            'manage modules',
            
            // Notifications
            'view notifications',
            'send notifications',
            
            // Dashboard
            'view dashboard',
            'view admin dashboard',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles and assign permissions
        
        // Super Admin Role
        $superAdmin = Role::create(['name' => 'super-admin']);
        $superAdmin->givePermissionTo(Permission::all());

        // Admin Role
        $admin = Role::create(['name' => 'admin']);
        $admin->givePermissionTo([
            'view users', 'create users', 'edit users', 'delete users', 'manage user roles',
            'view departments', 'create departments', 'edit departments', 'delete departments',
            'view designations', 'create designations', 'edit designations', 'delete designations',
            'view all attendance', 'approve attendance',
            'view all leaves', 'approve leaves', 'reject leaves',
            'view all payroll', 'process payroll',
            'view assets', 'create assets', 'edit assets', 'delete assets', 'assign assets', 'return assets',
            'view reports', 'export reports',
            'view settings', 'edit settings', 'manage modules',
            'view notifications', 'send notifications',
            'view dashboard', 'view admin dashboard',
        ]);

        // HR Role
        $hr = Role::create(['name' => 'hr']);
        $hr->givePermissionTo([
            'view users', 'create users', 'edit users',
            'view departments', 'view designations',
            'view all attendance', 'approve attendance',
            'view all leaves', 'approve leaves', 'reject leaves',
            'view all payroll', 'process payroll',
            'view assets', 'assign assets', 'return assets',
            'view reports', 'export reports',
            'view notifications', 'send notifications',
            'view dashboard',
        ]);

        // Manager Role
        $manager = Role::create(['name' => 'manager']);
        $manager->givePermissionTo([
            'view users',
            'view departments', 'view designations',
            'view attendance', 'approve attendance',
            'view leaves', 'approve leaves', 'reject leaves',
            'view payroll',
            'view assets',
            'view reports',
            'view notifications',
            'view dashboard',
        ]);

        // Employee Role
        $employee = Role::create(['name' => 'employee']);
        $employee->givePermissionTo([
            'view attendance', 'create attendance',
            'view leaves', 'create leaves',
            'view payroll',
            'view assets',
            'view notifications',
            'view dashboard',
        ]);
    }
}

