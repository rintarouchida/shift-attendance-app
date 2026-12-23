import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import FlashMessage from '@/components/flash-message';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import AppLayout from '@/layouts/app-layout';
import { edit, index } from '@/routes/availabilities';
import type { AvailabilityWeek, BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'シフト希望', href: index() }];

export default function AvailabilitiesIndex({
    weeks,
}: {
    weeks: AvailabilityWeek[];
}) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="シフト希望" />

            <div className="max-w-2xl space-y-6 p-4">
                <FlashMessage />
                <Heading
                    title="シフト希望"
                    description="締め切りまでは、何度でも修正できます"
                />

                {weeks.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        受付中の週はまだありません。
                    </p>
                )}

                <ul className="space-y-3">
                    {weeks.map((week) => (
                        <li key={week.id}>
                            <Link
                                href={edit(week.id)}
                                className="flex items-center justify-between gap-3 rounded-lg border p-4 hover:bg-muted/50"
                            >
                                <div className="space-y-1">
                                    <p className="font-medium">{week.label}</p>
                                    <p className="text-sm text-muted-foreground">
                                        締め切り：{week.deadline}
                                    </p>
                                    <div className="flex flex-wrap gap-2 pt-1">
                                        <Badge
                                            variant={
                                                week.is_open
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                        >
                                            {week.is_open
                                                ? '受付中'
                                                : '受付終了'}
                                        </Badge>
                                        <Badge
                                            variant={
                                                week.submitted_at
                                                    ? 'secondary'
                                                    : week.is_open
                                                      ? 'destructive'
                                                      : 'outline'
                                            }
                                        >
                                            {week.submitted_at
                                                ? '提出済み'
                                                : '未提出'}
                                        </Badge>
                                    </div>
                                </div>
                                <ChevronRight className="size-5 shrink-0 text-muted-foreground" />
                            </Link>
                        </li>
                    ))}
                </ul>
            </div>
        </AppLayout>
    );
}
