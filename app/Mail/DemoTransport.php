<?php

namespace App\Mail;

use App\Models\DemoMail;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;

/** メールを外へ送らず、デモ環境の画面で見られるように保存する。 */
class DemoTransport extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        $original = $message->getOriginalMessage();

        if (! $original instanceof Message) {
            return;
        }

        $email = MessageConverter::toEmail($original);

        DemoMail::create([
            'recipients' => implode(', ', array_map(fn (Address $address): string => $address->getAddress(), $email->getTo())),
            'subject' => mb_substr((string) $email->getSubject(), 0, 255),
            'html' => (string) ($email->getHtmlBody() ?? nl2br(e((string) $email->getTextBody()))),
        ]);
    }

    public function __toString(): string
    {
        return 'demo';
    }
}
