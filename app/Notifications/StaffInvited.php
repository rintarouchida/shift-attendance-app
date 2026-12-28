<?php

namespace App\Notifications;

use App\Enums\Role;
use App\Services\InvitationSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** リンクに平文のトークンを含むため、jobs テーブルには暗号化して入れる。 */
class StaffInvited extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $url, public Role $role) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('【'.config('app.name').'】登録のご案内')
            ->greeting('登録のご案内')
            ->line(config('app.name').'に、'.$this->role->label().'として招待されました。')
            ->line('下のボタンから、氏名とパスワードを設定してください。')
            ->action('登録する', $this->url)
            ->line('このリンクは、メールが送られてから'.InvitationSender::VALID_HOURS.'時間使えます。時間が過ぎて使えなくなったときは、店長かオーナーに、もう一度送ってもらってください。')
            ->line('心当たりがない場合は、このメールを削除してください。');
    }
}
