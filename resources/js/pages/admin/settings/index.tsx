import { Form, Head } from "@inertiajs/react";
import { Save } from "lucide-react";
import ClinicSettingController from "@/actions/App/Http/Controllers/Admin/ClinicSettingController";
import { AlertBox } from "@/components/clinic/alert-box";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { PageHeader } from "@/components/clinic/page-header";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { index } from "@/routes/admin/settings";

type Props = {
    biaya_pendaftaran: number;
};

export default function ClinicSettings({ biaya_pendaftaran }: Props) {
    return (
        <>
            <Head title="Pengaturan Klinik" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Pengaturan Klinik"
                    description="Tarif yang dipakai sistem saat menghitung tagihan kunjungan."
                />

                <div className="max-w-2xl space-y-4">
                    <AlertBox tone="info" title="Biaya pendaftaran">
                        Biaya ini ditambahkan ke setiap tagihan sebagai komponen
                        "biaya pendaftaran", selain biaya pemeriksaan dokter,
                        tindakan, dan obat.
                    </AlertBox>

                    <FormCard title="Tarif" description="Nominal dalam rupiah.">
                        <Form
                            {...ClinicSettingController.update.form()}
                            options={{ preserveScroll: true }}
                            className="space-y-6"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <FormField
                                        label="Biaya Pendaftaran (Rp)"
                                        htmlFor="biaya_pendaftaran"
                                        error={errors.biaya_pendaftaran}
                                        required
                                    >
                                        <Input
                                            id="biaya_pendaftaran"
                                            name="biaya_pendaftaran"
                                            type="number"
                                            min={0}
                                            step={500}
                                            defaultValue={biaya_pendaftaran}
                                            required
                                        />
                                    </FormField>
                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            <Save />
                                            Simpan Pengaturan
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

ClinicSettings.layout = {
    breadcrumbs: [{ title: "Pengaturan", href: index().url }],
};
