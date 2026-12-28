import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import FlashMessage from '@/components/flash-message';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { show as punch } from '@/routes/punch';
import { index, revoke, store } from '@/routes/punch-terminals';
import type { BreadcrumbItem } from '@/types';

type Terminal = {
    id: number;
    name: string;
    registered_at: string;
    last_used_at: string | null;
    is_revoked: boolean;
    is_current: boolean;
};

type Props = { isRegistered: boolean; terminals: Terminal[] };

const breadcrumbs: BreadcrumbItem[] = [
    { title: '出退勤の端末', href: index() },
];

export default function PunchTerminalsIndex({
    isRegistered,
    terminals,
}: Props) {
    const [target, setTarget] = useState<Terminal | null>(null);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="出退勤の端末" />

            <div className="space-y-10 p-6">
                <FlashMessage />

                <section>
                    <Heading
                        title="この端末を登録"
                        description="出勤と退勤を記録する端末（店舗に置くタブレットなど）を登録します。登録したい端末でこの画面を開いてください。登録すると自動でログアウトし、出退勤の画面に変わります"
                    />
                    {isRegistered ? (
                        <div className="flex items-center gap-4 text-sm">
                            <p>この端末は登録済みです。</p>
                            <Button variant="outline" asChild>
                                <Link href={punch()}>出退勤の画面を開く</Link>
                            </Button>
                        </div>
                    ) : (
                        <Form
                            {...store.form()}
                            className="flex flex-wrap items-start gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid w-80 gap-2">
                                        <Label htmlFor="name">端末の名前</Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            maxLength={50}
                                            placeholder="例：レジ横のタブレット"
                                            autoComplete="off"
                                            required
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <Button
                                        type="submit"
                                        className="mt-5.5"
                                        disabled={processing}
                                    >
                                        登録して出退勤の画面を開く
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </section>

                <section>
                    <Heading title="登録した端末" />
                    {terminals.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            登録した端末はまだありません。
                        </p>
                    ) : (
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50 text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            名前
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            状態
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            登録日時
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            最後に記録した日時
                                        </th>
                                        <th className="px-4 py-3">
                                            <span className="sr-only">
                                                操作
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {terminals.map((terminal) => (
                                        <tr
                                            key={terminal.id}
                                            className={
                                                terminal.is_revoked
                                                    ? 'text-muted-foreground'
                                                    : undefined
                                            }
                                        >
                                            <td className="px-4 py-3 font-medium">
                                                {terminal.name}
                                                {terminal.is_current && (
                                                    <span className="ml-2 text-xs text-muted-foreground">
                                                        この端末
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge
                                                    variant={
                                                        terminal.is_revoked
                                                            ? 'outline'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {terminal.is_revoked
                                                        ? '利用停止中'
                                                        : '利用中'}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3 tabular-nums">
                                                {terminal.registered_at}
                                            </td>
                                            <td className="px-4 py-3 tabular-nums">
                                                {terminal.last_used_at ?? '—'}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {!terminal.is_revoked && (
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            setTarget(terminal)
                                                        }
                                                    >
                                                        利用を停止
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </div>

            <Dialog
                open={target !== null}
                onOpenChange={(open) => !open && setTarget(null)}
            >
                <DialogContent>
                    <DialogTitle>
                        {target?.name}の利用を停止しますか？
                    </DialogTitle>
                    <DialogDescription>
                        この端末では、出勤と退勤を記録できなくなります。もう一度使うには、端末で登録し直してください。これまでの記録は残ります。
                    </DialogDescription>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline">キャンセル</Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            onClick={() =>
                                target &&
                                router.post(
                                    revoke(target.id).url,
                                    {},
                                    { onSuccess: () => setTarget(null) },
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
