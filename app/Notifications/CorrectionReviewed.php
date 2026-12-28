<?php

namespace App\Notifications;

use App\Enums\CorrectionStatus;
use App\Models\AttendanceCorrection;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CorrectionReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public AttendanceCorrection $correction) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $result = $this->correction->status === CorrectionStatus::Approved ? '承認されました' : '却下されました';

        return (new MailMessage)
            ->subject('【'.config('app.name').'】出退勤の修正申請が'.$result)
            ->greeting($notifiable->name.'さん')
            ->line('出退勤の修正申請が'.$result.'。')
            ->line('申請内容：'.$this->correction->label())
            ->action('申請を確認する', route('corrections.index'));
    }
}
