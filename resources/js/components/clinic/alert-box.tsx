import { AlertCircle, CheckCircle2, Info, TriangleAlert } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';

type AlertTone = 'info' | 'success' | 'warning' | 'danger';

const toneConfig: Record<
    AlertTone,
    { icon: typeof Info; className: string; iconClassName: string }
> = {
    info: {
        icon: Info,
        className:
            'border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-900/40 dark:bg-blue-950/40 dark:text-blue-100',
        iconClassName: 'text-blue-600 dark:text-blue-300',
    },
    success: {
        icon: CheckCircle2,
        className:
            'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/40 dark:bg-emerald-950/40 dark:text-emerald-100',
        iconClassName: 'text-emerald-600 dark:text-emerald-300',
    },
    warning: {
        icon: TriangleAlert,
        className:
            'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/40 dark:text-amber-100',
        iconClassName: 'text-amber-600 dark:text-amber-300',
    },
    danger: {
        icon: AlertCircle,
        className:
            'border-red-200 bg-red-50 text-red-900 dark:border-red-900/40 dark:bg-red-950/40 dark:text-red-100',
        iconClassName: 'text-red-600 dark:text-red-300',
    },
};

/**
 * Inline notice used for warnings (out of stock, unpaid balance) and for
 * errors raised by the service layer.
 */
export function AlertBox({
    tone = 'info',
    title,
    children,
    className,
}: {
    tone?: AlertTone;
    title?: string;
    children: ReactNode;
    className?: string;
}) {
    const config = toneConfig[tone];
    const Icon = config.icon;

    return (
        <Alert className={cn(config.className, className)}>
            <Icon className={cn('size-4', config.iconClassName)} />
            {title && <AlertTitle>{title}</AlertTitle>}
            <AlertDescription>{children}</AlertDescription>
        </Alert>
    );
}
