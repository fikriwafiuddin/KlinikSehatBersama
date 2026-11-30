import { cn } from '@/lib/utils';
import { formatRupiah } from '@/lib/format';

/**
 * Formatted rupiah amount with tabular numerals for aligned columns.
 */
export function Money({
    value,
    className,
}: {
    value: number | null | undefined;
    className?: string;
}) {
    return (
        <span className={cn('tabular-nums', className)}>
            {formatRupiah(value)}
        </span>
    );
}
