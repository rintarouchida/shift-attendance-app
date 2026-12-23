export class ValidationError extends Error {
    constructor(public messages: string[]) {
        super(messages[0]);
    }
}

function csrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((row) => row.startsWith('XSRF-TOKEN='));

    return decodeURIComponent(cookie?.slice('XSRF-TOKEN='.length) ?? '');
}

/** 画面を移動せずに計算結果だけを受け取るための POST。 */
export async function postJson<T>(
    url: string,
    data: unknown,
    signal: AbortSignal,
): Promise<T> {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(data),
        signal,
    });

    if (response.status === 422) {
        const body: { errors: Record<string, string[]> } =
            await response.json();

        throw new ValidationError(Object.values(body.errors).flat());
    }

    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    return response.json();
}
