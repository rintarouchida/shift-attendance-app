import { Form, Head, router } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
    /** デモ環境のときだけ入る */
    demoAccounts: { role: string; email: string; password: string }[];
};

export default function Login({
    status,
    canResetPassword,
    demoAccounts,
}: Props) {
    return (
        <AuthLayout
            title="ログイン"
            description="メールアドレスとパスワードを入力してください"
        >
            <Head title="ログイン" />

            {demoAccounts.length > 0 && (
                <section className="mb-6 space-y-3 rounded-lg border p-4 text-sm">
                    <h2 className="font-medium">お試し版です</h2>
                    <p className="text-muted-foreground">
                        役割を選ぶとログインできます。入力した内容は、毎日夜中に消えて最初の状態に戻ります。ほかの人にも見えるため、本当の名前やメールアドレスは入力しないでください。
                    </p>
                    <ul className="space-y-2">
                        {demoAccounts.map((account) => (
                            <li key={account.email}>
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="h-auto w-full justify-between py-2"
                                    onClick={() =>
                                        router.post(store(), {
                                            email: account.email,
                                            password: account.password,
                                        })
                                    }
                                >
                                    <span>{account.role}でログイン</span>
                                    <span className="text-xs text-muted-foreground">
                                        {account.email}
                                    </span>
                                </Button>
                            </li>
                        ))}
                    </ul>
                    <p className="text-muted-foreground">
                        パスワードはすべて{' '}
                        <code>{demoAccounts[0].password}</code> です。
                    </p>
                </section>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="email">メールアドレス</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="email"
                                    placeholder="email@example.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <Label htmlFor="password">パスワード</Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-sm"
                                            tabIndex={5}
                                        >
                                            パスワードを忘れた場合
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    placeholder="パスワード"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    tabIndex={3}
                                />
                                <Label htmlFor="remember">
                                    ログインしたままにする
                                </Label>
                            </div>

                            <Button
                                type="submit"
                                className="mt-4 w-full"
                                tabIndex={4}
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                ログイン
                            </Button>
                        </div>
                    </>
                )}
            </Form>

            {status && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}
        </AuthLayout>
    );
}
