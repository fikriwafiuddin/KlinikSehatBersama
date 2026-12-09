import { Head, Link, router } from "@inertiajs/react";
import { ClipboardList, Eye, Printer, Receipt } from "lucide-react";
import { useState } from "react";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { Money } from "@/components/clinic/money";
import { PageHeader } from "@/components/clinic/page-header";
import { Pagination } from "@/components/clinic/pagination";
import { StatusBadge } from "@/components/clinic/status-badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { cn } from "@/lib/utils";
import { formatDate } from "@/lib/format";
import { index, receipt, show, usage } from "@/routes/cashier/bills";
import type { BillFilters, Paginated, Visit } from "@/types";

type Props = {
    visits: Paginated<Visit>;
    filters: BillFilters;
    counts: { belum_ditagih: number; terbuka: number; ditutup: number };
};

const statusFilters = [
    { value: "", label: "Semua" },
    { value: "belum ditagih", label: "Belum Ditagih" },
    { value: "terbuka", label: "Terbuka" },
    { value: "ditutup", label: "Ditutup" },
];

export default function BillsIndex({ visits, filters, counts }: Props) {
    const [q, setQ] = useState(filters.q);
    const [tanggal, setTanggal] = useState(filters.tanggal);
    const [status, setStatus] = useState(filters.status);

    const apply = (overrides: Partial<BillFilters> = {}) => {
        const next = { q, tanggal, status, ...overrides };

        setQ(next.q);
        setTanggal(next.tanggal);
        setStatus(next.status);

        router.get(
            index().url,
            {
                q: next.q || null,
                tanggal: next.tanggal || null,
                status: next.status || null,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const columns: Column<Visit>[] = [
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
            key: "total",
            header: "Total",
            align: "right",
            cell: (visit) =>
                visit.bill ? (
                    <Money value={visit.bill.total_biaya} />
                ) : (
                    <span className="text-muted-foreground">
                        Belum dihitung
                    </span>
                ),
        },
        {
            key: "status",
            header: "Tagihan",
            cell: (visit) =>
                visit.bill ? (
                    <StatusBadge status={visit.bill.status} />
                ) : (
                    <StatusBadge status="diajukan" label="Belum Ditagih" />
                ),
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (visit) => (
                <div className="flex justify-end gap-1">
                    <Button size="sm" variant="outline" asChild>
                        <Link href={show(visit.id)}>
                            <Eye />
                            {visit.bill ? "Buka Tagihan" : "Hitung Tagihan"}
                        </Link>
                    </Button>
                    {visit.bill?.status === "ditutup" && (
                        <>
                            <Button
                                size="icon-sm"
                                variant="ghost"
                                asChild
                                title="Cetak Struk"
                            >
                                <a
                                    href={receipt(visit.bill.id).url}
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <Printer />
                                </a>
                            </Button>
                            <Button
                                size="icon-sm"
                                variant="ghost"
                                asChild
                                title="Cetak Catatan Pemakaian"
                            >
                                <a
                                    href={usage(visit.bill.id).url}
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <ClipboardList />
                                </a>
                            </Button>
                        </>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Tagihan & Pembayaran" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Tagihan & Pembayaran"
                    description="Kunjungan yang sudah selesai diperiksa. Hitung tagihan, terima pembayaran tunai atau asuransi, lalu tutup transaksi."
                />

                <div className="mb-4 grid gap-4 sm:grid-cols-3">
                    <StatCard
                        label="Belum Ditagih"
                        value={counts.belum_ditagih}
                        tone="text-amber-600"
                        active={status === "belum ditagih"}
                        onClick={() => apply({ status: "belum ditagih" })}
                    />
                    <StatCard
                        label="Terbuka"
                        value={counts.terbuka}
                        tone="text-blue-600"
                        active={status === "terbuka"}
                        onClick={() => apply({ status: "terbuka" })}
                    />
                    <StatCard
                        label="Ditutup"
                        value={counts.ditutup}
                        tone="text-emerald-600"
                        active={status === "ditutup"}
                        onClick={() => apply({ status: "ditutup" })}
                    />
                </div>

                <div className="space-y-4">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply();
                        }}
                        className="flex flex-wrap items-center gap-2"
                    >
                        <Input
                            placeholder="Cari NIK, nama pasien, atau nomor antrean..."
                            value={q}
                            onChange={(event) => setQ(event.target.value)}
                            className="w-full sm:w-72"
                        />
                        <Input
                            type="date"
                            value={tanggal}
                            onChange={(event) => setTanggal(event.target.value)}
                            className="w-40"
                            aria-label="Tanggal kunjungan"
                        />
                        <div className="flex items-center gap-1 rounded-md border p-1">
                            {statusFilters.map((option) => (
                                <button
                                    key={option.value}
                                    type="button"
                                    onClick={() =>
                                        apply({ status: option.value })
                                    }
                                    className={cn(
                                        "rounded px-3 py-1 text-sm transition-colors",
                                        status === option.value
                                            ? "bg-primary text-primary-foreground"
                                            : "text-muted-foreground hover:bg-accent",
                                    )}
                                >
                                    {option.label}
                                </button>
                            ))}
                        </div>
                        <Button type="submit" variant="secondary">
                            Terapkan
                        </Button>
                    </form>

                    <DataTable
                        columns={columns}
                        rows={visits.data.reverse()}
                        rowKey={(visit) => visit.id}
                        emptyTitle="Belum ada kunjungan selesai"
                        emptyDescription="Kunjungan muncul di sini setelah dokter menyelesaikan pemeriksaan."
                    />
                    {visits.data.length > 0 && (
                        <Pagination paginated={visits} />
                    )}
                </div>
            </div>
        </>
    );
}

function StatCard({
    label,
    value,
    tone,
    active,
    onClick,
}: {
    label: string;
    value: number;
    tone: string;
    active: boolean;
    onClick: () => void;
}) {
    return (
        <button type="button" onClick={onClick} className="text-left">
            <Card
                className={cn(
                    "transition-colors",
                    active && "border-primary ring-1 ring-primary",
                )}
            >
                <CardContent className="flex items-center gap-4">
                    <div className="flex size-10 items-center justify-center rounded-full bg-muted">
                        <Receipt className={`size-5 ${tone}`} />
                    </div>
                    <div>
                        <p className="text-2xl font-semibold tabular-nums">
                            {value}
                        </p>
                        <p className="text-xs text-muted-foreground">{label}</p>
                    </div>
                </CardContent>
            </Card>
        </button>
    );
}

BillsIndex.layout = {
    breadcrumbs: [{ title: "Tagihan & Pembayaran", href: index().url }],
};
