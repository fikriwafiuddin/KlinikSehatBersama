import { Form, Head, Link, router, useForm, usePage } from "@inertiajs/react";
import { ArrowLeft, CalendarPlus, Search, UserPlus } from "lucide-react";
import VisitController from "@/actions/App/Http/Controllers/Admin/VisitController";
import { AlertBox } from "@/components/clinic/alert-box";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { FormSelect } from "@/components/clinic/form-select";
import { PageHeader } from "@/components/clinic/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { formatDate, todayIsoDate } from "@/lib/format";
import { create, index } from "@/routes/admin/visits";
import type { Patient, RegistrationDoctorOption } from "@/types";

type Props = {
    nik: string;
    tanggal: string;
    pasien: Patient | null;
    doctors: RegistrationDoctorOption[];
};

type RegistrationForm = {
    id_pasien: number | null;
    pasien: {
        nik: string;
        nama: string;
        tanggal_lahir: string;
        no_tlp: string;
        alamat: string;
    };
    tanggal: string;
    id_dokter: string;
    keluhan: string;
};

export default function VisitCreate({ nik, tanggal, pasien, doctors }: Props) {
    const { errors } = usePage().props;

    const form = useForm<RegistrationForm>({
        id_pasien: pasien?.id ?? null,
        pasien: {
            nik: pasien?.nik ?? nik,
            nama: pasien?.nama ?? "",
            tanggal_lahir: pasien?.tanggal_lahir ?? "",
            no_tlp: pasien?.no_tlp ?? "",
            alamat: pasien?.alamat ?? "",
        },
        tanggal,
        id_dokter: "",
        keluhan: "",
    });

    const doctorOptions = doctors.map((doctor) => ({
        value: String(doctor.id),
        label: `${doctor.nama}${doctor.spesialisasi ? ` — ${doctor.spesialisasi}` : ""} (${doctor.jam_mulai ?? ""}–${doctor.jam_selesai ?? ""}, menunggu ${doctor.menunggu})`,
    }));

    // The doctors depend on the visit date: reload only that prop when the
    // date changes so the rest of the form keeps its state.
    const changeDate = (value: string) => {
        form.setData("tanggal", value);
        form.setData("id_dokter", "");

        router.get(
            create().url,
            { nik: pasien?.nik ?? form.data.pasien.nik, tanggal: value },
            {
                only: ["doctors"],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const submit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.post(VisitController.store().url);
    };

    const canSubmit =
        doctors.length > 0 &&
        (pasien !== null ||
            (form.data.pasien.nik.length === 16 &&
                form.data.pasien.nama !== "" &&
                form.data.pasien.tanggal_lahir !== ""));

    return (
        <>
            <Head title="Daftarkan Pasien" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Daftarkan Pasien"
                    description="Cari pasien berdasarkan NIK, lalu pilih dokter dan tanggal kunjungan untuk mendapatkan nomor antrean."
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={index()}>
                                <ArrowLeft />
                                Kembali
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-4 lg:grid-cols-5">
                    <div className="space-y-4 lg:col-span-2">
                        <FormCard
                            title="1. Cari Pasien"
                            description="Masukkan NIK sesuai KTP. Pasien lama akan ditampilkan, pasien baru diisi datanya."
                        >
                            <Form
                                action={create().url}
                                method="get"
                                options={{ preserveScroll: true }}
                                className="space-y-4"
                            >
                                {() => (
                                    <>
                                        <input
                                            type="hidden"
                                            name="tanggal"
                                            value={tanggal}
                                        />
                                        <FormField
                                            label="NIK"
                                            htmlFor="nik"
                                            error={errors.nik}
                                            required
                                            hint="16 digit angka."
                                        >
                                            <Input
                                                id="nik"
                                                name="nik"
                                                defaultValue={nik}
                                                inputMode="numeric"
                                                maxLength={16}
                                                required
                                                placeholder="3200000000000000"
                                            />
                                        </FormField>
                                        <Button
                                            type="submit"
                                            className="w-full"
                                        >
                                            <Search />
                                            Cari Pasien
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </FormCard>

                        {pasien && (
                            <FormCard
                                title="Pasien Ditemukan"
                                description="Data pasien lama akan dipakai untuk pendaftaran ini."
                            >
                                <dl className="space-y-2 text-sm">
                                    <div className="flex justify-between gap-4">
                                        <dt className="text-muted-foreground">
                                            Nama
                                        </dt>
                                        <dd className="font-medium">
                                            {pasien.nama}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-4">
                                        <dt className="text-muted-foreground">
                                            NIK
                                        </dt>
                                        <dd className="font-mono">
                                            {pasien.nik}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-4">
                                        <dt className="text-muted-foreground">
                                            Tanggal Lahir
                                        </dt>
                                        <dd>
                                            {formatDate(pasien.tanggal_lahir)}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-4">
                                        <dt className="text-muted-foreground">
                                            No. Telepon
                                        </dt>
                                        <dd>{pasien.no_tlp ?? "-"}</dd>
                                    </div>
                                    <div className="flex justify-between gap-4">
                                        <dt className="text-muted-foreground">
                                            Alamat
                                        </dt>
                                        <dd className="text-right">
                                            {pasien.alamat ?? "-"}
                                        </dd>
                                    </div>
                                    {(pasien.policies?.length ?? 0) > 0 && (
                                        <div className="flex justify-between gap-4">
                                            <dt className="text-muted-foreground">
                                                Polis
                                            </dt>
                                            <dd className="flex flex-wrap justify-end gap-1">
                                                {pasien.policies?.map(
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
                        )}

                        {nik !== "" &&
                            !pasien &&
                            form.data.pasien.nama === "" && (
                                <AlertBox
                                    tone="warning"
                                    title="Pasien belum terdaftar"
                                >
                                    Lengkapi data pasien baru pada langkah
                                    berikutnya. Pasien akan dibuat otomatis saat
                                    pendaftaran disimpan.
                                </AlertBox>
                            )}
                    </div>

                    <div className="space-y-4 lg:col-span-3">
                        {!pasien && (
                            <FormCard
                                title="2. Data Pasien Baru"
                                description="Data yang bertanda * wajib diisi."
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <FormField
                                        label="NIK"
                                        htmlFor="pasien-nik"
                                        error={errors["pasien.nik"]}
                                        required
                                    >
                                        <Input
                                            id="pasien-nik"
                                            value={form.data.pasien.nik}
                                            onChange={(event) =>
                                                form.setData(
                                                    "pasien.nik",
                                                    event.target.value,
                                                )
                                            }
                                            inputMode="numeric"
                                            maxLength={16}
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        label="Nama Lengkap"
                                        htmlFor="pasien-nama"
                                        error={errors["pasien.nama"]}
                                        required
                                    >
                                        <Input
                                            id="pasien-nama"
                                            value={form.data.pasien.nama}
                                            onChange={(event) =>
                                                form.setData(
                                                    "pasien.nama",
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        label="Tanggal Lahir"
                                        htmlFor="pasien-tanggal_lahir"
                                        error={errors["pasien.tanggal_lahir"]}
                                        required
                                    >
                                        <Input
                                            id="pasien-tanggal_lahir"
                                            type="date"
                                            value={
                                                form.data.pasien.tanggal_lahir
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    "pasien.tanggal_lahir",
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        label="No. Telepon"
                                        htmlFor="pasien-no_tlp"
                                        error={errors["pasien.no_tlp"]}
                                    >
                                        <Input
                                            id="pasien-no_tlp"
                                            value={form.data.pasien.no_tlp}
                                            onChange={(event) =>
                                                form.setData(
                                                    "pasien.no_tlp",
                                                    event.target.value,
                                                )
                                            }
                                            inputMode="tel"
                                        />
                                    </FormField>
                                </div>
                                <FormField
                                    label="Alamat"
                                    htmlFor="pasien-alamat"
                                    error={errors["pasien.alamat"]}
                                    className="mt-4"
                                >
                                    <Textarea
                                        id="pasien-alamat"
                                        value={form.data.pasien.alamat}
                                        onChange={(event) =>
                                            form.setData(
                                                "pasien.alamat",
                                                event.target.value,
                                            )
                                        }
                                        rows={2}
                                    />
                                </FormField>
                            </FormCard>
                        )}

                        <FormCard
                            title={
                                pasien ? "2. Pilih Dokter" : "3. Pilih Dokter"
                            }
                            description="Hanya dokter yang berjadwal dan hadir pada tanggal tersebut yang dapat dipilih."
                        >
                            <form onSubmit={submit} className="space-y-4">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <FormField
                                        label="Tanggal Kunjungan"
                                        htmlFor="reg-tanggal"
                                        error={errors.tanggal}
                                        required
                                    >
                                        <Input
                                            id="reg-tanggal"
                                            type="date"
                                            value={form.data.tanggal}
                                            onChange={(event) =>
                                                changeDate(event.target.value)
                                            }
                                            min={todayIsoDate()}
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        label="Dokter"
                                        htmlFor="reg-id_dokter"
                                        error={errors.id_dokter}
                                        required
                                    >
                                        <FormSelect
                                            name="id_dokter"
                                            options={doctorOptions}
                                            value={
                                                form.data.id_dokter || undefined
                                            }
                                            onValueChange={(value) =>
                                                form.setData("id_dokter", value)
                                            }
                                            placeholder="Pilih dokter..."
                                            invalid={!!errors.id_dokter}
                                        />
                                    </FormField>
                                </div>

                                <FormField
                                    label="Keluhan Pertama Pasien"
                                    htmlFor="reg-keluhan"
                                    error={errors.keluhan}
                                >
                                    <Textarea
                                        id="reg-keluhan"
                                        value={form.data.keluhan}
                                        onChange={(event) =>
                                            form.setData(
                                                "keluhan",
                                                event.target.value,
                                            )
                                        }
                                        rows={3}
                                        placeholder="Catat keluhan awal yang disampaikan pasien (opsional)..."
                                    />
                                </FormField>

                                {doctors.length === 0 && (
                                    <AlertBox tone="warning">
                                        Tidak ada dokter yang berjadwal pada{" "}
                                        {formatDate(form.data.tanggal)}. Pilih
                                        tanggal lain.
                                    </AlertBox>
                                )}

                                <div className="flex items-center gap-2">
                                    <Button
                                        type="submit"
                                        disabled={form.processing || !canSubmit}
                                    >
                                        {pasien ? (
                                            <>
                                                <CalendarPlus />
                                                Daftarkan {pasien.nama}
                                            </>
                                        ) : (
                                            <>
                                                <UserPlus />
                                                Simpan Pasien & Daftarkan
                                            </>
                                        )}
                                    </Button>
                                    <Button variant="secondary" asChild>
                                        <Link href={index()}>Batal</Link>
                                    </Button>
                                </div>
                            </form>
                        </FormCard>
                    </div>
                </div>
            </div>
        </>
    );
}

VisitCreate.layout = {
    breadcrumbs: [
        { title: "Pendaftaran", href: index().url },
        { title: "Daftarkan Pasien", href: create().url },
    ],
};
