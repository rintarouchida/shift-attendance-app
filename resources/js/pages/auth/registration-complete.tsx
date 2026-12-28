import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/auth-layout';
import { dashboard } from '@/routes';

type Props = {
    staffCode: string;
    pin: string;
};

export default function RegistrationComplete({ staffCode, pin }: Props) {
    return (
        <AuthLayout
            title="登録が完了しました"
            description="店舗の端末で、出勤と退勤を記録するときに使う番号です"
        >
            <Head title="登録が完了しました" />

            <dl className="grid grid-cols-2 gap-4 text-center">
                <div className="rounded-lg border p-4">
                    <dt className="text-sm text-muted-foreground">
                        スタッフ番号
                    </dt>
                    <dd className="mt-1 text-2xl font-semibold tabular-nums">
                        {staffCode}
                    </dd>
                </div>
                <div className="rounded-lg border p-4">
                    <dt className="text-sm text-muted-foreground">暗証番号</dt>
                    <dd className="mt-1 text-2xl font-semibold tabular-nums">
                        {pin}
                    </dd>
                </div>
            </dl>

            <p className="text-sm text-muted-foreground">
                暗証番号は、この画面でしか見られません。必ずメモしてください。忘れたときは、設定の「出退勤の暗証番号」から変更できます。
            </p>

            <Button asChild className="w-full">
                <Link href={dashboard()} replace>
                    メモしたので次へ進む
                </Link>
            </Button>
        </AuthLayout>
    );
}
