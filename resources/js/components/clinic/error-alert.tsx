import { usePage } from '@inertiajs/react';
import { AlertBox } from '@/components/clinic/alert-box';

/**
 * Shows errors raised outside a specific input (for example by the service
 * layer) for the given error-bag keys.
 */
export function ErrorAlert({
    keys,
    className,
}: {
    keys: string[];
    className?: string;
}) {
    const { errors } = usePage().props;

    const messages = keys.flatMap((key) => {
        const message = errors[key];

        return typeof message === 'string' ? [message] : [];
    });

    if (messages.length === 0) {
        return null;
    }

    return (
        <AlertBox tone="danger" title="Terjadi kesalahan" className={className}>
            <ul className="list-disc space-y-1 pl-4">
                {messages.map((message) => (
                    <li key={message}>{message}</li>
                ))}
            </ul>
        </AlertBox>
    );
}
