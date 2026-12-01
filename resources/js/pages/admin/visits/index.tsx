import { Form, Head, Link, router } from "@inertiajs/react";
import { Ban, Eye, Plus, Search } from "lucide-react";
import { useState } from "react";
import VisitController from "@/actions/App/Http/Controllers/Admin/VisitController";
import { AlertBox } from "@/components/clinic/alert-box";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { DialogForm } from "@/components/clinic/dialog-form";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { FormField } from "@/components/clinic/form-field";
import { FormSelect } from "@/components/clinic/form-select";
import { PageHeader } from "@/components/clinic/page-header";
import { Pagination } from "@/components/clinic/pagination";
import { StatusBadge } from "@/components/clinic/status-badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { formatDate } from "@/lib/format";
import { create, index, show } from "@/routes/admin/visits";
import type {
    DoctorOption,
    Paginated,
    StatusOption,
    Visit,
    VisitStatusValue,
} from "@/types";

type Props = {
    visits: Paginated<Visit>;
    filters: { q: string; tanggal: string; status: string; id_dokter: string };
    doctors: DoctorOption[];
    statuses: StatusOption[];
};

export default function VisitsIndex({
    visits,
    filters,
    doctors,
    statuses,
}: Props) {
    const [query, setQuery] = useState(filters.q);
    const [tanggal, setTanggal] = useState(filters.tanggal);
    const [status, setStatus] = useState<VisitStatusValue | "">(
        filters.status as VisitStatusValue | "",
    );
    const [idDokter, setIdDokter] = useState(filters.id_dokter);
    const [cancelling, setCancelling] = useState<Visit | null>(null);

    const applyFilters = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            index().url,
            {
                q: query || null,
                tanggal: tanggal || null,
                status: status || null,
                id_dokter: idDokter || null,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const resetFilters = () => {
        setQuery("");
        setTanggal("");
        setStatus("");
        setIdDokter("");
        router.get(index().url, {}, { preserveScroll: true, replace: true });
    };

    const doctorOptions = doctors.map((doctor) => ({
        value: String(doctor.id),
        label: doctor.nama,
    }));

    const statusOptions = statuses.map((item) => ({
        value: item.value,
        label: item.label,
    }));

    const columns: Column<Visit>[] = [
        {
            key: "no_antrean",
            header: "Antrean",
            align: "center",
            cell: (visit) => (
                <span className="font-mono text-base font-semibold">
                    {visit.no_antrean}
                </span>
            ),
        },
        {
            key: "tanggal",
            header: "Tanggal",
            cell: (visit) => formatDate(visit.tanggal),
        },
        {
            key: "pasien",
            header: "Pasien",
            cell: (visit) => (
                <div>
                    <p className="font-medium">{visit.patient?.nama}</p>
                    <p className="font-mono text-xs text-muted-foreground">
                        {visit.patient?.nik}
                    </p>
                </div>
            ),
        },
        {
            key: "dokter",
            header: "Dokter",
            cell: (visit) => visit.doctor?.nama ?? "-",
        },
        {
            key: "status",
            header: "Status",
            cell: (visit) => <StatusBadge status={visit.status} />,
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (visit) => (
                <div className="flex justify-end gap-1">
                    <Button variant="ghost" size="icon-sm" asChild>
                        <Link
                            href={show(visit.id)}
                            aria-label="Lihat kunjungan"
                        >
                            <Eye />
                        </Link>
                    </Button>
                    {visit.status === "terdaftar" && (
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            className="text-destructive hover:text-destructive"
                            aria-label="Batalkan pendaftaran"
                            onClick={() => setCancelling(visit)}
                        >
                            <Ban />
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Pendaftaran" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Pendaftaran Kunjungan"
                    description="Cari pendaftaran berdasarkan NIK, nama pasien, nomor antrean, tanggal, atau status."
                    actions={
                        <Button asChild>
                            <Link href={create()}>
                                <Plus />
                                Daftarkan Pasien
                            </Link>
                        </Button>
                    }
                />

                <div className="space-y-4">
                    <ErrorAlert keys={["kunjungan", "alasan_pembatalan"]} />

                    <form
                        onSubmit={applyFilters}
                        className="grid gap-2 rounded-xl border p-3 sm:grid-cols-2 lg:grid-cols-5"
                    >
                        <div className="relative lg:col-span-2">
                            <Search className="absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={query}
                                onChange={(event) =>
                                    setQuery(event.target.value)
                                }
                                placeholder="NIK, nama, atau nomor antrean"
                                className="pl-8"
                            />
                        </div>
                        <Input
                            type="date"
                            value={tanggal}
                            onChange={(event) => setTanggal(event.target.value)}
                        />
                        <FormSelect
                            name="status"
                            options={statusOptions}
                            value={status || undefined}
                            onValueChange={(value) =>
                                setStatus(value as VisitStatusValue | "")
                            }
                            placeholder="Semua status"
                        />
                        <FormSelect
                            name="id_dokter"
                            options={doctorOptions}
                            value={idDokter || undefined}
                            onValueChange={setIdDokter}
                            placeholder="Semua dokter"
                        />
                        <div className="flex gap-2 sm:col-span-2 lg:col-span-5 lg:justify-end">
                            <Button type="submit" variant="secondary" size="sm">
                                <Search />
                                Terapkan Filter
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={resetFilters}
                            >
                                Reset
                            </Button>
                        </div>
                    </form>

                    <DataTable
                        columns={columns}
                        rows={visits.data}
                        rowKey={(visit) => visit.id}
                        emptyTitle="Tidak ada pendaftaran"
                        emptyDescription="Daftarkan pasien baru atau ubah filter pencarian."
                        emptyAction={
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus />
                                    Daftarkan Pasien
                                </Link>
                            </Button>
                        }
                    />
                    {visits.data.length > 0 && (
                        <Pagination paginated={visits} />
                    )}
                </div>

                <DialogForm
                    open={cancelling !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setCancelling(null);
                        }
                    }}
                    title="Batalkan Pendaftaran"
                    description="Pembatalan hanya dapat dilakukan sebelum pemeriksaan dimulai. Nomor antrean akan dilepas."
                >
                    {cancelling && (
                        <>
                            <AlertBox tone="warning">
                                {cancelling.patient?.nama} (antrean{" "}
                                {cancelling.no_antrean}) pada{" "}
                                {cancelling.doctor?.nama},{" "}
                                {formatDate(cancelling.tanggal)}.
                            </AlertBox>
                            <Form
                                {...VisitController.destroy.form(cancelling.id)}
                                options={{ preserveScroll: true }}
                                onSuccess={() => setCancelling(null)}
                                className="space-y-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <FormField
                                            label="Alasan Pembatalan"
                                            htmlFor="alasan_pembatalan"
                                            error={errors.alasan_pembatalan}
                                            required
                                        >
                                            <Textarea
                                                id="alasan_pembatalan"
                                                name="alasan_pembatalan"
                                                rows={3}
                                                placeholder="Contoh: pasien berhalangan hadir"
                                                required
                                            />
                                        </FormField>
                                        <div className="flex justify-end gap-2">
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                onClick={() =>
                                                    setCancelling(null)
                                                }
                                            >
                                                Batal
                                            </Button>
                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                disabled={processing}
                                            >
                                                <Ban />
                                                Batalkan Pendaftaran
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </>
                    )}
                </DialogForm>
            </div>
        </>
    );
}

VisitsIndex.layout = {
    breadcrumbs: [{ title: "Pendaftaran", href: index().url }],
};
