import { Head, router, usePoll } from '@inertiajs/react';
import { Delete } from 'lucide-react';
import { useEffect, useEffectEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { postJson, ValidationError } from '@/lib/http';
import { cn } from '@/lib/utils';
import { store } from '@/routes/punch';

type Props = { terminalName: string; serverTime: number };

type Action = 'clock_in' | 'clock_out';

type PunchResult = {
    name: string;
    action: Action;
    time: string;
    has_forgotten: boolean;
};

type Message = { tone: 'success' | 'error'; title: string; detail?: string };

type Field = 'code' | 'pin';

const PIN_LENGTH = 4;
const STAFF_CODE_LENGTH = 4;
const MAX_STAFF_CODE_LENGTH = 20;
const POLL_INTERVAL = 10 * 60 * 1000;
const MESSAGE_DURATION = 8000;
const IDLE_TIMEOUT = 30000;

export default function PunchShow({ terminalName, serverTime }: Props) {
    const [code, setCode] = useState('');
    const [pin, setPin] = useState('');
    const [field, setField] = useState<Field>('code');
    const [message, setMessage] = useState<Message | null>(null);
    const [processing, setProcessing] = useState(false);

    // 開いたままでも、時計のずれと端末の無効化に気づけるようにする
    usePoll(POLL_INTERVAL, { only: ['serverTime'] });

    const reset = () => {
        setCode('');
        setPin('');
        setField('code');
    };

    // 入力の途中で離れた人の番号を、画面に残さない
    useEffect(() => {
        if (code === '' && pin === '') {
            return;
        }

        const timer = window.setTimeout(reset, IDLE_TIMEOUT);

        return () => window.clearTimeout(timer);
    }, [code, pin]);

    useEffect(() => {
        if (message === null) {
            return;
        }

        const timer = window.setTimeout(
            () => setMessage(null),
            MESSAGE_DURATION,
        );

        return () => window.clearTimeout(timer);
    }, [message]);

    const press = (digit: string) => {
        setMessage(null);

        if (field === 'pin') {
            setPin((pin + digit).slice(0, PIN_LENGTH));

            return;
        }

        const next = (code + digit).slice(0, MAX_STAFF_CODE_LENGTH);
        setCode(next);

        if (next.length === STAFF_CODE_LENGTH) {
            setField('pin');
        }
    };

    const erase = () => {
        if (field === 'pin' && pin !== '') {
            setPin(pin.slice(0, -1));
        } else {
            setField('code');
            setCode(code.slice(0, -1));
        }
    };

    const onKeyDown = useEffectEvent((event: KeyboardEvent) => {
        if (/^\d$/.test(event.key)) {
            press(event.key);
        } else if (event.key === 'Backspace') {
            erase();
        }
    });

    useEffect(() => {
        const listener = (event: KeyboardEvent) => onKeyDown(event);
        window.addEventListener('keydown', listener);

        return () => window.removeEventListener('keydown', listener);
    }, []);

    const punch = async (action: Action) => {
        setProcessing(true);
        setMessage(null);

        try {
            const result = await postJson<PunchResult>(
                store().url,
                { staff_code: code, pin, action },
                AbortSignal.timeout(15000),
            );
            setMessage({
                tone: 'success',
                title:
                    result.action === 'clock_in'
                        ? `${result.name}さん、${result.time}に出勤しました`
                        : `${result.name}さん、${result.time}に退勤しました`,
                detail: result.has_forgotten
                    ? '前回の退勤が記録されていません。ログインして、出退勤の修正を申請してください。'
                    : undefined,
            });
            reset();
        } catch (error) {
            if (error instanceof ValidationError) {
                setMessage({ tone: 'error', title: error.messages[0] });
                setPin('');
                setField('pin');
            } else {
                // 端末が無効化されていれば、読み込み直しで案内の画面に変わる
                router.reload();
                setMessage({
                    tone: 'error',
                    title: 'インターネットにうまくつながりませんでした。記録できたか分からないときは、もう一度押して確認してください。',
                });
            }
        } finally {
            setProcessing(false);
        }
    };

    const canPunch = code !== '' && pin.length === PIN_LENGTH && !processing;

    return (
        <main className="grid min-h-svh grid-cols-1 gap-8 p-6 select-none md:grid-cols-2 lg:p-10">
            <Head title="出勤・退勤" />

            <section className="flex flex-col justify-between gap-6">
                <p className="text-muted-foreground">{terminalName}</p>
                <ServerClock key={serverTime} serverTime={serverTime} />
                <div
                    aria-live="polite"
                    className={cn(
                        'flex min-h-36 flex-col justify-center rounded-xl border p-6',
                        message?.tone === 'success' &&
                            'border-emerald-600 bg-emerald-50 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-100',
                        message?.tone === 'error' &&
                            'border-red-600 bg-red-50 text-red-900 dark:bg-red-950 dark:text-red-100',
                    )}
                >
                    <p className="text-xl font-semibold">
                        {message?.title ??
                            'スタッフ番号と暗証番号を入力してください'}
                    </p>
                    {message?.detail && (
                        <p className="mt-2">{message.detail}</p>
                    )}
                </div>
            </section>

            <section className="mx-auto flex w-full max-w-lg flex-col justify-center gap-4">
                <div className="grid grid-cols-2 gap-3">
                    <Display
                        label="スタッフ番号"
                        value={code}
                        active={field === 'code'}
                        onSelect={() => setField('code')}
                    />
                    <Display
                        label="暗証番号"
                        value={'●'.repeat(pin.length)}
                        active={field === 'pin'}
                        onSelect={() => setField('pin')}
                    />
                </div>

                <div className="grid grid-cols-3 gap-3">
                    {['1', '2', '3', '4', '5', '6', '7', '8', '9'].map(
                        (digit) => (
                            <Key key={digit} onClick={() => press(digit)}>
                                {digit}
                            </Key>
                        ),
                    )}
                    <Key onClick={reset}>
                        <span className="text-base">全部消す</span>
                    </Key>
                    <Key onClick={() => press('0')}>0</Key>
                    <Key onClick={erase} label="1文字消す">
                        <Delete className="size-7" />
                    </Key>
                </div>

                <div className="grid grid-cols-2 gap-3">
                    <Button
                        type="button"
                        className="h-20 bg-emerald-700 text-2xl text-white hover:bg-emerald-800"
                        disabled={!canPunch}
                        onClick={() => punch('clock_in')}
                    >
                        出勤
                    </Button>
                    <Button
                        type="button"
                        className="h-20 bg-blue-700 text-2xl text-white hover:bg-blue-800"
                        disabled={!canPunch}
                        onClick={() => punch('clock_out')}
                    >
                        退勤
                    </Button>
                </div>
            </section>
        </main>
    );
}

const dateFormat = new Intl.DateTimeFormat('ja-JP', {
    timeZone: 'Asia/Tokyo',
    dateStyle: 'full',
});
const timeFormat = new Intl.DateTimeFormat('ja-JP', {
    timeZone: 'Asia/Tokyo',
    timeStyle: 'medium',
});

/** 端末の時計ではなく、サーバーの時刻から進める。 */
function ServerClock({ serverTime }: { serverTime: number }) {
    const [now, setNow] = useState(serverTime);

    useEffect(() => {
        const startedAt = performance.now();
        const timer = window.setInterval(
            () => setNow(serverTime + performance.now() - startedAt),
            1000,
        );

        return () => window.clearInterval(timer);
    }, [serverTime]);

    return (
        <div>
            <p className="text-xl">{dateFormat.format(now)}</p>
            <p className="text-6xl font-semibold tabular-nums lg:text-7xl">
                {timeFormat.format(now)}
            </p>
        </div>
    );
}

type DisplayProps = {
    label: string;
    value: string;
    active: boolean;
    onSelect: () => void;
};

function Display({ label, value, active, onSelect }: DisplayProps) {
    return (
        <button
            type="button"
            aria-pressed={active}
            onClick={onSelect}
            className={cn(
                'rounded-xl border-2 px-4 py-3 text-left',
                active && 'border-primary',
            )}
        >
            <span className="text-sm text-muted-foreground">{label}</span>
            <span className="block h-9 truncate text-3xl font-semibold tracking-widest tabular-nums">
                {value}
            </span>
        </button>
    );
}

type KeyProps = {
    children: React.ReactNode;
    label?: string;
    onClick: () => void;
};

function Key({ children, label, onClick }: KeyProps) {
    return (
        <Button
            type="button"
            variant="outline"
            aria-label={label}
            className="h-16 text-3xl"
            onClick={onClick}
        >
            {children}
        </Button>
    );
}
