import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index } from '@/routes/audit-logs';
import type { BreadcrumbItem } from '@/types';

type Option = { value: string; label: string };

type AuditLogRow = {
    id: number;
    created_at: string;
    /** システムによる変更では null */
    actor: string | null;
    action: string;
    target: string;
    target_id: number;
    subject: string | null;
    ip_address: string | null;
    changes: { label: string; before: string | null; after: string | null }[];
};

type Props = {
    logs: AuditLogRow[];
    page: {
        total: number;
        current: number;
        last: number;
        previous: string | null;
        next: string | null;
    };
    filters: Partial<
        Record<'actor' | 'action' | 'target' | 'from' | 'to', string | null>
    >;
    options: { actors: Option[]; actions: Option[]; targets: Option[] };
};

const breadcrumbs: BreadcrumbItem[] = [{ title: '操作の記録', href: index() }];

export default function AuditLogsIndex({
    logs,
    page,
    filters,
    options,
}: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="操作の記録" />

            <div className="space-y-6 p-6">
                <Heading
                    title="操作の記録"
                    description="シフト、出退勤、時給、役割の変更と、出退勤の修正の承認・却下の記録です"
                />

                <Form
                    key={JSON.stringify(filters)}
                    {...index.form()}
                    className="flex flex-wrap items-end gap-3"
                >
                    {({ processing, errors }) => (
                        <>
                            <Filter
                                name="actor"
                                label="操作した人"
                                value={filters.actor}
                                options={options.actors}
                            />
                            <Filter
                                name="target"
                                label="対象"
                                value={filters.target}
                                options={options.targets}
                            />
                            <Filter
                                name="action"
                                label="操作"
                                value={filters.action}
                                options={options.actions}
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="from">開始日</Label>
                                <Input
                                    id="from"
                                    type="date"
                                    name="from"
                                    className="w-40"
                                    defaultValue={filters.from ?? ''}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="to">終了日</Label>
                                <Input
                                    id="to"
                                    type="date"
                                    name="to"
                                    className="w-40"
                                    defaultValue={filters.to ?? ''}
                                />
                            </div>
                            <Button type="submit" disabled={processing}>
                                しぼり込む
                            </Button>
                            <Button variant="ghost" asChild>
                                <Link href={index()}>条件を消す</Link>
                            </Button>
                            <InputError
                                className="w-full"
                                message={errors.from ?? errors.to}
                            />
                        </>
                    )}
                </Form>

                {logs.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        条件に合う記録はありません。
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50 text-muted-foreground">
                                <tr>
                                    {[
                                        '日時',
                                        '操作した人',
                                        '操作',
                                        '対象',
                                        '変更内容',
                                        '接続元（IPアドレス）',
                                    ].map((title) => (
                                        <th
                                            key={title}
                                            className="px-4 py-3 font-medium whitespace-nowrap"
                                        >
                                            {title}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {logs.map((log) => (
                                    <tr key={log.id} className="align-top">
                                        <td className="px-4 py-3 whitespace-nowrap tabular-nums">
                                            {log.created_at}
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            {log.actor ?? '自動の処理'}
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            {log.action}
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            {log.target} #{log.target_id}
                                            {log.subject && (
                                                <span className="block text-muted-foreground">
                                                    {log.subject}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <ul className="space-y-0.5">
                                                {log.changes.map((change) => (
                                                    <li key={change.label}>
                                                        <span className="text-muted-foreground">
                                                            {change.label}：
                                                        </span>
                                                        {change.before ??
                                                            'なし'}{' '}
                                                        →{' '}
                                                        {change.after ?? 'なし'}
                                                    </li>
                                                ))}
                                            </ul>
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap tabular-nums">
                                            {log.ip_address ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <div className="flex items-center gap-4 text-sm">
                    <span className="tabular-nums">
                        全{page.total}件（{page.current} / {page.last}ページ）
                    </span>
                    {page.previous && (
                        <Link
                            href={page.previous}
                            className="underline underline-offset-4"
                        >
                            新しい記録
                        </Link>
                    )}
                    {page.next && (
                        <Link
                            href={page.next}
                            className="underline underline-offset-4"
                        >
                            古い記録
                        </Link>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}

type FilterProps = {
    name: string;
    label: string;
    value?: string | null;
    options: Option[];
};

function Filter({ name, label, value, options }: FilterProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <select
                id={name}
                name={name}
                defaultValue={value ?? ''}
                className="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs"
            >
                <option value="">すべて</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </div>
    );
}
