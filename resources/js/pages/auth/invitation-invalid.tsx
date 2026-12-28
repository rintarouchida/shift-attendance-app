import { Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import AuthLayout from '@/layouts/auth-layout';
import { login } from '@/routes';

export default function InvitationInvalid() {
    return (
        <AuthLayout
            title="この招待リンクは使えません"
            description="使える期間が過ぎたか、すでに登録が終わっています。まだ登録していない場合は、店長かオーナーに、もう一度送ってもらってください"
        >
            <Head title="この招待リンクは使えません" />
            <p className="text-center text-sm">
                <TextLink href={login()}>ログイン画面へ</TextLink>
            </p>
        </AuthLayout>
    );
}
