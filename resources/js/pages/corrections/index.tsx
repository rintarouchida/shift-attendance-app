import { Head, Link } from '@inertiajs/react';
import CorrectionList from '@/components/correction-list';
import FlashMessage from '@/components/flash-message';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { index as attendancesIndex } from '@/routes/attendances';
import { create, index } from '@/routes/corrections';
import type { BreadcrumbItem } from '@/types';
import type { CorrectionSummary } from '@/types/correction';

const breadcrumbs: BreadcrumbItem[] = [
    { title: '出退勤の修正申請', href: index() },
];

export default function CorrectionsIndex({
    corrections,
}: {
    corrections: CorrectionSummary[];
}) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="出退勤の修正申請" />

            <div className="max-w-2xl space-y-6 p-4">
                <FlashMessage />
                <Heading
                    title="出退勤の修正申請"
                    description="出退勤の時刻を直すときは「自分の出退勤」から、記録を忘れた日は「記録がない日の申請」から申請します"
                />
                <div className="flex flex-wrap gap-2">
                    <Button asChild>
                        <Link href={attendancesIndex()}>
                            自分の出退勤を開く
                        </Link>
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={create()}>記録がない日の申請</Link>
                    </Button>
                </div>
                <CorrectionList corrections={corrections} />
            </div>
        </AppLayout>
    );
}
