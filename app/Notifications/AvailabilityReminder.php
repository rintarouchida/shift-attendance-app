<?php

namespace App\Notifications;

use App\Models\ShiftWeek;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AvailabilityReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ShiftWeek $week) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /** キューで待っている間に提出や締め切りの変更があれば、送らない。 */
    public function shouldSend(User $notifiable, string $channel): bool
    {
        return $this->week->isAcceptingSubmissions()
            && $this->week->submissions()->whereBelongsTo($notifiable)->doesntExist();
    }

    public function toMail(User $notifiable): MailMessage
    {
        $label = ShiftWeek::label($this->week->week_start_date);

        return (new MailMessage)
            ->subject('【'.config('app.name').'】シフト希望の締め切りが近づいています')
            ->greeting($notifiable->name.'さん')
            ->line($label.'のシフト希望が、まだ提出されていません。')
            ->line('締め切りは'.$this->week->submission_deadline_at?->isoFormat('M月D日(ddd) HH:mm').'です。')
            ->action('希望を提出する', route('availabilities.edit', $this->week))
            ->line('出勤できる日がない場合も、「出勤できる日なし」で提出してください。');
    }
}
