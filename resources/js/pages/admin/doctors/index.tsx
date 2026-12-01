import { Head, Link } from "@inertiajs/react";
import { Pencil, Plus, Stethoscope, Trash2 } from "lucide-react";
import { ConfirmDialog } from "@/components/clinic/confirm-dialog";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { Money } from "@/components/clinic/money";
import { PageHeader } from "@/components/clinic/page-header";
import { Pagination } from "@/components/clinic/pagination";
import { Button } from "@/components/ui/button";
import { create, destroy, edit, index } from "@/routes/admin/doctors";
import type { Doctor, Paginated } from "@/types";

type Props = {
    doctors: Paginated<Doctor>;
};

export default function DoctorsIndex({ doctors }: Props) {
    const columns: Column<Doctor>[] = [
        {
            key: "nama",
            header: "Nama Dokter",
            cell: (doctor) => (
                <div className="flex items-center gap-3">
                    <div className="flex size-9 items-center justify-center rounded-full bg-primary/10">
                        <Stethoscope className="size-4" />
                    </div>
                    <div>
                        <p className="font-medium">{doctor.nama}</p>
                        <p className="text-xs text-muted-foreground">
                            {doctor.spesialisasi ?? "Umum"}
                        </p>
                    </div>
                </div>
            ),
        },
        {
            key: "biaya_pemeriksaan",
            header: "Biaya Pemeriksaan",
            align: "right",
            cell: (doctor) => <Money value={doctor.biaya_pemeriksaan} />,
        },
        {
            key: "schedules",
            header: "Jadwal",
            cell: (doctor) => (
                <span className="text-sm text-muted-foreground">
                    {doctor.schedules?.length ?? 0} hari/minggu
                </span>
            ),
        },
        {
            key: "visits_count",
            header: "Kunjungan",
            align: "right",
            cell: (doctor) => doctor.visits_count ?? 0,
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (doctor) => (
                <div className="flex justify-end gap-1">
                    <Button variant="ghost" size="icon-sm" asChild>
                        <Link href={edit(doctor.id)} aria-label="Edit dokter">
                            <Pencil />
                        </Link>
                    </Button>
                    <ConfirmDialog
                        trigger={
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                className="text-destructive hover:text-destructive"
                                aria-label="Hapus dokter"
                            >
                                <Trash2 />
                            </Button>
                        }
                        title="Hapus dokter?"
                        description={`Data ${doctor.nama} beserta jadwal praktiknya akan dihapus.`}
                        href={destroy(doctor.id).url}
                    />
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Dokter" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Dokter & Jadwal Praktik"
                    description="Kelola data dokter, tarif pemeriksaan, dan jadwal praktik mingguan."
                    actions={
                        <Button asChild>
                            <Link href={create()}>
                                <Plus />
                                Tambah Dokter
                            </Link>
                        </Button>
                    }
                />

                <div className="space-y-4">
                    <ErrorAlert keys={["dokter", "jadwal"]} />
                    <DataTable
                        columns={columns}
                        rows={doctors.data}
                        rowKey={(doctor) => doctor.id}
                        emptyTitle="Belum ada dokter"
                        emptyDescription="Tambahkan dokter dan jadwal praktiknya agar pasien bisa didaftarkan."
                        emptyAction={
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus />
                                    Tambah Dokter
                                </Link>
                            </Button>
                        }
                    />
                    {doctors.data.length > 0 && (
                        <Pagination paginated={doctors} />
                    )}
                </div>
            </div>
        </>
    );
}

DoctorsIndex.layout = {
    breadcrumbs: [{ title: "Dokter", href: index().url }],
};
