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
