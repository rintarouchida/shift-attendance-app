<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/** リンクに平文のトークンを含むため、jobs テーブルには暗号化して入れる。 */
class ResetPassword extends BaseResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /** @param string $url */
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('【'.config('app.name').'】パスワードの再設定')
            ->greeting('パスワードの再設定')
            ->line('下のボタンから、新しいパスワードを設定してください。')
            ->action('パスワードを再設定する', $url)
            ->line('このリンクは、メールが送られてから'.config('auth.passwords.users.expire').'分間使えます。')
            ->line('心当たりがない場合は、このメールを削除してください。パスワードは変わりません。');
    }
}
