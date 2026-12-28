import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import CorrectionStatusBadge from '@/components/correction-status-badge';
import FlashMessage from '@/components/flash-message';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { index } from '@/routes/correction-reviews';
import { approve, reject } from '@/routes/corrections';
import type { BreadcrumbItem } from '@/types';
import type { CorrectionSummary } from '@/types/correction';

type Row = CorrectionSummary & { applicant: string; reviewer: string | null };

type Props = {
    pending: (Row & { can_review: boolean })[];
    reviewed: Row[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: '修正申請の確認', href: index() },
];

export default function CorrectionReviewsIndex({ pending, reviewed }: Props) {
    const { errors } = usePage().props;
    const [processing, setProcessing] = useState(false);

    const submit = (url: string) =>
        router.post(
            url,
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="修正申請の確認" />

            <div className="space-y-10 p-6">
                <div className="space-y-2">
                    <FlashMessage />
                    <InputError message={errors.correction} />
                </div>

                <section>
                    <Heading
                        title="確認待ちの申請"
                        description="承認すると、出退勤の記録が申請された時刻に変わります。結果は申請した人にメールで届きます"
                    />
                    {pending.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            確認待ちの申請はありません。
                        </p>
                    ) : (
                        <ul className="divide-y rounded-lg border">
                            {pending.map((row) => (
                                <li
                                    key={row.id}
                                    className="flex flex-wrap items-center justify-between gap-4 p-4 text-sm"
                                >
                                    <div className="min-w-0 flex-1 space-y-1">
                                        <p className="font-medium">
                                            {row.applicant}
                                            <span className="ml-3 font-normal text-muted-foreground">
                                                {row.created_at} 申請
                                            </span>
                                        </p>
                                        <p className="tabular-nums">
                                            <span className="text-muted-foreground">
                                                {row.current ?? '記録なし'}{' '}
                                                →{' '}
                                            </span>
                                            {row.requested}
                                        </p>
                                        <p className="break-words text-muted-foreground">
                                            理由：{row.reason}
                                        </p>
                                    </div>
                                    {row.can_review ? (
                                        <div className="flex gap-2">
                                            <Button
                                                variant="outline"
                                                disabled={processing}
                                                onClick={() =>
                                                    submit(reject(row.id).url)
                                                }
                                            >
                                                却下する
                                            </Button>
                                            <Button
                                                disabled={processing}
                                                onClick={() =>
                                                    submit(approve(row.id).url)
                                                }
                                            >
                                                承認する
                                            </Button>
                                        </div>
                                    ) : (
                                        <p className="text-muted-foreground">
                                            自分の申請は、ほかの店長かオーナーが確認します
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section>
                    <Heading title="最近確認した申請" />
                    {reviewed.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            確認した申請はまだありません。
                        </p>
                    ) : (
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50 text-muted-foreground">
                                    <tr>
                                        {[
                                            '申請者',
                                            '申請内容',
                                            '結果',
                                            '確認した人',
                                            '確認した日時',
                                        ].map((title) => (
                                            <th
                                                key={title}
                                                className="px-4 py-3 font-medium"
                                            >
                                                {title}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {reviewed.map((row) => (
                                        <tr key={row.id}>
                                            <td className="px-4 py-3 font-medium">
                                                {row.applicant}
                                            </td>
                                            <td className="px-4 py-3 tabular-nums">
                                                {row.requested}
                                            </td>
                                            <td className="px-4 py-3">
                                                <CorrectionStatusBadge
                                                    status={row.status}
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                {row.reviewer}
                                            </td>
                                            <td className="px-4 py-3 tabular-nums">
                                                {row.reviewed_at}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
