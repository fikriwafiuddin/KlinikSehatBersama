import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

/**
 * Prev/next navigation and summary for a Laravel paginator payload.
 */
export function Pagination<T>({
    paginated,
    className,
}: {
    paginated: Paginated<T>;
    className?: string;
}) {
    const previousUrl = paginated.prev_page_url;
    const nextUrl = paginated.next_page_url;

    return (
        <div
            className={`flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between ${className ?? ''}`}
        >
            <p className="text-sm text-muted-foreground">
                Menampilkan {paginated.from ?? 0}–{paginated.to ?? 0} dari{' '}
                {paginated.total} data
            </p>
            <div className="flex items-center gap-2">
                {previousUrl ? (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={previousUrl} preserveScroll preserveState>
                            <ChevronLeft />
                            Sebelumnya
                        </Link>
                    </Button>
                ) : (
                    <Button variant="outline" size="sm" disabled>
                        <ChevronLeft />
                        Sebelumnya
                    </Button>
                )}
                {nextUrl ? (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={nextUrl} preserveScroll preserveState>
                            Berikutnya
                            <ChevronRight />
                        </Link>
                    </Button>
                ) : (
                    <Button variant="outline" size="sm" disabled>
                        Berikutnya
                        <ChevronRight />
                    </Button>
                )}
            </div>
        </div>
    );
}
