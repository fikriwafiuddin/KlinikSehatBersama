import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { EmptyState } from '@/components/clinic/empty-state';

export type Column<T> = {
    key: string;
    header: string;
    cell: (row: T) => ReactNode;
    className?: string;
    align?: 'left' | 'center' | 'right';
};

const alignClasses = {
    left: 'text-left',
    center: 'text-center',
    right: 'text-right',
};

/**
 * Simple typed table built on the shadcn Table primitives.
 */
export function DataTable<T>({
    columns,
    rows,
    rowKey,
    emptyTitle,
    emptyDescription,
    emptyAction,
}: {
    columns: Column<T>[];
    rows: T[];
    rowKey: (row: T) => string | number;
    emptyTitle?: string;
    emptyDescription?: string;
    emptyAction?: ReactNode;
}) {
    if (rows.length === 0) {
        return (
            <EmptyState
                title={emptyTitle}
                description={emptyDescription}
                action={emptyAction}
            />
        );
    }

    return (
        <div className="overflow-hidden rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        {columns.map((column) => (
                            <TableHead
                                key={column.key}
                                className={cn(
                                    alignClasses[column.align ?? 'left'],
                                    column.className,
                                )}
                            >
                                {column.header}
                            </TableHead>
                        ))}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map((row) => (
                        <TableRow key={rowKey(row)}>
                            {columns.map((column) => (
                                <TableCell
                                    key={column.key}
                                    className={cn(
                                        alignClasses[column.align ?? 'left'],
                                        column.className,
                                    )}
                                >
                                    {column.cell(row)}
                                </TableCell>
                            ))}
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}
