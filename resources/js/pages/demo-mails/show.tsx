import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import AppLayout from '@/layouts/app-layout';
import { index, show } from '@/routes/demo-mails';
import type { DemoMailSummary } from '@/types/demo-mail';

type Props = { mail: DemoMailSummary & { html: string } };

export default function DemoMailsShow({ mail }: Props) {
    return (
        <AppLayout
            breadcrumbs={[
                { title: '送信メール（お試し版）', href: index() },
                { title: mail.subject, href: show(mail.id) },
            ]}
        >
            <Head title={mail.subject} />

            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title={mail.subject}
                    description={`${mail.created_at} / 宛先：${mail.recipients}`}
                />
                <p className="text-sm text-muted-foreground">
                    招待のリンクは、ログアウトしてから開いてください。
                </p>
                {/* メールの中のスクリプトは動かさず、リンクだけを新しいタブで開けるようにする */}
                <iframe
                    title="メールの本文"
                    srcDoc={mail.html}
                    sandbox="allow-popups allow-popups-to-escape-sandbox"
                    className="min-h-[36rem] w-full flex-1 rounded-lg border bg-white"
                />
            </div>
        </AppLayout>
    );
}
