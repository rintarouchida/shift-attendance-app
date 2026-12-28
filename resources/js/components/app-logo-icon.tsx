import type { SVGAttributes } from 'react';

/** カレンダー（シフト）と時計（出退勤）を組み合わせたアイコン。public の favicon も同じ図柄。 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M12.5 2A2 2 0 0 1 14.5 4V6H25.5V4A2 2 0 0 1 29.5 4V6H31A5 5 0 0 1 36 11V33A5 5 0 0 1 31 38H9A5 5 0 0 1 4 33V11A5 5 0 0 1 9 6H10.5V4A2 2 0 0 1 12.5 2ZM20 12A10.5 10.5 0 1 0 20 33A10.5 10.5 0 1 0 20 12Z"
            />
            <path
                d="M20 16.5V22.5L24.5 25"
                fill="none"
                stroke="currentColor"
                strokeWidth="3"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}
