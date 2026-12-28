import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import AppLayout from '@/layouts/app-layout';
import { index, show } from '@/routes/demo-mails';
import type { BreadcrumbItem } from '@/types';
import type { DemoMailSummary } from '@/types/demo-mail';

const breadcrumbs: BreadcrumbItem[] = [
    { title: '送信メール（お試し版）', href: index() },
];

export default function DemoMailsIndex({
    mails,
}: {
    mails: DemoMailSummary[];
}) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="送信メール（お試し版）" />

            <div className="max-w-3xl space-y-6 p-4">
                <Heading
                    title="送信メール（お試し版）"
                    description="お試し版では、メールを本当には送らず、ここに表示します。操作してから表示されるまで、1分ほどかかります"
                />
                {mails.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        メールはまだありません。シフトの公開やスタッフの招待をすると、ここに届きます。
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {mails.map((mail) => (
                            <li key={mail.id}>
                                <Link
                                    href={show(mail.id)}
                                    className="block space-y-1 p-4 text-sm hover:bg-muted/50"
                                >
                                    <span className="block font-medium">
                                        {mail.subject}
                                    </span>
                                    <span className="block break-all text-muted-foreground">
                                        {mail.created_at} / 宛先：
                                        {mail.recipients}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}
