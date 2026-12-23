import { Head, useForm } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { edit, index, update } from '@/routes/availabilities';
import type {
    AvailabilitySlot,
    AvailabilityWeek,
    BreadcrumbItem,
} from '@/types';

type Props = {
    week: AvailabilityWeek;
    days: string[];
    slots: AvailabilitySlot[];
};

const dayFormat = new Intl.DateTimeFormat('ja-JP', {
    month: 'long',
    day: 'numeric',
    weekday: 'short',
});

export default function AvailabilitiesEdit({ week, days, slots }: Props) {
    const form = useForm({ slots, unavailable: false });
    const errors = form.errors as Record<string, string | undefined>;
    const isEmpty = form.data.slots.length === 0;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'シフト希望', href: index() },
        { title: week.label, href: edit(week.id) },
    ];

    const setSlots = (next: AvailabilitySlot[]) => {
        form.clearErrors();
        form.setData('slots', next);
    };

    const setTime = (position: number, key: 'start' | 'end', value: string) => {
        setSlots(
            form.data.slots.map((slot, i) =>
                i === position ? { ...slot, [key]: value } : slot,
            ),
        );
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, unavailable: isEmpty }));
        form.put(update(week.id).url, { preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`シフト希望 ${week.label}`} />

            <form onSubmit={submit} className="max-w-2xl space-y-6 p-4">
                <div>
                    <Heading
                        variant="small"
                        title={week.label}
                        description={`締め切り：${week.deadline}`}
                    />
                    <p className="mt-1 text-sm text-muted-foreground">
                        {week.submitted_at
                            ? `提出済み（${week.submitted_at}）`
                            : '未提出'}
                    </p>
                </div>

                {week.is_open ? (
                    <p className="text-sm">
                        出勤できる時間帯だけを入力してください。終了が開始より早い場合は、翌日の時刻として扱います。
                    </p>
                ) : (
                    <Alert>
                        <AlertDescription>
                            締め切りを過ぎたため、修正できません。
                        </AlertDescription>
                    </Alert>
                )}

                <ul className="divide-y rounded-lg border">
                    {days.map((day) => {
                        const dayLabel = dayFormat.format(
                            new Date(`${day}T00:00:00`),
                        );
                        const daySlots = form.data.slots
                            .map((slot, position) => ({ slot, position }))
                            .filter(({ slot }) => slot.date === day);

                        return (
                            <li key={day} className="space-y-3 p-4">
                                <div className="flex min-h-9 items-center justify-between">
                                    <h3 className="font-medium">{dayLabel}</h3>
                                    {week.is_open ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            aria-label={`${dayLabel}に時間帯を追加`}
                                            onClick={() =>
                                                setSlots([
                                                    ...form.data.slots,
                                                    {
                                                        date: day,
                                                        start: '',
                                                        end: '',
                                                    },
                                                ])
                                            }
                                        >
                                            <Plus />
                                            時間帯を追加
                                        </Button>
                                    ) : (
                                        daySlots.length === 0 && (
                                            <span className="text-sm text-muted-foreground">
                                                希望なし
                                            </span>
                                        )
                                    )}
                                </div>

                                {daySlots.map(({ slot, position }) => (
                                    <div key={position}>
                                        <div className="flex items-center gap-2">
                                            <Input
                                                type="time"
                                                required
                                                disabled={!week.is_open}
                                                aria-label={`${dayLabel}の開始時刻`}
                                                value={slot.start}
                                                onChange={(e) =>
                                                    setTime(
                                                        position,
                                                        'start',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                            <span>〜</span>
                                            <Input
                                                type="time"
                                                required
                                                disabled={!week.is_open}
                                                aria-label={`${dayLabel}の終了時刻`}
                                                value={slot.end}
                                                onChange={(e) =>
                                                    setTime(
                                                        position,
                                                        'end',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                            {week.is_open && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="この時間帯を削除"
                                                    onClick={() =>
                                                        setSlots(
                                                            form.data.slots.filter(
                                                                (_, i) =>
                                                                    i !==
                                                                    position,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <X />
                                                </Button>
                                            )}
                                        </div>
                                        {slot.start &&
                                            slot.end &&
                                            slot.end < slot.start && (
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    翌日 {slot.end} まで
                                                </p>
                                            )}
                                        <InputError
                                            className="mt-1"
                                            message={
                                                errors[
                                                    `slots.${position}.start`
                                                ] ??
                                                errors[
                                                    `slots.${position}.end`
                                                ] ??
                                                errors[`slots.${position}.date`]
                                            }
                                        />
                                    </div>
                                ))}
                            </li>
                        );
                    })}
                </ul>

                {week.is_open && (
                    <div className="space-y-2">
                        <InputError message={errors.slots} />
                        <Button
                            type="submit"
                            size="lg"
                            variant={isEmpty ? 'outline' : 'default'}
                            className="w-full"
                            disabled={form.processing}
                        >
                            {isEmpty
                                ? '出勤できる日なしで提出する'
                                : '提出する'}
                        </Button>
                    </div>
                )}
            </form>
        </AppLayout>
    );
}
