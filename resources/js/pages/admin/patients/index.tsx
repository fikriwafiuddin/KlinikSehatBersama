import { Head, Link } from "@inertiajs/react";
import { Pencil, Plus, Trash2 } from "lucide-react";
import { ConfirmDialog } from "@/components/clinic/confirm-dialog";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { PageHeader } from "@/components/clinic/page-header";
import { Pagination } from "@/components/clinic/pagination";
import { SearchInput } from "@/components/clinic/search-input";
import { Button } from "@/components/ui/button";
import { formatDate } from "@/lib/format";
import { create, destroy, edit, index } from "@/routes/admin/patients";
import type { Paginated, Patient } from "@/types";

type Props = {
    patients: Paginated<Patient>;
    filters: { q: string };
};

export default function PatientsIndex({ patients, filters }: Props) {
    const columns: Column<Patient>[] = [
        {
            key: "nik",
            header: "NIK",
            cell: (patient) => (
                <span className="font-mono text-xs">{patient.nik}</span>
            ),
        },
        {
            key: "nama",
            header: "Nama",
            cell: (patient) => (
                <span className="font-medium">{patient.nama}</span>
            ),
        },
        {
            key: "tanggal_lahir",
            header: "Tanggal Lahir",
            cell: (patient) => formatDate(patient.tanggal_lahir),
        },
        {
            key: "no_tlp",
            header: "No. Telepon",
            cell: (patient) => patient.no_tlp ?? "-",
        },
        {
            key: "alamat",
            header: "Alamat",
            cell: (patient) => (
                <span
                    className="block max-w-xs truncate"
                    title={patient.alamat ?? undefined}
                >
                    {patient.alamat ?? "-"}
                </span>
            ),
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (patient) => (
                <div className="flex justify-end gap-1">
                    <Button variant="ghost" size="icon-sm" asChild>
                        <Link href={edit(patient.id)} aria-label="Edit pasien">
                            <Pencil />
                        </Link>
                    </Button>
                    <ConfirmDialog
                        trigger={
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                className="text-destructive hover:text-destructive"
                                aria-label="Hapus pasien"
                            >
                                <Trash2 />
                            </Button>
                        }
                        title="Hapus pasien?"
                        description={`Data pasien ${patient.nama} akan dihapus permanen.`}
                        href={destroy(patient.id).url}
                    />
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Pasien" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Pasien"
                    description="Kelola data pasien dan polis asuransinya."
                    actions={
                        <Button asChild>
                            <Link href={create()}>
                                <Plus />
                                Tambah Pasien
                            </Link>
                        </Button>
                    }
                />

                <div className="space-y-4">
                    <SearchInput
                        action={index().url}
                        defaultValue={filters.q}
                        placeholder="Cari NIK atau nama..."
                    />
                    <ErrorAlert keys={["pasien"]} />
                    <DataTable
                        columns={columns}
                        rows={patients.data}
                        rowKey={(patient) => patient.id}
                        emptyTitle="Belum ada pasien"
                        emptyDescription="Tambahkan pasien baru untuk memulai pendaftaran."
                        emptyAction={
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus />
                                    Tambah Pasien
                                </Link>
                            </Button>
                        }
                    />
                    {patients.data.length > 0 && (
                        <Pagination paginated={patients} />
                    )}
                </div>
            </div>
        </>
    );
}

PatientsIndex.layout = {
    breadcrumbs: [{ title: "Pasien", href: index().url }],
};
