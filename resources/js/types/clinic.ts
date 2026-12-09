import type { UserRole } from './auth';

export type Paginated<T> = {
    current_page: number;
    data: T[];
    from: number;
    last_page: number;
    links: { url: string | null; label: string; active: boolean }[];
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number;
    total: number;
};

export type Patient = {
    id: number;
    nik: string;
    nama: string;
    tanggal_lahir: string;
    no_tlp: string | null;
    alamat: string | null;
    created_at: string;
    updated_at: string;
    policies?: InsurancePolicy[];
};

export type InsurancePolicy = {
    id: number;
    id_pasien: number;
    no_polis: string;
    perusahaan: string;
    persen_tanggungan: number;
    created_at: string;
    updated_at: string;
};

export type PracticeSchedule = {
    id: number;
    id_dokter: number;
    hari: number;
    jam_mulai: string;
    jam_selesai: string;
};

export type Doctor = {
    id: number;
    nama: string;
    spesialisasi: string | null;
    biaya_pemeriksaan: number;
    visits_count?: number;
    schedules?: PracticeSchedule[];
    created_at: string;
    updated_at: string;
};

export type Medicine = {
    id: number;
    kode_obat: string;
    nama_obat: string;
    harga_obat: number;
    stok: number;
    prescription_items_count?: number;
    created_at: string;
    updated_at: string;
};

export type MedicalAction = {
    id: number;
    kode_tindakan: string;
    nama_tindakan: string;
    tarif: number;
    visit_actions_count?: number;
    created_at: string;
    updated_at: string;
};

export type Diagnosis = {
    id: number;
    kode_diagnosis: string;
    nama_diagnosis: string;
    visit_diagnoses_count?: number;
    created_at: string;
    updated_at: string;
};

export type StaffUser = {
    id: number;
    name: string;
    email: string;
    peran: UserRole | null;
    id_dokter: number | null;
    doctor: Pick<Doctor, 'id' | 'nama' | 'spesialisasi'> | null;
    created_at: string;
};

export type RoleOption = {
    value: UserRole;
    label: string;
};

export type DoctorOption = Pick<Doctor, 'id' | 'nama' | 'spesialisasi'>;

export type VisitStatusValue =
    | 'terdaftar'
    | 'sedang diperiksa'
    | 'selesai diperiksa'
    | 'dibatalkan';

export type VisitDiagnosis = {
    id: number;
    id_kunjungan: number;
    id_diagnosis: number | null;
    kode_diagnosis: string;
    nama_diagnosis: string;
};

export type VisitAction = {
    id: number;
    id_kunjungan: number;
    id_tindakan: number;
    jumlah: number;
    biaya: number;
    medical_action?: MedicalAction | null;
};

export type PrescriptionItem = {
    id: number;
    id_resep: number;
    id_obat: number;
    jumlah: number;
    aturan_pakai: string;
    harga_obat: number;
    stok_cukup: boolean;
    medicine?: Medicine | null;
};

export type Prescription = {
    id: number;
    id_kunjungan: number;
    status: 'belum ditebus' | 'sudah ditebus';
    created_at: string;
    updated_at: string;
    items?: PrescriptionItem[];
};

export type PatientTransfer = {
    id: number;
    id_kunjungan: number;
    id_dokter_asal: number;
    id_dokter_tujuan: number;
    waktu: string;
    alasan: string;
    from_doctor?: Doctor | null;
    to_doctor?: Doctor | null;
};

export type Bill = {
    id: number;
    id_kunjungan: number;
    total_biaya: number;
    status: 'terbuka' | 'ditutup';
    tanggal_tutup: string | null;
    catatan_tutup: string | null;
    created_at: string;
    updated_at: string;
    items?: BillItem[];
    payments?: Payment[];
    visit?: Visit | null;
};

export type BillItem = {
    id: number;
    id_tagihan: number;
    jenis_biaya: 'pendaftaran' | 'pemeriksaan' | 'tindakan' | 'obat';
    nama_biaya: string;
    referensi_tipe: 'tindakan_kunjungan' | 'detail_resep' | null;
    referensi_id: number | null;
    nominal: number;
    ditanggung_asuransi: number;
    ditanggung_pasien: number;
    status_bayar: 'belum lunas' | 'menunggu klaim' | 'lunas';
};

export type Payment = {
    id: number;
    id_tagihan: number;
    metode: 'tunai' | 'asuransi';
    jumlah: number;
    status: 'belum lunas' | 'menunggu klaim' | 'lunas';
    created_at: string;
    claim?: InsuranceClaim | null;
    bill?: Bill | null;
};

export type InsuranceClaim = {
    id: number;
    id_pembayaran: number;
    id_polis: number;
    jumlah_diajukan: number;
    jumlah_disetujui: number | null;
    status: 'diajukan' | 'disetujui' | 'ditolak';
    catatan: string | null;
    created_at: string;
    updated_at: string;
    policy?: InsurancePolicy | null;
    payment?: Payment | null;
};

export type Visit = {
    id: number;
    id_pasien: number;
    id_dokter: number;
    tanggal: string;
    no_antrean: number;
    status: VisitStatusValue;
    keluhan: string | null;
    hasil_pemeriksaan: string | null;
    catatan_tambahan: string | null;
    alasan_pembatalan: string | null;
    created_at: string;
    updated_at: string;
    patient?: Patient | null;
    doctor?: Doctor | null;
    transfers?: PatientTransfer[];
    diagnoses?: VisitDiagnosis[];
    actions?: VisitAction[];
    prescription?: Prescription | null;
    bill?: Bill | null;
};

export type AttendanceDoctor = {
    id: number;
    nama: string;
    spesialisasi: string | null;
    jam_mulai: string | null;
    jam_selesai: string | null;
    status: 'hadir' | 'tidak hadir';
    menunggu: number;
    pasien_menunggu: { id: number; no_antrean: number; nama: string }[];
    pengganti: DoctorOption[];
};

export type RegistrationDoctorOption = {
    id: number;
    nama: string;
    spesialisasi: string | null;
    jam_mulai: string | null;
    jam_selesai: string | null;
    menunggu: number;
};

export type StatusOption = {
    value: VisitStatusValue;
    label: string;
};

export type MedicalActionOption = Pick<
    MedicalAction,
    'id' | 'kode_tindakan' | 'nama_tindakan' | 'tarif'
>;

export type DiagnosisOption = Pick<
    Diagnosis,
    'id' | 'kode_diagnosis' | 'nama_diagnosis'
>;

export type BillSummary = {
    total_biaya: number;
    ditanggung_asuransi: number;
    ditanggung_pasien: number;
    sisa_pasien: number;
    has_payments: boolean;
    has_pending_claim: boolean;
    is_open: boolean;
    can_pay_cash: boolean;
    can_submit_insurance: boolean;
    can_close: boolean;
};

export type BillFilters = {
    q: string;
    tanggal: string;
    status: string;
};

export type ClinicInfo = {
    name: string;
    address: string;
    phone: string;
};

export type UsageLine = {
    jenis: 'pendaftaran' | 'pemeriksaan' | 'tindakan' | 'obat';
    nama: string;
    kode: string | null;
    jumlah: number;
    harga_satuan: number;
    nominal: number;
    ditanggung_asuransi: number;
    ditanggung_pasien: number;
    aturan_pakai: string | null;
};

export type MedicineOption = Pick<
    Medicine,
    'id' | 'kode_obat' | 'nama_obat' | 'harga_obat' | 'stok'
>;

export type SelectOption = {
    value: string;
    label: string;
    disabled?: boolean;
};

export type DayLabelMap = Record<string, string>;
