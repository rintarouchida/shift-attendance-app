const dayFormat = new Intl.DateTimeFormat('ja-JP', {
    month: 'long',
    day: 'numeric',
    weekday: 'short',
});

/** 'YYYY-MM-DD' を「12月28日(月)」の形にする。 */
export function formatDay(date: string): string {
    return dayFormat.format(new Date(`${date}T00:00:00`));
}

/** 終了が開始以前の時刻なら、翌日の時刻として表示する。 */
export function formatTimeRange(start: string, end: string): string {
    return `${start}〜${end <= start ? '翌' : ''}${end}`;
}

/** 分を「3時間15分」の形にする。 */
export function formatMinutes(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (hours === 0) {
        return `${rest}分`;
    }

    return rest === 0 ? `${hours}時間` : `${hours}時間${rest}分`;
}
