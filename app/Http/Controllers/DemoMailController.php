<?php

namespace App\Http\Controllers;

use App\Models\DemoMail;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** デモ環境で、送信したことにしたメールの内容を見る。 */
class DemoMailController extends Controller
{
    private const LIMIT = 50;

    public function index(): Response
    {
        Gate::authorize('view-demo-mails');

        return Inertia::render('demo-mails/index', [
            'mails' => DemoMail::latest('id')->limit(self::LIMIT)->get(['id', 'recipients', 'subject', 'created_at'])
                ->map(fn (DemoMail $mail): array => $this->summary($mail)),
        ]);
    }

    public function show(DemoMail $demoMail): Response
    {
        Gate::authorize('view-demo-mails');

        return Inertia::render('demo-mails/show', [
            'mail' => [...$this->summary($demoMail), 'html' => $demoMail->html],
        ]);
    }

    /** @return array{id: int, recipients: string, subject: string, created_at: string} */
    private function summary(DemoMail $mail): array
    {
        return [
            'id' => $mail->id,
            'recipients' => $mail->recipients,
            'subject' => $mail->subject,
            'created_at' => $mail->created_at->format('Y/m/d H:i'),
        ];
    }
}
