import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import FlashMessage from '@/components/flash-message';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import RoleSelect from '@/components/role-select';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { ROLE_LABELS } from '@/lib/roles';
import { resend, store } from '@/routes/invitations';
import { deactivate, index, reactivate, show } from '@/routes/staff';
import type { BreadcrumbItem, Role, StaffSummary } from '@/types';

type StaffRow = StaffSummary & {
    can: { view: boolean; deactivate: boolean; reactivate: boolean };
};

type InvitationRow = {
    id: number;
    email: string;
    role: Role;
    expires_at: string;
    is_expired: boolean;
    can_resend: boolean;
};

type Props = {
    staff: StaffRow[];
    invitations: InvitationRow[];
    invitableRoles: Role[];
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'スタッフ', href: index() }];

export default function StaffIndex({
    staff,
    invitations,
    invitableRoles,
}: Props) {
    const [target, setTarget] = useState<StaffRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const options = {
        preserveScroll: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="スタッフ" />

            <div className="space-y-10 p-6">
                <FlashMessage />

                <section>
                    <Heading
                        title="スタッフを招待"
                        description="登録用のリンクをメールで送ります。リンクは72時間（3日間）使えます"
                    />
                    <Form
                        {...store.form()}
                        resetOnSuccess={['email']}
                        options={{ preserveScroll: true }}
                        className="flex flex-wrap items-start gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid w-80 gap-2">
                                    <Label htmlFor="email">
                                        メールアドレス
                                    </Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        autoComplete="off"
                                        required
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="role">役割</Label>
                                    <RoleSelect
                                        id="role"
                                        roles={invitableRoles}
                                        defaultValue="staff"
                                    />
                                    <InputError message={errors.role} />
                                </div>
                                <Button
                                    type="submit"
                                    className="mt-5.5"
                                    disabled={processing}
                                >
                                    招待メールを送る
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                {invitations.length > 0 && (
                    <section>
                        <Heading title="招待中" />
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50 text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            メールアドレス
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            役割
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            いつまで使えるか
                                        </th>
                                        <th className="px-4 py-3">
                                            <span className="sr-only">
                                                操作
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {invitations.map((invitation) => (
                                        <tr key={invitation.id}>
                                            <td className="px-4 py-3">
                                                {invitation.email}
                                            </td>
                                            <td className="px-4 py-3">
                                                {ROLE_LABELS[invitation.role]}
                                            </td>
                                            <td className="px-4 py-3 tabular-nums">
                                                {invitation.expires_at}
                                                {invitation.is_expired && (
                                                    <Badge
                                                        variant="destructive"
                                                        className="ml-2"
                                                    >
                                                        期限切れ
                                                    </Badge>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {invitation.can_resend && (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        disabled={processing}
                                                        onClick={() =>
                                                            router.post(
                                                                resend(
                                                                    invitation.id,
                                                                ).url,
                                                                {},
                                                                options,
                                                            )
                                                        }
                                                    >
                                                        もう一度送る
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                )}

                <section>
                    <Heading title="スタッフ一覧" />
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50 text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        スタッフ番号
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        氏名
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        メールアドレス
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        役割
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        状態
                                    </th>
                                    <th className="px-4 py-3">
                                        <span className="sr-only">操作</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {staff.map((user) => (
                                    <tr
                                        key={user.id}
                                        className={
                                            user.is_active
                                                ? undefined
                                                : 'text-muted-foreground'
                                        }
                                    >
                                        <td className="px-4 py-3 tabular-nums">
                                            {user.staff_code}
                                        </td>
                                        <td className="px-4 py-3 font-medium">
                                            {user.name}
                                        </td>
                                        <td className="px-4 py-3">
                                            {user.email}
                                        </td>
                                        <td className="px-4 py-3">
                                            {ROLE_LABELS[user.role]}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                variant={
                                                    user.is_active
                                                        ? 'secondary'
                                                        : 'outline'
                                                }
                                            >
                                                {user.is_active
                                                    ? '利用中'
                                                    : '利用停止中'}
                                            </Badge>
                                        </td>
                                        <td className="space-x-2 px-4 py-3 text-right whitespace-nowrap">
                                            {user.can.view && (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={show(user.id)}>
                                                        詳細
                                                    </Link>
                                                </Button>
                                            )}
                                            {user.can.deactivate && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        setTarget(user)
                                                    }
                                                >
                                                    利用を停止
                                                </Button>
                                            )}
                                            {user.can.reactivate && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    disabled={processing}
                                                    onClick={() =>
                                                        router.post(
                                                            reactivate(user.id)
                                                                .url,
                                                            {},
                                                            options,
                                                        )
                                                    }
                                                >
                                                    利用を再開
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <Dialog
                open={target !== null}
                onOpenChange={(open) => !open && setTarget(null)}
            >
                <DialogContent>
                    <DialogTitle>
                        {target?.name}さんの利用を停止しますか？
                    </DialogTitle>
                    <DialogDescription>
                        ログインと、出勤・退勤の記録ができなくなります。これまでの記録は残ります。あとから利用を再開できます。
                    </DialogDescription>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline">キャンセル</Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            disabled={processing}
                            onClick={() =>
                                target &&
                                router.post(
                                    deactivate(target.id).url,
                                    {},
                                    {
                                        ...options,
                                        onSuccess: () => setTarget(null),
                                    },
                                )
                            }
                        >
                            利用を停止する
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
