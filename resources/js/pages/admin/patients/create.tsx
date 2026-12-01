import { Form, Head, Link } from "@inertiajs/react";
import { ArrowLeft, Save } from "lucide-react";
import PatientController from "@/actions/App/Http/Controllers/Admin/PatientController";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { PageHeader } from "@/components/clinic/page-header";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { create, index } from "@/routes/admin/patients";

export default function PatientCreate() {
    return (
        <>
            <Head title="Tambah Pasien" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Tambah Pasien"
                    description="Isi data pasien baru berdasarkan nomor identitas (NIK)."
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={index()}>
                                <ArrowLeft />
                                Kembali
                            </Link>
                        </Button>
                    }
                />

                <div className="max-w-2xl">
                    <FormCard
                        title="Data Pasien"
                        description="Data yang bertanda * wajib diisi."
                    >
                        <Form
                            {...PatientController.store.form()}
                            options={{ preserveScroll: true }}
                            resetOnSuccess={false}
                            className="space-y-6"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <FormField
                                            label="NIK"
                                            htmlFor="nik"
                                            error={errors.nik}
                                            required
                                            hint="16 digit angka sesuai KTP."
                                        >
                                            <Input
                                                id="nik"
                                                name="nik"
                                                inputMode="numeric"
                                                maxLength={16}
                                                required
                                                placeholder="3200000000000000"
                                            />
                                        </FormField>
                                        <FormField
                                            label="Nama Lengkap"
                                            htmlFor="nama"
                                            error={errors.nama}
                                            required
                                        >
                                            <Input
                                                id="nama"
                                                name="nama"
                                                required
                                                placeholder="Nama sesuai KTP"
                                            />
                                        </FormField>
                                        <FormField
                                            label="Tanggal Lahir"
                                            htmlFor="tanggal_lahir"
                                            error={errors.tanggal_lahir}
                                            required
                                        >
                                            <Input
                                                id="tanggal_lahir"
                                                name="tanggal_lahir"
                                                type="date"
                                                required
                                            />
                                        </FormField>
                                        <FormField
                                            label="No. Telepon"
                                            htmlFor="no_tlp"
                                            error={errors.no_tlp}
                                        >
                                            <Input
                                                id="no_tlp"
                                                name="no_tlp"
                                                inputMode="tel"
                                                placeholder="08xxxxxxxxxx"
                                            />
                                        </FormField>
                                    </div>
                                    <FormField
                                        label="Alamat"
                                        htmlFor="alamat"
                                        error={errors.alamat}
                                    >
                                        <Textarea
                                            id="alamat"
                                            name="alamat"
                                            rows={3}
                                            placeholder="Alamat tempat tinggal"
                                        />
                                    </FormField>
                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                            data-test="save-patient-button"
                                        >
                                            <Save />
                                            Simpan
                                        </Button>
                                        <Button variant="secondary" asChild>
                                            <Link href={index()}>Batal</Link>
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </FormCard>
                </div>
            </div>
        </>
    );
}

PatientCreate.layout = {
    breadcrumbs: [
        { title: "Pasien", href: index().url },
        { title: "Tambah Pasien", href: create().url },
    ],
};
