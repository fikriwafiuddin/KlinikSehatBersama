import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';

/**
 * Confirmation dialog for destructive actions. The confirm button sends the
 * request with the given HTTP method and method spoofing for PUT/DELETE.
 */
export function ConfirmDialog({
    trigger,
    title,
    description,
    confirmLabel = 'Hapus',
    href,
    method = 'delete',
    children,
}: {
    trigger: ReactNode;
    title: string;
    description: string;
    confirmLabel?: string;
    href: string;
    method?: 'post' | 'put' | 'patch' | 'delete';
    children?: ReactNode;
}) {
    const confirm = () => {
        router.visit(href, { method });
    };

    return (
        <AlertDialog>
            <AlertDialogTrigger asChild>{trigger}</AlertDialogTrigger>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{title}</AlertDialogTitle>
                    <AlertDialogDescription>
                        {description}
                    </AlertDialogDescription>
                </AlertDialogHeader>
                {children}
                <AlertDialogFooter>
                    <AlertDialogCancel>Batal</AlertDialogCancel>
                    <AlertDialogAction asChild>
                        <Button variant="destructive" onClick={confirm}>
                            {confirmLabel}
                        </Button>
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
