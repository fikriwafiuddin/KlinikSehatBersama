import { Form, Head, Link } from "@inertiajs/react";
import { Eye, Stethoscope, UserRound, Users } from "lucide-react";
import QueueController from "@/actions/App/Http/Controllers/Doctor/QueueController";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { PageHeader } from "@/components/clinic/page-header";
import { StatusBadge } from "@/components/clinic/status-badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { formatDate } from "@/lib/format";
import { index } from "@/routes/doctor/queue";
import { show } from "@/routes/doctor/visits";
import type { Visit } from "@/types";

type Props = {
    visits: Visit[];
    counts: { menunggu: number; diperiksa: number; selesai: number };
};

export default function DoctorQueue({ visits, counts }: Props) {
    const current = visits
        .reverse()
        .find((visit) => visit.status === "sedang diperiksa");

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
            key: "status",
            header: "Status",
            cell: (visit) => <StatusBadge status={visit.status} />,
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (visit) => (
                <div className="flex justify-end gap-2">
                    {visit.status === "terdaftar" && (
                        <Form
                            {...QueueController.call.form()}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="id_kunjungan"
                                        value={visit.id}
                                    />
                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        <Stethoscope />
                                        Panggil
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                    {visit.status !== "terdaftar" && (
                        <Button size="sm" variant="outline" asChild>
                            <Link href={show(visit.id)}>
                                <Eye />
                                {visit.status === "sedang diperiksa"
                                    ? "Lanjutkan"
                                    : "Lihat"}
                            </Link>
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Antrean Saya" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Antrean Saya"
                    description={`Daftar pasien Anda untuk ${formatDate(visits[0]?.tanggal ?? new Date().toISOString().slice(0, 10))}.`}
                    actions={
                        <Form
                            {...QueueController.call.form()}
                            options={{ preserveScroll: true }}
                            className="w-full sm:w-auto"
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    size="lg"
                                    disabled={
                                        processing || counts.menunggu === 0
                                    }
                                    data-test="call-next-button"
                                >
                                    <Stethoscope />
                                    Panggil Pasien Berikutnya
                                </Button>
                            )}
                        </Form>
                    }
                />

                <ErrorAlert keys={["kunjungan"]} />

                <div className="mb-4 grid gap-4 sm:grid-cols-3">
                    <StatCard
                        label="Menunggu"
                        value={counts.menunggu}
                        icon={Users}
                        tone="text-amber-600"
                    />
                    <StatCard
                        label="Sedang Diperiksa"
                        value={counts.diperiksa}
                        icon={UserRound}
                        tone="text-blue-600"
                    />
                    <StatCard
                        label="Selesai Diperiksa"
                        value={counts.selesai}
                        icon={Stethoscope}
                        tone="text-emerald-600"
                    />
                </div>

                {current && (
                    <div className="mb-4 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900/40 dark:bg-blue-950/40 dark:text-blue-100">
                        Sedang memeriksa{" "}
                        <strong>
                            {current.patient?.nama} (antrean{" "}
                            {current.no_antrean})
                        </strong>{" "}
                        —{" "}
                        <Link href={show(current.id)} className="underline">
                            buka form pemeriksaan
                        </Link>
                        .
                    </div>
                )}

                <DataTable
                    columns={columns}
                    rows={visits}
                    rowKey={(visit) => visit.id}
                    emptyTitle="Belum ada pasien hari ini"
                    emptyDescription="Pasien yang didaftarkan admin untuk Anda akan muncul di sini."
                />
            </div>
        </>
    );
}

function StatCard({
    label,
    value,
    icon: Icon,
    tone,
}: {
    label: string;
    value: number;
    icon: typeof Users;
    tone: string;
}) {
    return (
        <Card>
            <CardContent className="flex items-center gap-4">
                <div className="flex size-10 items-center justify-center rounded-full bg-muted">
                    <Icon className={`size-5 ${tone}`} />
                </div>
                <div>
                    <p className="text-2xl font-semibold tabular-nums">
                        {value}
                    </p>
                    <p className="text-xs text-muted-foreground">{label}</p>
                </div>
            </CardContent>
        </Card>
    );
}

DoctorQueue.layout = {
    breadcrumbs: [{ title: "Antrean Saya", href: index().url }],
};
