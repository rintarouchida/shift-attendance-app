import { usePage } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';

export default function FlashMessage() {
    const { flash } = usePage().props;

    return flash ? (
        <Alert role="status">
            <CheckCircle2 />
            <AlertDescription>{flash}</AlertDescription>
        </Alert>
    ) : null;
}
