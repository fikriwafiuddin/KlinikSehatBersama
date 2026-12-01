import { Form, Head } from "@inertiajs/react";
import { Pencil, Pill, Plus, Save, Trash2 } from "lucide-react";
import { useState } from "react";
import MedicineController from "@/actions/App/Http/Controllers/Admin/MedicineController";
import { ConfirmDialog } from "@/components/clinic/confirm-dialog";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { DialogForm } from "@/components/clinic/dialog-form";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { FormField } from "@/components/clinic/form-field";
import { Money } from "@/components/clinic/money";
import { PageHeader } from "@/components/clinic/page-header";
import { Pagination } from "@/components/clinic/pagination";
import { SearchInput } from "@/components/clinic/search-input";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { destroy, index } from "@/routes/admin/medicines";
import type { Medicine, Paginated } from "@/types";

type Props = {
    medicines: Paginated<Medicine>;
    filters: { q: string };
};

type FormErrors = Record<string, string>;

export default function MedicinesIndex({ medicines, filters }: Props) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<Medicine | null>(null);

    const columns: Column<Medicine>[] = [
        {
            key: "nama_obat",
            header: "Nama Obat",
            cell: (medicine) => (
                <div className="flex items-center gap-3">
                    <div className="flex size-9 items-center justify-center rounded-full bg-primary/10">
                        <Pill className="size-4" />
                    </div>
                    <div>
                        <p className="font-medium">{medicine.nama_obat}</p>
                        <p className="font-mono text-xs text-muted-foreground">
                            {medicine.kode_obat}
                        </p>
                    </div>
                </div>
            ),
        },
        {
            key: "harga_obat",
            header: "Harga",
            align: "right",
            cell: (medicine) => <Money value={medicine.harga_obat} />,
        },
        {
            key: "stok",
            header: "Stok",
            align: "center",
            cell: (medicine) =>
                medicine.stok === 0 ? (
                    <Badge>Habis</Badge>
                ) : (
                    <span className="tabular-nums">{medicine.stok}</span>
                ),
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (medicine) => (
                <div className="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Edit obat"
                        onClick={() => {
                            setEditing(medicine);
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
                                aria-label="Hapus obat"
                            >
                                <Trash2 />
                            </Button>
                        }
                        title="Hapus obat?"
                        description={`${medicine.nama_obat} akan dihapus dari master obat.`}
                        href={destroy(medicine.id).url}
                    />
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Obat" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Obat"
                    description="Master obat, harga, dan stok yang diperiksa saat dokter membuat resep."
                    actions={
                        <Button
                            onClick={() => {
                                setEditing(null);
                                setDialogOpen(true);
                            }}
                        >
                            <Plus />
                            Tambah Obat
                        </Button>
                    }
                />

                <div className="space-y-4">
                    <SearchInput
                        action={index().url}
                        defaultValue={filters.q}
                        placeholder="Cari kode atau nama obat..."
                    />
                    <ErrorAlert keys={["obat"]} />
                    <DataTable
                        columns={columns}
                        rows={medicines.data}
                        rowKey={(medicine) => medicine.id}
                        emptyTitle="Belum ada obat"
                        emptyDescription="Tambahkan obat agar dokter dapat membuat resep."
                    />
                    {medicines.data.length > 0 && (
                        <Pagination paginated={medicines} />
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
                    title={editing ? "Edit Obat" : "Tambah Obat"}
                    description="Harga dan stok dipakai saat menghitung tagihan dan memeriksa ketersediaan resep."
                >
                    {editing ? (
                        <Form
                            key={editing.id}
                            {...MedicineController.update.form(editing.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setDialogOpen(false)}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <MedicineFields
                                    errors={errors}
                                    processing={processing}
                                    medicine={editing}
                                    idPrefix="edit"
                                    onCancel={() => setDialogOpen(false)}
                                />
                            )}
                        </Form>
                    ) : (
                        <Form
                            {...MedicineController.store.form()}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setDialogOpen(false)}
                            resetOnSuccess
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <MedicineFields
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

function MedicineFields({
    errors,
    processing,
    medicine,
    idPrefix,
    onCancel,
}: {
    errors: FormErrors;
    processing: boolean;
    medicine?: Medicine;
    idPrefix: string;
    onCancel: () => void;
}) {
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField
                    label="Kode Obat"
                    htmlFor={`${idPrefix}-kode_obat`}
                    error={errors.kode_obat}
                    required
                >
                    <Input
                        id={`${idPrefix}-kode_obat`}
                        name="kode_obat"
                        defaultValue={medicine?.kode_obat}
                        placeholder="OB-001"
                        required
                    />
                </FormField>
                <FormField
                    label="Nama Obat"
                    htmlFor={`${idPrefix}-nama_obat`}
                    error={errors.nama_obat}
                    required
                >
                    <Input
                        id={`${idPrefix}-nama_obat`}
                        name="nama_obat"
                        defaultValue={medicine?.nama_obat}
                        placeholder="Paracetamol 500 mg"
                        required
                    />
                </FormField>
                <FormField
                    label="Harga (Rp)"
                    htmlFor={`${idPrefix}-harga_obat`}
                    error={errors.harga_obat}
                    required
                >
                    <Input
                        id={`${idPrefix}-harga_obat`}
                        name="harga_obat"
                        type="number"
                        min={0}
                        step={500}
                        defaultValue={medicine?.harga_obat}
                        required
                    />
                </FormField>
                <FormField
                    label="Stok"
                    htmlFor={`${idPrefix}-stok`}
                    error={errors.stok}
                    required
                    hint="Stok 0 menandakan obat habis."
                >
                    <Input
                        id={`${idPrefix}-stok`}
                        name="stok"
                        type="number"
                        min={0}
                        defaultValue={medicine?.stok}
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

MedicinesIndex.layout = {
    breadcrumbs: [{ title: "Obat", href: index().url }],
};
