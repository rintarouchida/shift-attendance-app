import { Form, Head } from '@inertiajs/react';
import FlashMessage from '@/components/flash-message';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import RoleSelect from '@/components/role-select';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { ROLE_LABELS } from '@/lib/roles';
import { index, show } from '@/routes/staff';
import { update as updateRole } from '@/routes/staff/role';
import { store as storeWage } from '@/routes/staff/wages';
import type { BreadcrumbItem, StaffSummary } from '@/types';

type Wage = { id: number; amount: number; effective_from: string };

type Props = {
    staff: StaffSummary;
    wages: Wage[];
    today: string;
    canUpdateRole: boolean;
};

export default function StaffShow({
    staff,
    wages,
    today,
    canUpdateRole,
}: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'スタッフ', href: index() },
        { title: staff.name, href: show(staff.id) },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={staff.name} />

            <div className="max-w-3xl space-y-10 p-6">
                <FlashMessage />

                <section>
                    <Heading
                        title={staff.name}
                        description={`スタッフ番号 ${staff.staff_code ?? 'まだありません'} / ${staff.email}`}
                    />
                    {!staff.is_active && (
                        <Badge variant="outline">利用停止中</Badge>
                    )}
                </section>

                <section>
                    <Heading variant="small" title="役割" />
                    {canUpdateRole ? (
                        <Form
                            {...updateRole.form(staff.id)}
                            options={{ preserveScroll: true }}
                            className="mt-3 flex items-center gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <Label htmlFor="role" className="sr-only">
                                        役割
                                    </Label>
                                    <RoleSelect
                                        id="role"
                                        roles={['manager', 'staff']}
                                        defaultValue={staff.role}
                                    />
                                    <Button type="submit" disabled={processing}>
                                        変更する
                                    </Button>
                                    <InputError message={errors.role} />
                                </>
                            )}
                        </Form>
                    ) : (
                        <p className="mt-2 text-sm">
                            {ROLE_LABELS[staff.role]}
                        </p>
                    )}
                </section>

                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title="時給の履歴"
                        description="働いた日の時給で計算します。金額をまちがえたときは、同じ日付でもう一度保存すると直せます"
                    />
                    <Form
                        {...storeWage.form(staff.id)}
                        resetOnSuccess={['amount']}
                        options={{ preserveScroll: true }}
                        className="flex flex-wrap items-start gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid w-40 gap-2">
                                    <Label htmlFor="amount">時給（円）</Label>
                                    <Input
                                        id="amount"
                                        type="number"
                                        name="amount"
                                        min={1}
                                        max={99999}
                                        required
                                    />
                                    <InputError message={errors.amount} />
                                </div>
                                <div className="grid w-44 gap-2">
                                    <Label htmlFor="effective_from">
                                        指定した時給の適用開始日
                                    </Label>
                                    <Input
                                        id="effective_from"
                                        type="date"
                                        name="effective_from"
                                        defaultValue={today}
                                        required
                                    />
                                    <InputError
                                        message={errors.effective_from}
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    className="mt-5.5"
                                    disabled={processing}
                                >
                                    保存する
                                </Button>
                            </>
                        )}
                    </Form>

                    {wages.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            時給はまだ登録されていません。
                        </p>
                    ) : (
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50 text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            指定した時給の適用開始日
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            時給
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y tabular-nums">
                                    {wages.map((wage) => (
                                        <tr key={wage.id}>
                                            <td className="px-4 py-3">
                                                {wage.effective_from}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {wage.amount.toLocaleString()}円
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
