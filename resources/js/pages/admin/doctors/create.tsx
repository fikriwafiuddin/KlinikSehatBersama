import { Form, Head, Link } from "@inertiajs/react";
import { ArrowLeft, Save } from "lucide-react";
import { useState } from "react";
import DoctorController from "@/actions/App/Http/Controllers/Admin/DoctorController";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { PageHeader } from "@/components/clinic/page-header";
import PasswordInput from "@/components/password-input";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Separator } from "@/components/ui/separator";
import { create, index } from "@/routes/admin/doctors";

export default function DoctorCreate() {
    const [createAccount, setCreateAccount] = useState(true);

    return (
        <>
            <Head title="Tambah Dokter" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Tambah Dokter"
                    description="Data dokter, tarif pemeriksaan, dan akun login dokter. Jadwal praktik diatur setelah data disimpan."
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
                        title="Data Dokter & Akun Login"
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

                                    <Separator />

                                    <div className="space-y-4">
                                        <div className="flex items-start gap-3">
                                            <input
                                                type="hidden"
                                                name="create_account"
                                                value={
                                                    createAccount ? "1" : "0"
                                                }
                                            />
                                            <Checkbox
                                                id="create_account"
                                                checked={createAccount}
                                                onCheckedChange={(checked) =>
                                                    setCreateAccount(
                                                        checked === true,
                                                    )
                                                }
                                                className="mt-0.5"
                                            />
                                            <div className="space-y-1">
                                                <Label
                                                    htmlFor="create_account"
                                                    className="cursor-pointer font-medium"
                                                >
                                                    Buat akun login untuk dokter
                                                    ini
                                                </Label>
                                                <p className="text-xs text-muted-foreground">
                                                    {createAccount
                                                        ? "Akun otomatis dihubungkan ke dokter ini dengan peran Dokter."
                                                        : "Akun login dapat dibuat nanti melalui menu Pengguna."}
                                                </p>
                                            </div>
                                        </div>

                                        {createAccount && (
                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <FormField
                                                    label="Email Login"
                                                    htmlFor="email"
                                                    error={errors.email}
                                                    required
                                                >
                                                    <Input
                                                        id="email"
                                                        name="email"
                                                        type="email"
                                                        placeholder="dokter@klinik.id"
                                                        required
                                                    />
                                                </FormField>
                                                <FormField
                                                    label="Kata Sandi"
                                                    htmlFor="password"
                                                    error={errors.password}
                                                    required
                                                    hint="Minimal 8 karakter."
                                                >
                                                    <PasswordInput
                                                        id="password"
                                                        name="password"
                                                        minLength={8}
                                                        required
                                                    />
                                                </FormField>
                                            </div>
                                        )}
                                    </div>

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
