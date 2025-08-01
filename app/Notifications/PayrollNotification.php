<?php

namespace App\Notifications;

use App\Models\Payroll;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PayrollNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $payroll;
    protected $action;

    /**
     * Create a new notification instance.
     */
    public function __construct(Payroll $payroll, string $action = 'processed')
    {
        $this->payroll = $payroll;
        $this->action = $action; // processed, paid, generated
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $payroll = $this->payroll;
        
        $subject = match($this->action) {
            'generated' => "Payroll Generated for {$payroll->pay_period}",
            'processed' => "Payroll Processed for {$payroll->pay_period}",
            'paid' => "Salary Paid for {$payroll->pay_period}",
            default => "Payroll Update"
        };

        $message = match($this->action) {
            'generated' => "Your payroll has been generated for the period {$payroll->pay_period}.",
            'processed' => "Your payroll has been processed for the period {$payroll->pay_period}.",
            'paid' => "Your salary has been paid for the period {$payroll->pay_period}.",
            default => "There has been an update to your payroll."
        };

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Hello {$notifiable->name},")
            ->line($message)
            ->line("**Payroll Summary:**")
            ->line("Pay Period: {$payroll->pay_period}")
            ->line("Basic Salary: $" . number_format($payroll->basic_salary, 2))
            ->line("Gross Salary: $" . number_format($payroll->gross_salary, 2))
            ->line("Total Deductions: $" . number_format($payroll->total_deductions, 2))
            ->line("Net Salary: $" . number_format($payroll->net_salary, 2));

        if ($this->action === 'processed' || $this->action === 'paid') {
            $mail->action('Download Payslip', url("/payroll/{$payroll->id}/payslip"));
        }

        return $mail->line('Thank you for your hard work!');
    }

    /**
     * Get the database representation of the notification.
     */
    public function toDatabase(object $notifiable): array
    {
        $payroll = $this->payroll;

        $title = match($this->action) {
            'generated' => "Payroll Generated",
            'processed' => "Payroll Processed",
            'paid' => "Salary Paid",
            default => "Payroll Update"
        };

        $message = match($this->action) {
            'generated' => "Your payroll for {$payroll->pay_period} has been generated",
            'processed' => "Your payroll for {$payroll->pay_period} has been processed",
            'paid' => "Your salary for {$payroll->pay_period} has been paid",
            default => "Payroll update for {$payroll->pay_period}"
        };

        return [
            'title' => $title,
            'message' => $message,
            'action' => $this->action,
            'payroll_id' => $payroll->id,
            'pay_period' => $payroll->pay_period,
            'net_salary' => $payroll->net_salary,
            'pay_date' => $payroll->pay_date->format('M d, Y'),
            'url' => "/payroll/{$payroll->id}",
            'icon' => 'dollar-sign',
            'color' => match($this->action) {
                'generated' => 'info',
                'processed' => 'warning',
                'paid' => 'success',
                default => 'primary'
            }
        ];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}

