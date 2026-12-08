import { Form, Head, Link, setLayoutProps } from "@inertiajs/react";
import {
    ArrowLeft,
    Banknote,
    Calculator,
    ClipboardList,
    Lock,
    Printer,
    Save,
    ShieldCheck,
} from "lucide-react";
import { useState } from "react";
import BillController from "@/actions/App/Http/Controllers/Cashier/BillController";
import PaymentController from "@/actions/App/Http/Controllers/Cashier/PaymentController";
import { AlertBox } from "@/components/clinic/alert-box";
import { ConfirmDialog } from "@/components/clinic/confirm-dialog";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { DialogForm } from "@/components/clinic/dialog-form";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { FormSelect } from "@/components/clinic/form-select";
import { Money } from "@/components/clinic/money";
import { PageHeader } from "@/components/clinic/page-header";
import { StatusBadge } from "@/components/clinic/status-badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { formatDate, formatDateTime } from "@/lib/format";
import { index, receipt, usage } from "@/routes/cashier/bills";
import type {
    BillItem,
    BillSummary,
    Payment,
    SelectOption,
    Visit,
} from "@/types";

type Props = {
    visit: Visit;
    summary: BillSummary | null;
};

export default function BillShow({ visit, summary }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: "Tagihan & Pembayaran", href: index().url },
            {
                title: `${visit.patient?.nama ?? "Pasien"} #${
                    visit.no_antrean
                }`,
                href: `/cashier/visits/${visit.id}/bill`,
            },
        ],
    });

    const [cashOpen, setCashOpen] = useState(false);
    const [insuranceOpen, setInsuranceOpen] = useState(false);
    const [closeOpen, setCloseOpen] = useState(false);

    const bill = visit.bill ?? null;
    const pendingClaim =
        bill?.payments?.find((payment) => payment.claim?.status === "diajukan")
            ?.claim ?? null;
    const unpaid = summary?.sisa_pasien ?? 0;

    const itemColumns: Column<BillItem>[] = [
        {
            key: "nama",
            header: "Komponen Biaya",
            cell: (item) => (
                <div>
                    <p className="font-medium">{item.nama_biaya}</p>
                    <p className="text-xs text-muted-foreground">
                        {item.jenis_biaya}
                    </p>
                </div>
            ),
        },
        {
            key: "nominal",
            header: "Nominal",
            align: "right",
            cell: (item) => <Money value={item.nominal} />,
        },
        {
            key: "asuransi",
            header: "Ditanggung Asuransi",
            align: "right",
            cell: (item) => <Money value={item.ditanggung_asuransi} />,
        },
        {
            key: "pasien",
            header: "Ditanggung Pasien",
            align: "right",
            cell: (item) => <Money value={item.ditanggung_pasien} />,
        },
        {
            key: "status",
            header: "Status Bayar",
            cell: (item) => <StatusBadge status={item.status_bayar} />,
        },
    ];

    const paymentColumns: Column<Payment>[] = [
        {
            key: "metode",
            header: "Metode",
            cell: (payment) => <StatusBadge status={payment.metode} />,
        },
        {
            key: "jumlah",
            header: "Jumlah",
            align: "right",
            cell: (payment) => <Money value={payment.jumlah} />,
        },
        {
            key: "status",
            header: "Status",
            cell: (payment) => <StatusBadge status={payment.status} />,
        },
        {
            key: "klaim",
            header: "Klaim",
            cell: (payment) =>
                payment.claim ? (
                    <div className="space-y-1">
                        <StatusBadge status={payment.claim.status} />
                        <p className="text-xs text-muted-foreground">
                            {payment.claim.policy?.perusahaan ?? "Polis"}
                            {payment.claim.jumlah_disetujui !== null
                                ? ` • disetujui ${payment.claim.jumlah_disetujui.toLocaleString("id-ID")}`
                                : ""}
                        </p>
                        {payment.claim.catatan && (
                            <p className="text-xs text-muted-foreground">
                                {payment.claim.catatan}
                            </p>
                        )}
                    </div>
                ) : (
                    <span className="text-muted-foreground">-</span>
                ),
        },
        {
            key: "waktu",
            header: "Waktu",
            cell: (payment) => (
                <span className="text-sm text-muted-foreground">
                    {formatDateTime(payment.created_at)}
                </span>
            ),
        },
    ];

    const policyOptions: SelectOption[] = (visit.patient?.policies ?? []).map(
        (policy) => ({
            value: String(policy.id),
            label: `${policy.no_polis} — ${policy.perusahaan} (${policy.persen_tanggungan}%)`,
        }),
    );

    return (
        <>
            <Head title={`Tagihan ${visit.patient?.nama ?? ""}`} />
            <div className="px-4 py-6">
                <PageHeader
                    title={`${visit.patient?.nama ?? "Pasien"} — Tagihan Kunjungan`}
                    description={`${formatDate(visit.tanggal)} • ${visit.doctor?.nama ?? ""} • Antrean ${visit.no_antrean}`}
                    actions={
                        <>
                            {bill ? (
                                <StatusBadge status={bill.status} />
                            ) : (
                                <StatusBadge
                                    status="diajukan"
                                    label="Belum Ditagih"
                                />
                            )}
                            <Button variant="outline" asChild>
                                <Link href={index().url}>
                                    <ArrowLeft />
                                    Kembali
                                </Link>
                            </Button>
                        </>
                    }
                />

                <ErrorAlert
                    keys={["tagihan", "jumlah", "metode", "id_polis"]}
                />

                <div className="grid gap-4 lg:grid-cols-3">
                    <div className="space-y-4">
                        <FormCard title="Pasien">
                            <dl className="space-y-2 text-sm">
                                <Row label="NIK">
                                    <span className="font-mono">
                                        {visit.patient?.nik}
                                    </span>
                                </Row>
                                <Row label="No. Telepon">
                                    {visit.patient?.no_tlp ?? "-"}
                                </Row>
                                <Row label="Polis">
                                    {(visit.patient?.policies?.length ?? 0) ===
                                    0
                                        ? "Tidak ada (tunai)"
                                        : visit.patient?.policies
                                              ?.map(
                                                  (policy) => policy.perusahaan,
                                              )
                                              .join(", ")}
                                </Row>
                            </dl>
                        </FormCard>

                        <FormCard title="Ringkasan Pemeriksaan">
                            <ul className="space-y-2 text-sm">
                                <li>
                                    <span className="text-muted-foreground">
                                        Diagnosis:
                                    </span>{" "}
                                    {visit.diagnoses
                                        ?.map((d) => d.nama_diagnosis)
                                        .join(", ") || "-"}
                                </li>
                                <li>
                                    <span className="text-muted-foreground">
                                        Tindakan:
                                    </span>{" "}
                                    {visit.actions
                                        ?.map(
                                            (a) =>
                                                `${a.medical_action?.nama_tindakan} × ${a.jumlah}`,
                                        )
                                        .join(", ") || "Tidak ada"}
                                </li>
                                <li>
                                    <span className="text-muted-foreground">
                                        Resep:
                                    </span>{" "}
                                    {visit.prescription?.items
                                        ?.map(
                                            (i) =>
                                                `${i.medicine?.nama_obat} × ${i.jumlah}`,
                                        )
                                        .join(", ") || "Tidak ada"}
                                </li>
                            </ul>
                        </FormCard>
                    </div>

                    <div className="space-y-4 lg:col-span-2">
                        {!bill && (
                            <FormCard
                                title="Tagihan Belum Dihitung"
                                description="Hitung tagihan dari biaya pendaftaran, pemeriksaan, tindakan, dan obat."
                            >
                                <Form
                                    {...BillController.generate.form(visit.id)}
                                    options={{ preserveScroll: true }}
                                >
                                    {({ processing }) => (
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            <Calculator />
                                            Hitung Tagihan
                                        </Button>
                                    )}
                                </Form>
                            </FormCard>
                        )}

                        {bill && summary && (
                            <>
                                {bill.status === "ditutup" && (
                                    <div className="space-y-3">
                                        <AlertBox
                                            tone="success"
                                            title="Transaksi ditutup"
                                        >
                                            Ditutup pada{" "}
                                            {formatDateTime(bill.tanggal_tutup)}
                                            {bill.catatan_tutup
                                                ? ` — ${bill.catatan_tutup}`
                                                : ""}
                                            .
                                        </AlertBox>
                                        <div className="flex flex-wrap gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <a
                                                    href={receipt(bill.id).url}
                                                    target="_blank"
                                                    rel="noopener"
                                                >
                                                    <Printer />
                                                    Cetak Struk
                                                </a>
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <a
                                                    href={usage(bill.id).url}
                                                    target="_blank"
                                                    rel="noopener"
                                                >
                                                    <ClipboardList />
                                                    Cetak Resep Obat
                                                </a>
                                            </Button>
                                        </div>
                                    </div>
                                )}

                                <FormCard
                                    title="Rincian Tagihan"
                                    description="Satu baris per komponen biaya."
                                    actions={
                                        summary.is_open &&
                                        !summary.has_payments && (
                                            <ConfirmDialog
                                                trigger={
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                    >
                                                        <Calculator />
                                                        Hitung Ulang
                                                    </Button>
                                                }
                                                title="Hitung ulang tagihan?"
                                                description="Rincian biaya akan dihitung ulang dari data pemeriksaan dan resep terkini."
                                                confirmLabel="Hitung Ulang"
                                                method="post"
                                                href={
                                                    BillController.generate(
                                                        visit.id,
                                                    ).url
                                                }
                                            />
                                        )
                                    }
                                >
                                    <DataTable
                                        columns={itemColumns}
                                        rows={bill.items ?? []}
                                        rowKey={(item) => item.id}
                                    />
                                    <dl className="mt-4 grid gap-3 rounded-lg bg-muted p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                        <Total
                                            label="Total Biaya"
                                            value={summary.total_biaya}
                                        />
                                        <Total
                                            label="Ditanggung Asuransi"
                                            value={summary.ditanggung_asuransi}
                                        />
                                        <Total
                                            label="Ditanggung Pasien"
                                            value={summary.ditanggung_pasien}
                                        />
                                        <Total
                                            label="Sisa Pasien"
                                            value={summary.sisa_pasien}
                                            highlight
                                        />
                                    </dl>
                                </FormCard>

                                <FormCard
                                    title="Pembayaran"
                                    description="Tunai dilunasi sekaligus; asuransi diajukan sebagai klaim dan menunggu keputusan."
                                >
                                    <DataTable
                                        columns={paymentColumns}
                                        rows={bill.payments ?? []}
                                        rowKey={(payment) => payment.id}
                                        emptyTitle="Belum ada pembayaran"
                                    />

                                    {pendingClaim && (
                                        <AlertBox
                                            tone="info"
                                            title="Klaim menunggu keputusan"
                                            className="mt-4"
                                        >
                                            Klaim Rp{" "}
                                            {pendingClaim.jumlah_diajukan.toLocaleString(
                                                "id-ID",
                                            )}{" "}
                                            sudah diajukan ke{" "}
                                            {pendingClaim.policy?.perusahaan ??
                                                "perusahaan asuransi"}
                                            . Menunggu konfirmasi dari
                                            perusahaan asuransi sebelum
                                            pembayaran pasien dapat dilanjutkan.
                                        </AlertBox>
                                    )}

                                    {summary.is_open && (
                                        <div className="mt-4 flex flex-wrap items-center gap-2">
                                            {summary.can_pay_cash && (
                                                <Button
                                                    onClick={() =>
                                                        setCashOpen(true)
                                                    }
                                                >
                                                    <Banknote />
                                                    Bayar Tunai
                                                </Button>
                                            )}
                                            {summary.can_submit_insurance &&
                                                policyOptions.length > 0 && (
                                                    <Button
                                                        variant="secondary"
                                                        onClick={() =>
                                                            setInsuranceOpen(
                                                                true,
                                                            )
                                                        }
                                                    >
                                                        <ShieldCheck />
                                                        Ajukan Klaim Asuransi
                                                    </Button>
                                                )}
                                            {summary.can_submit_insurance &&
                                                policyOptions.length === 0 && (
                                                    <span className="text-sm text-muted-foreground">
                                                        Pasien tidak memiliki
                                                        polis asuransi.
                                                    </span>
                                                )}
                                            {summary.can_close && (
                                                <Button
                                                    variant="outline"
                                                    onClick={() =>
                                                        setCloseOpen(true)
                                                    }
                                                >
                                                    <Lock />
                                                    Tutup Transaksi
                                                </Button>
                                            )}
                                            {!summary.can_close &&
                                                !pendingClaim &&
                                                unpaid > 0 && (
                                                    <span className="text-sm text-muted-foreground">
                                                        Terima pembayaran sisa
                                                        pasien sebelum menutup
                                                        transaksi.
                                                    </span>
                                                )}
                                        </div>
                                    )}
                                </FormCard>
                            </>
                        )}
                    </div>
                </div>

                <DialogForm
                    open={cashOpen}
                    onOpenChange={setCashOpen}
                    title="Pembayaran Tunai"
                    description={`Sisa tagihan pasien: Rp ${(summary?.sisa_pasien ?? 0).toLocaleString("id-ID")}. Pembayaran tunai dilunasi sekaligus.`}
                >
                    <Form
                        {...PaymentController.storeCash.form(bill?.id ?? 0)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setCashOpen(false)}
                        className="space-y-4"
                    >
                        {({ processing, errors: formErrors }) => (
                            <>
                                <ErrorAlert keys={["jumlah", "tagihan"]} />
                                <FormField
                                    label="Jumlah Diterima (Rp)"
                                    htmlFor="jumlah"
                                    error={formErrors.jumlah}
                                    required
                                >
                                    <Input
                                        id="jumlah"
                                        name="jumlah"
                                        type="number"
                                        min={1}
                                        defaultValue={summary?.sisa_pasien ?? 0}
                                        required
                                    />
                                </FormField>
                                <DialogButtons
                                    processing={processing}
                                    onCancel={() => setCashOpen(false)}
                                    label="Terima Pembayaran"
                                />
                            </>
                        )}
                    </Form>
                </DialogForm>

                <DialogForm
                    open={insuranceOpen}
                    onOpenChange={setInsuranceOpen}
                    title="Ajukan Klaim Asuransi"
                    description="Bagian asuransi dihitung per baris biaya sesuai persen tanggungan polis."
                >
                    <Form
                        {...PaymentController.storeInsurance.form(
                            bill?.id ?? 0,
                        )}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setInsuranceOpen(false)}
                        className="space-y-4"
                    >
                        {({ processing, errors: formErrors }) => (
                            <>
                                <ErrorAlert
                                    keys={["id_polis", "metode", "tagihan"]}
                                />
                                <FormField
                                    label="Polis Asuransi"
                                    htmlFor="id_polis"
                                    error={formErrors.id_polis}
                                    required
                                >
                                    <FormSelect
                                        name="id_polis"
                                        options={policyOptions}
                                        defaultValue={policyOptions[0]?.value}
                                        placeholder="Pilih polis..."
                                        invalid={!!formErrors.id_polis}
                                    />
                                </FormField>
                                <DialogButtons
                                    processing={processing}
                                    onCancel={() => setInsuranceOpen(false)}
                                    label="Ajukan Klaim"
                                />
                            </>
                        )}
                    </Form>
                </DialogForm>

                <DialogForm
                    open={closeOpen}
                    onOpenChange={setCloseOpen}
                    title="Tutup Transaksi"
                    description="Setelah ditutup, tagihan, pembayaran, dan hasil pemeriksaan tidak dapat diubah lagi."
                >
                    <Form
                        {...PaymentController.close.form(bill?.id ?? 0)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setCloseOpen(false)}
                        className="space-y-4"
                    >
                        {({ processing, errors: formErrors }) => (
                            <>
                                <ErrorAlert keys={["tagihan"]} />
                                {unpaid > 0 && (
                                    <AlertBox tone="warning">
                                        Masih ada Rp{" "}
                                        {unpaid.toLocaleString("id-ID")} yang
                                        belum lunas. Transaksi tetap dapat
                                        ditutup dengan status belum lunas.
                                    </AlertBox>
                                )}
                                <FormField
                                    label="Catatan (opsional)"
                                    htmlFor="catatan"
                                    error={formErrors.catatan}
                                >
                                    <Textarea
                                        id="catatan"
                                        name="catatan"
                                        rows={2}
                                        placeholder="Mis. pasien akan membayar di kemudian hari."
                                    />
                                </FormField>
                                <DialogButtons
                                    processing={processing}
                                    onCancel={() => setCloseOpen(false)}
                                    label="Tutup Transaksi"
                                    destructive
                                />
                            </>
                        )}
                    </Form>
                </DialogForm>
            </div>
        </>
    );
}

function DialogButtons({
    processing,
    onCancel,
    label,
    destructive,
}: {
    processing: boolean;
    onCancel: () => void;
    label: string;
    destructive?: boolean;
}) {
    return (
        <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={onCancel}>
                Batal
            </Button>
            <Button
                type="submit"
                variant={destructive ? "destructive" : "default"}
                disabled={processing}
            >
                <Save />
                {label}
            </Button>
        </div>
    );
}

function Total({
    label,
    value,
    highlight,
}: {
    label: string;
    value: number;
    highlight?: boolean;
}) {
    return (
        <div>
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd
                className={
                    highlight
                        ? "text-lg font-semibold tabular-nums"
                        : "font-medium tabular-nums"
                }
            >
                <Money value={value} />
            </dd>
        </div>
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
