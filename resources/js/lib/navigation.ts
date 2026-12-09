import {
    CalendarClock,
    ClipboardCheck,
    ClipboardList,
    FlaskConical,
    LayoutGrid,
    Pill,
    Settings,
    Stethoscope,
    UserRoundCog,
    Users,
    Wallet,
} from 'lucide-react';
import { dashboard } from '@/routes';
import { index as billsIndex } from '@/routes/cashier/bills';
import { index as queueIndex } from '@/routes/doctor/queue';
import { index as actionsIndex } from '@/routes/admin/actions';
import { index as attendanceIndex } from '@/routes/admin/attendance';
import { index as diagnosesIndex } from '@/routes/admin/diagnoses';
import { index as doctorsIndex } from '@/routes/admin/doctors';
import { index as medicinesIndex } from '@/routes/admin/medicines';
import { index as patientsIndex } from '@/routes/admin/patients';
import { index as settingsIndex } from '@/routes/admin/settings';
import { index as usersIndex } from '@/routes/admin/users';
import { index as visitsIndex } from '@/routes/admin/visits';
import type { NavGroup, UserRole } from '@/types';

/**
 * Build the sidebar groups for the given role. Users without a role only
 * see the dashboard. Hrefs for phases that are not implemented yet are
 * plain paths and are replaced by Wayfinder helpers as the routes land.
 */
export function buildNavGroups(peran: UserRole | null): NavGroup[] {
    const mainGroup: NavGroup = {
        title: 'Platform',
        items: [{ title: 'Dashboard', href: dashboard(), icon: LayoutGrid }],
    };

    const roleGroups: Record<UserRole, NavGroup[]> = {
        admin: [
            {
                title: 'Administrasi',
                items: [
                    {
                        title: 'Pasien',
                        href: patientsIndex().url,
                        icon: Users,
                    },
                    {
                        title: 'Pendaftaran',
                        href: visitsIndex().url,
                        icon: ClipboardList,
                    },
                    {
                        title: 'Kehadiran Dokter',
                        href: attendanceIndex().url,
                        icon: CalendarClock,
                    },
                ],
            },
            {
                title: 'Master Data',
                items: [
                    {
                        title: 'Dokter & Jadwal',
                        href: doctorsIndex().url,
                        icon: Stethoscope,
                    },
                    {
                        title: 'Tindakan',
                        href: actionsIndex().url,
                        icon: FlaskConical,
                    },
                    {
                        title: 'Diagnosis',
                        href: diagnosesIndex().url,
                        icon: ClipboardCheck,
                    },
                    {
                        title: 'Obat',
                        href: medicinesIndex().url,
                        icon: Pill,
                    },
                    {
                        title: 'Pengguna',
                        href: usersIndex().url,
                        icon: UserRoundCog,
                    },
                    {
                        title: 'Pengaturan',
                        href: settingsIndex().url,
                        icon: Settings,
                    },
                ],
            },
        ],
        dokter: [
            {
                title: 'Dokter',
                items: [
                    {
                        title: 'Antrean Saya',
                        href: queueIndex().url,
                        icon: Stethoscope,
                    },
                ],
            },
        ],
        kasir: [
            {
                title: 'Kasir',
                items: [
                    {
                        title: 'Tagihan & Pembayaran',
                        href: billsIndex().url,
                        icon: Wallet,
                    },
                ],
            },
        ],
    };

    if (peran === null) {
        return [mainGroup];
    }

    return [mainGroup, ...roleGroups[peran]];
}
