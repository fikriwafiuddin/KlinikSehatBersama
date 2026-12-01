import { Form, Head } from "@inertiajs/react";
import { FlaskConical, Pencil, Plus, Save, Trash2 } from "lucide-react";
import { useState } from "react";
import MedicalActionController from "@/actions/App/Http/Controllers/Admin/MedicalActionController";
import { ConfirmDialog } from "@/components/clinic/confirm-dialog";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { DialogForm } from "@/components/clinic/dialog-form";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { FormField } from "@/components/clinic/form-field";
import { Money } from "@/components/clinic/money";
import { PageHeader } from "@/components/clinic/page-header";
import { Pagination } from "@/components/clinic/pagination";
import { SearchInput } from "@/components/clinic/search-input";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { destroy, index } from "@/routes/admin/actions";
import type { MedicalAction, Paginated } from "@/types";

type Props = {
    actions: Paginated<MedicalAction>;
    filters: { q: string };
};

type FormErrors = Record<string, string>;

export default function MedicalActionsIndex({ actions, filters }: Props) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<MedicalAction | null>(null);

    const columns: Column<MedicalAction>[] = [
        {
            key: "nama_tindakan",
            header: "Nama Tindakan",
            cell: (action) => (
                <div className="flex items-center gap-3">
                    <div className="flex size-9 items-center justify-center rounded-full bg-primary/10">
                        <FlaskConical className="size-4" />
                    </div>
                    <div>
                        <p className="font-medium">{action.nama_tindakan}</p>
                        <p className="font-mono text-xs text-muted-foreground">
                            {action.kode_tindakan}
                        </p>
                    </div>
                </div>
            ),
        },
        {
            key: "tarif",
            header: "Tarif",
            align: "right",
            cell: (action) => <Money value={action.tarif} />,
        },
        {
            key: "visit_actions_count",
            header: "Dipakai",
            align: "right",
            cell: (action) => action.visit_actions_count ?? 0,
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (action) => (
                <div className="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Edit tindakan"
                        onClick={() => {
                            setEditing(action);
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
                                aria-label="Hapus tindakan"
                            >
                                <Trash2 />
                            </Button>
                        }
                        title="Hapus tindakan?"
                        description={`${action.nama_tindakan} akan dihapus dari master tindakan.`}
                        href={destroy(action.id).url}
                    />
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Tindakan" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Tindakan Medis"
                    description="Master tindakan dan tarifnya yang dicatat dokter saat pemeriksaan."
                    actions={
                        <Button
                            onClick={() => {
                                setEditing(null);
                                setDialogOpen(true);
                            }}
                        >
                            <Plus />
                            Tambah Tindakan
                        </Button>
                    }
                />

                <div className="space-y-4">
                    <SearchInput
                        action={index().url}
                        defaultValue={filters.q}
                        placeholder="Cari kode atau nama tindakan..."
                    />
                    <ErrorAlert keys={["tindakan"]} />
                    <DataTable
                        columns={columns}
                        rows={actions.data}
                        rowKey={(action) => action.id}
                        emptyTitle="Belum ada tindakan"
                        emptyDescription="Tambahkan tindakan medis beserta tarifnya."
                    />
                    {actions.data.length > 0 && (
                        <Pagination paginated={actions} />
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
                    title={editing ? "Edit Tindakan" : "Tambah Tindakan"}
                    description="Tarif dikalikan jumlah tindakan saat dihitung ke dalam tagihan."
                >
                    {editing ? (
                        <Form
                            key={editing.id}
                            {...MedicalActionController.update.form(editing.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setDialogOpen(false)}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <ActionFields
                                    errors={errors}
                                    processing={processing}
                                    action={editing}
                                    idPrefix="edit"
                                    onCancel={() => setDialogOpen(false)}
                                />
                            )}
                        </Form>
                    ) : (
                        <Form
                            {...MedicalActionController.store.form()}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setDialogOpen(false)}
                            resetOnSuccess
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <ActionFields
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

function ActionFields({
    errors,
    processing,
    action,
    idPrefix,
    onCancel,
}: {
    errors: FormErrors;
    processing: boolean;
    action?: MedicalAction;
    idPrefix: string;
    onCancel: () => void;
}) {
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField
                    label="Kode Tindakan"
                    htmlFor={`${idPrefix}-kode_tindakan`}
                    error={errors.kode_tindakan}
                    required
                >
                    <Input
                        id={`${idPrefix}-kode_tindakan`}
                        name="kode_tindakan"
                        defaultValue={action?.kode_tindakan}
                        placeholder="TD-001"
                        required
                    />
                </FormField>
                <FormField
                    label="Nama Tindakan"
                    htmlFor={`${idPrefix}-nama_tindakan`}
                    error={errors.nama_tindakan}
                    required
                >
                    <Input
                        id={`${idPrefix}-nama_tindakan`}
                        name="nama_tindakan"
                        defaultValue={action?.nama_tindakan}
                        placeholder="Suntik"
                        required
                    />
                </FormField>
            </div>
            <FormField
                label="Tarif (Rp)"
                htmlFor={`${idPrefix}-tarif`}
                error={errors.tarif}
                required
            >
                <Input
                    id={`${idPrefix}-tarif`}
                    name="tarif"
                    type="number"
                    min={0}
                    step={500}
                    defaultValue={action?.tarif}
                    required
                />
            </FormField>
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

MedicalActionsIndex.layout = {
    breadcrumbs: [{ title: "Tindakan", href: index().url }],
};
