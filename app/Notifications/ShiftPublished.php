<?php

namespace App\Notifications;

use App\Models\Shift;
use App\Models\ShiftWeek;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShiftPublished extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ShiftWeek $week) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /** 本文には、送信する時点の本人のシフトを載せる。 */
    public function toMail(User $notifiable): MailMessage
    {
        $shifts = $this->week->shifts()->whereBelongsTo($notifiable)->orderBy('start_at')->get();

        $mail = (new MailMessage)
            ->subject('【'.config('app.name').'】'.$this->title())
            ->greeting($notifiable->name.'さん')
            ->line(ShiftWeek::label($this->week->week_start_date).'の'.$this->title().'。');

        if ($shifts->isEmpty()) {
            $mail->line('この週に、あなたのシフトはありません。');
        }

        return $mail
            ->lines($shifts->map(fn (Shift $shift): string => $shift->label())->all())
            ->action('シフトを確認する', route('shifts.index', $this->week->week_start_date->toDateString()));
    }

    protected function title(): string
    {
        return 'シフトが公開されました';
    }
}
