import { Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import AuthLayout from '@/layouts/auth-layout';
import { login } from '@/routes';

export default function InvitationInvalid() {
    return (
        <AuthLayout
            title="この招待リンクは使えません"
            description="有効期限が切れているか、すでに登録が済んでいます。未登録の場合は、店舗の管理者に再送を依頼してください"
        >
            <Head title="招待リンクが無効です" />
            <p className="text-center text-sm">
                <TextLink href={login()}>ログイン画面へ</TextLink>
            </p>
        </AuthLayout>
    );
}
