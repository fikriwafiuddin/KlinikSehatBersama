import { Form, Head, Link, useForm } from "@inertiajs/react";
import { ArrowRightLeft, CalendarDays, Check, UserX } from "lucide-react";
import { useState } from "react";
import DoctorAttendanceController from "@/actions/App/Http/Controllers/Admin/DoctorAttendanceController";
import PatientTransferController from "@/actions/App/Http/Controllers/Admin/PatientTransferController";
import { AlertBox } from "@/components/clinic/alert-box";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { FormSelect } from "@/components/clinic/form-select";
import { PageHeader } from "@/components/clinic/page-header";
import { StatusBadge } from "@/components/clinic/status-badge";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { formatDate } from "@/lib/format";
import { index } from "@/routes/admin/attendance";
import { index as visitsIndex } from "@/routes/admin/visits";
import type { AttendanceDoctor, SelectOption } from "@/types";

type Props = {
    tanggal: string;
    doctors: AttendanceDoctor[];
};

export default function AttendanceIndex({ tanggal, doctors }: Props) {
    return (
        <>
            <Head title="Kehadiran Dokter" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Kehadiran Dokter"
                    description="Ubah status kehadiran dokter. Jika dokter tidak hadir, pasien yang menunggu dipindahkan ke dokter pengganti yang berjadwal hari itu."
                />

                <Form
                    action={index().url}
                    method="get"
                    options={{ preserveScroll: true }}
                    className="mb-4 flex flex-wrap items-end gap-2"
                >
                    {() => (
                        <>
                            <FormField label="Tanggal" htmlFor="tanggal">
                                <Input
                                    id="tanggal"
                                    name="tanggal"
                                    type="date"
                                    defaultValue={tanggal}
                                    className="w-44"
                                />
                            </FormField>
                            <Button type="submit" variant="secondary">
                                <CalendarDays />
                                Tampilkan
                            </Button>
                        </>
                    )}
                </Form>

                <ErrorAlert
                    keys={[
                        "id_dokter",
                        "id_dokter_tujuan",
                        "id_kunjungan",
                        "alasan",
                    ]}
                />

                {doctors.length === 0 ? (
                    <AlertBox tone="info">
                        Tidak ada dokter yang berjadwal pada{" "}
                        {formatDate(tanggal)}.
                    </AlertBox>
                ) : (
                    <div className="grid gap-4 lg:grid-cols-2">
                        {doctors.map((doctor) => (
                            <FormCard
                                key={`${doctor.id}-${doctor.status}`}
                                title={doctor.nama}
                                description={`${doctor.spesialisasi ?? "Umum"} • ${doctor.jam_mulai ?? ""}–${doctor.jam_selesai ?? ""} • ${doctor.menunggu} pasien menunggu`}
                                actions={<StatusBadge status={doctor.status} />}
                            >
                                <div className="space-y-4">
                                    {doctor.status === "hadir" ? (
                                        <Form
                                            {...DoctorAttendanceController.update.form(
                                                doctor.id,
                                            )}
                                            options={{ preserveScroll: true }}
                                        >
                                            {({ processing }) => (
                                                <>
                                                    <input
                                                        type="hidden"
                                                        name="tanggal"
                                                        value={tanggal}
                                                    />
                                                    <input
                                                        type="hidden"
                                                        name="status"
                                                        value="tidak hadir"
                                                    />
                                                    <ErrorAlert
                                                        keys={[
                                                            "tanggal",
                                                            "status",
                                                        ]}
                                                    />
                                                    <Button
                                                        type="submit"
                                                        variant="outline"
                                                        disabled={processing}
                                                    >
                                                        <UserX />
                                                        Tandai Tidak Hadir
                                                    </Button>
                                                </>
                                            )}
                                        </Form>
                                    ) : (
                                        <>
                                            <AlertBox
                                                tone="danger"
                                                title="Dokter tidak hadir"
                                            >
                                                Pasien terdaftar harus
                                                dipindahkan ke dokter lain yang
                                                berjadwal hari ini (BR-08).
                                            </AlertBox>

                                            {doctor.pengganti.length === 0 ? (
                                                <AlertBox tone="warning">
                                                    Tidak ada dokter pengganti
                                                    yang berjadwal dan hadir
                                                    pada {formatDate(tanggal)}.
                                                    Beritahu pasien untuk
                                                    menjadwal ulang atau
                                                    batalkan pendaftarannya di{" "}
                                                    <Link
                                                        href={visitsIndex().url}
                                                        className="underline"
                                                    >
                                                        daftar pendaftaran
                                                    </Link>
                                                    .
                                                </AlertBox>
                                            ) : doctor.pasien_menunggu
                                                  .length === 0 ? (
                                                <AlertBox tone="info">
                                                    Tidak ada pasien menunggu
                                                    pada dokter ini.
                                                </AlertBox>
                                            ) : (
                                                <TransferPanel
                                                    doctor={doctor}
                                                    tanggal={tanggal}
                                                />
                                            )}

                                            <Form
                                                {...DoctorAttendanceController.update.form(
                                                    doctor.id,
                                                )}
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                            >
                                                {({ processing }) => (
                                                    <>
                                                        <input
                                                            type="hidden"
                                                            name="tanggal"
                                                            value={tanggal}
                                                        />
                                                        <input
                                                            type="hidden"
                                                            name="status"
                                                            value="hadir"
                                                        />
                                                        <Button
                                                            type="submit"
                                                            variant="outline"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            <Check />
                                                            Tandai Hadir Kembali
                                                        </Button>
                                                    </>
                                                )}
                                            </Form>
                                        </>
                                    )}
                                </div>
                            </FormCard>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

AttendanceIndex.layout = {
    breadcrumbs: [{ title: "Kehadiran Dokter", href: index().url }],
};

function TransferPanel({
    doctor,
    tanggal,
}: {
    doctor: AttendanceDoctor;
    tanggal: string;
}) {
    const [selected, setSelected] = useState<number[]>(
        doctor.pasien_menunggu.map((patient) => patient.id),
    );

    const penggantiOptions: SelectOption[] = doctor.pengganti.map(
        (candidate) => ({
            value: String(candidate.id),
            label: `${candidate.nama}${candidate.spesialisasi ? ` — ${candidate.spesialisasi}` : ""}`,
        }),
    );

    const form = useForm({
        id_kunjungan: selected,
        id_dokter_tujuan: "",
        alasan: `Dokter ${doctor.nama} tidak hadir.`,
        tanggal,
    });

    const toggle = (id: number, checked: boolean) => {
        const next = checked
            ? [...selected, id]
            : selected.filter((value) => value !== id);

        setSelected(next);
        form.setData("id_kunjungan", next);
    };

    const selectAll = (checked: boolean) => {
        const next = checked
            ? doctor.pasien_menunggu.map((patient) => patient.id)
            : [];

        setSelected(next);
        form.setData("id_kunjungan", next);
    };

    const allSelected =
        selected.length === doctor.pasien_menunggu.length &&
        doctor.pasien_menunggu.length > 0;

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                form.post(PatientTransferController.store().url);
            }}
            className="space-y-4 rounded-lg border p-3"
        >
            <div className="flex items-center justify-between">
                <p className="text-sm font-medium">
                    Pilih pasien yang dipindahkan
                </p>
                <label className="flex items-center gap-2 text-sm">
                    <Checkbox
                        checked={allSelected}
                        onCheckedChange={(value) => selectAll(value === true)}
                        aria-label="Pilih semua pasien"
                    />
                    Semua
                </label>
            </div>

            <ul className="divide-y rounded-md border">
                {doctor.pasien_menunggu.map((patient) => (
                    <li
                        key={patient.id}
                        className="flex items-center gap-3 p-2 text-sm"
                    >
                        <Checkbox
                            checked={selected.includes(patient.id)}
                            onCheckedChange={(value) =>
                                toggle(patient.id, value === true)
                            }
                            aria-label={`Pindahkan ${patient.nama}`}
                        />
                        <span className="font-mono text-xs text-muted-foreground">
                            #{patient.no_antrean}
                        </span>
                        <span>{patient.nama}</span>
                    </li>
                ))}
            </ul>

            <div className="grid gap-3 sm:grid-cols-2">
                <FormField
                    label="Dokter Pengganti"
                    htmlFor={`pengganti-${doctor.id}`}
                    error={form.errors.id_dokter_tujuan}
                    required
                >
                    <FormSelect
                        name="id_dokter_tujuan"
                        options={penggantiOptions}
                        value={form.data.id_dokter_tujuan || undefined}
                        onValueChange={(value) =>
                            form.setData("id_dokter_tujuan", value)
                        }
                        placeholder="Pilih dokter pengganti..."
                        invalid={!!form.errors.id_dokter_tujuan}
                    />
                </FormField>
                <FormField
                    label="Alasan"
                    htmlFor={`alasan-${doctor.id}`}
                    error={form.errors.alasan}
                    required
                >
                    <Textarea
                        id={`alasan-${doctor.id}`}
                        value={form.data.alasan}
                        onChange={(event) =>
                            form.setData("alasan", event.target.value)
                        }
                        rows={2}
                        required
                    />
                </FormField>
            </div>

            <ErrorAlert keys={["id_dokter", "kunjungan"]} />

            <Button
                type="submit"
                disabled={
                    form.processing ||
                    selected.length === 0 ||
                    !form.data.id_dokter_tujuan
                }
            >
                <ArrowRightLeft />
                Pindahkan {selected.length} pasien
            </Button>
        </form>
    );
}
