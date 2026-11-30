import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    CalendarClock,
    ClipboardList,
    Clock,
    Receipt,
    Stethoscope,
    UserX,
    Users,
    Wallet,
    type LucideIcon,
} from 'lucide-react';
import Heading from '@/components/heading';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';
import { index as attendanceIndex } from '@/routes/admin/attendance';
import { index as patientsIndex } from '@/routes/admin/patients';
import { index as billsIndex } from '@/routes/cashier/bills';
import { index as queueIndex } from '@/routes/doctor/queue';
import { create as visitsCreate } from '@/routes/admin/visits';
import type { Auth, UserRole } from '@/types';

type QuickLink = {
    title: string;
    description: string;
    href: string;
    icon: LucideIcon;
};

type Stat = {
    key: string;
    label: string;
    icon: LucideIcon;
    tone: string;
};

const roleLabels: Record<UserRole, string> = {
    admin: 'Admin',
    dokter: 'Dokter',
    kasir: 'Kasir',
};

const statDefs: Record<UserRole, Stat[]> = {
    admin: [
        {
            key: 'menunggu',
            label: 'Pasien Menunggu Hari Ini',
            icon: Clock,
            tone: 'text-amber-600',
        },
        {
            key: 'diperiksa',
            label: 'Sedang Diperiksa',
            icon: Stethoscope,
            tone: 'text-blue-600',
        },
        {
            key: 'selesai',
            label: 'Selesai Diperiksa',
            icon: ClipboardList,
            tone: 'text-emerald-600',
        },
        {
            key: 'pasien',
            label: 'Total Pasien',
            icon: Users,
            tone: 'text-foreground',
        },
        {
            key: 'tidak_hadir',
            label: 'Dokter Tidak Hadir Hari Ini',
            icon: UserX,
            tone: 'text-red-600',
        },
    ],
    dokter: [
        {
            key: 'menunggu',
            label: 'Menunggu Dipanggil',
            icon: Clock,
            tone: 'text-amber-600',
        },
        {
            key: 'diperiksa',
            label: 'Sedang Diperiksa',
            icon: Stethoscope,
            tone: 'text-blue-600',
        },
        {
            key: 'selesai',
            label: 'Selesai Diperiksa',
            icon: ClipboardList,
            tone: 'text-emerald-600',
        },
    ],
    kasir: [
        {
            key: 'belum_ditagih',
            label: 'Belum Ditagih',
            icon: Receipt,
            tone: 'text-amber-600',
        },
        {
            key: 'terbuka',
            label: 'Tagihan Terbuka',
            icon: Wallet,
            tone: 'text-blue-600',
        },
        {
            key: 'menunggu_klaim',
            label: 'Klaim Menunggu Keputusan',
            icon: CalendarClock,
            tone: 'text-purple-600',
        },
        {
            key: 'ditutup',
            label: 'Transaksi Ditutup',
            icon: ClipboardList,
            tone: 'text-emerald-600',
        },
    ],
};

const quickLinks: Record<UserRole, QuickLink[]> = {
    admin: [
        {
            title: 'Pasien',
            description:
                'Cari pasien berdasarkan NIK, tambahkan pasien baru, dan kelola polis asuransi.',
            href: patientsIndex().url,
            icon: Users,
        },
        {
            title: 'Daftarkan Pasien',
            description:
                'Pilih dokter dan tanggal kunjungan untuk mendapatkan nomor antrean.',
            href: visitsCreate().url,
            icon: ClipboardList,
        },
        {
            title: 'Kehadiran Dokter',
            description:
                'Ubah status kehadiran dokter dan pindahkan pasien ke dokter pengganti.',
            href: attendanceIndex().url,
            icon: CalendarClock,
        },
    ],
    dokter: [
        {
            title: 'Antrean Saya',
            description:
                'Lihat antrean hari ini, panggil pasien, dan catat pemeriksaan serta resep.',
            href: queueIndex().url,
            icon: Stethoscope,
        },
    ],
    kasir: [
        {
            title: 'Tagihan & Pembayaran',
            description:
                'Hitung tagihan kunjungan, proses pembayaran tunai atau asuransi, dan tutup transaksi.',
            href: billsIndex().url,
            icon: Wallet,
        },
    ],
};

export default function Dashboard({
    peran,
    stats,
}: {
    peran: UserRole | null;
    stats: Record<string, number>;
}) {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title="Dashboard" />
            <div className="px-4 py-6">
                <Heading
                    title={`Selamat datang, ${auth.user.name}`}
                    description="Sistem Informasi Klinik Sehat Bersama"
                />

                {peran === null ? (
                    <Alert variant="destructive" className="max-w-xl">
                        <AlertCircle />
                        <AlertTitle>Belum memiliki peran</AlertTitle>
                        <AlertDescription>
                            Akun Anda belum ditetapkan sebagai Admin, Dokter,
                            atau Kasir. Hubungi administrator klinik untuk
                            mendapatkan akses.
                        </AlertDescription>
                    </Alert>
                ) : (
                    <div className="space-y-6">
                        <div className="flex items-center gap-2">
                            <span className="text-sm text-muted-foreground">
                                Peran Anda:
                            </span>
                            <Badge variant="secondary">
                                {roleLabels[peran]}
                            </Badge>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                            {statDefs[peran].map((stat) => (
                                <Card key={stat.key}>
                                    <CardContent className="flex items-center gap-4">
                                        <div className="flex size-10 items-center justify-center rounded-full bg-muted">
                                            <stat.icon
                                                className={`size-5 ${stat.tone}`}
                                            />
                                        </div>
                                        <div>
                                            <p className="text-2xl font-semibold tabular-nums">
                                                {stats[stat.key] ?? 0}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {stat.label}
                                            </p>
                                        </div>
                                    </CardContent>
                                </Card>
                            ))}
                        </div>

                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {quickLinks[peran].map((link) => (
                                <Card key={link.href}>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <link.icon className="size-4" />
                                            {link.title}
                                        </CardTitle>
                                        <CardDescription>
                                            {link.description}
                                        </CardDescription>
                                    </CardHeader>
                                    <CardContent>
                                        <Button asChild variant="outline">
                                            <Link href={link.href}>Buka</Link>
                                        </Button>
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
