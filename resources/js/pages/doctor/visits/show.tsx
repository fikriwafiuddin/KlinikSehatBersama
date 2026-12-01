import { Head, Link, setLayoutProps, useForm, usePage } from "@inertiajs/react";
import {
    ArrowLeft,
    ClipboardList,
    Lock,
    Pill,
    Plus,
    Save,
    Trash2,
} from "lucide-react";
import { useState } from "react";
import ExaminationController from "@/actions/App/Http/Controllers/Doctor/ExaminationController";
import { AlertBox } from "@/components/clinic/alert-box";
import { ErrorAlert } from "@/components/clinic/error-alert";
import InputError from "@/components/input-error";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { FormSelect } from "@/components/clinic/form-select";
import { Money } from "@/components/clinic/money";
import { PageHeader } from "@/components/clinic/page-header";
import { StatusBadge } from "@/components/clinic/status-badge";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Textarea } from "@/components/ui/textarea";
import { formatDate } from "@/lib/format";
import { index as queueIndex } from "@/routes/doctor/queue";
import type { MedicalActionOption, MedicineOption, Visit } from "@/types";

type Props = {
    visit: Visit;
    actions: MedicalActionOption[];
    medicines: MedicineOption[];
};

type DiagnosisRow = { kode_diagnosis: string; nama_diagnosis: string };
type ActionRow = { id_tindakan: string; jumlah: number };
type PrescriptionRow = {
    id_obat: string;
    jumlah: number;
    aturan_pakai: string;
};

type ExaminationForm = {
    keluhan: string;
    hasil_pemeriksaan: string;
    catatan_tambahan: string;
    diagnoses: DiagnosisRow[];
    tindakan: ActionRow[];
};

type PrescriptionForm = { items: PrescriptionRow[] };

export default function DoctorVisitShow({ visit, actions, medicines }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: "Antrean Saya", href: queueIndex().url },
            {
                title: `${visit.patient?.nama ?? "Pasien"} #${
                    visit.no_antrean
                }`,
                href: `/doctor/visits/${visit.id}`,
            },
        ],
    });

    const { errors } = usePage().props;
    const [tab, setTab] = useState("pemeriksaan");

    const isLocked = visit.bill?.status === "ditutup";
    const hasPayments = (visit.bill?.payments?.length ?? 0) > 0;
    const canExamine = visit.status !== "terdaftar" && !isLocked;
    const canPrescribe =
        visit.status !== "terdaftar" && !isLocked && !hasPayments;

    const examForm = useForm<ExaminationForm>({
        keluhan: visit.keluhan ?? "",
        hasil_pemeriksaan: visit.hasil_pemeriksaan ?? "",
        catatan_tambahan: visit.catatan_tambahan ?? "",
        diagnoses:
            visit.diagnoses && visit.diagnoses.length > 0
                ? visit.diagnoses.map((diagnosis) => ({
                      kode_diagnosis: diagnosis.kode_diagnosis,
                      nama_diagnosis: diagnosis.nama_diagnosis,
                  }))
                : [{ kode_diagnosis: "", nama_diagnosis: "" }],
        tindakan: (visit.actions ?? []).map((action) => ({
            id_tindakan: String(action.id_tindakan),
            jumlah: action.jumlah,
        })),
    });

    const prescriptionForm = useForm<PrescriptionForm>({
        items:
            visit.prescription?.items && visit.prescription.items.length > 0
                ? visit.prescription.items.map((item) => ({
                      id_obat: String(item.id_obat),
                      jumlah: item.jumlah,
                      aturan_pakai: item.aturan_pakai,
                  }))
                : [{ id_obat: "", jumlah: 1, aturan_pakai: "" }],
    });

    const submitExamination = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        const payload: ExaminationForm = {
            ...examForm.data,
            tindakan: examForm.data.tindakan.filter(
                (row) => row.id_tindakan !== "",
            ),
        };

        examForm.transform(() => payload);

        if (visit.status === "sedang diperiksa") {
            examForm.post(ExaminationController.complete(visit.id).url);
            return;
        }

        examForm.put(ExaminationController.update(visit.id).url);
    };

    const submitPrescription = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        const url = visit.prescription
            ? ExaminationController.updatePrescription(visit.prescription.id)
                  .url
            : ExaminationController.storePrescription(visit.id).url;

        if (visit.prescription) {
            prescriptionForm.put(url);
        } else {
            prescriptionForm.post(url);
        }
    };

    const actionOptions = actions.map((action) => ({
        value: String(action.id),
        label: `${action.nama_tindakan} (${action.kode_tindakan}) — ${action.tarif.toLocaleString("id-ID")}`,
    }));

    const medicineOptions = medicines.map((medicine) => ({
        value: String(medicine.id),
        label: `${medicine.nama_obat} — stok ${medicine.stok}${
            medicine.stok === 0 ? " (habis)" : ""
        }`,
    }));

    const stockHints = prescriptionForm.data.items
        .map((row) => ({
            row,
            medicine: medicines.find(
                (medicine) => String(medicine.id) === row.id_obat,
            ),
        }))
        .filter(
            ({ medicine, row }) =>
                medicine !== undefined &&
                medicine.stok < Number(row.jumlah) &&
                row.id_obat !== "",
        );

    return (
        <>
            <div className="px-4 py-6">
                <Head title={`Pemeriksaan ${visit.patient?.nama ?? ""}`} />
                <PageHeader
                    title={`${visit.patient?.nama ?? "Pasien"} — Antrean ${visit.no_antrean}`}
                    description={`${formatDate(visit.tanggal)} • ${visit.doctor?.nama ?? ""}`}
                    actions={
                        <>
                            <StatusBadge status={visit.status} />
                            <Button variant="outline" asChild>
                                <Link href={queueIndex().url}>
                                    <ArrowLeft />
                                    Antrean
                                </Link>
                            </Button>
                        </>
                    }
                />

                <ErrorAlert
                    keys={[
                        "kunjungan",
                        "resep",
                        "tagihan",
                        "tindakan",
                        "items",
                    ]}
                />

                <div className="grid gap-4 lg:grid-cols-4">
                    <div className="lg:col-span-1">
                        <FormCard title="Data Pasien">
                            <dl className="space-y-2 text-sm">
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
                                {(visit.patient?.policies?.length ?? 0) > 0 && (
                                    <div className="pt-2">
                                        <dt className="text-muted-foreground">
                                            Polis
                                        </dt>
                                        <dd className="mt-1 flex flex-wrap gap-1">
                                            {visit.patient?.policies?.map(
                                                (policy) => (
                                                    <Badge
                                                        key={policy.id}
                                                        variant="secondary"
                                                    >
                                                        {policy.perusahaan}{" "}
                                                        {
                                                            policy.persen_tanggungan
                                                        }
                                                        %
                                                    </Badge>
                                                ),
                                            )}
                                        </dd>
                                    </div>
                                )}
                            </dl>
                        </FormCard>

                        {visit.bill && (
                            <FormCard title="Tagihan" className="mt-4">
                                <div className="flex items-center justify-between text-sm">
                                    <StatusBadge status={visit.bill.status} />
                                    <Money value={visit.bill.total_biaya} />
                                </div>
                                {hasPayments && (
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Pembayaran sudah dicatat. Tindakan dan
                                        resep tidak dapat diubah.
                                    </p>
                                )}
                            </FormCard>
                        )}
                    </div>

                    <div className="lg:col-span-3">
                        <Tabs
                            value={tab}
                            onValueChange={setTab}
                            className="w-full"
                        >
                            <TabsList>
                                <TabsTrigger value="pemeriksaan">
                                    <ClipboardList />
                                    Pemeriksaan
                                </TabsTrigger>
                                <TabsTrigger value="resep">
                                    <Pill />
                                    Resep
                                    {visit.prescription && (
                                        <Badge
                                            variant="secondary"
                                            className="ml-1"
                                        >
                                            {visit.prescription.items?.length ??
                                                0}
                                        </Badge>
                                    )}
                                </TabsTrigger>
                            </TabsList>

                            <TabsContent value="pemeriksaan" className="mt-4">
                                <FormCard
                                    title="Catatan Pemeriksaan"
                                    description={
                                        visit.status === "sedang diperiksa"
                                            ? "Simpan untuk menandai kunjungan selesai diperiksa."
                                            : visit.status ===
                                                "selesai diperiksa"
                                              ? "Anda masih dapat mengubah diagnosis selama transaksi belum ditutup."
                                              : "Panggil pasien terlebih dahulu untuk mulai mencatat."
                                    }
                                >
                                    {visit.status === "terdaftar" && (
                                        <AlertBox tone="warning">
                                            Pasien belum dipanggil. Panggil dari
                                            halaman antrean untuk memulai
                                            pemeriksaan.
                                        </AlertBox>
                                    )}
                                    {isLocked && (
                                        <AlertBox tone="danger">
                                            Transaksi sudah ditutup. Hasil
                                            pemeriksaan tidak dapat diubah.
                                        </AlertBox>
                                    )}

                                    <form
                                        onSubmit={submitExamination}
                                        className="space-y-4"
                                    >
                                        <FormField
                                            label="Keluhan"
                                            htmlFor="keluhan"
                                            error={examForm.errors.keluhan}
                                            required
                                        >
                                            <Textarea
                                                id="keluhan"
                                                value={examForm.data.keluhan}
                                                onChange={(event) =>
                                                    examForm.setData(
                                                        "keluhan",
                                                        event.target.value,
                                                    )
                                                }
                                                rows={3}
                                                disabled={!canExamine}
                                                required
                                            />
                                        </FormField>
                                        <FormField
                                            label="Hasil Pemeriksaan"
                                            htmlFor="hasil_pemeriksaan"
                                            error={
                                                examForm.errors
                                                    .hasil_pemeriksaan
                                            }
                                            required
                                        >
                                            <Textarea
                                                id="hasil_pemeriksaan"
                                                value={
                                                    examForm.data
                                                        .hasil_pemeriksaan
                                                }
                                                onChange={(event) =>
                                                    examForm.setData(
                                                        "hasil_pemeriksaan",
                                                        event.target.value,
                                                    )
                                                }
                                                rows={3}
                                                disabled={!canExamine}
                                                required
                                            />
                                        </FormField>
                                        <FormField
                                            label="Catatan Tambahan"
                                            htmlFor="catatan_tambahan"
                                            error={
                                                examForm.errors.catatan_tambahan
                                            }
                                        >
                                            <Textarea
                                                id="catatan_tambahan"
                                                value={
                                                    examForm.data
                                                        .catatan_tambahan
                                                }
                                                onChange={(event) =>
                                                    examForm.setData(
                                                        "catatan_tambahan",
                                                        event.target.value,
                                                    )
                                                }
                                                rows={2}
                                                disabled={!canExamine}
                                            />
                                        </FormField>

                                        <div className="space-y-2">
                                            <div className="flex items-center justify-between">
                                                <p className="text-sm font-medium">
                                                    Diagnosis *
                                                </p>
                                                {canExamine && (
                                                    <Button
                                                        type="button"
                                                        size="xs"
                                                        variant="outline"
                                                        onClick={() =>
                                                            examForm.setData(
                                                                "diagnoses",
                                                                [
                                                                    ...examForm
                                                                        .data
                                                                        .diagnoses,
                                                                    {
                                                                        kode_diagnosis:
                                                                            "",
                                                                        nama_diagnosis:
                                                                            "",
                                                                    },
                                                                ],
                                                            )
                                                        }
                                                    >
                                                        <Plus />
                                                        Tambah Diagnosis
                                                    </Button>
                                                )}
                                            </div>
                                            <InputError
                                                message={
                                                    examForm.errors.diagnoses ??
                                                    errors.diagnoses
                                                }
                                            />
                                            <div className="space-y-2">
                                                {examForm.data.diagnoses.map(
                                                    (row, index) => (
                                                        <div
                                                            key={index}
                                                            className="grid gap-2 sm:grid-cols-[8rem_1fr_auto]"
                                                        >
                                                            <Input
                                                                placeholder="Kode (mis. J00)"
                                                                value={
                                                                    row.kode_diagnosis
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    examForm.setData(
                                                                        "diagnoses",
                                                                        examForm.data.diagnoses.map(
                                                                            (
                                                                                item,
                                                                                i,
                                                                            ) =>
                                                                                i ===
                                                                                index
                                                                                    ? {
                                                                                          ...item,
                                                                                          kode_diagnosis:
                                                                                              event
                                                                                                  .target
                                                                                                  .value,
                                                                                      }
                                                                                    : item,
                                                                        ),
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canExamine
                                                                }
                                                            />
                                                            <Input
                                                                placeholder="Nama diagnosis"
                                                                value={
                                                                    row.nama_diagnosis
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    examForm.setData(
                                                                        "diagnoses",
                                                                        examForm.data.diagnoses.map(
                                                                            (
                                                                                item,
                                                                                i,
                                                                            ) =>
                                                                                i ===
                                                                                index
                                                                                    ? {
                                                                                          ...item,
                                                                                          nama_diagnosis:
                                                                                              event
                                                                                                  .target
                                                                                                  .value,
                                                                                      }
                                                                                    : item,
                                                                        ),
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canExamine
                                                                }
                                                                required
                                                            />
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon-sm"
                                                                className="text-destructive hover:text-destructive"
                                                                aria-label="Hapus diagnosis"
                                                                disabled={
                                                                    !canExamine ||
                                                                    examForm
                                                                        .data
                                                                        .diagnoses
                                                                        .length ===
                                                                        1
                                                                }
                                                                onClick={() =>
                                                                    examForm.setData(
                                                                        "diagnoses",
                                                                        examForm.data.diagnoses.filter(
                                                                            (
                                                                                _,
                                                                                i,
                                                                            ) =>
                                                                                i !==
                                                                                index,
                                                                        ),
                                                                    )
                                                                }
                                                            >
                                                                <Trash2 />
                                                            </Button>
                                                        </div>
                                                    ),
                                                )}
                                            </div>
                                        </div>

                                        <div className="space-y-2">
                                            <div className="flex items-center justify-between">
                                                <p className="text-sm font-medium">
                                                    Tindakan (opsional)
                                                </p>
                                                {canExamine && (
                                                    <Button
                                                        type="button"
                                                        size="xs"
                                                        variant="outline"
                                                        onClick={() =>
                                                            examForm.setData(
                                                                "tindakan",
                                                                [
                                                                    ...examForm
                                                                        .data
                                                                        .tindakan,
                                                                    {
                                                                        id_tindakan:
                                                                            "",
                                                                        jumlah: 1,
                                                                    },
                                                                ],
                                                            )
                                                        }
                                                    >
                                                        <Plus />
                                                        Tambah Tindakan
                                                    </Button>
                                                )}
                                            </div>
                                            {hasPayments && (
                                                <AlertBox tone="warning">
                                                    Tindakan tidak dapat diubah
                                                    karena pembayaran sudah
                                                    dicatat. Diagnosis tetap
                                                    dapat diubah.
                                                </AlertBox>
                                            )}
                                            <div className="space-y-2">
                                                {examForm.data.tindakan.map(
                                                    (row, index) => {
                                                        const selected =
                                                            actions.find(
                                                                (action) =>
                                                                    String(
                                                                        action.id,
                                                                    ) ===
                                                                    row.id_tindakan,
                                                            );

                                                        return (
                                                            <div
                                                                key={index}
                                                                className="grid gap-2 sm:grid-cols-[1fr_6rem_auto_auto]"
                                                            >
                                                                <FormSelect
                                                                    name={`tindakan-${index}`}
                                                                    options={
                                                                        actionOptions
                                                                    }
                                                                    value={
                                                                        row.id_tindakan ||
                                                                        undefined
                                                                    }
                                                                    onValueChange={(
                                                                        value,
                                                                    ) =>
                                                                        examForm.setData(
                                                                            "tindakan",
                                                                            examForm.data.tindakan.map(
                                                                                (
                                                                                    item,
                                                                                    i,
                                                                                ) =>
                                                                                    i ===
                                                                                    index
                                                                                        ? {
                                                                                              ...item,
                                                                                              id_tindakan:
                                                                                                  value,
                                                                                          }
                                                                                        : item,
                                                                            ),
                                                                        )
                                                                    }
                                                                    placeholder="Pilih tindakan..."
                                                                    disabled={
                                                                        !canExamine ||
                                                                        hasPayments
                                                                    }
                                                                />
                                                                <Input
                                                                    type="number"
                                                                    min={1}
                                                                    max={100}
                                                                    value={
                                                                        row.jumlah
                                                                    }
                                                                    onChange={(
                                                                        event,
                                                                    ) =>
                                                                        examForm.setData(
                                                                            "tindakan",
                                                                            examForm.data.tindakan.map(
                                                                                (
                                                                                    item,
                                                                                    i,
                                                                                ) =>
                                                                                    i ===
                                                                                    index
                                                                                        ? {
                                                                                              ...item,
                                                                                              jumlah: Number(
                                                                                                  event
                                                                                                      .target
                                                                                                      .value,
                                                                                              ),
                                                                                          }
                                                                                        : item,
                                                                            ),
                                                                        )
                                                                    }
                                                                    disabled={
                                                                        !canExamine ||
                                                                        hasPayments
                                                                    }
                                                                />
                                                                <span className="self-center text-sm text-muted-foreground tabular-nums">
                                                                    {selected
                                                                        ? `Rp ${(
                                                                              selected.tarif *
                                                                              Number(
                                                                                  row.jumlah,
                                                                              )
                                                                          ).toLocaleString(
                                                                              "id-ID",
                                                                          )}`
                                                                        : "-"}
                                                                </span>
                                                                <Button
                                                                    type="button"
                                                                    variant="ghost"
                                                                    size="icon-sm"
                                                                    className="text-destructive hover:text-destructive"
                                                                    aria-label="Hapus tindakan"
                                                                    disabled={
                                                                        !canExamine ||
                                                                        hasPayments
                                                                    }
                                                                    onClick={() =>
                                                                        examForm.setData(
                                                                            "tindakan",
                                                                            examForm.data.tindakan.filter(
                                                                                (
                                                                                    _,
                                                                                    i,
                                                                                ) =>
                                                                                    i !==
                                                                                    index,
                                                                            ),
                                                                        )
                                                                    }
                                                                >
                                                                    <Trash2 />
                                                                </Button>
                                                            </div>
                                                        );
                                                    },
                                                )}
                                            </div>
                                        </div>

                                        {canExamine && (
                                            <div className="flex items-center gap-2">
                                                <Button
                                                    type="submit"
                                                    disabled={
                                                        examForm.processing
                                                    }
                                                >
                                                    <Save />
                                                    {visit.status ===
                                                    "sedang diperiksa"
                                                        ? "Simpan & Selesaikan Pemeriksaan"
                                                        : "Simpan Perubahan"}
                                                </Button>
                                            </div>
                                        )}
                                        {isLocked && (
                                            <p className="flex items-center gap-1 text-xs text-muted-foreground">
                                                <Lock className="size-3" />
                                                Formulir terkunci karena
                                                transaksi sudah ditutup.
                                            </p>
                                        )}
                                    </form>
                                </FormCard>
                            </TabsContent>

                            <TabsContent value="resep" className="mt-4">
                                <FormCard
                                    title="Resep Obat"
                                    description="Stok hanya diperiksa sebagai informasi: resep tetap dapat disimpan walau stok tidak cukup."
                                >
                                    {visit.status === "terdaftar" && (
                                        <AlertBox tone="warning">
                                            Panggil pasien terlebih dahulu
                                            sebelum membuat resep.
                                        </AlertBox>
                                    )}
                                    {isLocked && (
                                        <AlertBox tone="danger">
                                            Transaksi sudah ditutup. Resep tidak
                                            dapat diubah.
                                        </AlertBox>
                                    )}
                                    {!isLocked && hasPayments && (
                                        <AlertBox tone="warning">
                                            Pembayaran sudah dicatat. Resep
                                            tidak dapat diubah.
                                        </AlertBox>
                                    )}

                                    {visit.prescription && (
                                        <div className="mb-4 flex items-center gap-2">
                                            <StatusBadge
                                                status={
                                                    visit.prescription.status
                                                }
                                            />
                                            <span className="text-xs text-muted-foreground">
                                                {visit.prescription.items?.some(
                                                    (item) => !item.stok_cukup,
                                                )
                                                    ? "Ada obat dengan stok tidak cukup saat resep disimpan."
                                                    : "Semua obat tersedia saat resep disimpan."}
                                            </span>
                                        </div>
                                    )}

                                    <form
                                        onSubmit={submitPrescription}
                                        className="space-y-4"
                                    >
                                        <InputError
                                            message={
                                                prescriptionForm.errors.items ??
                                                errors.items
                                            }
                                        />
                                        <div className="space-y-2">
                                            {prescriptionForm.data.items.map(
                                                (row, index) => {
                                                    const medicine =
                                                        medicines.find(
                                                            (item) =>
                                                                String(
                                                                    item.id,
                                                                ) ===
                                                                row.id_obat,
                                                        );

                                                    return (
                                                        <div
                                                            key={index}
                                                            className="grid gap-2 rounded-lg border p-3 sm:grid-cols-[1fr_5rem_1fr_auto]"
                                                        >
                                                            <FormSelect
                                                                name={`obat-${index}`}
                                                                options={
                                                                    medicineOptions
                                                                }
                                                                value={
                                                                    row.id_obat ||
                                                                    undefined
                                                                }
                                                                onValueChange={(
                                                                    value,
                                                                ) =>
                                                                    prescriptionForm.setData(
                                                                        "items",
                                                                        prescriptionForm.data.items.map(
                                                                            (
                                                                                item,
                                                                                i,
                                                                            ) =>
                                                                                i ===
                                                                                index
                                                                                    ? {
                                                                                          ...item,
                                                                                          id_obat:
                                                                                              value,
                                                                                      }
                                                                                    : item,
                                                                        ),
                                                                    )
                                                                }
                                                                placeholder="Pilih obat..."
                                                                disabled={
                                                                    !canPrescribe
                                                                }
                                                            />
                                                            <Input
                                                                type="number"
                                                                min={1}
                                                                max={100}
                                                                value={
                                                                    row.jumlah
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    prescriptionForm.setData(
                                                                        "items",
                                                                        prescriptionForm.data.items.map(
                                                                            (
                                                                                item,
                                                                                i,
                                                                            ) =>
                                                                                i ===
                                                                                index
                                                                                    ? {
                                                                                          ...item,
                                                                                          jumlah: Number(
                                                                                              event
                                                                                                  .target
                                                                                                  .value,
                                                                                          ),
                                                                                      }
                                                                                    : item,
                                                                        ),
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canPrescribe
                                                                }
                                                                required
                                                            />
                                                            <Input
                                                                placeholder="Aturan pakai (mis. 3x1 sehari sesudah makan)"
                                                                value={
                                                                    row.aturan_pakai
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    prescriptionForm.setData(
                                                                        "items",
                                                                        prescriptionForm.data.items.map(
                                                                            (
                                                                                item,
                                                                                i,
                                                                            ) =>
                                                                                i ===
                                                                                index
                                                                                    ? {
                                                                                          ...item,
                                                                                          aturan_pakai:
                                                                                              event
                                                                                                  .target
                                                                                                  .value,
                                                                                      }
                                                                                    : item,
                                                                        ),
                                                                    )
                                                                }
                                                                disabled={
                                                                    !canPrescribe
                                                                }
                                                                required
                                                            />
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon-sm"
                                                                className="text-destructive hover:text-destructive"
                                                                aria-label="Hapus obat"
                                                                disabled={
                                                                    !canPrescribe ||
                                                                    prescriptionForm
                                                                        .data
                                                                        .items
                                                                        .length ===
                                                                        1
                                                                }
                                                                onClick={() =>
                                                                    prescriptionForm.setData(
                                                                        "items",
                                                                        prescriptionForm.data.items.filter(
                                                                            (
                                                                                _,
                                                                                i,
                                                                            ) =>
                                                                                i !==
                                                                                index,
                                                                        ),
                                                                    )
                                                                }
                                                            >
                                                                <Trash2 />
                                                            </Button>
                                                            <p className="text-xs text-muted-foreground sm:col-span-4">
                                                                {medicine
                                                                    ? `${medicine.nama_obat} — Rp ${medicine.harga_obat.toLocaleString("id-ID")} • stok ${medicine.stok}${medicine.stok < Number(row.jumlah) ? " • stok tidak cukup" : ""}`
                                                                    : "Pilih obat untuk melihat harga dan stok."}
                                                            </p>
                                                        </div>
                                                    );
                                                },
                                            )}
                                        </div>

                                        <div className="flex items-center gap-2">
                                            {canPrescribe && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        prescriptionForm.setData(
                                                            "items",
                                                            [
                                                                ...prescriptionForm
                                                                    .data.items,
                                                                {
                                                                    id_obat: "",
                                                                    jumlah: 1,
                                                                    aturan_pakai:
                                                                        "",
                                                                },
                                                            ],
                                                        )
                                                    }
                                                >
                                                    <Plus />
                                                    Tambah Obat
                                                </Button>
                                            )}
                                            {canPrescribe && (
                                                <Button
                                                    type="submit"
                                                    disabled={
                                                        prescriptionForm.processing
                                                    }
                                                >
                                                    <Save />
                                                    {visit.prescription
                                                        ? "Simpan Perubahan Resep"
                                                        : "Simpan Resep"}
                                                </Button>
                                            )}
                                        </div>

                                        {stockHints.length > 0 && (
                                            <AlertBox
                                                tone="warning"
                                                title="Stok tidak cukup"
                                            >
                                                <ul className="list-disc pl-4">
                                                    {stockHints.map(
                                                        ({ medicine, row }) => (
                                                            <li
                                                                key={
                                                                    medicine?.id
                                                                }
                                                            >
                                                                {
                                                                    medicine?.nama_obat
                                                                }{" "}
                                                                (stok{" "}
                                                                {medicine?.stok}
                                                                , diminta{" "}
                                                                {row.jumlah})
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                                Resep tetap dapat disimpan; obat
                                                akan ditandai belum tersedia.
                                            </AlertBox>
                                        )}
                                    </form>
                                </FormCard>
                            </TabsContent>
                        </Tabs>
                    </div>
                </div>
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
