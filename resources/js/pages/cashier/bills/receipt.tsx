import { Head } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';
import { show } from '@/routes/cashier/bills';
import type { Bill, BillSummary, ClinicInfo } from '@/types';

type Props = {
    bill: Bill;
    summary: BillSummary;
    clinic: ClinicInfo;
    receiptNumber: string;
};

export default function Receipt({
    bill,
    summary,
    clinic,
    receiptNumber,
}: Props) {
    const visit = bill.visit;

    return (
        <>
            <Head title={`Struk ${receiptNumber}`} />

            <div className="min-h-screen bg-neutral-100 print:bg-white">
                <div className="mx-auto flex max-w-md flex-col gap-4 p-6 print:max-w-none print:p-0">
                    <div className="flex items-center justify-between print:hidden">
                        <Button variant="outline" asChild>
                            <a href={show(bill.id_kunjungan).url}>
                                <ArrowLeft />
                                Kembali
                            </a>
                        </Button>
                        <Button onClick={() => window.print()}>
                            <Printer />
                            Cetak
                        </Button>
                    </div>

                    <main className="rounded-lg border border-neutral-300 bg-white p-6 text-neutral-900 shadow-sm print:rounded-none print:border-0 print:p-0 print:shadow-none">
                        <header className="text-center">
                            <h1 className="text-lg font-bold tracking-tight">
                                {clinic.name}
                            </h1>
                            {clinic.address && (
                                <p className="text-xs text-neutral-600">
                                    {clinic.address}
                                </p>
                            )}
                            {clinic.phone && (
                                <p className="text-xs text-neutral-600">
                                    Telp. {clinic.phone}
                                </p>
                            )}
                        </header>

                        <div className="my-4 border-t border-dashed border-neutral-400" />

                        <section className="space-y-1 text-center">
                            <h2 className="text-sm font-semibold tracking-wide uppercase">
                                Struk Pembayaran
                            </h2>
                            <p className="text-xs text-neutral-600">
                                No. {receiptNumber}
                            </p>
                        </section>

                        <div className="my-4 border-t border-dashed border-neutral-400" />

                        <section className="space-y-1 text-xs">
                            <div className="flex justify-between gap-4">
                                <span className="text-neutral-600">
                                    Ditutup
                                </span>
                                <span>
                                    {formatDateTime(bill.tanggal_tutup)}
                                </span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-neutral-600">Pasien</span>
                                <span>{visit?.patient?.nama ?? '—'}</span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-neutral-600">NIK</span>
                                <span className="font-mono">
                                    {visit?.patient?.nik ?? '—'}
                                </span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-neutral-600">Dokter</span>
                                <span>{visit?.doctor?.nama ?? '—'}</span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-neutral-600">
                                    Tanggal Kunjungan
                                </span>
                                <span>{formatDate(visit?.tanggal)}</span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-neutral-600">
                                    No. Antrean
                                </span>
                                <span>#{visit?.no_antrean ?? '—'}</span>
                            </div>
                        </section>

                        <div className="my-4 border-t border-dashed border-neutral-400" />

                        <section className="space-y-2 text-xs">
                            <h3 className="font-semibold tracking-wide uppercase">
                                Pembayaran
                            </h3>
                            {(bill.payments ?? []).map((payment) => (
                                <div
                                    key={payment.id}
                                    className="space-y-0.5 border-b border-dotted border-neutral-300 pb-2 last:border-b-0"
                                >
                                    <div className="flex justify-between gap-4">
                                        <span>
                                            {payment.metode === 'tunai'
                                                ? 'Tunai'
                                                : 'Asuransi'}
                                        </span>
                                        <span className="font-medium">
                                            {formatRupiah(payment.jumlah)}
                                        </span>
                                    </div>
                                    {payment.claim && (
                                        <div className="flex justify-between gap-4 text-neutral-600">
                                            <span>
                                                {payment.claim.policy
                                                    ?.perusahaan ?? 'Polis'}
                                                {payment.claim
                                                    .jumlah_disetujui !==
                                                    null &&
                                                    ` — disetujui ${formatRupiah(payment.claim.jumlah_disetujui)}`}
                                            </span>
                                            <StatusText
                                                status={payment.claim.status}
                                            />
                                        </div>
                                    )}
                                </div>
                            ))}
                        </section>

                        <div className="my-4 border-t border-dashed border-neutral-400" />

                        <section className="space-y-1 text-xs">
                            <div className="flex justify-between gap-4">
                                <span className="text-neutral-600">
                                    Total Biaya
                                </span>
                                <span>{formatRupiah(summary.total_biaya)}</span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-neutral-600">
                                    Ditanggung Asuransi
                                </span>
                                <span>
                                    {formatRupiah(summary.ditanggung_asuransi)}
                                </span>
                            </div>
                            <div className="flex justify-between gap-4 font-semibold">
                                <span>Ditanggung Pasien</span>
                                <span>
                                    {formatRupiah(summary.ditanggung_pasien)}
                                </span>
                            </div>
                        </section>

                        {bill.catatan_tutup && (
                            <>
                                <div className="my-4 border-t border-dashed border-neutral-400" />
                                <p className="text-xs text-neutral-600">
                                    Catatan: {bill.catatan_tutup}
                                </p>
                            </>
                        )}

                        <div className="my-4 border-t border-dashed border-neutral-400" />

                        <footer className="space-y-1 text-center text-xs text-neutral-600">
                            <p>Terima kasih atas kunjungan Anda.</p>
                            <p>Simpan struk ini sebagai bukti pembayaran.</p>
                        </footer>
                    </main>
                </div>
            </div>
        </>
    );
}

function StatusText({ status }: { status: string }) {
    const label =
        status === 'disetujui'
            ? 'Disetujui'
            : status === 'ditolak'
              ? 'Ditolak'
              : 'Diajukan';

    return <span>({label})</span>;
}
