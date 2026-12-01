import { Form, Head } from "@inertiajs/react";
import { Pencil, Plus, Save, UserRoundCog } from "lucide-react";
import { useState } from "react";
import UserController from "@/actions/App/Http/Controllers/Admin/UserController";
import { DataTable, type Column } from "@/components/clinic/data-table";
import { DialogForm } from "@/components/clinic/dialog-form";
import { ErrorAlert } from "@/components/clinic/error-alert";
import { FormField } from "@/components/clinic/form-field";
import { FormSelect } from "@/components/clinic/form-select";
import { PageHeader } from "@/components/clinic/page-header";
import { Pagination } from "@/components/clinic/pagination";
import { StatusBadge } from "@/components/clinic/status-badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import PasswordInput from "@/components/password-input";
import { formatDateTime } from "@/lib/format";
import { index } from "@/routes/admin/users";
import type {
    DoctorOption,
    Paginated,
    RoleOption,
    StaffUser,
    UserRole,
} from "@/types";

type Props = {
    users: Paginated<StaffUser>;
    doctors: DoctorOption[];
    roles: RoleOption[];
};

type FormErrors = Record<string, string>;

export default function UsersIndex({ users, doctors, roles }: Props) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<StaffUser | null>(null);

    const columns: Column<StaffUser>[] = [
        {
            key: "name",
            header: "Nama",
            cell: (user) => (
                <div className="flex items-center gap-3">
                    <div className="flex size-9 items-center justify-center rounded-full bg-primary/10">
                        <UserRoundCog className="size-4" />
                    </div>
                    <div>
                        <p className="font-medium">{user.name}</p>
                        <p className="text-xs text-muted-foreground">
                            {user.email}
                        </p>
                    </div>
                </div>
            ),
        },
        {
            key: "peran",
            header: "Peran",
            cell: (user) =>
                user.peran ? (
                    <StatusBadge
                        status={user.peran}
                        label={
                            roles.find((role) => role.value === user.peran)
                                ?.label ?? user.peran
                        }
                    />
                ) : (
                    <span className="text-sm text-muted-foreground">
                        Belum memiliki peran
                    </span>
                ),
        },
        {
            key: "doctor",
            header: "Dokter Terhubung",
            cell: (user) =>
                user.doctor ? (
                    <span>{user.doctor.nama}</span>
                ) : (
                    <span className="text-muted-foreground">-</span>
                ),
        },
        {
            key: "created_at",
            header: "Dibuat",
            cell: (user) => (
                <span className="text-sm text-muted-foreground">
                    {formatDateTime(user.created_at)}
                </span>
            ),
        },
        {
            key: "aksi",
            header: "Aksi",
            align: "right",
            cell: (user) => (
                <div className="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Edit pengguna"
                        onClick={() => {
                            setEditing(user);
                            setDialogOpen(true);
                        }}
                    >
                        <Pencil />
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Pengguna" />
            <div className="px-4 py-6">
                <PageHeader
                    title="Pengguna"
                    description="Akun staf klinik dan perannya. Akun dokter dihubungkan ke data dokter agar bisa memakai antrean."
                    actions={
                        <Button
                            onClick={() => {
                                setEditing(null);
                                setDialogOpen(true);
                            }}
                        >
                            <Plus />
                            Tambah Pengguna
                        </Button>
                    }
                />

                <div className="space-y-4">
                    <ErrorAlert keys={["id_dokter"]} />
                    <DataTable
                        columns={columns}
                        rows={users.data}
                        rowKey={(user) => user.id}
                        emptyTitle="Belum ada pengguna"
                        emptyDescription="Tambahkan akun untuk Admin, Dokter, atau Kasir."
                    />
                    {users.data.length > 0 && <Pagination paginated={users} />}
                </div>

                <DialogForm
                    open={dialogOpen}
                    onOpenChange={(open) => {
                        setDialogOpen(open);
                        if (!open) {
                            setEditing(null);
                        }
                    }}
                    title={editing ? "Edit Pengguna" : "Tambah Pengguna"}
                    description="Peran menentukan menu yang dapat diakses. Akun dokter wajib dihubungkan ke data dokter."
                >
                    {editing ? (
                        <Form
                            key={editing.id}
                            {...UserController.update.form(editing.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setDialogOpen(false)}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <UserFields
                                    errors={errors}
                                    processing={processing}
                                    user={editing}
                                    doctors={doctors}
                                    roles={roles}
                                    idPrefix="edit"
                                    onCancel={() => setDialogOpen(false)}
                                />
                            )}
                        </Form>
                    ) : (
                        <Form
                            {...UserController.store.form()}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setDialogOpen(false)}
                            resetOnSuccess
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <UserFields
                                    errors={errors}
                                    processing={processing}
                                    doctors={doctors}
                                    roles={roles}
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

function UserFields({
    errors,
    processing,
    user,
    doctors,
    roles,
    idPrefix,
    onCancel,
}: {
    errors: FormErrors;
    processing: boolean;
    user?: StaffUser;
    doctors: DoctorOption[];
    roles: RoleOption[];
    idPrefix: string;
    onCancel: () => void;
}) {
    const [peran, setPeran] = useState<UserRole | null>(user?.peran ?? "kasir");

    const doctorOptions = doctors.map((doctor) => ({
        value: String(doctor.id),
        label: `${doctor.nama}${doctor.spesialisasi ? ` — ${doctor.spesialisasi}` : ""}`,
    }));

    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField
                    label="Nama"
                    htmlFor={`${idPrefix}-name`}
                    error={errors.name}
                    required
                >
                    <Input
                        id={`${idPrefix}-name`}
                        name="name"
                        defaultValue={user?.name}
                        required
                    />
                </FormField>
                <FormField
                    label="Email"
                    htmlFor={`${idPrefix}-email`}
                    error={errors.email}
                    required
                >
                    <Input
                        id={`${idPrefix}-email`}
                        name="email"
                        type="email"
                        defaultValue={user?.email}
                        required
                    />
                </FormField>
            </div>
            <FormField
                label={user ? "Kata Sandi Baru" : "Kata Sandi"}
                htmlFor={`${idPrefix}-password`}
                error={errors.password}
                required={!user}
                hint={
                    user
                        ? "Kosongkan bila kata sandi tidak diubah."
                        : "Minimal 8 karakter."
                }
            >
                <PasswordInput
                    id={`${idPrefix}-password`}
                    name="password"
                    autoComplete="new-password"
                    required={!user}
                />
            </FormField>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField
                    label="Peran"
                    htmlFor={`${idPrefix}-peran`}
                    error={errors.peran}
                    required
                >
                    <FormSelect
                        name="peran"
                        options={roles}
                        value={peran ?? undefined}
                        onValueChange={(value) =>
                            setPeran(value as UserRole | null)
                        }
                        invalid={!!errors.peran}
                    />
                </FormField>
                <FormField
                    label="Dokter"
                    htmlFor={`${idPrefix}-id_dokter`}
                    error={errors.id_dokter}
                    required={peran === "dokter"}
                    hint={
                        peran === "dokter"
                            ? "Wajib diisi untuk akun dokter."
                            : "Hanya dipakai untuk akun dokter."
                    }
                >
                    <FormSelect
                        name="id_dokter"
                        options={doctorOptions}
                        defaultValue={
                            user?.id_dokter ? String(user.id_dokter) : undefined
                        }
                        disabled={peran !== "dokter"}
                        placeholder="Pilih dokter..."
                        invalid={!!errors.id_dokter}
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

UsersIndex.layout = {
    breadcrumbs: [{ title: "Pengguna", href: index().url }],
};
