import { Inbox, type LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

/**
 * Placeholder shown when a list has no rows.
 */
export function EmptyState({
    title = 'Belum ada data',
    description,
    icon: Icon = Inbox,
    action,
}: {
    title?: string;
    description?: string;
    icon?: LucideIcon;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed p-10 text-center">
            <Icon className="size-8 text-muted-foreground" />
            <p className="font-medium">{title}</p>
            {description && (
                <p className="text-sm text-muted-foreground">{description}</p>
            )}
            {action && <div className="mt-2">{action}</div>}
        </div>
    );
}
