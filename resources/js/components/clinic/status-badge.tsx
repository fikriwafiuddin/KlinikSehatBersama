import { cn } from '@/lib/utils';
import { Badge } from '@/components/ui/badge';

type Tone = 'neutral' | 'info' | 'success' | 'warning' | 'danger';

const toneClasses: Record<Tone, string> = {
    neutral: 'border-transparent bg-secondary text-secondary-foreground',
    info: 'border-transparent bg-blue-600 text-white',
    success: 'border-transparent bg-emerald-600 text-white',
    warning: 'border-transparent bg-amber-500 text-white',
    danger: 'border-transparent bg-destructive text-white',
};

const statusTones: Record<string, Tone> = {
    // kunjungan
    terdaftar: 'warning',
    'sedang diperiksa': 'info',
    'selesai diperiksa': 'success',
    dibatalkan: 'danger',
    // kehadiran dokter
    hadir: 'success',
    'tidak hadir': 'danger',
    // resep
    'belum ditebus': 'warning',
    'sudah ditebus': 'success',
    // tagihan
    terbuka: 'warning',
    ditutup: 'neutral',
    // pembayaran
    tunai: 'neutral',
    asuransi: 'info',
    // status bayar
    'belum lunas': 'danger',
    'menunggu klaim': 'info',
    lunas: 'success',
    // klaim
    diajukan: 'warning',
    disetujui: 'success',
    ditolak: 'danger',
};

/**
 * Badge that colours Indonesian status values consistently across pages.
 */
export function StatusBadge({
    status,
    label,
    className,
}: {
    status: string;
    label?: string;
    className?: string;
}) {
    const tone = statusTones[status] ?? 'neutral';

    return (
        <Badge className={cn(toneClasses[tone], className)}>
            {label ?? status}
        </Badge>
    );
}
