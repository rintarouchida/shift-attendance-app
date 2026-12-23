import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';

type Href = NonNullable<InertiaLinkProps['href']>;

type Props = {
    label: string;
    unit?: '週' | '月';
    previous: Href;
    next: Href;
};

export default function PeriodNavigation({
    label,
    unit = '週',
    previous,
    next,
}: Props) {
    return (
        <div className="flex items-center gap-2">
            <Button variant="outline" size="icon" asChild>
                <Link href={previous} aria-label={`前の${unit}`}>
                    <ChevronLeft />
                </Link>
            </Button>
            <h2 className="text-lg font-semibold">{label}</h2>
            <Button variant="outline" size="icon" asChild>
                <Link href={next} aria-label={`次の${unit}`}>
                    <ChevronRight />
                </Link>
            </Button>
        </div>
    );
}
