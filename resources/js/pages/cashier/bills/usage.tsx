import { Head } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';
import { show } from '@/routes/cashier/bills';
import type { Bill, BillSummary, ClinicInfo, UsageLine } from '@/types';

type Props = {
    bill: Bill;
    summary: BillSummary;
    clinic: ClinicInfo;
    receiptNumber: string;
    usageLines: UsageLine[];
};

const jenisLabels: Record<UsageLine['jenis'], string> = {
    pendaftaran: 'Pendaftaran',
    pemeriksaan: 'Pemeriksaan',
    tindakan: 'Tindakan',
    obat: 'Obat',
};

export default function Usage({
    bill,
    summary,
    clinic,
    receiptNumber,
    usageLines,
}: Props) {
    const visit = bill.visit;

    return (
        <>
            <Head title={`Catatan Pemakaian ${receiptNumber}`} />

            <div className="min-h-screen bg-neutral-100 print:bg-white">
                <div className="mx-auto flex max-w-3xl flex-col gap-4 p-6 print:max-w-none print:p-0">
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

                    <main className="rounded-lg border border-neutral-300 bg-white p-8 text-neutral-900 shadow-sm print:rounded-none print:border-0 print:p-0 print:shadow-none">
                        <header className="space-y-1">
                            <h1 className="text-xl font-bold tracking-tight">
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

                        <div className="my-4 border-t-2 border-neutral-800" />

                        <section className="space-y-1">
                            <h2 className="text-center text-sm font-semibold tracking-wide uppercase">
                                Catatan Pemakaian Layanan
                            </h2>
                            <p className="text-center text-xs text-neutral-600">
                                No. {receiptNumber}
                            </p>
                        </section>

                        <section className="mt-6 grid grid-cols-2 gap-x-8 gap-y-1 text-xs">
                            <MetaRow
                                label="Tanggal Kunjungan"
                                value={formatDate(visit?.tanggal)}
                            />
                            <MetaRow
                                label="Ditutup"
                                value={formatDateTime(bill.tanggal_tutup)}
                            />
                            <MetaRow
                                label="Pasien"
                                value={visit?.patient?.nama ?? '—'}
                            />
                            <MetaRow
                                label="No. Antrean"
                                value={`#${visit?.no_antrean ?? '—'}`}
                            />
                            <MetaRow
                                label="NIK"
                                value={visit?.patient?.nik ?? '—'}
                                mono
                            />
                            <MetaRow
                                label="Dokter"
                                value={visit?.doctor?.nama ?? '—'}
                            />
                        </section>

                        <table className="mt-6 w-full text-xs">
                            <thead>
                                <tr className="border-b border-neutral-400 text-left">
                                    <th className="py-1.5 pr-2 font-semibold">
                                        Rincian
                                    </th>
                                    <th className="py-1.5 pr-2 font-semibold">
                                        Kode
                                    </th>
                                    <th className="py-1.5 pr-2 text-right font-semibold">
                                        Jumlah
                                    </th>
                                    <th className="py-1.5 pr-2 text-right font-semibold">
                                        Harga Satuan
                                    </th>
                                    <th className="py-1.5 pr-2 text-right font-semibold">
                                        Nominal
                                    </th>
                                    <th className="py-1.5 pr-2 text-right font-semibold">
                                        Asuransi
                                    </th>
                                    <th className="py-1.5 text-right font-semibold">
                                        Pasien
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {usageLines.map((line, index) => (
                                    <tr
                                        key={index}
                                        className="break-inside-avoid border-b border-neutral-200 align-top"
                                    >
                                        <td className="py-1.5 pr-2">
                                            <p className="font-medium">
                                                {line.nama}
                                            </p>
                                            <p className="text-neutral-600">
                                                {jenisLabels[line.jenis]}
                                                {line.aturan_pakai &&
                                                    ` — ${line.aturan_pakai}`}
                                            </p>
                                        </td>
                                        <td className="py-1.5 pr-2 font-mono text-neutral-600">
                                            {line.kode ?? '—'}
                                        </td>
                                        <td className="py-1.5 pr-2 text-right">
                                            {line.jumlah}
                                        </td>
                                        <td className="py-1.5 pr-2 text-right">
                                            {formatRupiah(line.harga_satuan)}
                                        </td>
                                        <td className="py-1.5 pr-2 text-right">
                                            {formatRupiah(line.nominal)}
                                        </td>
                                        <td className="py-1.5 pr-2 text-right">
                                            {formatRupiah(
                                                line.ditanggung_asuransi,
                                            )}
                                        </td>
                                        <td className="py-1.5 text-right">
                                            {formatRupiah(
                                                line.ditanggung_pasien,
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot>
                                <tr className="border-t-2 border-neutral-800 font-semibold">
                                    <td colSpan={4} className="py-2 pr-2">
                                        Total Biaya
                                    </td>
                                    <td className="py-2 pr-2 text-right">
                                        {formatRupiah(summary.total_biaya)}
                                    </td>
                                    <td className="py-2 pr-2 text-right">
                                        {formatRupiah(
                                            summary.ditanggung_asuransi,
                                        )}
                                    </td>
                                    <td className="py-2 text-right">
                                        {formatRupiah(
                                            summary.ditanggung_pasien,
                                        )}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>

                        <section className="mt-8 grid grid-cols-2 gap-12 text-xs">
                            <div className="text-center">
                                <div className="mb-12">Pasien</div>
                                <div className="border-t border-neutral-500 pt-1">
                                    {visit?.patient?.nama ?? ''}
                                </div>
                            </div>
                            <div className="text-center">
                                <div className="mb-12">Kasir</div>
                                <div className="border-t border-neutral-500 pt-1">
                                    &nbsp;
                                </div>
                            </div>
                        </section>

                        {bill.catatan_tutup && (
                            <p className="mt-6 text-xs text-neutral-600">
                                Catatan: {bill.catatan_tutup}
                            </p>
                        )}
                    </main>
                </div>
            </div>
        </>
    );
}

function MetaRow({
    label,
    value,
    mono = false,
}: {
    label: string;
    value: string;
    mono?: boolean;
}) {
    return (
        <div className="flex justify-between gap-4">
            <span className="text-neutral-600">{label}</span>
            <span className={mono ? 'font-mono' : undefined}>{value}</span>
        </div>
    );
}
