import { Form, Head, Link } from "@inertiajs/react";
import { ArrowLeft, Save } from "lucide-react";
import DoctorController from "@/actions/App/Http/Controllers/Admin/DoctorController";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { PageHeader } from "@/components/clinic/page-header";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { create, index } from "@/routes/admin/doctors";

export default function DoctorCreate() {
    return (
        <>
            <Head title="Tambah Dokter" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Tambah Dokter"
                    description="Data dokter dan tarif pemeriksaan. Jadwal praktik diatur setelah data disimpan."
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
                        title="Data Dokter"
                        description="Data yang bertanda * wajib diisi."
                    >
                        <Form
                            {...DoctorController.store.form()}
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
                                                placeholder="dr. Nama Dokter"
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
                                                placeholder="Umum"
                                            />
                                        </FormField>
                                    </div>
                                    <FormField
                                        label="Biaya Pemeriksaan (Rp)"
                                        htmlFor="biaya_pemeriksaan"
                                        error={errors.biaya_pemeriksaan}
                                        required
                                        hint="Dikenakan sekali per kunjungan selain biaya pendaftaran."
                                    >
                                        <Input
                                            id="biaya_pemeriksaan"
                                            name="biaya_pemeriksaan"
                                            type="number"
                                            min={0}
                                            step={500}
                                            defaultValue={75000}
                                            required
                                        />
                                    </FormField>
                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            <Save />
                                            Simpan & Atur Jadwal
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

DoctorCreate.layout = {
    breadcrumbs: [
        { title: "Dokter", href: index().url },
        { title: "Tambah Dokter", href: create().url },
    ],
};
