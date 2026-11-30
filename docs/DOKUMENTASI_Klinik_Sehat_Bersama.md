# Dokumentasi Sistem Informasi Klinik Sehat Bersama

> Dokumen ini adalah versi teks dari 2 file PDF: (1) soal "Tugas Tengah Semester Ganjil 2026-2027" dan (2) jawaban UML mahasiswa (Use Case, Activity, Class, Sequence).
> Tujuan: dipakai sebagai konteks/spesifikasi oleh AI agent untuk membangun sistem. Semua diagram sudah diubah menjadi teks.
>
> **Legenda sumber informasi**
>
> - `[SOAL]` = berasal dari teks soal
> - `[UML]` = berasal dari diagram jawaban
> - `[ASUMSI]` = tidak tertulis eksplisit, disimpulkan/disarankan; boleh diubah
> - `[CATATAN]` = ketidakkonsistenan/celah di sumber yang perlu diketahui agent

Identitas penyusun UML: Muhammad Fikri Wafiuddin, NIM 243107030080, Kelas 3D, Absen 14 (D3 Manajemen Informatika, Polinema PSDKU Kediri).

---

## 1. Ringkasan Sistem

Klinik Sehat Bersama membutuhkan sistem informasi untuk mengelola: **pasien, dokter, jadwal praktik, pemeriksaan, resep, pembayaran, dan klaim asuransi**. `[SOAL]`

Alur utama (end-to-end):

1. Admin mendaftarkan pasien (cari berdasarkan nomor identitas; pasien lama → tampilkan data, pasien baru → buat data).
2. Admin memilih dokter dan tanggal kunjungan; sistem membuat nomor antrean.
3. Jika dokter tidak hadir → Admin mengubah status kehadiran → pasien dipindahkan ke dokter lain yang berjadwal hari itu → pemindahan dicatat.
4. Dokter memanggil pasien dan melakukan pemeriksaan (keluhan, hasil pemeriksaan, diagnosis, tindakan, catatan).
5. Jika perlu obat, dokter membuat resep (cek stok; stok habis hanya memberi info, resep tetap bisa disimpan).
6. Setelah pemeriksaan selesai, sistem menghitung biaya (pendaftaran + pemeriksaan + tindakan + obat).
7. Kasir memproses pembayaran (tunai atau asuransi). Untuk asuransi, sistem menghitung porsi asuransi vs pasien dan mengajukan klaim.
8. Kasir menutup transaksi hanya jika seluruh biaya sudah punya status pembayaran yang jelas.

---

## 2. Aktor dan Entitas

| Nama                         | Aktor?                                   | Entitas (class)?                                       | Keterangan                                                                                                        |
| ---------------------------- | ---------------------------------------- | ------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------- |
| Admin (petugas administrasi) | Ya                                       | Tidak                                                  | Mendaftar pasien, ubah kehadiran dokter, pindahkan pasien, batalkan pendaftaran, kelola jadwal & data dokter      |
| Dokter                       | **Ya**                                   | **Ya**                                                 | Aktor karena menggunakan sistem (periksa, resep); entitas karena datanya disimpan (jadwal, kehadiran, pemindahan) |
| Kasir                        | Ya                                       | Tidak                                                  | Hitung biaya, proses pembayaran, tutup transaksi                                                                  |
| Pasien                       | **Tidak** (di use case)                  | **Ya**                                                 | Pasien tidak mengoperasikan sistem; pendaftaran lewat Admin                                                       |
| Perusahaan Asuransi          | Aktor eksternal (di Activity & Sequence) | Tidak (hanya data `Polis_asuransi` & `Klaim_asuransi`) | Memverifikasi klaim: disetujui/ditolak                                                                            |

`[CATATAN]` Perusahaan Asuransi muncul sebagai swimlane/participant di Activity "Pembayaran" dan Sequence Diagram, tetapi **tidak digambar** di Use Case Diagram.

---

## 3. Jawaban atas Pertanyaan Desain di Soal `[UML]`

| Pertanyaan                       | Keputusan                                                                                                                                                                                                                                                                                                                |
| -------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Pasien aktor atau entity?        | **Entity**. Pendaftaran dilakukan oleh Admin.                                                                                                                                                                                                                                                                            |
| Dokter aktor atau entity?        | **Keduanya**: aktor (memeriksa, resep) dan entity (`Dokter`, `Jadwal_praktik`, `Kehadiran_dokter`).                                                                                                                                                                                                                      |
| Kunjungan perlu class sendiri?   | **Ya**. `Kunjungan` adalah pusat model: pasien dapat mendaftar berkali-kali, ke dokter berbeda; diagnosis, tindakan, resep, tagihan semua menempel ke Kunjungan.                                                                                                                                                         |
| Resep bergantung pada Kunjungan? | **Ya**. `Kunjungan 1 — 0..1 Resep` (kunjungan tanpa obat boleh tidak punya resep). Resep tidak berdiri sendiri.                                                                                                                                                                                                          |
| Memodelkan banyak diagnosis?     | Class terpisah `Diagnosis_kunjungan` (kode_diagnosis, nama_diagnosis) yang berelasi **banyak-ke-satu** ke `Kunjungan` (komposisi).                                                                                                                                                                                       |
| Memodelkan banyak tindakan?      | Class asosiasi `Tindakan_kunjungan` (jumlah, biaya) antara `Kunjungan` dan master `Tindakan`.                                                                                                                                                                                                                            |
| Memodelkan pembayaran asuransi?  | `Tagihan` → `Pembayaran` (0..*) → `Klaim_asuransi` (0..1) → `Polis_asuransi`. `Detail_tagihan` menyimpan pembagian `ditanggung_asuransi` dan `ditanggung_pasien` per komponen biaya.                                                                                                                                     |
| Jika dokter tidak hadir?         | Status di `Kehadiran_dokter` diubah "tidak hadir" → sistem mencari dokter lain yang berjadwal hari itu → Admin memilih pengganti → sistem memindahkan pasien dan mencatat di `Pemindahan_pasien` (dokter asal, dokter tujuan, waktu, alasan). Jika tidak ada pengganti: pasien diberi tahu (jadwal ulang atau batalkan). |

---

## 4. Aturan Bisnis (Business Rules)

Dari teks soal `[SOAL]` kecuali ditandai lain.

**Pendaftaran**

- BR-01: Pendaftaran hanya melalui petugas administrasi (Admin).
- BR-02: Pasien memberi nomor identitas (NIK); sistem mencari apakah sudah pernah berobat.
- BR-03: Pasien lama → tampilkan data. Pasien baru → Admin wajib membuat data pasien.
- BR-04: Satu pasien boleh mendaftar lebih dari sekali (tanggal berbeda) dan ke dokter berbeda.
- BR-05: Pendaftaran disimpan dan menghasilkan nomor antrean. `[UML]`

**Jadwal & kehadiran dokter**

- BR-06: Dokter punya jadwal praktik (hari, jam mulai, jam selesai), tetapi jadwal ≠ pasti hadir.
- BR-07: Admin dapat mengubah status kehadiran dokter (per tanggal).
- BR-08: Dokter tidak hadir → pasien terdaftar **harus** dipindahkan ke dokter lain yang punya jadwal pada hari itu.
- BR-09: Setiap pemindahan **wajib dicatat**.
- BR-10: Jika tidak ada dokter pengganti, Admin memberi tahu pasien (jadwal ulang atau batalkan). `[UML]`

**Pembatalan**

- BR-11: Pendaftaran boleh dibatalkan **hanya jika pemeriksaan belum dimulai**; jika sudah dimulai, pembatalan ditolak dan pasien diinformasikan. Jika berhasil: status = dibatalkan, antrean dilepas. `[UML]`

**Pemeriksaan**

- BR-12: Dokter memeriksa setelah pasien dipanggil.
- BR-13: Dokter dapat mencatat keluhan, hasil pemeriksaan, diagnosis, tindakan, catatan tambahan.
- BR-14: Satu kunjungan boleh punya **>1 diagnosis** dan **>1 tindakan**. Tindakan bersifat opsional (ada keputusan "perlu tindakan?"). `[UML]`

**Resep & obat**

- BR-15: Dokter membuat resep jika memberi obat. Satu resep memuat beberapa obat, masing-masing dengan jumlah dan aturan pakai berbeda.
- BR-16: Tidak semua obat tersedia di klinik.
- BR-17: Jika obat tidak tersedia, sistem **menampilkan informasi ke dokter**, tetapi dokter **tetap dapat menyimpan resep** (stok habis tidak memblokir).
- BR-18: Resep tersimpan dengan status "belum ditebus". `[UML]`

**Biaya**

- BR-19: Setelah pemeriksaan selesai, sistem menghitung total dari: biaya pendaftaran + biaya pemeriksaan + biaya tindakan + biaya obat.

**Pembayaran & asuransi**

- BR-20: Metode bayar: tunai atau asuransi.
- BR-21: Untuk asuransi, tidak semua biaya ditanggung. Sistem menghitung **Total biaya**, **Ditanggung asuransi**, **Ditanggung pasien**.
- BR-22: Klaim dikirim ke perusahaan asuransi. Disetujui → catat jumlah disetujui dan hitung sisa pembayaran pasien. **Ditolak → status pembayaran pasien menjadi "belum lunas"**.
- BR-23: Kasir **hanya** dapat menutup transaksi jika **seluruh biaya** punya status pembayaran yang jelas; jika belum, transaksi tetap terbuka.

---

## 5. Use Case `[UML]`

Batas sistem: "Sistem Informasi Klinik Sehat Bersama".

### 5.1 Aktor → Use Case

**Admin**

- Mendaftarkan pasien
    - `<<include>>` Mencari pasien
    - `<<extend>>` Membuat data pasien (hanya jika pasien baru)
- Membatalkan pendaftaran
- Mengubah status kehadiran dokter
    - `<<extend>>` Memindahkan pasien (hanya jika dokter tidak hadir)
- Kelola jadwal dokter
- Kelola data dokter

**Dokter**

- Memanggil pasien
- Melakukan pemeriksaan
    - `<<include>>` Mencatat keluhan
    - `<<include>>` Mencatat hasil pemeriksaan (di diagram tertulis "Mencatat hasil keluhan")
    - `<<include>>` Mencatat diagnosis
    - `<<extend>>` Mencatat tindakan (opsional)
- Membuat resep obat (`<<extend>>` dari Melakukan pemeriksaan)
    - `<<include>>` Cek stok obat
- Mengubah diagnosis

**Kasir**

- Memproses pembayaran
    - `<<include>>` Menghitung biaya
    - `<<extend>>` Mengajukan asuransi (hanya jika metode asuransi)
- Menutup transaksi
    - `<<include>>` Memeriksa status pembayaran

---

## 6. Activity Diagram `[UML]`

Notasi: `[Lane] Aksi`. `?` = keputusan.

### 6a. Pendaftaran Pasien (Lane: Admin, Sistem)

1. [Admin] Input nomor identitas pasien
2. [Sistem] Cari data pasien berdasarkan nomor identitas
3. [Sistem] ? Pasien lama?
    - Tidak → [Admin] Isi dan simpan data pasien baru
    - Ya → [Sistem] Tampilkan data pasien
4. [Admin] Pilih dokter dan tanggal kunjungan
5. [Sistem] Simpan pendaftaran dan buat nomor antrean → selesai

### 6b. Pemindahan Pasien (Lane: Admin, Sistem, Dokter)

1. [Admin] Ubah status kehadiran dokter: tidak hadir
2. [Sistem] Simpan status, tampilkan pasien terdaftar
3. [Sistem] Cari dokter lain yang berjadwal hari ini
4. [Sistem] ? Ada dokter pengganti?
    - Tidak → [Admin] Beritahu pasien: jadwal ulang atau batalkan → selesai
    - Ya → [Admin] Pilih dokter pengganti → [Sistem] Pindahkan pasien dan catat pemindahan → [Dokter] Pasien masuk antrean dokter pengganti → selesai

### 6c. Pemeriksaan (Lane: Dokter, Sistem)

1. [Dokter] Panggil pasien dari antrean
2. [Sistem] Ubah status kunjungan menjadi "sedang diperiksa"
3. [Dokter] Periksa pasien, catat keluhan dan hasil pemeriksaan
4. [Dokter] Catat satu atau lebih diagnosis
5. [Dokter] ? Perlu tindakan?
    - Ya → Catat satu atau lebih tindakan
    - Tidak → lanjut
6. [Sistem] Simpan data pemeriksaan, kunjungan "selesai diperiksa" → selesai

### 6d. Pembuatan Resep Obat (Lane: Dokter, Sistem)

1. [Dokter] Buka form resep untuk kunjungan ini
2. [Dokter] Pilih obat, isi jumlah dan aturan pakai
3. [Dokter] ? Tambah obat? Ya → ulangi langkah 2
4. [Sistem] Cek stok setiap obat dalam resep
5. [Sistem] ? Semua obat tersedia?
    - Tidak → Tampilkan info stok habis → [Dokter] tetap simpan resep
    - Ya → [Dokter] simpan resep
6. [Sistem] Simpan resep dengan status "belum ditebus" → selesai

### 6e. Pembayaran (Lane: Kasir, Sistem, Perusahaan Asuransi)

1. [Kasir] Buka tagihan kunjungan yang selesai diperiksa
2. [Sistem] Hitung total biaya dari semua komponen biaya
3. [Kasir] ? Metode pembayaran?
    - **Tunai** → [Kasir] Terima pembayaran tunai → ke langkah 5
    - **Asuransi** → [Sistem] Hitung bagian asuransi dan bagian pasien → [Sistem] Kirim klaim ke perusahaan asuransi → [Asuransi] Verifikasi klaim → ? Klaim disetujui?
        - Ya → [Sistem] Catat jumlah disetujui, hitung sisa pembayaran → ke langkah 5
        - Tidak → [Sistem] Ubah status pembayaran menjadi "belum lunas" → ke langkah 5
4. (digabung)
5. [Kasir] ? Semua biaya berstatus jelas?
    - Ya → [Kasir] Tutup transaksi → selesai
    - Tidak → [Sistem] Transaksi tetap terbuka, lengkapi status bayar → selesai

### 6f. Pembatalan Pendaftaran (Lane: Admin, Sistem)

1. [Admin] Masukkan nomor identitas pasien atau nomor antrean
2. [Sistem] Cari data pendaftaran
3. [Sistem] Tampilkan data pendaftaran dan status kunjungan
4. [Sistem] ? Pemeriksaan sudah dimulai?
    - Ya → [Admin] Tolak pembatalan dan informasikan ke pasien
    - Tidak → [Sistem] Ubah status menjadi "dibatalkan", lepas antrean

---

## 7. Class Diagram `[UML]`

Tipe di diagram: `str`, `int`. Tanda `+` = public.

### 7.1 Daftar Class

**Pasien**: id_pasien:str, nik:str, nama:str, tanggal_lahir:str, no_tlp:str, alamat:str · method: `cari_by_nik()`

**Dokter**: id_dokter:str, nama:str, spesialisasi:str

**Jadwal_praktik**: hari:int, jam_mulai:str, jam_selesai:str

**Kehadiran_dokter**: tanggal:str, status:str · method: `ubah_status()`

**Kunjungan**: id_kunjungan:str, tanggal:str, no_antrean:str, status:str, keluhan:str, hasil_pemeriksaan:str, catatan_tambahan:str · methods: `daftar()`, `batalkan()`

**Pemindahan_pasien**: waktu:str, alasan:str

**Diagnosis_kunjungan**: kode_diagnosis:str, nama_diagnosis:str

**Tindakan** (master): kode_tindakan:str, nama_tindakan:str, tarif:str

**Tindakan_kunjungan**: jumlah:int, biaya:int

**Resep**: id_resep:str, status:str

**Detail_resep**: jumlah:int, aturan_pakai:str, kode_obat:str, nama_obat:str, harga_obat:int

**Tagihan**: _(di diagram masih placeholder `field: type` / `method(type): type`)_

**Detail_tagihan**: jenis_biaya:str, nominal:int, ditanggung_asuransi:int, ditanggung_pasien:int, status_bayar:str

**Pembayaran**: id_pembayaran:str, metode:str, jumlah:int, status:str

**Klaim_asuransi**: id_klaim:str, jumlah_diajukan:int, jumlah_disetujui:int, status:str · method: `ajukan()`

**Polis_asuransi**: no_polis:str, perusahaan:str, persen_tanggungan:int

### 7.2 Relasi (kardinalitas)

| Dari               | Relasi        | Ke                  | Kardinalitas | Label / catatan                 |
| ------------------ | ------------- | ------------------- | ------------ | ------------------------------- |
| Pasien             | mendaftar     | Kunjungan           | 1 → 0..*     |                                 |
| Pasien             | memiliki      | Polis_asuransi      | 1 → 0..*     | satu pasien bisa punya >1 polis |
| Dokter             | memeriksa     | Kunjungan           | 1 → 0..*     |                                 |
| Dokter             | memiliki      | Jadwal_praktik      | 1 → 1..*     |                                 |
| Dokter             | dicatat       | Kehadiran_dokter    | 1 → 0..*     |                                 |
| Kunjungan          | komposisi     | Diagnosis_kunjungan | 1 → banyak   | banyak diagnosis per kunjungan  |
| Kunjungan          | komposisi     | Tindakan_kunjungan  | 1 → 0..*     |                                 |
| Tindakan_kunjungan | refer ke      | Tindakan            | * → 1        |                                 |
| Kunjungan          | komposisi     | Pemindahan_pasien   | 1 → 0..*     |                                 |
| Pemindahan_pasien  | dokter asal   | Dokter              | * → 1        |                                 |
| Pemindahan_pasien  | dokter tujuan | Dokter              | * → 1        |                                 |
| Kunjungan          | memiliki      | Resep               | 1 → 0..1     |                                 |
| Resep              | komposisi     | Detail_resep        | 1 → 1..*     |                                 |
| Kunjungan          | menghasilkan  | Tagihan             | 1 → 1        |                                 |
| Tagihan            | komposisi     | Detail_tagihan      | 1 → 1..*     | satu baris per jenis biaya      |
| Tagihan            | memiliki      | Pembayaran          | 1 → 0..*     |                                 |
| Pembayaran         | memiliki      | Klaim_asuransi      | 1 → 0..1     | hanya bila metode asuransi      |
| Klaim_asuransi     | memakai       | Polis_asuransi      | * → 1        |                                 |

### 7.3 Celah pada Class Diagram `[CATATAN]`

- C-01: `Tagihan` belum punya atribut (placeholder). Usulan `[ASUMSI]`: `id_tagihan`, `total_biaya:int`, `status:str` (terbuka/ditutup), `tanggal_tutup`.
- C-02: **Tidak ada master `Obat`** dan tidak ada atribut stok; `Detail_resep` hanya menyimpan `kode_obat`/`nama_obat`/`harga_obat`. Padahal use case "Cek stok obat" dan BR-16/17 butuh data stok. Usulan `[ASUMSI]`: tambah `Obat(kode_obat, nama_obat, harga, stok)`; `Detail_resep` mereferensikan `Obat`.
- C-03: `Detail_resep` tidak punya atribut `status_tersedia`/`stok_cukup` untuk menandai obat yang stoknya habis saat resep disimpan `[ASUMSI]`.
- C-04: Tipe tanggal/jam/status memakai `str` dan `hari:int`; di implementasi sebaiknya `date`/`time`/enum `[ASUMSI]`.
- C-05: Biaya pendaftaran dan biaya pemeriksaan belum punya sumber tarif (hanya `Tindakan.tarif` dan `harga_obat`) `[ASUMSI]`: simpan sebagai konfigurasi tarif atau baris `Detail_tagihan` dengan `jenis_biaya` = pendaftaran/pemeriksaan.
- C-06: `Tindakan.tarif` bertipe `str` padahal angka; gunakan `int`/`decimal`.

---

## 8. Sequence Diagram Wajib `[UML]`

Skenario: **Pasien terdaftar → dokter tidak hadir → pasien dipindahkan → dokter melakukan pemeriksaan → membuat resep → menghitung biaya → pembayaran asuransi.**

Participant: `Admin`, `Sistem Klinik`, `Dokter Pengganti`, `Kasir`, `Perusahaan Asuransi`.

| #   | Dari → Ke                    | Pesan                                                    |
| --- | ---------------------------- | -------------------------------------------------------- |
| 1   | Admin → Sistem               | cari pasien                                              |
|     | **alt** [pasien lama]        |                                                          |
| 2   | Sistem → Admin               | tampilkan data pasien                                    |
|     | **alt** [pasien baru]        |                                                          |
| 3   | Admin → Sistem               | tambahkan data pasien                                    |
| 4   | Sistem → Admin               | data pasien berhasil ditambahkan                         |
| 5   | Admin → Sistem               | tambahkan jadwal pemeriksaan pasien                      |
| 6   | Admin → Sistem               | ubah status kehadiran (dokter awal tidak hadir)          |
| 7   | Sistem → Sistem              | cari dokter lain yang berjadwal hari ini                 |
| 8   | Sistem → Admin               | daftar dokter pengganti                                  |
| 9   | Admin → Sistem               | pindahkan (dokter pengganti)                             |
| 10  | Sistem → Sistem              | catat pemindahan dan perbarui kunjungan                  |
| 11  | Sistem → Admin               | pemindahan berhasil                                      |
| 12  | Dokter Pengganti → Sistem    | panggil pasien                                           |
| 13  | Dokter Pengganti → Sistem    | catat pemeriksaan (keluhan, hasil, diagnosis, tindakan)  |
| 14  | Sistem → Dokter              | pemeriksaan tersimpan                                    |
| 15  | Dokter → Sistem              | buat resep (obat, jumlah, aturan pakai)                  |
| 16  | Sistem → Sistem              | cek stok obat                                            |
|     | **opt** [stok obat habis]    |                                                          |
| 17  | Sistem → Dokter              | info obat tidak tersedia                                 |
| 18  | Dokter → Sistem              | simpan resep                                             |
| 19  | Kasir → Sistem               | hitung biaya                                             |
| 20  | Sistem → Sistem              | jumlahkan biaya pendaftaran, pemeriksaan, tindakan, obat |
| 21  | Sistem → Kasir               | total biaya, bagian asuransi, bagian pasien              |
| 22  | Kasir → Sistem               | bayar (metode asuransi)                                  |
| 23  | Sistem → Perusahaan Asuransi | ajukan klaim (tagihan)                                   |
|     | **alt** [klaim disetujui]    |                                                          |
| 24  | Asuransi → Sistem            | disetujui (jumlah ditanggung)                            |
| 25  | Sistem → Kasir               | sisa bagian pasien                                       |
|     | **alt** [klaim ditolak]      |                                                          |
| 26  | Asuransi → Sistem            | ditolak                                                  |
| 27  | Sistem → Sistem              | ubah status pembayaran menjadi belum lunas               |
| 28  | Sistem → Kasir               | status belum lunas                                       |
| 29  | Kasir → Sistem               | tutup transaksi                                          |
| 30  | Sistem → Sistem              | periksa semua status pembayaran                          |
| 31  | Sistem → Kasir               | transaksi ditutup                                        |

`[CATATAN]` Pesan 5 "tambahkan jadwal pemeriksaan pasien" sama dengan langkah "pilih dokter dan tanggal kunjungan" di Activity 6a (yaitu membuat Kunjungan/pendaftaran). Pesan 29-31 menunjukkan "transaksi ditutup" tanpa cabang untuk kasus status belum jelas (Activity 6e menangani: transaksi tetap terbuka).

---

## 9. Status (State) yang Dipakai

Nilai berikut muncul di diagram; penamaan final boleh disesuaikan `[ASUMSI]` untuk bentuk enum.

| Entitas                     | Nilai status                                                                                             |
| --------------------------- | -------------------------------------------------------------------------------------------------------- |
| Kunjungan                   | terdaftar → sedang diperiksa → selesai diperiksa; atau dibatalkan `[UML]` (nilai "terdaftar" `[ASUMSI]`) |
| Kehadiran_dokter            | hadir / tidak hadir `[UML]`                                                                              |
| Resep                       | belum ditebus `[UML]`; nilai lain (mis. sudah ditebus) `[ASUMSI]`                                        |
| Pembayaran / Detail_tagihan | belum lunas `[UML]`; lunas, menunggu klaim `[ASUMSI]`                                                    |
| Klaim_asuransi              | diajukan / disetujui / ditolak `[ASUMSI]` dari alur                                                      |
| Tagihan/transaksi           | terbuka / ditutup `[UML]`                                                                                |

---

## 10. Kondisi Khusus dari Soal dan Penanganannya

| #   | Kondisi khusus `[SOAL]`                                       | Penanganan di desain                                                                                                                | Status                                                                                                                                                                                                                                                             |
| --- | ------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| 1   | Pasien mendaftar tetapi dokter tidak hadir                    | Activity 6b: ubah kehadiran → cari pengganti → pindahkan + catat `Pemindahan_pasien`. Jika tak ada pengganti: jadwal ulang/batalkan | Tercakup                                                                                                                                                                                                                                                           |
| 2   | Dokter meresepkan obat yang stoknya habis                     | Activity 6d: tampilkan info, resep tetap tersimpan                                                                                  | Tercakup (perlu entitas stok obat, lihat C-02)                                                                                                                                                                                                                     |
| 3   | Pasien memiliki dua jenis asuransi                            | `Pasien 1 — 0..* Polis_asuransi`; `Klaim_asuransi` merefer ke satu `Polis_asuransi`                                                 | Struktur ada; **aturan pembagian klaim antar-polis belum didefinisikan** `[ASUMSI]`: pilih polis utama atau pecah klaim per polis, tiap polis menghasilkan satu `Klaim_asuransi`                                                                                   |
| 4   | Klaim hanya menanggung sebagian tindakan                      | `Detail_tagihan` punya `ditanggung_asuransi` dan `ditanggung_pasien` per baris biaya; `Klaim_asuransi.jumlah_disetujui`             | Tercakup                                                                                                                                                                                                                                                           |
| 5   | Pasien membatalkan setelah mendaftar                          | Activity 6f + `Kunjungan.batalkan()`; ditolak bila pemeriksaan sudah dimulai                                                        | Tercakup                                                                                                                                                                                                                                                           |
| 6   | Dokter mengubah diagnosis setelah transaksi pembayaran dibuat | Use case "Mengubah diagnosis" ada, tetapi **tidak ada activity/aturan** untuk dampaknya ke tagihan                                  | **Belum tercakup**. Usulan `[ASUMSI]`: izinkan ubah hanya jika transaksi belum ditutup; simpan riwayat perubahan (audit log); hitung ulang `Tagihan`/`Detail_tagihan` bila biaya terpengaruh; jika transaksi sudah ditutup, tolak atau buka ulang dengan otorisasi |
| 7   | Resep dibuat tetapi belum ditebus                             | `Resep.status` = "belum ditebus"                                                                                                    | Tercakup                                                                                                                                                                                                                                                           |

---

## 11. Usulan Ringkas Skema Data untuk Implementasi `[ASUMSI]`

Diturunkan langsung dari class diagram (Bagian 7) ditambah perbaikan C-01 s.d. C-06.

```
pasien(id_pasien PK, nik UNIQUE, nama, tanggal_lahir, no_tlp, alamat)
dokter(id_dokter PK, nama, spesialisasi)
jadwal_praktik(id PK, id_dokter FK, hari, jam_mulai, jam_selesai)
kehadiran_dokter(id PK, id_dokter FK, tanggal, status)  -- UNIQUE(id_dokter, tanggal)
kunjungan(id_kunjungan PK, id_pasien FK, id_dokter FK, tanggal, no_antrean, status,
          keluhan, hasil_pemeriksaan, catatan_tambahan)
pemindahan_pasien(id PK, id_kunjungan FK, id_dokter_asal FK, id_dokter_tujuan FK, waktu, alasan)
diagnosis_kunjungan(id PK, id_kunjungan FK, kode_diagnosis, nama_diagnosis)
tindakan(kode_tindakan PK, nama_tindakan, tarif)
tindakan_kunjungan(id PK, id_kunjungan FK, kode_tindakan FK, jumlah, biaya)
obat(kode_obat PK, nama_obat, harga_obat, stok)                        -- tambahan (C-02)
resep(id_resep PK, id_kunjungan FK UNIQUE, status)
detail_resep(id PK, id_resep FK, kode_obat FK, jumlah, aturan_pakai)
tagihan(id_tagihan PK, id_kunjungan FK UNIQUE, total_biaya, status)    -- tambahan (C-01)
detail_tagihan(id PK, id_tagihan FK, jenis_biaya, nominal,
               ditanggung_asuransi, ditanggung_pasien, status_bayar)
polis_asuransi(no_polis PK, id_pasien FK, perusahaan, persen_tanggungan)
pembayaran(id_pembayaran PK, id_tagihan FK, metode, jumlah, status)
klaim_asuransi(id_klaim PK, id_pembayaran FK UNIQUE, no_polis FK,
               jumlah_diajukan, jumlah_disetujui, status)
```

`jenis_biaya` ∈ {pendaftaran, pemeriksaan, tindakan, obat}.

Aturan hitung `[ASUMSI]`:

- `total_biaya = Σ detail_tagihan.nominal`
- Untuk asuransi: `ditanggung_asuransi = nominal × persen_tanggungan / 100` per baris yang ditanggung polis; `ditanggung_pasien = nominal − ditanggung_asuransi`
- Klaim ditolak → `status_bayar` baris terkait = "belum lunas", `ditanggung_pasien` menjadi seluruh nominal baris itu (kebijakan perlu dikonfirmasi)
- Tutup transaksi diizinkan jika semua `detail_tagihan.status_bayar` bernilai final (mis. lunas/belum lunas yang sudah diputuskan), bukan "menunggu"

---

## 12. Pemetaan Fitur → Peran (untuk hak akses) `[UML]`

| Fitur                                                   | Admin | Dokter | Kasir |
| ------------------------------------------------------- | :---: | :----: | :---: |
| Cari/buat pasien, daftar kunjungan                      |   ✔   |        |       |
| Batalkan pendaftaran                                    |   ✔   |        |       |
| Kelola data dokter & jadwal praktik                     |   ✔   |        |       |
| Ubah status kehadiran dokter & pindahkan pasien         |   ✔   |        |       |
| Panggil pasien                                          |       |   ✔    |       |
| Catat pemeriksaan (keluhan, hasil, diagnosis, tindakan) |       |   ✔    |       |
| Ubah diagnosis                                          |       |   ✔    |       |
| Buat resep & cek stok obat                              |       |   ✔    |       |
| Hitung biaya, proses pembayaran, ajukan klaim           |       |        |   ✔   |
| Tutup transaksi                                         |       |        |   ✔   |

---

## 13. Daftar Fitur Minimum (Checklist Implementasi)

- [ ] Pencarian pasien by NIK; buat pasien baru
- [ ] Pendaftaran kunjungan + nomor antrean (pasien boleh daftar berkali-kali, dokter berbeda)
- [ ] CRUD dokter, CRUD jadwal praktik
- [ ] Ubah status kehadiran dokter per tanggal
- [ ] Cari dokter pengganti (berjadwal hari itu & hadir) + pindahkan + catat `Pemindahan_pasien`
- [ ] Pembatalan pendaftaran (ditolak jika pemeriksaan sudah dimulai)
- [ ] Panggil pasien (status → sedang diperiksa)
- [ ] Input pemeriksaan: keluhan, hasil, **banyak diagnosis**, **banyak tindakan** (opsional), catatan; status → selesai diperiksa
- [ ] Ubah diagnosis (dengan aturan pasca-pembayaran, lihat kondisi #6)
- [ ] Resep multi-obat (jumlah + aturan pakai), cek stok, **peringatan non-blocking**, status "belum ditebus"
- [ ] Hitung tagihan otomatis (4 komponen) → `Detail_tagihan`
- [ ] Pembayaran tunai
- [ ] Pembayaran asuransi: hitung porsi asuransi/pasien, ajukan klaim, catat disetujui/ditolak, tolak → belum lunas
- [ ] Tutup transaksi dengan validasi seluruh status pembayaran jelas
