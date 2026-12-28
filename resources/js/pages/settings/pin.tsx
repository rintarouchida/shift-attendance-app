import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { edit, update } from '@/routes/pin';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: '出退勤の暗証番号', href: edit() },
];

const pinInputProps = {
    inputMode: 'numeric',
    maxLength: 4,
    autoComplete: 'off',
    required: true,
} as const;

export default function Pin() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="出退勤の暗証番号" />

            <SettingsLayout lockedInDemo>
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="出退勤の暗証番号の変更"
                        description="店舗の端末で、出勤と退勤を記録するときに使う、4桁の数字です"
                    />
                    <Form
                        {...update.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        resetOnError
                        className="space-y-6"
                    >
                        {({ processing, recentlySuccessful, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="current_password">
                                        ログイン用のパスワード
                                    </Label>
                                    <PasswordInput
                                        id="current_password"
                                        name="current_password"
                                        autoComplete="current-password"
                                        required
                                    />
                                    <InputError
                                        message={errors.current_password}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="pin">新しい暗証番号</Label>
                                    <PasswordInput
                                        id="pin"
                                        name="pin"
                                        {...pinInputProps}
                                    />
                                    <InputError message={errors.pin} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="pin_confirmation">
                                        新しい暗証番号（確認）
                                    </Label>
                                    <PasswordInput
                                        id="pin_confirmation"
                                        name="pin_confirmation"
                                        {...pinInputProps}
                                    />
                                </div>
                                <div className="flex items-center gap-4">
                                    <Button type="submit" disabled={processing}>
                                        変更する
                                    </Button>
                                    {recentlySuccessful && (
                                        <p
                                            role="status"
                                            className="text-sm text-muted-foreground"
                                        >
                                            変更しました
                                        </p>
                                    )}
                                </div>
                            </>
                        )}
                    </Form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
