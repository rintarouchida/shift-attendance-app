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
            description="店舗の端末で打刻するときに使う番号です"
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
                    <dt className="text-sm text-muted-foreground">PIN</dt>
                    <dd className="mt-1 text-2xl font-semibold tabular-nums">
                        {pin}
                    </dd>
                </div>
            </dl>

            <p className="text-sm text-muted-foreground">
                PINはこの画面でしか表示されません。必ず控えてください。忘れたときは、設定の「打刻用PIN」から変更できます。
            </p>

            <Button asChild className="w-full">
                <Link href={dashboard()} replace>
                    控えたので次へ進む
                </Link>
            </Button>
        </AuthLayout>
    );
}
