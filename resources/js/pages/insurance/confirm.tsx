import { Form, Head } from '@inertiajs/react';
import { FileCheck2, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import ClaimController from '@/actions/App/Http/Controllers/Insurance/ClaimController';
import { AlertBox } from '@/components/clinic/alert-box';
import { DataTable, type Column } from '@/components/clinic/data-table';
import { DialogForm } from '@/components/clinic/dialog-form';
import { ErrorAlert } from '@/components/clinic/error-alert';
import { FormCard } from '@/components/clinic/form-card';
import { FormField } from '@/components/clinic/form-field';
import { Money } from '@/components/clinic/money';
import { PageHeader } from '@/components/clinic/page-header';
import { StatusBadge } from '@/components/clinic/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime } from '@/lib/format';
import type { InsuranceClaim } from '@/types';

type Props = {
    pending: InsuranceClaim[];
    decided: InsuranceClaim[];
};

export default function InsuranceConfirm({ pending, decided }: Props) {
    const [selectedClaim, setSelectedClaim] = useState<InsuranceClaim | null>(
        null,
    );

    const pendingColumns: Column<InsuranceClaim>[] = [
        {
            key: 'submitted_at',
            header: 'Diajukan',
            cell: (claim) => (
                <div className="space-y-0.5">
                    <div className="font-medium">#{claim.id}</div>
                    <div className="text-xs text-muted-foreground">
                        {formatDateTime(claim.created_at)}
                    </div>
                </div>
            ),
        },
        {
            key: 'patient',
            header: 'Pasien',
            cell: (claim) => {
                const patient = claim.payment?.bill?.visit?.patient;

                return (
                    <div className="space-y-0.5">
                        <div className="font-medium">
                            {patient?.nama ?? '—'}
                        </div>
                        <div className="text-xs text-muted-foreground">
                            {patient?.nik ?? '—'}
                        </div>
                    </div>
                );
            },
        },
        {
            key: 'policy',
            header: 'Polis Asuransi',
            cell: (claim) => (
                <div className="space-y-0.5">
                    <div className="font-medium">
                        {claim.policy?.perusahaan ?? '—'}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {claim.policy?.no_polis ?? '—'}
                    </div>
                </div>
            ),
        },
        {
            key: 'jumlah_diajukan',
            header: 'Jumlah Diajukan',
            className: 'text-right',
            cell: (claim) => (
                <span className="font-medium">
                    <Money value={claim.jumlah_diajukan} />
                </span>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (claim) => <StatusBadge status={claim.status} />,
        },
        {
            key: 'actions',
            header: 'Aksi',
            className: 'text-right',
            cell: (claim) => (
                <Button size="sm" onClick={() => setSelectedClaim(claim)}>
                    <FileCheck2 />
                    Konfirmasi Klaim
                </Button>
            ),
        },
    ];

    const decidedColumns: Column<InsuranceClaim>[] = [
        {
            key: 'decided_at',
            header: 'Diputuskan',
            cell: (claim) => (
                <div className="space-y-0.5">
                    <div className="font-medium">#{claim.id}</div>
                    <div className="text-xs text-muted-foreground">
                        {formatDateTime(claim.updated_at)}
                    </div>
                </div>
            ),
        },
        {
            key: 'patient',
            header: 'Pasien',
            cell: (claim) => {
                const patient = claim.payment?.bill?.visit?.patient;

                return (
                    <div className="space-y-0.5">
                        <div className="font-medium">
                            {patient?.nama ?? '—'}
                        </div>
                        <div className="text-xs text-muted-foreground">
                            {patient?.nik ?? '—'}
                        </div>
                    </div>
                );
            },
        },
        {
            key: 'policy',
            header: 'Polis Asuransi',
            cell: (claim) => (
                <div className="space-y-0.5">
                    <div className="font-medium">
                        {claim.policy?.perusahaan ?? '—'}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {claim.policy?.no_polis ?? '—'}
                    </div>
                </div>
            ),
        },
        {
            key: 'jumlah_diajukan',
            header: 'Diajukan',
            className: 'text-right',
            cell: (claim) => <Money value={claim.jumlah_diajukan} />,
        },
        {
            key: 'jumlah_disetujui',
            header: 'Disetujui',
            className: 'text-right',
            cell: (claim) =>
                claim.status === 'disetujui' &&
                claim.jumlah_disetujui !== null ? (
                    <span className="font-medium">
                        <Money value={claim.jumlah_disetujui} />
                    </span>
                ) : (
                    <span className="text-muted-foreground">—</span>
                ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (claim) => <StatusBadge status={claim.status} />,
        },
        {
            key: 'catatan',
            header: 'Catatan',
            cell: (claim) => (
                <span className="text-sm text-muted-foreground">
                    {claim.catatan || '—'}
                </span>
            ),
        },
    ];

    return (
        <>
            <Head title="Konfirmasi Klaim Asuransi (Demo)" />
            <div className="min-h-screen bg-muted/30">
                <div className="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
                    <PageHeader
                        title="Portal Konfirmasi Klaim Asuransi"
                        description="Simulasi portal perusahaan asuransi untuk menyetujui atau menolak klaim yang diajukan klinik."
                        actions={
                            <Badge variant="secondary" className="gap-1.5 px-3 py-1">
                                <ShieldCheck className="size-3.5" />
                                Mode Demo Pengujian (Tanpa Login)
                            </Badge>
                        }
                    />

                    <AlertBox tone="info" title="Halaman Demonstrasi Pengujian">
                        Halaman ini dapat diakses tanpa login khusus untuk
                        keperluan pengujian alur klaim asuransi. Keputusan yang
                        disimpan di sini akan langsung memperbarui status klaim
                        dan sisa tagihan pasien pada modul kasir.
                    </AlertBox>

                    <FormCard
                        title={`Klaim Menunggu Konfirmasi (${pending.length})`}
                        description="Pilih klaim yang berstatus diajukan untuk mencatat persetujuan penuh, persetujuan sebagian, atau penolakan."
                    >
                        <DataTable
                            columns={pendingColumns}
                            rows={pending}
                            rowKey={(claim) => claim.id}
                            emptyTitle="Tidak ada klaim yang menunggu konfirmasi"
                            emptyDescription="Ajukan klaim asuransi dari halaman tagihan kasir untuk menguji konfirmasi di sini."
                        />
                    </FormCard>

                    <FormCard
                        title={`Riwayat Keputusan Klaim (${decided.length})`}
                        description="Daftar klaim yang sudah diputuskan oleh perusahaan asuransi."
                    >
                        <DataTable
                            columns={decidedColumns}
                            rows={decided}
                            rowKey={(claim) => claim.id}
                            emptyTitle="Belum ada riwayat keputusan klaim"
                        />
                    </FormCard>
                </div>
            </div>

            {selectedClaim && (
                <ClaimDecisionDialog
                    key={selectedClaim.id}
                    claim={selectedClaim}
                    open={selectedClaim !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setSelectedClaim(null);
                        }
                    }}
                />
            )}
        </>
    );
}

function ClaimDecisionDialog({
    claim,
    open,
    onOpenChange,
}: {
    claim: InsuranceClaim;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const [status, setStatus] = useState<'disetujui' | 'ditolak'>('disetujui');
    const patient = claim.payment?.bill?.visit?.patient;

    return (
        <DialogForm
            open={open}
            onOpenChange={onOpenChange}
            title={`Konfirmasi Klaim #${claim.id}`}
            description={`${patient?.nama ?? 'Pasien'} — ${claim.policy?.perusahaan ?? 'Asuransi'} (${claim.policy?.no_polis ?? '-'})`}
        >
            <Form
                {...ClaimController.update.form(claim.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => onOpenChange(false)}
                className="space-y-4"
            >
                {({ processing, errors: formErrors }) => (
                    <>
                        <ErrorAlert keys={['status', 'jumlah_disetujui']} />
                        <FormField
                            label="Keputusan Asuransi"
                            htmlFor="status"
                            error={formErrors.status}
                            required
                        >
                            <RadioGroup
                                name="status"
                                value={status}
                                onValueChange={(value) =>
                                    setStatus(value as 'disetujui' | 'ditolak')
                                }
                                className="flex gap-6"
                            >
                                <div className="flex items-center space-x-2">
                                    <RadioGroupItem
                                        value="disetujui"
                                        id="status-disetujui"
                                    />
                                    <Label htmlFor="status-disetujui">
                                        Disetujui
                                    </Label>
                                </div>
                                <div className="flex items-center space-x-2">
                                    <RadioGroupItem
                                        value="ditolak"
                                        id="status-ditolak"
                                    />
                                    <Label htmlFor="status-ditolak">
                                        Ditolak
                                    </Label>
                                </div>
                            </RadioGroup>
                        </FormField>
                        {status === 'disetujui' && (
                            <FormField
                                label="Jumlah Disetujui (Rp)"
                                htmlFor="jumlah_disetujui"
                                error={formErrors.jumlah_disetujui}
                                required
                                hint={`Diajukan: Rp ${claim.jumlah_diajukan.toLocaleString('id-ID')}. Selisih menjadi tanggungan pasien.`}
                            >
                                <Input
                                    id="jumlah_disetujui"
                                    name="jumlah_disetujui"
                                    type="number"
                                    min={0}
                                    max={claim.jumlah_diajukan}
                                    defaultValue={claim.jumlah_diajukan}
                                    required
                                />
                            </FormField>
                        )}
                        <FormField
                            label="Catatan (opsional)"
                            htmlFor="catatan"
                            error={formErrors.catatan}
                        >
                            <Textarea
                                id="catatan"
                                name="catatan"
                                rows={2}
                                placeholder="Mis. klaim disetujui sebagian karena tindakan tidak tercakup."
                            />
                        </FormField>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => onOpenChange(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={processing}>
                                Simpan Keputusan
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </DialogForm>
    );
}
