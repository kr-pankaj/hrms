<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $leaveRequest;
    protected $action;

    /**
     * Create a new notification instance.
     */
    public function __construct(LeaveRequest $leaveRequest, string $action = 'submitted')
    {
        $this->leaveRequest = $leaveRequest;
        $this->action = $action; // submitted, approved, rejected, cancelled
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
        $leaveRequest = $this->leaveRequest;
        $employee = $leaveRequest->user;
        
        $subject = match($this->action) {
            'submitted' => "New Leave Request from {$employee->name}",
            'approved' => "Your Leave Request has been Approved",
            'rejected' => "Your Leave Request has been Rejected",
            'cancelled' => "Leave Request has been Cancelled",
            default => "Leave Request Update"
        };

        $greeting = match($this->action) {
            'submitted' => "Hello {$notifiable->name},",
            'approved' => "Hello {$employee->name},",
            'rejected' => "Hello {$employee->name},",
            'cancelled' => "Hello {$notifiable->name},",
            default => "Hello {$notifiable->name},"
        };

        $message = match($this->action) {
            'submitted' => "{$employee->name} has submitted a new leave request that requires your approval.",
            'approved' => "Your leave request has been approved by {$notifiable->name}.",
            'rejected' => "Your leave request has been rejected by {$notifiable->name}.",
            'cancelled' => "{$employee->name} has cancelled their leave request.",
            default => "There has been an update to a leave request."
        };

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting($greeting)
            ->line($message)
            ->line("**Leave Details:**")
            ->line("Employee: {$employee->name}")
            ->line("Leave Type: {$leaveRequest->leaveType->name}")
            ->line("Dates: {$leaveRequest->date_range}")
            ->line("Days: {$leaveRequest->days_requested}")
            ->line("Reason: {$leaveRequest->reason}");

        if ($this->action === 'submitted') {
            $mail->action('Review Leave Request', url("/leave-requests/{$leaveRequest->id}"));
        } elseif ($this->action === 'rejected' && $leaveRequest->rejected_reason) {
            $mail->line("Rejection Reason: {$leaveRequest->rejected_reason}");
        }

        return $mail->line('Thank you for using our HRMS system!');
    }

    /**
     * Get the database representation of the notification.
     */
    public function toDatabase(object $notifiable): array
    {
        $leaveRequest = $this->leaveRequest;
        $employee = $leaveRequest->user;

        $title = match($this->action) {
            'submitted' => "New Leave Request",
            'approved' => "Leave Request Approved",
            'rejected' => "Leave Request Rejected",
            'cancelled' => "Leave Request Cancelled",
            default => "Leave Request Update"
        };

        $message = match($this->action) {
            'submitted' => "{$employee->name} submitted a leave request for {$leaveRequest->date_range}",
            'approved' => "Your leave request for {$leaveRequest->date_range} has been approved",
            'rejected' => "Your leave request for {$leaveRequest->date_range} has been rejected",
            'cancelled' => "{$employee->name} cancelled their leave request for {$leaveRequest->date_range}",
            default => "Leave request update for {$leaveRequest->date_range}"
        };

        return [
            'title' => $title,
            'message' => $message,
            'action' => $this->action,
            'leave_request_id' => $leaveRequest->id,
            'employee_name' => $employee->name,
            'employee_id' => $employee->employee_id,
            'leave_type' => $leaveRequest->leaveType->name,
            'date_range' => $leaveRequest->date_range,
            'days_requested' => $leaveRequest->days_requested,
            'url' => "/leave-requests/{$leaveRequest->id}",
            'icon' => 'calendar',
            'color' => match($this->action) {
                'submitted' => 'info',
                'approved' => 'success',
                'rejected' => 'danger',
                'cancelled' => 'warning',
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

