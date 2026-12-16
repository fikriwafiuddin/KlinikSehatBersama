import { Form, Head, Link, setLayoutProps } from "@inertiajs/react";
import { ArrowLeft, Ban } from "lucide-react";
import { useState } from "react";
import VisitController from "@/actions/App/Http/Controllers/Admin/VisitController";
import { AlertBox } from "@/components/clinic/alert-box";
import { DialogForm } from "@/components/clinic/dialog-form";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { Money } from "@/components/clinic/money";
import { PageHeader } from "@/components/clinic/page-header";
import { StatusBadge } from "@/components/clinic/status-badge";
import { Button } from "@/components/ui/button";
import { Textarea } from "@/components/ui/textarea";
import { formatDate, formatDateTime } from "@/lib/format";
import { index } from "@/routes/admin/visits";
import type { Visit } from "@/types";

type Props = {
    visit: Visit;
};

export default function VisitShow({ visit }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: "Pendaftaran", href: index().url },
            {
                title: `${visit.patient?.nama ?? "Kunjungan"} #${
                    visit.no_antrean
                }`,
                href: `/admin/visits/${visit.id}`,
            },
        ],
    });

    const [cancelOpen, setCancelOpen] = useState(false);

    return (
        <>
            <Head title={`Kunjungan ${visit.patient?.nama ?? ""}`} />
            <div className="px-4 py-6">
                <PageHeader
                    title={`${visit.patient?.nama ?? "Pasien"} — Antrean ${visit.no_antrean}`}
                    description={`${formatDate(visit.tanggal)} • ${visit.doctor?.nama ?? "-"}`}
                    actions={
                        <>
                            <StatusBadge status={visit.status} />
                            {visit.status === "terdaftar" && (
                                <Button
                                    variant="destructive"
                                    onClick={() => setCancelOpen(true)}
                                >
                                    <Ban />
                                    Batalkan Pendaftaran
                                </Button>
                            )}
                            <Button variant="outline" asChild>
                                <Link href={index()}>
                                    <ArrowLeft />
                                    Kembali
                                </Link>
                            </Button>
                        </>
                    }
                />

                <ErrorAlert keys={["kunjungan"]} />

                <div className="grid gap-4 lg:grid-cols-3">
                    <div className="space-y-4">
                        <FormCard title="Kunjungan">
                            <dl className="space-y-2 text-sm">
                                <Row label="Nomor Antrean">
                                    <span className="font-mono text-lg font-semibold">
                                        {visit.no_antrean}
                                    </span>
                                </Row>
                                <Row label="Tanggal">
                                    {formatDate(visit.tanggal)}
                                </Row>
                                <Row label="Dokter">
                                    {visit.doctor?.nama ?? "-"}
                                </Row>
                                <Row label="Status">
                                    <StatusBadge status={visit.status} />
                                </Row>
                                {visit.keluhan && (
                                    <Row label="Keluhan Awal">
                                        {visit.keluhan}
                                    </Row>
                                )}
                                {visit.alasan_pembatalan && (
                                    <Row label="Alasan Pembatalan">
                                        {visit.alasan_pembatalan}
                                    </Row>
                                )}
                            </dl>
                        </FormCard>

                        <FormCard title="Data Pasien">
                            <dl className="space-y-2 text-sm">
                                <Row label="Nama">{visit.patient?.nama}</Row>
                                <Row label="NIK">
                                    <span className="font-mono">
                                        {visit.patient?.nik}
                                    </span>
                                </Row>
                                <Row label="Tanggal Lahir">
                                    {formatDate(visit.patient?.tanggal_lahir)}
                                </Row>
                                <Row label="No. Telepon">
                                    {visit.patient?.no_tlp ?? "-"}
                                </Row>
                                <Row label="Alamat">
                                    {visit.patient?.alamat ?? "-"}
                                </Row>
                            </dl>
                        </FormCard>

                        {(visit.transfers?.length ?? 0) > 0 && (
                            <FormCard
                                title="Riwayat Pemindahan"
                                description="Dokter asal → dokter tujuan."
                            >
                                <ul className="space-y-3 text-sm">
                                    {visit.transfers?.map((transfer) => (
                                        <li
                                            key={transfer.id}
                                            className="rounded-md border p-3"
                                        >
                                            <p className="font-medium">
                                                {transfer.from_doctor?.nama} →{" "}
                                                {transfer.to_doctor?.nama}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {formatDateTime(transfer.waktu)}{" "}
                                                • {transfer.alasan}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            </FormCard>
                        )}
                    </div>

                    <div className="space-y-4 lg:col-span-2">
                        <FormCard
                            title="Pemeriksaan"
                            description="Dicatat oleh dokter saat kunjungan berlangsung."
                        >
                            {visit.status === "terdaftar" ? (
                                <AlertBox tone="info">
                                    Pasien masih menunggu dipanggil. Data
                                    pemeriksaan akan muncul setelah dokter
                                    memeriksa.
                                </AlertBox>
                            ) : (
                                <div className="space-y-4 text-sm">
                                    <div>
                                        <p className="font-medium text-muted-foreground">
                                            Keluhan
                                        </p>
                                        <p className="mt-1 whitespace-pre-wrap">
                                            {visit.keluhan ?? "-"}
                                        </p>
                                    </div>
                                    <div>
                                        <p className="font-medium text-muted-foreground">
                                            Hasil Pemeriksaan
                                        </p>
                                        <p className="mt-1 whitespace-pre-wrap">
                                            {visit.hasil_pemeriksaan ?? "-"}
                                        </p>
                                    </div>
                                    {visit.catatan_tambahan && (
                                        <div>
                                            <p className="font-medium text-muted-foreground">
                                                Catatan Tambahan
                                            </p>
                                            <p className="mt-1 whitespace-pre-wrap">
                                                {visit.catatan_tambahan}
                                            </p>
                                        </div>
                                    )}

                                    <div>
                                        <p className="mb-2 font-medium text-muted-foreground">
                                            Diagnosis
                                        </p>
                                        {(visit.diagnoses?.length ?? 0) ===
                                        0 ? (
                                            <span className="text-muted-foreground">
                                                Belum ada diagnosis.
                                            </span>
                                        ) : (
                                            <ul className="space-y-1">
                                                {visit.diagnoses?.map(
                                                    (diagnosis) => (
                                                        <li
                                                            key={diagnosis.id}
                                                            className="flex items-center gap-2"
                                                        >
                                                            <span className="rounded bg-muted px-1.5 py-0.5 font-mono text-xs">
                                                                {
                                                                    diagnosis.kode_diagnosis
                                                                }
                                                            </span>
                                                            {
                                                                diagnosis.nama_diagnosis
                                                            }
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        )}
                                    </div>

                                    <div>
                                        <p className="mb-2 font-medium text-muted-foreground">
                                            Tindakan
                                        </p>
                                        {(visit.actions?.length ?? 0) === 0 ? (
                                            <span className="text-muted-foreground">
                                                Tidak ada tindakan.
                                            </span>
                                        ) : (
                                            <ul className="divide-y rounded-md border">
                                                {visit.actions?.map(
                                                    (action) => (
                                                        <li
                                                            key={action.id}
                                                            className="flex items-center justify-between p-2"
                                                        >
                                                            <span>
                                                                {
                                                                    action
                                                                        .medical_action
                                                                        ?.nama_tindakan
                                                                }{" "}
                                                                ×{" "}
                                                                {action.jumlah}
                                                            </span>
                                                            <Money
                                                                value={
                                                                    action.biaya
                                                                }
                                                            />
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        )}
                                    </div>
                                </div>
                            )}
                        </FormCard>

                        <FormCard title="Resep">
                            {!visit.prescription ? (
                                <span className="text-sm text-muted-foreground">
                                    Belum ada resep.
                                </span>
                            ) : (
                                <div className="space-y-3">
                                    <StatusBadge
                                        status={visit.prescription.status}
                                    />
                                    <ul className="divide-y rounded-md border text-sm">
                                        {visit.prescription.items?.map(
                                            (item) => (
                                                <li
                                                    key={item.id}
                                                    className="flex items-center justify-between gap-3 p-2"
                                                >
                                                    <div>
                                                        <p className="font-medium">
                                                            {item.medicine
                                                                ?.nama_obat ??
                                                                "Obat"}{" "}
                                                            × {item.jumlah}
                                                        </p>
                                                        <p className="text-muted-foreground">
                                                            {item.aturan_pakai}
                                                            {!item.stok_cukup && (
                                                                <span className="ml-2 text-destructive">
                                                                    • Stok tidak
                                                                    cukup
                                                                </span>
                                                            )}
                                                        </p>
                                                    </div>
                                                    <Money
                                                        value={
                                                            item.harga_obat *
                                                            item.jumlah
                                                        }
                                                    />
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                </div>
                            )}
                        </FormCard>

                        <FormCard title="Tagihan">
                            {!visit.bill ? (
                                <span className="text-sm text-muted-foreground">
                                    Belum ada tagihan. Tagihan dihitung kasir
                                    setelah pemeriksaan selesai.
                                </span>
                            ) : (
                                <div className="flex items-center justify-between text-sm">
                                    <StatusBadge status={visit.bill.status} />
                                    <Money value={visit.bill.total_biaya} />
                                </div>
                            )}
                        </FormCard>
                    </div>
                </div>

                <DialogForm
                    open={cancelOpen}
                    onOpenChange={setCancelOpen}
                    title="Batalkan Pendaftaran"
                    description="Pembatalan hanya dapat dilakukan sebelum pemeriksaan dimulai."
                >
                    <Form
                        {...VisitController.destroy.form(visit.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setCancelOpen(false)}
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
                                        required
                                    />
                                </FormField>
                                <div className="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        onClick={() => setCancelOpen(false)}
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
                </DialogForm>
            </div>
        </>
    );
}

function Row({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="flex justify-between gap-4">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="text-right">{children}</dd>
        </div>
    );
}
