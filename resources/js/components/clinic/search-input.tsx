import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

/**
 * Search box that reloads the index page with the `q` query parameter.
 */
export function SearchInput({
    action,
    defaultValue = '',
    placeholder = 'Cari...',
}: {
    action: string;
    defaultValue?: string;
    placeholder?: string;
}) {
    const [query, setQuery] = useState(defaultValue);

    const submit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            action,
            { q: query || null },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <form
            onSubmit={submit}
            className="flex w-full max-w-sm items-center gap-2"
        >
            <div className="relative flex-1">
                <Search className="absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    name="q"
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                    placeholder={placeholder}
                    className="pl-8"
                />
            </div>
            <Button type="submit" variant="secondary">
                Cari
            </Button>
        </form>
    );
}
