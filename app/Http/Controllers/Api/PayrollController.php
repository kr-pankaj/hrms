<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\User;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class PayrollController extends Controller
{
    /**
     * Display a listing of payrolls
     */
    public function index(Request $request)
    {
        $query = Payroll::with(['user.department', 'user.designation', 'processor']);

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->get('user_id'));
        }

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->get('status'));
        }

        // Filter by pay period
        if ($request->has('pay_period_start') && $request->has('pay_period_end')) {
            $query->forPeriod($request->get('pay_period_start'), $request->get('pay_period_end'));
        } elseif ($request->has('month') && $request->has('year')) {
            $startDate = Carbon::create($request->get('year'), $request->get('month'), 1)->startOfMonth();
            $endDate = $startDate->copy()->endOfMonth();
            $query->forPeriod($startDate, $endDate);
        } else {
            // Default to current month
            $query->currentMonth();
        }

        // Filter by department
        if ($request->has('department_id')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('department_id', $request->get('department_id'));
            });
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        // Sort options
        $sortBy = $request->get('sort_by', 'pay_period_start');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $payrolls = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $payrolls
        ]);
    }

    /**
     * Generate payroll for employees
     */
    public function generate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pay_period_start' => 'required|date',
            'pay_period_end' => 'required|date|after_or_equal:pay_period_start',
            'pay_date' => 'required|date|after_or_equal:pay_period_end',
            'user_ids' => 'array',
            'user_ids.*' => 'exists:users,id',
            'department_id' => 'nullable|exists:departments,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $payPeriodStart = Carbon::parse($request->pay_period_start);
            $payPeriodEnd = Carbon::parse($request->pay_period_end);
            $payDate = Carbon::parse($request->pay_date);

            // Get users to generate payroll for
            $usersQuery = User::active()->with(['department', 'designation']);

            if ($request->has('user_ids')) {
                $usersQuery->whereIn('id', $request->user_ids);
            } elseif ($request->has('department_id')) {
                $usersQuery->where('department_id', $request->department_id);
            }

            $users = $usersQuery->get();
            $generatedPayrolls = [];

            foreach ($users as $user) {
                // Check if payroll already exists for this period
                $existingPayroll = Payroll::where('user_id', $user->id)
                    ->where('pay_period_start', $payPeriodStart)
                    ->where('pay_period_end', $payPeriodEnd)
                    ->first();

                if ($existingPayroll) {
                    continue; // Skip if already exists
                }

                // Calculate attendance-based earnings
                $attendanceData = $this->calculateAttendanceEarnings($user, $payPeriodStart, $payPeriodEnd);

                // Create payroll record
                $payroll = Payroll::create([
                    'user_id' => $user->id,
                    'pay_period_start' => $payPeriodStart,
                    'pay_period_end' => $payPeriodEnd,
                    'pay_date' => $payDate,
                    'basic_salary' => $user->salary ?? 0,
                    'overtime_amount' => $attendanceData['overtime_amount'],
                    'status' => Payroll::STATUS_DRAFT,
                ]);

                // Add standard deductions
                $this->addStandardDeductions($payroll);

                // Add standard allowances
                $this->addStandardAllowances($payroll);

                $generatedPayrolls[] = $payroll->load(['user', 'items']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payroll generated successfully',
                'data' => [
                    'generated_count' => count($generatedPayrolls),
                    'payrolls' => $generatedPayrolls
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate payroll',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified payroll
     */
    public function show(Payroll $payroll)
    {
        return response()->json([
            'success' => true,
            'data' => $payroll->load(['user.department', 'user.designation', 'processor', 'items'])
        ]);
    }

    /**
     * Update the specified payroll
     */
    public function update(Request $request, Payroll $payroll)
    {
        if (!$payroll->canBeEdited()) {
            return response()->json([
                'success' => false,
                'message' => 'Only draft payrolls can be edited'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'basic_salary' => 'sometimes|numeric|min:0',
            'overtime_amount' => 'sometimes|numeric|min:0',
            'bonus_amount' => 'sometimes|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'array',
            'items.*.name' => 'required|string',
            'items.*.type' => 'required|in:earning,deduction',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.is_taxable' => 'boolean',
            'items.*.description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Update payroll basic fields
            $payroll->update($request->only([
                'basic_salary',
                'overtime_amount',
                'bonus_amount',
                'notes'
            ]));

            // Update payroll items if provided
            if ($request->has('items')) {
                // Delete existing items
                $payroll->items()->delete();

                // Create new items
                foreach ($request->items as $itemData) {
                    $payroll->items()->create($itemData);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payroll updated successfully',
                'data' => $payroll->load(['user', 'processor', 'items'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update payroll',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process payroll
     */
    public function process(Request $request, Payroll $payroll)
    {
        if ($payroll->isProcessed()) {
            return response()->json([
                'success' => false,
                'message' => 'Payroll is already processed'
            ], 400);
        }

        try {
            $payroll->update([
                'status' => Payroll::STATUS_PROCESSED,
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payroll processed successfully',
                'data' => $payroll->load(['user', 'processor', 'items'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process payroll',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark payroll as paid
     */
    public function markAsPaid(Request $request, Payroll $payroll)
    {
        if (!$payroll->isProcessed()) {
            return response()->json([
                'success' => false,
                'message' => 'Payroll must be processed before marking as paid'
            ], 400);
        }

        try {
            $payroll->update(['status' => Payroll::STATUS_PAID]);

            return response()->json([
                'success' => true,
                'message' => 'Payroll marked as paid successfully',
                'data' => $payroll
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark payroll as paid',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate payslip PDF
     */
    public function generatePayslip(Payroll $payroll)
    {
        try {
            $data = [
                'payroll' => $payroll->load(['user.department', 'user.designation', 'items']),
                'company' => [
                    'name' => config('app.name'),
                    'address' => 'Company Address',
                    'phone' => 'Company Phone',
                    'email' => 'company@example.com'
                ]
            ];

            $pdf = Pdf::loadView('payslip', $data);
            
            $filename = "payslip_{$payroll->user->employee_id}_{$payroll->pay_period_start->format('Y_m')}.pdf";

            return $pdf->download($filename);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate payslip',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get payroll statistics
     */
    public function stats(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfYear());
        $endDate = $request->get('end_date', now()->endOfYear());

        $query = Payroll::forPeriod($startDate, $endDate);

        $stats = [
            'total_payrolls' => $query->count(),
            'draft_payrolls' => $query->draft()->count(),
            'processed_payrolls' => $query->processed()->count(),
            'paid_payrolls' => $query->paid()->count(),
            'total_gross_salary' => $query->sum('gross_salary'),
            'total_net_salary' => $query->sum('net_salary'),
            'total_deductions' => $query->sum('total_deductions'),
            'average_salary' => $query->avg('net_salary'),
            'by_department' => $this->getPayrollByDepartment($startDate, $endDate),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Calculate attendance-based earnings
     */
    private function calculateAttendanceEarnings($user, $startDate, $endDate)
    {
        $attendances = Attendance::where('user_id', $user->id)
            ->forDateRange($startDate, $endDate)
            ->get();

        $totalOvertimeHours = $attendances->sum('overtime_hours');
        $hourlyRate = ($user->salary ?? 0) / (30 * 8); // Assuming 30 days, 8 hours per day
        $overtimeRate = $hourlyRate * 1.5; // 1.5x for overtime

        return [
            'total_work_hours' => $attendances->sum('total_work_time') / 60,
            'total_overtime_hours' => $totalOvertimeHours,
            'overtime_amount' => $totalOvertimeHours * $overtimeRate,
        ];
    }

    /**
     * Add standard deductions
     */
    private function addStandardDeductions($payroll)
    {
        $basicSalary = $payroll->basic_salary;

        // Tax deduction (example: 10% of basic salary)
        PayrollItem::create([
            'payroll_id' => $payroll->id,
            'name' => 'Income Tax',
            'type' => PayrollItem::TYPE_DEDUCTION,
            'amount' => $basicSalary * 0.10,
            'is_taxable' => false,
            'description' => 'Income tax deduction'
        ]);

        // Social Security (example: 5% of basic salary)
        PayrollItem::create([
            'payroll_id' => $payroll->id,
            'name' => 'Social Security',
            'type' => PayrollItem::TYPE_DEDUCTION,
            'amount' => $basicSalary * 0.05,
            'is_taxable' => false,
            'description' => 'Social security contribution'
        ]);
    }

    /**
     * Add standard allowances
     */
    private function addStandardAllowances($payroll)
    {
        $basicSalary = $payroll->basic_salary;

        // House Rent Allowance (example: 20% of basic salary)
        PayrollItem::create([
            'payroll_id' => $payroll->id,
            'name' => 'House Rent Allowance',
            'type' => PayrollItem::TYPE_EARNING,
            'amount' => $basicSalary * 0.20,
            'is_taxable' => true,
            'description' => 'House rent allowance'
        ]);

        // Transport Allowance (fixed amount)
        PayrollItem::create([
            'payroll_id' => $payroll->id,
            'name' => 'Transport Allowance',
            'type' => PayrollItem::TYPE_EARNING,
            'amount' => 500,
            'is_taxable' => true,
            'description' => 'Transport allowance'
        ]);
    }

    /**
     * Get payroll statistics by department
     */
    private function getPayrollByDepartment($startDate, $endDate)
    {
        return Payroll::forPeriod($startDate, $endDate)
            ->join('users', 'payrolls.user_id', '=', 'users.id')
            ->join('departments', 'users.department_id', '=', 'departments.id')
            ->select('departments.name as department_name')
            ->selectRaw('COUNT(*) as payroll_count')
            ->selectRaw('SUM(gross_salary) as total_gross')
            ->selectRaw('SUM(net_salary) as total_net')
            ->selectRaw('AVG(net_salary) as average_salary')
            ->groupBy('departments.id', 'departments.name')
            ->get();
    }
}

