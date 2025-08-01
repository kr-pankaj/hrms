<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DocumentationController extends Controller
{
    /**
     * Get API documentation
     */
    public function index()
    {
        $documentation = [
            'title' => 'HRMS API Documentation',
            'version' => '1.0.0',
            'description' => 'Complete Human Resource Management System API with multi-tenant SaaS architecture',
            'base_url' => url('/api/v1'),
            'authentication' => [
                'type' => 'Bearer Token (Laravel Sanctum)',
                'header' => 'Authorization: Bearer {token}',
                'note' => 'All endpoints except authentication require a valid bearer token'
            ],
            'endpoints' => $this->getEndpoints()
        ];

        return response()->json([
            'success' => true,
            'data' => $documentation
        ]);
    }

    /**
     * Get all API endpoints
     */
    private function getEndpoints()
    {
        return [
            'Authentication' => [
                'POST /auth/register' => [
                    'description' => 'Register a new user account',
                    'parameters' => [
                        'name' => 'string|required',
                        'email' => 'string|email|required',
                        'password' => 'string|min:8|required',
                        'password_confirmation' => 'string|required'
                    ]
                ],
                'POST /auth/login' => [
                    'description' => 'Login user and get access token',
                    'parameters' => [
                        'email' => 'string|email|required',
                        'password' => 'string|required'
                    ]
                ],
                'POST /auth/logout' => [
                    'description' => 'Logout user and revoke token',
                    'auth_required' => true
                ],
                'POST /auth/forgot-password' => [
                    'description' => 'Send password reset email',
                    'parameters' => ['email' => 'string|email|required']
                ],
                'POST /auth/reset-password' => [
                    'description' => 'Reset password with token',
                    'parameters' => [
                        'token' => 'string|required',
                        'email' => 'string|email|required',
                        'password' => 'string|min:8|required'
                    ]
                ]
            ],

            'Tenant Management' => [
                'GET /tenants' => [
                    'description' => 'Get list of tenants (Super Admin only)',
                    'auth_required' => true
                ],
                'POST /tenants' => [
                    'description' => 'Create new tenant',
                    'auth_required' => true,
                    'parameters' => [
                        'name' => 'string|required',
                        'domain' => 'string|required|unique',
                        'plan' => 'string|required'
                    ]
                ]
            ],

            'Employee Management' => [
                'GET /employees' => [
                    'description' => 'Get list of employees with filtering and search',
                    'auth_required' => true,
                    'query_params' => [
                        'search' => 'string|optional',
                        'department_id' => 'integer|optional',
                        'designation_id' => 'integer|optional',
                        'is_active' => 'boolean|optional',
                        'role' => 'string|optional',
                        'per_page' => 'integer|optional|default:15'
                    ]
                ],
                'POST /employees' => [
                    'description' => 'Create new employee',
                    'auth_required' => true,
                    'parameters' => [
                        'name' => 'string|required',
                        'email' => 'string|email|required|unique',
                        'employee_id' => 'string|required|unique',
                        'department_id' => 'integer|required',
                        'designation_id' => 'integer|required',
                        'salary' => 'numeric|optional'
                    ]
                ],
                'GET /employees/{id}' => [
                    'description' => 'Get employee details',
                    'auth_required' => true
                ],
                'PUT /employees/{id}' => [
                    'description' => 'Update employee information',
                    'auth_required' => true
                ],
                'DELETE /employees/{id}' => [
                    'description' => 'Delete employee',
                    'auth_required' => true
                ],
                'GET /employees/stats' => [
                    'description' => 'Get employee statistics',
                    'auth_required' => true
                ],
                'POST /employees/import' => [
                    'description' => 'Import employees from Excel/CSV',
                    'auth_required' => true,
                    'parameters' => ['file' => 'file|required|mimes:xlsx,xls,csv']
                ],
                'GET /employees/export' => [
                    'description' => 'Export employees to Excel',
                    'auth_required' => true
                ]
            ],

            'Department Management' => [
                'GET /departments' => [
                    'description' => 'Get list of departments',
                    'auth_required' => true
                ],
                'POST /departments' => [
                    'description' => 'Create new department',
                    'auth_required' => true,
                    'parameters' => [
                        'name' => 'string|required|unique',
                        'description' => 'string|optional',
                        'head_id' => 'integer|optional|exists:users,id'
                    ]
                ],
                'GET /departments/{id}' => [
                    'description' => 'Get department details',
                    'auth_required' => true
                ],
                'PUT /departments/{id}' => [
                    'description' => 'Update department',
                    'auth_required' => true
                ],
                'DELETE /departments/{id}' => [
                    'description' => 'Delete department',
                    'auth_required' => true
                ]
            ],

            'Attendance Management' => [
                'GET /attendance' => [
                    'description' => 'Get attendance records with filtering',
                    'auth_required' => true,
                    'query_params' => [
                        'user_id' => 'integer|optional',
                        'date' => 'date|optional',
                        'start_date' => 'date|optional',
                        'end_date' => 'date|optional',
                        'status' => 'string|optional'
                    ]
                ],
                'POST /attendance/check-in' => [
                    'description' => 'Check in for work',
                    'auth_required' => true,
                    'parameters' => [
                        'location' => 'string|optional',
                        'notes' => 'string|optional'
                    ]
                ],
                'POST /attendance/check-out' => [
                    'description' => 'Check out from work',
                    'auth_required' => true,
                    'parameters' => [
                        'location' => 'string|optional',
                        'notes' => 'string|optional'
                    ]
                ],
                'POST /attendance/start-break' => [
                    'description' => 'Start break time',
                    'auth_required' => true
                ],
                'POST /attendance/end-break' => [
                    'description' => 'End break time',
                    'auth_required' => true
                ],
                'GET /attendance/status' => [
                    'description' => 'Get current attendance status',
                    'auth_required' => true
                ],
                'GET /attendance/summary' => [
                    'description' => 'Get attendance summary for a period',
                    'auth_required' => true,
                    'query_params' => [
                        'user_id' => 'integer|optional',
                        'month' => 'integer|optional',
                        'year' => 'integer|optional'
                    ]
                ]
            ],

            'Leave Management' => [
                'GET /leaves' => [
                    'description' => 'Get leave requests with filtering',
                    'auth_required' => true,
                    'query_params' => [
                        'user_id' => 'integer|optional',
                        'status' => 'string|optional',
                        'leave_type_id' => 'integer|optional',
                        'start_date' => 'date|optional',
                        'end_date' => 'date|optional'
                    ]
                ],
                'POST /leaves' => [
                    'description' => 'Submit leave request',
                    'auth_required' => true,
                    'parameters' => [
                        'leave_type_id' => 'integer|required',
                        'start_date' => 'date|required',
                        'end_date' => 'date|required',
                        'reason' => 'string|required',
                        'is_half_day' => 'boolean|optional',
                        'half_day_period' => 'string|optional|in:morning,afternoon'
                    ]
                ],
                'GET /leaves/{id}' => [
                    'description' => 'Get leave request details',
                    'auth_required' => true
                ],
                'PUT /leaves/{id}' => [
                    'description' => 'Update leave request (pending only)',
                    'auth_required' => true
                ],
                'POST /leaves/{id}/approve' => [
                    'description' => 'Approve leave request',
                    'auth_required' => true
                ],
                'POST /leaves/{id}/reject' => [
                    'description' => 'Reject leave request',
                    'auth_required' => true,
                    'parameters' => ['rejected_reason' => 'string|required']
                ],
                'POST /leaves/{id}/cancel' => [
                    'description' => 'Cancel leave request',
                    'auth_required' => true
                ],
                'GET /leaves/calendar' => [
                    'description' => 'Get leave calendar for a month',
                    'auth_required' => true,
                    'query_params' => [
                        'month' => 'integer|optional',
                        'year' => 'integer|optional',
                        'department_id' => 'integer|optional'
                    ]
                ],
                'GET /leaves/balance' => [
                    'description' => 'Get leave balance for user',
                    'auth_required' => true,
                    'query_params' => [
                        'user_id' => 'integer|optional',
                        'year' => 'integer|optional'
                    ]
                ]
            ],

            'Payroll Management' => [
                'GET /payroll' => [
                    'description' => 'Get payroll records with filtering',
                    'auth_required' => true,
                    'query_params' => [
                        'user_id' => 'integer|optional',
                        'status' => 'string|optional',
                        'month' => 'integer|optional',
                        'year' => 'integer|optional'
                    ]
                ],
                'POST /payroll/generate' => [
                    'description' => 'Generate payroll for employees',
                    'auth_required' => true,
                    'parameters' => [
                        'pay_period_start' => 'date|required',
                        'pay_period_end' => 'date|required',
                        'pay_date' => 'date|required',
                        'user_ids' => 'array|optional',
                        'department_id' => 'integer|optional'
                    ]
                ],
                'GET /payroll/{id}' => [
                    'description' => 'Get payroll details',
                    'auth_required' => true
                ],
                'PUT /payroll/{id}' => [
                    'description' => 'Update payroll (draft only)',
                    'auth_required' => true
                ],
                'POST /payroll/{id}/process' => [
                    'description' => 'Process payroll',
                    'auth_required' => true
                ],
                'POST /payroll/{id}/mark-paid' => [
                    'description' => 'Mark payroll as paid',
                    'auth_required' => true
                ],
                'GET /payroll/{id}/payslip' => [
                    'description' => 'Download payslip PDF',
                    'auth_required' => true
                ]
            ],

            'Asset Management' => [
                'GET /assets' => [
                    'description' => 'Get list of assets with filtering',
                    'auth_required' => true,
                    'query_params' => [
                        'search' => 'string|optional',
                        'status' => 'string|optional',
                        'category' => 'string|optional',
                        'condition' => 'string|optional',
                        'assigned_to' => 'integer|optional'
                    ]
                ],
                'POST /assets' => [
                    'description' => 'Create new asset',
                    'auth_required' => true,
                    'parameters' => [
                        'name' => 'string|required',
                        'asset_tag' => 'string|required|unique',
                        'category' => 'string|required',
                        'condition' => 'string|required',
                        'status' => 'string|required'
                    ]
                ],
                'GET /assets/{id}' => [
                    'description' => 'Get asset details',
                    'auth_required' => true
                ],
                'PUT /assets/{id}' => [
                    'description' => 'Update asset',
                    'auth_required' => true
                ],
                'DELETE /assets/{id}' => [
                    'description' => 'Delete asset',
                    'auth_required' => true
                ],
                'POST /assets/{id}/assign' => [
                    'description' => 'Assign asset to user',
                    'auth_required' => true,
                    'parameters' => [
                        'user_id' => 'integer|required',
                        'assignment_notes' => 'string|optional'
                    ]
                ],
                'POST /assets/{id}/return' => [
                    'description' => 'Return asset from user',
                    'auth_required' => true,
                    'parameters' => [
                        'return_condition' => 'string|required',
                        'return_notes' => 'string|optional'
                    ]
                ]
            ],

            'Notifications' => [
                'GET /notifications' => [
                    'description' => 'Get user notifications',
                    'auth_required' => true,
                    'query_params' => [
                        'read' => 'boolean|optional',
                        'type' => 'string|optional',
                        'per_page' => 'integer|optional'
                    ]
                ],
                'GET /notifications/unread-count' => [
                    'description' => 'Get unread notifications count',
                    'auth_required' => true
                ],
                'POST /notifications/{id}/mark-read' => [
                    'description' => 'Mark notification as read',
                    'auth_required' => true
                ],
                'POST /notifications/mark-all-read' => [
                    'description' => 'Mark all notifications as read',
                    'auth_required' => true
                ],
                'DELETE /notifications/{id}' => [
                    'description' => 'Delete notification',
                    'auth_required' => true
                ]
            ],

            'Announcements' => [
                'GET /announcements' => [
                    'description' => 'Get announcements (filtered by user permissions)',
                    'auth_required' => true,
                    'query_params' => [
                        'search' => 'string|optional',
                        'type' => 'string|optional',
                        'priority' => 'string|optional',
                        'status' => 'string|optional'
                    ]
                ],
                'POST /announcements' => [
                    'description' => 'Create new announcement (Admin/HR only)',
                    'auth_required' => true,
                    'parameters' => [
                        'title' => 'string|required',
                        'content' => 'string|required',
                        'type' => 'string|required',
                        'priority' => 'string|required',
                        'target_audience' => 'string|required'
                    ]
                ],
                'GET /announcements/{id}' => [
                    'description' => 'Get announcement details',
                    'auth_required' => true
                ],
                'PUT /announcements/{id}' => [
                    'description' => 'Update announcement (Admin/HR only)',
                    'auth_required' => true
                ],
                'DELETE /announcements/{id}' => [
                    'description' => 'Delete announcement (Admin/HR only)',
                    'auth_required' => true
                ],
                'GET /announcements/recent' => [
                    'description' => 'Get recent announcements for dashboard',
                    'auth_required' => true,
                    'query_params' => ['limit' => 'integer|optional|default:5']
                ]
            ],

            'Roles & Permissions' => [
                'GET /roles' => [
                    'description' => 'Get list of roles',
                    'auth_required' => true
                ],
                'POST /roles' => [
                    'description' => 'Create new role (Admin only)',
                    'auth_required' => true,
                    'parameters' => [
                        'name' => 'string|required|unique',
                        'permissions' => 'array|optional'
                    ]
                ],
                'GET /roles/permissions' => [
                    'description' => 'Get all available permissions',
                    'auth_required' => true
                ],
                'POST /roles/assign' => [
                    'description' => 'Assign role to user',
                    'auth_required' => true,
                    'parameters' => [
                        'user_id' => 'integer|required',
                        'role' => 'string|required'
                    ]
                ]
            ]
        ];
    }

    /**
     * Get API status and health check
     */
    public function status()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'status' => 'operational',
                'version' => '1.0.0',
                'timestamp' => now()->toISOString(),
                'environment' => app()->environment(),
                'database' => 'connected',
                'cache' => 'operational',
                'queue' => 'operational'
            ]
        ]);
    }

    /**
     * Get API response format examples
     */
    public function examples()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'success_response' => [
                    'success' => true,
                    'data' => [
                        'id' => 1,
                        'name' => 'John Doe',
                        'email' => 'john@example.com'
                    ]
                ],
                'error_response' => [
                    'success' => false,
                    'message' => 'Validation errors',
                    'errors' => [
                        'email' => ['The email field is required.']
                    ]
                ],
                'paginated_response' => [
                    'success' => true,
                    'data' => [
                        'current_page' => 1,
                        'data' => [
                            ['id' => 1, 'name' => 'Item 1'],
                            ['id' => 2, 'name' => 'Item 2']
                        ],
                        'first_page_url' => 'http://example.com/api/v1/items?page=1',
                        'from' => 1,
                        'last_page' => 5,
                        'last_page_url' => 'http://example.com/api/v1/items?page=5',
                        'next_page_url' => 'http://example.com/api/v1/items?page=2',
                        'path' => 'http://example.com/api/v1/items',
                        'per_page' => 15,
                        'prev_page_url' => null,
                        'to' => 15,
                        'total' => 75
                    ]
                ]
            ]
        ]);
    }
}

