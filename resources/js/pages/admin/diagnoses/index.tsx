import { Form, Head } from "@inertiajs/react";
import { ClipboardCheck, Pencil, Plus, Save, Trash2 } from "lucide-react";
import { useState } from "react";
import DiagnosisController from "@/actions/App/Http/Controllers/Admin/DiagnosisController";
import { ConfirmDialog } from "@/components/clinic/confirm-dialog";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { DialogForm } from "@/components/clinic/dialog-form";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { FormField } from "@/components/clinic/form-field";
import { PageHeader } from "@/components/clinic/page-header";
import { Pagination } from "@/components/clinic/pagination";
import { SearchInput } from "@/components/clinic/search-input";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { destroy, index } from "@/routes/admin/diagnoses";
import type { Diagnosis, Paginated } from "@/types";

type Props = {
    diagnoses: Paginated<Diagnosis>;
    filters: { q: string };
};

type FormErrors = Record<string, string>;

export default function DiagnosesIndex({ diagnoses, filters }: Props) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<Diagnosis | null>(null);

    const columns: Column<Diagnosis>[] = [
        {
            key: "nama_diagnosis",
            header: "Nama Diagnosis",
            cell: (diagnosis) => (
                <div className="flex items-center gap-3">
                    <div className="flex size-9 items-center justify-center rounded-full bg-primary/10">
                        <ClipboardCheck className="size-4" />
                    </div>
                    <div>
                        <p className="font-medium">{diagnosis.nama_diagnosis}</p>
                        <p className="font-mono text-xs text-muted-foreground">
                            {diagnosis.kode_diagnosis}
                        </p>
                    </div>
                </div>
            ),
        },
        {
            key: "visit_diagnoses_count",
            header: "Dipakai",
            align: "right",
            cell: (diagnosis) => diagnosis.visit_diagnoses_count ?? 0,
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (diagnosis) => (
                <div className="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Edit diagnosis"
                        onClick={() => {
                            setEditing(diagnosis);
                            setDialogOpen(true);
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
                                aria-label="Hapus diagnosis"
                            >
                                <Trash2 />
                            </Button>
                        }
                        title="Hapus diagnosis?"
                        description={`${diagnosis.nama_diagnosis} akan dihapus dari master diagnosis.`}
                        href={destroy(diagnosis.id).url}
                    />
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Diagnosis" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Master Diagnosis"
                    description="Daftar diagnosis yang dapat dipilih dokter saat memeriksa pasien."
                    actions={
                        <Button
                            onClick={() => {
                                setEditing(null);
                                setDialogOpen(true);
                            }}
                        >
                            <Plus />
                            Tambah Diagnosis
                        </Button>
                    }
                />

                <div className="space-y-4">
                    <SearchInput
                        action={index().url}
                        defaultValue={filters.q}
                        placeholder="Cari kode atau nama diagnosis..."
                    />
                    <ErrorAlert keys={["diagnosis"]} />
                    <DataTable
                        columns={columns}
                        rows={diagnoses.data}
                        rowKey={(diagnosis) => diagnosis.id}
                        emptyTitle="Belum ada diagnosis"
                        emptyDescription="Tambahkan data diagnosis agar dokter dapat memilihnya saat pemeriksaan."
                    />
                    {diagnoses.data.length > 0 && (
                        <Pagination paginated={diagnoses} />
                    )}
                </div>

                <DialogForm
                    open={dialogOpen}
                    onOpenChange={(open) => {
                        setDialogOpen(open);
                        if (!open) {
                            setEditing(null);
                        }
                    }}
                    title={editing ? "Edit Diagnosis" : "Tambah Diagnosis"}
                    description="Masukkan kode ICD/diagnosis dan nama diagnosis."
                >
                    {editing ? (
                        <Form
                            key={editing.id}
                            {...DiagnosisController.update.form(editing.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setDialogOpen(false)}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <DiagnosisFields
                                    errors={errors}
                                    processing={processing}
                                    diagnosis={editing}
                                    idPrefix="edit"
                                    onCancel={() => setDialogOpen(false)}
                                />
                            )}
                        </Form>
                    ) : (
                        <Form
                            {...DiagnosisController.store.form()}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setDialogOpen(false)}
                            resetOnSuccess
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <DiagnosisFields
                                    errors={errors}
                                    processing={processing}
                                    idPrefix="create"
                                    onCancel={() => setDialogOpen(false)}
                                />
                            )}
                        </Form>
                    )}
                </DialogForm>
            </div>
        </>
    );
}

function DiagnosisFields({
    errors,
    processing,
    diagnosis,
    idPrefix,
    onCancel,
}: {
    errors: FormErrors;
    processing: boolean;
    diagnosis?: Diagnosis;
    idPrefix: string;
    onCancel: () => void;
}) {
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField
                    label="Kode Diagnosis"
                    htmlFor={`${idPrefix}-kode_diagnosis`}
                    error={errors.kode_diagnosis}
                    required
                >
                    <Input
                        id={`${idPrefix}-kode_diagnosis`}
                        name="kode_diagnosis"
                        defaultValue={diagnosis?.kode_diagnosis}
                        placeholder="J00"
                        required
                    />
                </FormField>
                <FormField
                    label="Nama Diagnosis"
                    htmlFor={`${idPrefix}-nama_diagnosis`}
                    error={errors.nama_diagnosis}
                    required
                >
                    <Input
                        id={`${idPrefix}-nama_diagnosis`}
                        name="nama_diagnosis"
                        defaultValue={diagnosis?.nama_diagnosis}
                        placeholder="Common cold (influenza)"
                        required
                    />
                </FormField>
            </div>
            <div className="flex justify-end gap-2">
                <Button type="button" variant="secondary" onClick={onCancel}>
                    Batal
                </Button>
                <Button type="submit" disabled={processing}>
                    <Save />
                    Simpan
                </Button>
            </div>
        </>
    );
}

DiagnosesIndex.layout = {
    breadcrumbs: [{ title: "Diagnosis", href: index().url }],
};

