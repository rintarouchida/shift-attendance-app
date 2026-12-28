<?php

namespace App\Notifications;

use App\Models\AttendanceCorrection;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CorrectionRequested extends Notification implements ShouldQueue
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
        return (new MailMessage)
            ->subject('【'.config('app.name').'】出退勤の修正申請が届きました')
            ->greeting($notifiable->name.'さん')
            ->line($this->correction->user->name.'さんから、出退勤の修正申請が届きました。')
            ->line('申請内容：'.$this->correction->label())
            ->line('理由：'.$this->correction->reason)
            ->action('申請を確認する', route('correction-reviews.index'));
    }
}
