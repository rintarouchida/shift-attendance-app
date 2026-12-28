import { Head } from '@inertiajs/react';

export default function PunchUnregistered() {
    return (
        <main className="flex min-h-svh flex-col items-center justify-center gap-3 p-8 text-center">
            <Head title="出勤・退勤" />
            <h1 className="text-2xl font-semibold">
                この端末では、出勤と退勤を記録できません
            </h1>
            <p className="text-muted-foreground">
                店舗に置いてある、登録済みの端末を使ってください。
                <br />
                端末を登録するには、オーナーがこの端末でログインし、「出退勤の端末」を開きます。
            </p>
        </main>
    );
}
