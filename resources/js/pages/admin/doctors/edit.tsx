import { Form, Head, Link, setLayoutProps } from "@inertiajs/react";
import {
    ArrowLeft,
    CalendarPlus,
    Pencil,
    Plus,
    Save,
    Trash2,
} from "lucide-react";
import { useState } from "react";
import DoctorController from "@/actions/App/Http/Controllers/Admin/DoctorController";
import DoctorScheduleController from "@/actions/App/Http/Controllers/Admin/DoctorScheduleController";
import { ConfirmDialog } from "@/components/clinic/confirm-dialog";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { DialogForm } from "@/components/clinic/dialog-form";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { FormSelect } from "@/components/clinic/form-select";
import { PageHeader } from "@/components/clinic/page-header";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { dayName, formatTime } from "@/lib/format";
import { edit, index } from "@/routes/admin/doctors";
import { destroy as destroySchedule } from "@/routes/admin/schedules";
import type {
    DayLabelMap,
    Doctor,
    PracticeSchedule,
    SelectOption,
} from "@/types";

type Props = {
    doctor: Doctor & { schedules: PracticeSchedule[] };
    days: DayLabelMap;
};

export default function DoctorEdit({ doctor, days }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: "Dokter", href: index().url },
            { title: doctor.nama, href: edit(doctor.id).url },
        ],
    });

    const [scheduleDialogOpen, setScheduleDialogOpen] = useState(false);
    const [editingSchedule, setEditingSchedule] =
        useState<PracticeSchedule | null>(null);

    const dayOptions: SelectOption[] = Object.entries(days).map(
        ([value, label]) => ({ value, label }),
    );

    const scheduleColumns: Column<PracticeSchedule>[] = [
        {
            key: "hari",
            header: "Hari",
            cell: (schedule) => (
                <span className="font-medium">{dayName(schedule.hari)}</span>
            ),
        },
        {
            key: "jam",
            header: "Jam Praktik",
            cell: (schedule) => (
                <span className="tabular-nums">
                    {formatTime(schedule.jam_mulai)} –{" "}
                    {formatTime(schedule.jam_selesai)}
                </span>
            ),
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (schedule) => (
                <div className="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Edit jadwal"
                        onClick={() => {
                            setEditingSchedule(schedule);
                            setScheduleDialogOpen(true);
                        }}
                    >
                        <Pencil />
                    </Button>
                    <ConfirmDialog
                        trigger={
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                className="text-destructive hover:text-destructive"
                                aria-label="Hapus jadwal"
                            >
                                <Trash2 />
                            </Button>
                        }
                        title="Hapus jadwal praktik?"
                        description={`Jadwal ${dayName(schedule.hari)} ${formatTime(schedule.jam_mulai)}–${formatTime(schedule.jam_selesai)} akan dihapus.`}
                        href={destroySchedule(schedule.id).url}
                    />
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={doctor.nama} />
            <div className="px-4 py-6">
                <PageHeader
                    title={doctor.nama}
                    description={`${doctor.spesialisasi ?? "Umum"} • Biaya pemeriksaan Rp ${doctor.biaya_pemeriksaan.toLocaleString("id-ID")}`}
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={index()}>
                                <ArrowLeft />
                                Kembali
                            </Link>
                        </Button>
                    }
                />

                <ErrorAlert keys={["dokter", "jadwal"]} />

                <div className="max-w-3xl">
                    <Tabs defaultValue="data">
                        <TabsList>
                            <TabsTrigger value="data">Data Dokter</TabsTrigger>
                            <TabsTrigger value="schedules">
                                Jadwal Praktik ({doctor.schedules.length})
                            </TabsTrigger>
                        </TabsList>

                        <TabsContent value="data" className="mt-4">
                            <FormCard
                                title="Data Dokter"
                                description="Biaya pemeriksaan dipakai saat menghitung tagihan kunjungan."
                            >
                                <Form
                                    {...DoctorController.update.form(doctor.id)}
                                    options={{ preserveScroll: true }}
                                    className="space-y-6"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <FormField
                                                    label="Nama Dokter"
                                                    htmlFor="nama"
                                                    error={errors.nama}
                                                    required
                                                >
                                                    <Input
                                                        id="nama"
                                                        name="nama"
                                                        defaultValue={
                                                            doctor.nama
                                                        }
                                                        required
                                                    />
                                                </FormField>
                                                <FormField
                                                    label="Spesialisasi"
                                                    htmlFor="spesialisasi"
                                                    error={errors.spesialisasi}
                                                >
                                                    <Input
                                                        id="spesialisasi"
                                                        name="spesialisasi"
                                                        defaultValue={
                                                            doctor.spesialisasi ??
                                                            ""
                                                        }
                                                    />
                                                </FormField>
                                            </div>
                                            <FormField
                                                label="Biaya Pemeriksaan (Rp)"
                                                htmlFor="biaya_pemeriksaan"
                                                error={errors.biaya_pemeriksaan}
                                                required
                                            >
                                                <Input
                                                    id="biaya_pemeriksaan"
                                                    name="biaya_pemeriksaan"
                                                    type="number"
                                                    min={0}
                                                    step={500}
                                                    defaultValue={
                                                        doctor.biaya_pemeriksaan
                                                    }
                                                    required
                                                />
                                            </FormField>
                                            <div className="flex items-center gap-2">
                                                <Button
                                                    type="submit"
                                                    disabled={processing}
                                                >
                                                    <Save />
                                                    Simpan Perubahan
                                                </Button>
                                            </div>
                                        </>
                                    )}
                                </Form>
                            </FormCard>
                        </TabsContent>

                        <TabsContent value="schedules" className="mt-4">
                            <FormCard
                                title="Jadwal Praktik"
                                description="Pasien hanya bisa didaftarkan pada hari dokter berjadwal."
                                actions={
                                    <Button
                                        size="sm"
                                        onClick={() => {
                                            setEditingSchedule(null);
                                            setScheduleDialogOpen(true);
                                        }}
                                    >
                                        <Plus />
                                        Tambah Jadwal
                                    </Button>
                                }
                            >
                                <DataTable
                                    columns={scheduleColumns}
                                    rows={[...doctor.schedules].sort(
                                        (a, b) => a.hari - b.hari,
                                    )}
                                    rowKey={(schedule) => schedule.id}
                                    emptyTitle="Belum ada jadwal"
                                    emptyDescription="Tambahkan jadwal praktik mingguan untuk dokter ini."
                                />
                            </FormCard>
                        </TabsContent>
                    </Tabs>
                </div>

                <DialogForm
                    open={scheduleDialogOpen}
                    onOpenChange={(open) => {
                        setScheduleDialogOpen(open);
                        if (!open) {
                            setEditingSchedule(null);
                        }
                    }}
                    title={
                        editingSchedule
                            ? "Edit Jadwal Praktik"
                            : "Tambah Jadwal Praktik"
                    }
                    description="Satu hari hanya boleh memiliki satu jadwal per dokter."
                >
                    {editingSchedule ? (
                        <Form
                            key={editingSchedule.id}
                            {...DoctorScheduleController.update.form(
                                editingSchedule.id,
                            )}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setScheduleDialogOpen(false)}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <ScheduleFields
                                    days={dayOptions}
                                    errors={errors}
                                    processing={processing}
                                    day={String(editingSchedule.hari)}
                                    jamMulai={editingSchedule.jam_mulai}
                                    jamSelesai={editingSchedule.jam_selesai}
                                    idPrefix="edit"
                                    onCancel={() =>
                                        setScheduleDialogOpen(false)
                                    }
                                />
                            )}
                        </Form>
                    ) : (
                        <Form
                            {...DoctorScheduleController.store.form(doctor.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setScheduleDialogOpen(false)}
                            resetOnSuccess
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <ScheduleFields
                                    days={dayOptions}
                                    errors={errors}
                                    processing={processing}
                                    day="1"
                                    jamMulai="08:00"
                                    jamSelesai="12:00"
                                    idPrefix="create"
                                    onCancel={() =>
                                        setScheduleDialogOpen(false)
                                    }
                                />
                            )}
                        </Form>
                    )}
                </DialogForm>
            </div>
        </>
    );
}

function ScheduleFields({
    days,
    errors,
    processing,
    day,
    jamMulai,
    jamSelesai,
    idPrefix,
    onCancel,
}: {
    days: SelectOption[];
    errors: Record<string, string>;
    processing: boolean;
    day: string;
    jamMulai: string;
    jamSelesai: string;
    idPrefix: string;
    onCancel: () => void;
}) {
    return (
        <>
            <FormField
                label="Hari"
                htmlFor={`${idPrefix}-hari`}
                error={errors.hari}
                required
            >
                <FormSelect
                    name="hari"
                    options={days}
                    defaultValue={day}
                    invalid={!!errors.hari}
                />
            </FormField>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField
                    label="Jam Mulai"
                    htmlFor={`${idPrefix}-jam_mulai`}
                    error={errors.jam_mulai}
                    required
                >
                    <Input
                        id={`${idPrefix}-jam_mulai`}
                        name="jam_mulai"
                        type="time"
                        defaultValue={jamMulai}
                        required
                    />
                </FormField>
                <FormField
                    label="Jam Selesai"
                    htmlFor={`${idPrefix}-jam_selesai`}
                    error={errors.jam_selesai}
                    required
                >
                    <Input
                        id={`${idPrefix}-jam_selesai`}
                        name="jam_selesai"
                        type="time"
                        defaultValue={jamSelesai}
                        required
                    />
                </FormField>
            </div>
            <div className="flex justify-end gap-2">
                <Button type="button" variant="secondary" onClick={onCancel}>
                    Batal
                </Button>
                <Button type="submit" disabled={processing}>
                    <CalendarPlus />
                    Simpan
                </Button>
            </div>
        </>
    );
}
