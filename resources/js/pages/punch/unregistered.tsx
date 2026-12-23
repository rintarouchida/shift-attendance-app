import { Head } from '@inertiajs/react';

export default function PunchUnregistered() {
    return (
        <main className="flex min-h-svh flex-col items-center justify-center gap-3 p-8 text-center">
            <Head title="打刻" />
            <h1 className="text-2xl font-semibold">
                この端末では打刻できません
            </h1>
            <p className="text-muted-foreground">
                打刻には、店舗に登録された端末を使ってください。
                <br />
                端末を登録するには、オーナーがこの端末でログインし、「打刻端末」を開きます。
            </p>
        </main>
    );
}
