import { Form, Head, Link, setLayoutProps } from "@inertiajs/react";
import { ArrowLeft, Pencil, Plus, Save, Trash2 } from "lucide-react";
import InsurancePolicyController from "@/actions/App/Http/Controllers/Admin/InsurancePolicyController";
import PatientController from "@/actions/App/Http/Controllers/Admin/PatientController";
import { ConfirmDialog } from "@/components/clinic/confirm-dialog";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { DialogForm } from "@/components/clinic/dialog-form";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { FormCard } from "@/components/clinic/form-card";
import { FormField } from "@/components/clinic/form-field";
import { PageHeader } from "@/components/clinic/page-header";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Textarea } from "@/components/ui/textarea";
import { destroy as destroyPolicy } from "@/routes/admin/policies";
import { edit, index } from "@/routes/admin/patients";
import type { InsurancePolicy, Patient as PatientType } from "@/types";
import { useState } from "react";

type Props = {
    patient: PatientType & { policies: InsurancePolicy[] };
};

export default function PatientEdit({ patient }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: "Pasien", href: index().url },
            { title: "Edit Pasien", href: edit(patient.id).url },
        ],
    });

    const [policyDialogOpen, setPolicyDialogOpen] = useState(false);
    const [editingPolicy, setEditingPolicy] = useState<InsurancePolicy | null>(
        null,
    );

    const policyColumns: Column<InsurancePolicy>[] = [
        {
            key: "no_polis",
            header: "No. Polis",
            cell: (policy) => (
                <span className="font-mono text-xs">{policy.no_polis}</span>
            ),
        },
        {
            key: "perusahaan",
            header: "Perusahaan",
            cell: (policy) => policy.perusahaan,
        },
        {
            key: "persen_tanggungan",
            header: "Tanggungan",
            align: "right",
            cell: (policy) => (
                <span className="tabular-nums">
                    {policy.persen_tanggungan}%
                </span>
            ),
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (policy) => (
                <div className="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Edit polis"
                        onClick={() => {
                            setEditingPolicy(policy);
                            setPolicyDialogOpen(true);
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
                                aria-label="Hapus polis"
                            >
                                <Trash2 />
                            </Button>
                        }
                        title="Hapus polis asuransi?"
                        description={`Polis ${policy.no_polis} (${policy.perusahaan}) akan dihapus.`}
                        href={destroyPolicy(policy.id).url}
                    />
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={`Edit ${patient.nama}`} />
            <div className="px-4 py-6">
                <PageHeader
                    title={patient.nama}
                    description={`NIK ${patient.nik}`}
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={index()}>
                                <ArrowLeft />
                                Kembali
                            </Link>
                        </Button>
                    }
                />

                <ErrorAlert keys={["pasien", "polis"]} />

                <div className="max-w-3xl">
                    <Tabs defaultValue="data">
                        <TabsList>
                            <TabsTrigger value="data">Data Pasien</TabsTrigger>
                            <TabsTrigger value="policies">
                                Polis Asuransi ({patient.policies.length})
                            </TabsTrigger>
                        </TabsList>

                        <TabsContent value="data" className="mt-4">
                            <FormCard
                                title="Data Pasien"
                                description="Perubahan disimpan ke seluruh kunjungan pasien."
                            >
                                <Form
                                    {...PatientController.update.form(
                                        patient.id,
                                    )}
                                    options={{ preserveScroll: true }}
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
                                                >
                                                    <Input
                                                        id="nik"
                                                        name="nik"
                                                        defaultValue={
                                                            patient.nik
                                                        }
                                                        inputMode="numeric"
                                                        maxLength={16}
                                                        required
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
                                                        defaultValue={
                                                            patient.nama
                                                        }
                                                        required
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
                                                        defaultValue={
                                                            patient.tanggal_lahir
                                                        }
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
                                                        defaultValue={
                                                            patient.no_tlp ?? ""
                                                        }
                                                        inputMode="tel"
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
                                                    defaultValue={
                                                        patient.alamat ?? ""
                                                    }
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

                        <TabsContent value="policies" className="mt-4">
                            <FormCard
                                title="Polis Asuransi"
                                description="Polis yang dipakai saat pembayaran dengan metode asuransi."
                                actions={
                                    <Button
                                        size="sm"
                                        onClick={() => {
                                            setEditingPolicy(null);
                                            setPolicyDialogOpen(true);
                                        }}
                                    >
                                        <Plus />
                                        Tambah Polis
                                    </Button>
                                }
                            >
                                <DataTable
                                    columns={policyColumns}
                                    rows={patient.policies}
                                    rowKey={(policy) => policy.id}
                                    emptyTitle="Belum ada polis"
                                    emptyDescription="Pasien akan ditagih secara tunai bila tidak memiliki polis."
                                />
                            </FormCard>
                        </TabsContent>
                    </Tabs>
                </div>

                <DialogForm
                    open={policyDialogOpen}
                    onOpenChange={(open) => {
                        setPolicyDialogOpen(open);
                        if (!open) {
                            setEditingPolicy(null);
                        }
                    }}
                    title={
                        editingPolicy
                            ? "Edit Polis Asuransi"
                            : "Tambah Polis Asuransi"
                    }
                    description="Polis menentukan persentase biaya yang ditanggung perusahaan asuransi."
                >
                    {editingPolicy ? (
                        <Form
                            key={editingPolicy.id}
                            {...InsurancePolicyController.update.form(
                                editingPolicy.id,
                            )}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setPolicyDialogOpen(false)}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <FormField
                                        label="No. Polis"
                                        htmlFor="edit-no_polis"
                                        error={errors.no_polis}
                                        required
                                    >
                                        <Input
                                            id="edit-no_polis"
                                            name="no_polis"
                                            defaultValue={
                                                editingPolicy.no_polis
                                            }
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        label="Perusahaan"
                                        htmlFor="edit-perusahaan"
                                        error={errors.perusahaan}
                                        required
                                    >
                                        <Input
                                            id="edit-perusahaan"
                                            name="perusahaan"
                                            defaultValue={
                                                editingPolicy.perusahaan
                                            }
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        label="Persen Tanggungan"
                                        htmlFor="edit-persen_tanggungan"
                                        error={errors.persen_tanggungan}
                                        required
                                        hint="0–100 persen dari total biaya."
                                    >
                                        <Input
                                            id="edit-persen_tanggungan"
                                            name="persen_tanggungan"
                                            type="number"
                                            min={0}
                                            max={100}
                                            defaultValue={
                                                editingPolicy.persen_tanggungan
                                            }
                                            required
                                        />
                                    </FormField>
                                    <div className="flex justify-end gap-2">
                                        <Button
                                            type="button"
                                            variant="secondary"
                                            onClick={() =>
                                                setPolicyDialogOpen(false)
                                            }
                                        >
                                            Batal
                                        </Button>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            <Save />
                                            Simpan
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    ) : (
                        <Form
                            {...InsurancePolicyController.store.form(
                                patient.id,
                            )}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setPolicyDialogOpen(false)}
                            resetOnSuccess
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <FormField
                                        label="No. Polis"
                                        htmlFor="no_polis"
                                        error={errors.no_polis}
                                        required
                                    >
                                        <Input
                                            id="no_polis"
                                            name="no_polis"
                                            placeholder="POL-000000"
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        label="Perusahaan"
                                        htmlFor="perusahaan"
                                        error={errors.perusahaan}
                                        required
                                    >
                                        <Input
                                            id="perusahaan"
                                            name="perusahaan"
                                            placeholder="Nama perusahaan asuransi"
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        label="Persen Tanggungan"
                                        htmlFor="persen_tanggungan"
                                        error={errors.persen_tanggungan}
                                        required
                                        hint="0–100 persen dari total biaya."
                                    >
                                        <Input
                                            id="persen_tanggungan"
                                            name="persen_tanggungan"
                                            type="number"
                                            min={0}
                                            max={100}
                                            defaultValue={80}
                                            required
                                        />
                                    </FormField>
                                    <div className="flex justify-end gap-2">
                                        <Button
                                            type="button"
                                            variant="secondary"
                                            onClick={() =>
                                                setPolicyDialogOpen(false)
                                            }
                                        >
                                            Batal
                                        </Button>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            <Save />
                                            Simpan
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    )}
                </DialogForm>
            </div>
        </>
    );
}
