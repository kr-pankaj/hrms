# HRMS API Documentation

## Overview

The HRMS (Human Resource Management System) provides a comprehensive RESTful API built with Laravel. This API supports multi-tenant SaaS architecture and provides endpoints for employee management, attendance tracking, leave management, payroll processing, asset management, and more.

## Base URL

```
http://localhost:8000/api/v1
```

## Authentication

The API uses Laravel Sanctum for authentication. All protected endpoints require a Bearer token in the Authorization header.

### Getting an Authentication Token

**Endpoint:** `POST /auth/login`

**Request Body:**
```json
{
    "email": "admin@hrms.com",
    "password": "password"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "token": "1|abc123def456...",
        "user": {
            "id": 1,
            "name": "Admin User",
            "email": "admin@hrms.com",
            "roles": ["admin"],
            "permissions": ["view_employees", "create_employees", ...]
        }
    }
}
```

### Using the Token

Include the token in the Authorization header for all subsequent requests:

```
Authorization: Bearer 1|abc123def456...
```

## Response Format

All API responses follow a consistent format:

**Success Response:**
```json
{
    "success": true,
    "message": "Operation successful",
    "data": { ... }
}
```

**Error Response:**
```json
{
    "success": false,
    "message": "Error description",
    "errors": { ... }
}
```

## Authentication Endpoints

### Login
- **POST** `/auth/login`
- **Description:** Authenticate user and get access token
- **Public:** Yes

**Request:**
```json
{
    "email": "user@example.com",
    "password": "password"
}
```

### Logout
- **POST** `/auth/logout`
- **Description:** Logout user and revoke token
- **Authentication:** Required

### Get User
- **GET** `/auth/user`
- **Description:** Get authenticated user information
- **Authentication:** Required

### Register
- **POST** `/auth/register`
- **Description:** Register new user (if enabled)
- **Public:** Yes

**Request:**
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password",
    "password_confirmation": "password"
}
```

## Employee Management

### List Employees
- **GET** `/employees`
- **Description:** Get paginated list of employees
- **Authentication:** Required
- **Permissions:** `view_employees`

**Query Parameters:**
- `page` (integer): Page number
- `per_page` (integer): Items per page (max 100)
- `search` (string): Search by name or email
- `department_id` (integer): Filter by department
- `designation_id` (integer): Filter by designation
- `status` (string): Filter by status (active, inactive)

**Response:**
```json
{
    "success": true,
    "data": {
        "data": [
            {
                "id": 1,
                "employee_id": "EMP001",
                "name": "John Doe",
                "email": "john@example.com",
                "phone": "+1234567890",
                "department": {
                    "id": 1,
                    "name": "Engineering"
                },
                "designation": {
                    "id": 1,
                    "name": "Software Engineer"
                },
                "hire_date": "2023-01-15",
                "status": "active"
            }
        ],
        "current_page": 1,
        "total": 50,
        "per_page": 15
    }
}
```

### Create Employee
- **POST** `/employees`
- **Description:** Create new employee
- **Authentication:** Required
- **Permissions:** `create_employees`

**Request:**
```json
{
    "name": "Jane Smith",
    "email": "jane@example.com",
    "phone": "+1234567890",
    "department_id": 1,
    "designation_id": 1,
    "hire_date": "2023-06-01",
    "salary": 75000,
    "address": "123 Main St, City, State",
    "emergency_contact": "John Smith - +1234567891"
}
```

### Get Employee
- **GET** `/employees/{id}`
- **Description:** Get employee details
- **Authentication:** Required
- **Permissions:** `view_employees`

### Update Employee
- **PUT** `/employees/{id}`
- **Description:** Update employee information
- **Authentication:** Required
- **Permissions:** `edit_employees`

### Delete Employee
- **DELETE** `/employees/{id}`
- **Description:** Delete employee
- **Authentication:** Required
- **Permissions:** `delete_employees`

### Import Employees
- **POST** `/employees/import`
- **Description:** Import employees from CSV/Excel file
- **Authentication:** Required
- **Permissions:** `import_employees`

**Request:** Multipart form data with file upload

### Export Employees
- **GET** `/employees/export`
- **Description:** Export employees to CSV/Excel
- **Authentication:** Required
- **Permissions:** `export_employees`

**Query Parameters:**
- `format` (string): Export format (csv, xlsx)
- `department_id` (integer): Filter by department

## Department Management

### List Departments
- **GET** `/departments`
- **Description:** Get all departments
- **Authentication:** Required

### Create Department
- **POST** `/departments`
- **Description:** Create new department
- **Authentication:** Required
- **Permissions:** `manage_departments`

**Request:**
```json
{
    "name": "Human Resources",
    "description": "HR Department",
    "manager_id": 5
}
```

### Update Department
- **PUT** `/departments/{id}`
- **Description:** Update department
- **Authentication:** Required
- **Permissions:** `manage_departments`

### Delete Department
- **DELETE** `/departments/{id}`
- **Description:** Delete department
- **Authentication:** Required
- **Permissions:** `manage_departments`

## Attendance Management

### List Attendance
- **GET** `/attendance`
- **Description:** Get attendance records
- **Authentication:** Required

**Query Parameters:**
- `user_id` (integer): Filter by user
- `date_from` (date): Start date (YYYY-MM-DD)
- `date_to` (date): End date (YYYY-MM-DD)
- `status` (string): Filter by status (present, absent, late)

### Check In
- **POST** `/attendance/checkin`
- **Description:** Record check-in time
- **Authentication:** Required

**Request:**
```json
{
    "latitude": 40.7128,
    "longitude": -74.0060,
    "notes": "Started work on project X"
}
```

### Check Out
- **POST** `/attendance/checkout`
- **Description:** Record check-out time
- **Authentication:** Required

**Request:**
```json
{
    "latitude": 40.7128,
    "longitude": -74.0060,
    "notes": "Completed daily tasks"
}
```

### Get Attendance Status
- **GET** `/attendance/status`
- **Description:** Get current attendance status for user
- **Authentication:** Required

**Response:**
```json
{
    "success": true,
    "data": {
        "is_checked_in": true,
        "check_in_time": "2023-06-01T09:00:00Z",
        "check_out_time": null,
        "total_hours": "0:00",
        "status": "present"
    }
}
```

### Attendance Summary
- **GET** `/attendance/summary`
- **Description:** Get attendance summary for period
- **Authentication:** Required

**Query Parameters:**
- `period` (string): Summary period (week, month, year)
- `user_id` (integer): User ID (admin only)

## Leave Management

### List Leave Requests
- **GET** `/leaves`
- **Description:** Get leave requests
- **Authentication:** Required

**Query Parameters:**
- `status` (string): Filter by status (pending, approved, rejected)
- `user_id` (integer): Filter by user (admin/HR only)
- `leave_type_id` (integer): Filter by leave type

### Create Leave Request
- **POST** `/leaves`
- **Description:** Create new leave request
- **Authentication:** Required

**Request:**
```json
{
    "leave_type_id": 1,
    "start_date": "2023-06-15",
    "end_date": "2023-06-17",
    "reason": "Family vacation",
    "is_half_day": false
}
```

### Approve Leave
- **PUT** `/leaves/{id}/approve`
- **Description:** Approve leave request
- **Authentication:** Required
- **Permissions:** `approve_leaves`

**Request:**
```json
{
    "comments": "Approved for vacation"
}
```

### Reject Leave
- **PUT** `/leaves/{id}/reject`
- **Description:** Reject leave request
- **Authentication:** Required
- **Permissions:** `approve_leaves`

**Request:**
```json
{
    "comments": "Insufficient leave balance"
}
```

### Get Leave Balance
- **GET** `/leaves/balance`
- **Description:** Get leave balance for user
- **Authentication:** Required

**Response:**
```json
{
    "success": true,
    "data": {
        "annual_leave": {
            "total": 25,
            "used": 10,
            "remaining": 15
        },
        "sick_leave": {
            "total": 10,
            "used": 2,
            "remaining": 8
        }
    }
}
```

## Payroll Management

### List Payroll Records
- **GET** `/payroll`
- **Description:** Get payroll records
- **Authentication:** Required
- **Permissions:** `view_payroll`

**Query Parameters:**
- `user_id` (integer): Filter by user
- `pay_period` (string): Filter by pay period (YYYY-MM)
- `status` (string): Filter by status (draft, processed, paid)

### Generate Payroll
- **POST** `/payroll/generate`
- **Description:** Generate payroll for period
- **Authentication:** Required
- **Permissions:** `manage_payroll`

**Request:**
```json
{
    "pay_period_start": "2023-06-01",
    "pay_period_end": "2023-06-30",
    "user_ids": [1, 2, 3]
}
```

### Process Payroll
- **POST** `/payroll/{id}/process`
- **Description:** Process payroll record
- **Authentication:** Required
- **Permissions:** `manage_payroll`

### Generate Payslip
- **GET** `/payroll/{id}/payslip`
- **Description:** Download payslip PDF
- **Authentication:** Required

## Asset Management

### List Assets
- **GET** `/assets`
- **Description:** Get company assets
- **Authentication:** Required
- **Permissions:** `view_assets`

**Query Parameters:**
- `category` (string): Filter by category
- `status` (string): Filter by status (available, assigned, maintenance)
- `assigned_to` (integer): Filter by assigned user

### Create Asset
- **POST** `/assets`
- **Description:** Create new asset
- **Authentication:** Required
- **Permissions:** `manage_assets`

**Request:**
```json
{
    "name": "MacBook Pro 16\"",
    "category": "laptop",
    "serial_number": "ABC123456",
    "purchase_date": "2023-01-15",
    "purchase_cost": 2500.00,
    "warranty_expiry": "2026-01-15",
    "description": "Development laptop"
}
```

### Assign Asset
- **POST** `/assets/{id}/assign`
- **Description:** Assign asset to employee
- **Authentication:** Required
- **Permissions:** `manage_assets`

**Request:**
```json
{
    "user_id": 5,
    "assigned_date": "2023-06-01",
    "notes": "Assigned for remote work"
}
```

### Return Asset
- **POST** `/assets/{id}/return`
- **Description:** Return asset from employee
- **Authentication:** Required
- **Permissions:** `manage_assets`

**Request:**
```json
{
    "return_date": "2023-06-01",
    "condition": "good",
    "notes": "Returned in good condition"
}
```

## Notification Management

### List Notifications
- **GET** `/notifications`
- **Description:** Get user notifications
- **Authentication:** Required

**Query Parameters:**
- `read` (boolean): Filter by read status
- `type` (string): Filter by notification type

### Mark as Read
- **POST** `/notifications/{id}/mark-read`
- **Description:** Mark notification as read
- **Authentication:** Required

### Get Unread Count
- **GET** `/notifications/unread-count`
- **Description:** Get count of unread notifications
- **Authentication:** Required

## Dashboard & Analytics

### Dashboard Stats
- **GET** `/dashboard/stats`
- **Description:** Get dashboard statistics
- **Authentication:** Required

**Response:**
```json
{
    "success": true,
    "data": {
        "total_employees": 150,
        "present_today": 142,
        "pending_leaves": 8,
        "monthly_payroll": 450000,
        "attendance_overview": {
            "present_today": 142,
            "absent_today": 8,
            "late_today": 5
        }
    }
}
```

### Recent Activities
- **GET** `/dashboard/activities`
- **Description:** Get recent activities
- **Authentication:** Required

## Announcement Management

### List Announcements
- **GET** `/announcements`
- **Description:** Get company announcements
- **Authentication:** Required

### Create Announcement
- **POST** `/announcements`
- **Description:** Create new announcement
- **Authentication:** Required
- **Permissions:** `manage_announcements`

**Request:**
```json
{
    "title": "Company Holiday",
    "content": "Office will be closed on July 4th",
    "priority": "high",
    "target_departments": [1, 2],
    "target_roles": ["employee"],
    "published_at": "2023-06-01T10:00:00Z"
}
```

## SaaS & Subscription Management

### List Plans
- **GET** `/plans`
- **Description:** Get subscription plans
- **Public:** Yes

### Subscribe to Plan
- **POST** `/subscription/subscribe`
- **Description:** Subscribe to a plan
- **Authentication:** Required

**Request:**
```json
{
    "plan_id": 2,
    "payment_method": "stripe_token_here"
}
```

### Cancel Subscription
- **POST** `/subscription/cancel`
- **Description:** Cancel current subscription
- **Authentication:** Required

### Get Subscription
- **GET** `/subscription`
- **Description:** Get current subscription details
- **Authentication:** Required

## SuperAdmin Endpoints

### Platform Overview
- **GET** `/superadmin/overview`
- **Description:** Get platform statistics
- **Authentication:** Required
- **Role:** SuperAdmin

### Manage Tenants
- **GET** `/superadmin/tenants`
- **POST** `/superadmin/tenants`
- **PUT** `/superadmin/tenants/{id}`
- **DELETE** `/superadmin/tenants/{id}`
- **Description:** CRUD operations for tenants
- **Authentication:** Required
- **Role:** SuperAdmin

### Manage Plans
- **GET** `/superadmin/plans`
- **POST** `/superadmin/plans`
- **PUT** `/superadmin/plans/{id}`
- **Description:** CRUD operations for subscription plans
- **Authentication:** Required
- **Role:** SuperAdmin

## Error Codes

| Code | Description |
|------|-------------|
| 200 | Success |
| 201 | Created |
| 400 | Bad Request |
| 401 | Unauthorized |
| 403 | Forbidden |
| 404 | Not Found |
| 422 | Validation Error |
| 429 | Too Many Requests |
| 500 | Internal Server Error |

## Rate Limiting

The API implements rate limiting to prevent abuse:

- **Authenticated requests:** 1000 requests per hour
- **Unauthenticated requests:** 100 requests per hour
- **Login attempts:** 5 attempts per minute

## Webhooks

The system supports webhooks for real-time notifications:

### Subscription Events
- `subscription.created`
- `subscription.updated`
- `subscription.canceled`

### Employee Events
- `employee.created`
- `employee.updated`
- `employee.deleted`

### Attendance Events
- `attendance.checkin`
- `attendance.checkout`

## SDKs and Libraries

### JavaScript/Node.js
```javascript
const axios = require('axios');

const hrmsApi = axios.create({
    baseURL: 'http://localhost:8000/api/v1',
    headers: {
        'Authorization': 'Bearer ' + token,
        'Accept': 'application/json',
        'Content-Type': 'application/json'
    }
});

// Example usage
const employees = await hrmsApi.get('/employees');
```

### PHP
```php
use GuzzleHttp\Client;

$client = new Client([
    'base_uri' => 'http://localhost:8000/api/v1/',
    'headers' => [
        'Authorization' => 'Bearer ' . $token,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json'
    ]
]);

// Example usage
$response = $client->get('employees');
$employees = json_decode($response->getBody(), true);
```

## Testing

### Postman Collection

A Postman collection is available for testing all API endpoints. Import the collection and set up the following environment variables:

- `base_url`: http://localhost:8000/api/v1
- `token`: Your authentication token

### cURL Examples

**Login:**
```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@hrms.com","password":"password"}'
```

**Get Employees:**
```bash
curl -X GET http://localhost:8000/api/v1/employees \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

**Create Employee:**
```bash
curl -X POST http://localhost:8000/api/v1/employees \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "department_id": 1,
    "designation_id": 1
  }'
```

## Support

For API support and questions:

- **Documentation:** This document
- **Issues:** GitHub Issues
- **Email:** support@hrms.com

---

**API Version:** 1.0  
**Last Updated:** August 2025  
**Built by:** Manus AI

