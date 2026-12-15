# PANDUAN PRESENTASI & SHOOTING VIDEO KOMPETISI — EDUINSIGHT
**Kompetisi:** AI & Coding Dashboard Challenge 2026 (Kategori Mahasiswa) — UIN Raden Intan Lampung  
**Judul Karya:** EduInsight: Deteksi Dini Risiko Akademik Siswa  
**Tema:** *Data for Better Future: From Data to Insight, From Insight to Solution* (Subtema: Pendidikan)  

> [!IMPORTANT]
> Dokumen ini disusun berdasarkan pembacaan langsung terhadap source code aplikasi EduInsight (`SiakadV2`), khususnya `includes/api/handlers-analytics.php`, `views/pages/statistika.php`, `assets/js/menu/statistika.js`, `views/public-analytics.php`, `assets/js/menu/public-analytics.js`, `views/pages/admin-dashboard.php`, `views/pages/kirim-pesan.php`, `views/pages/notifikasi.php`, `assets/js/core/script/dashboard.js`, dan `includes/schema.sql`. Tidak ada angka fiktif yang dikarang; gunakan placeholder bertanda `[...]` dan isi dengan angka aktual dari dashboard sebelum rekaman.

---

## BAB 1 — Hasil Pemahaman Sistem EduInsight

### 1.1 Identitas & Tujuan Produk
- **Nama Produk:** EduInsight
- **Judul Karya:** EduInsight: Deteksi Dini Risiko Akademik Siswa
- **Tujuan Produk:** Menyatukan data operasional sekolah yang sebelumnya terpisah (kehadiran harian, keterlambatan, nilai akademik per mata pelajaran, dan status administrasi SPP) ke dalam satu sistem analitik terpadu untuk mendeteksi dini siswa yang membutuhkan perhatian dan memberikan rekomendasi aksi yang konkret bagi pihak sekolah dan wali kelas.

### 1.2 Arsitektur Teknis yang Diimplementasikan
1. **Frontend:** HTML + Tailwind CSS + Vanilla JavaScript modular (`assets/js/menu/*.js`) + **Chart.js** untuk visualisasi interaktif (Line Chart, Grouped Bar Chart, Horizontal Bar Chart, Doughnut Chart). Mendukung mode terang dan gelap (*Dark Mode*).
2. **Backend:** PHP dengan PDO (`api.php` → `includes/api/handlers-analytics.php`). Seluruh komputasi analitik dipusatkan pada fungsi `computeAnalyticsPayload(PDO $pdo, string $filterKelas, string $filterPeriode, string $filterRisiko)`.
3. **Database (`siakad_db`):** MySQL/MariaDB dengan tabel utama yang terintegrasi ke analitik:
   - `siswa` (data induk siswa aktif/alumni)
   - `absensi` (log kehadiran harian: `tanggal`, `nisn`, `kelas`, `status`, `keterangan_waktu`, `jam_datang`, `jam_pulang`, `mata_pelajaran`)
   - `nilai` (nilai per mata pelajaran: `nilai_tugas`, `nilai_uts`, `nilai_uas`, `nilai_akhir`, `semester`, `keterangan`)
   - `tagihan` & `transaksi` (status administrasi SPP: `Lunas` / `Belum Lunas`)
   - `prestasi` (rekam prestasi akademik siswa)
   - `profil_guru`, `kelas_master`, `mapel_master`, `notifikasi`, `konfigurasi`

### 1.3 Integrasi Antarmenu (Alur Data End-to-End)
EduInsight bukan sekadar halaman grafik statis, melainkan **ekosistem SIAKAD + Analitik**:
- **Hulu (Input Operasional):** Data masuk dari menu **Data Siswa**, pencatatan absensi (**Scan QR Absensi** / **Kelola Absen** / **Monitoring Kehadiran**), input **Nilai Siswa**, dan administrasi **Manajemen Tagihan** SPP.
- **Tengah (Pengolahan & Visualisasi):** Fungsi `computeAnalyticsPayload()` menggabungkan seluruh tabel tersebut per `nisn` / `siswa_id` secara *real-time* saat filter diubah, lalu menyajikannya di **Dashboard Analitik Publik** (`public-analytics.php`) maupun 4 menu **Statistika** di dalam dashboard peran (`Tren Kehadiran`, `Perbandingan Kelas`, `Ketuntasan Mapel`, `Segmen Risiko`).
- **Hilir (Tindak Lanjut):** Temuan siswa berisiko ditindaklanjuti oleh Admin, Kepala Sekolah, atau Wali Kelas melalui menu **Kirim Pesan** dan diterima pengguna pada menu **Notifikasi**.

### 1.4 Transparansi Dataset Sintetik & Etika Privasi
Berdasarkan fungsi `ensureCompetitionSyntheticDataset()` di `includes/api/handlers-analytics.php`:
- Aplikasi dilengkapi dataset sintetik teranonimkan untuk keperluan simulasi dan pengujian lomba (dengan penanda `eduinsight_seeded_v1` s.d. `v6` di tabel `konfigurasi`).
- Cakupan awal dataset sintetik: **120 siswa aktif** (`Siswa-001` s.d. `Siswa-120`, NISN `SYN0001` s.d. `SYN0120`), **6 kelas** (`VII A`, `VII B`, `VIII A`, `VIII B`, `IX A`, `IX B`), **6 mata pelajaran** (`Matematika`, `IPA`, `Bahasa Indonesia`, `Bahasa Inggris`, `IPS`, `Informatika`), **12 guru teranonimkan** (`Guru-001` s.d. `Guru-012`), serta log absensi **20 hari sekolah efektif terakhir** (Senin–Jumat).
- **Perlindungan PII (Personally Identifiable Information):** Pada Dashboard Analitik Publik dan menu `Segmen Risiko`, identitas asli siswa disamarkan menjadi kode anonim (`Siswa-001`, dst.), tanpa menampilkan nama asli, nomor telepon, alamat, ataupun NIK.

### 1.5 Pemetaan Terhadap 7 Kriteria Penilaian Juri
| Kriteria Juri | Bobot | Strategi Penekanan dalam Presentasi EduInsight |
| :--- | :---: | :--- |
| **Relevansi masalah** | 10% | Mengangkat masalah nyata di sekolah: data absensi, nilai, dan SPP terpisah sehingga siswa yang mulai bermasalah baru ketahuan saat pembagian rapor. |
| **Kualitas data** | 15% | Menunjukkan struktur data terpadu (`absensi`, `nilai`, `tagihan`), kelengkapan variabel, anonimisasi kode siswa, dan transparansi penggunaan data sintetik + fitur Export CSV. |
| **Analisis data** | 20% | Menjelaskan perhitungan metrik, komparasi antarkelas, ketuntasan KKM 75, perbandingan rata-rata nilai kelompok kehadiran $\ge 85\%$ vs $< 85\%$, serta logika klasifikasi risiko *rule-based*. |
| **Fungsi produk** | 15% | Menunjukkan alur kerja nyata: filter dinamis (`Kelas`, `Periode`, `Kategori Risiko`), *drill-down* daftar siswa harian, kunci akses otomatis per kelas binaan untuk Wali Kelas, dan aksi **Kirim Pesan**. |
| **Visualisasi** | 15% | Menampilkan 4 jenis grafik yang tepat guna (Line Chart, Grouped Bar, Horizontal Bar, Doughnut Chart) dengan skema warna semantik (hijau `#14532d`, amber `#d97706`, merah `#dc2626`). |
| **Insight & rekomendasi** | 15% | Menampilkan panel **Temuan Utama (Insights)** dan **Rekomendasi Aksi** yang dihasilkan dinamis dari data terfilter, serta tabel **Daftar Prioritas Intervensi Siswa**. |
| **Presentasi & penguasaan** | 10% | Alur sistematis (*Permasalahan → Data → Pengolahan → Analisis → Visualisasi → Insight → Rekomendasi → Solusi → Dampak*), narasi natural, dan jujur terhadap batasan sistem. |

---

## BAB 2 — Penjelasan Fitur Statistika (Sesuai Implementasi Kode)

Di dalam dashboard Admin/Kepala Sekolah/Sekretaris, kategori **Statistika** terdiri dari 4 sub-menu terpisah (`views/pages/statistika.php` & `assets/js/menu/statistika.js`). Untuk peran **Wali Kelas**, tersedia 3 sub-menu (`Tren Kehadiran`, `Ketuntasan Mapel`, `Segmen Risiko`) yang datanya otomatis terkunci pada kelas wali binaannya melalui `_resolveWaliKelasForSession()`.

### 2.1 Menu A: Tren Kehadiran & Keterlambatan Harian (`Tren Kehadiran`)
- **Tujuan Analisis:** Memantau fluktuasi kehadiran harian siswa agar pihak sekolah dapat mendeteksi lonjakan keterlambatan atau ketidakhadiran pada tanggal tertentu sedini mungkin.
- **Sumber Data & Variabel:** Tabel `absensi` dengan kolom `tanggal`, `kelas`, `status` (`Hadir`, `Izin`, `Sakit`, `Alpha`), dan `keterangan_waktu` (`Tepat Waktu` / `Terlambat`).
- **Cara Menghitung Persentase Kehadiran:**
  - Di backend & tabel harian (`_renderTren`):
    $$\text{Persentase Kehadiran} = \frac{\text{Hadir Tepat Waktu} + \text{Terlambat}}{\text{Hadir Tepat Waktu} + \text{Terlambat} + \text{Tidak Hadir}} \times 100\%$$
  - Catatan penting dari kode (`handlers-analytics.php` baris 638–656): Siswa dengan `status = 'Hadir'` tetap dihitung sebagai hadir meskipun `keterangan_waktu` berisi `'Terlambat'`, namun dipisahkan pencatatannya di grafik tren antara `Hadir Tepat Waktu` dan `Terlambat`.
- **Cara Menghitung Keterlambatan:** Menghitung jumlah log absensi yang memiliki `status = 'Hadir'` dan `keterangan_waktu` mengandung kata `'Terlambat'` (case-insensitive via `stripos`).
- **Cara Membaca Grafik:** Line chart (`adminChartTren`) dengan 3 garis:
  - **Hijau (`#14532d`, area terisi):** Jumlah siswa **Hadir Tepat Waktu**.
  - **Kuning/Amber (`#d97706`):** Jumlah siswa **Terlambat**.
  - **Merah (`#dc2626`):** Jumlah siswa **Tidak Hadir** (Sakit/Izin/Alpa).
  - Sumbu X adalah tanggal (`d M`), sumbu Y adalah jumlah log absensi siswa.
- **Fungsi Filter Kelas & Periode:**
  - Dropdown **Kelas** (`#statTrenKelas`): Memfilter grafik, 4 kartu KPI, dan tabel hanya untuk kelas tertentu (terkunci otomatis untuk Wali Kelas).
  - Dropdown **Periode** (`#statTrenPeriode`): Memilih rentang `Semua Hari Aktif` (`all`), `14 Hari Terakhir` (`14d`), atau `7 Hari Terakhir` (`7d`). Tombol **Reset Filter** mengembalikan ke default.
- **Fungsi Rincian Harian & Interaksi Klik:**
  - Di bawah grafik terdapat tabel **Rincian Harian Kehadiran** (diurutkan dari tanggal terbaru, 10 baris per halaman).
  - **Penting (Sesuai Kode Aktual):** Grafik garis tidak memiliki *click handler*; interaksi *drill-down* dilakukan dengan **mengklik tombol angka** pada kolom `Hadir Tepat Waktu`, `Terlambat`, atau `Tidak Hadir` di tabel Rincian Harian (`openStatistikaTrenDetail()`). Saat diklik, muncul modal berisi daftar siswa pada tanggal & kategori tersebut (`Nama Siswa`, `Kelas`, `Jam Datang`, `Keterangan`) lengkap dengan kolom pencarian dan paginasi.
- **Contoh Insight & Keputusan Sekolah:** Jika pada tanggal tertentu grafik garis amber/merah melonjak, admin mengklik angka pada baris tanggal tersebut di tabel untuk melihat siapa saja yang terlambat/absen, lalu menentukan apakah perlu penertiban gerbang pagi atau konfirmasi ke wali kelas.

### 2.2 Menu B: Perbandingan Kehadiran & Nilai per Kelas (`Perbandingan Kelas`)
- **Tujuan Membandingkan Kelas:** Memetakan disparitas disiplin kehadiran dan capaian akademik antarkelas secara paralel, sehingga pembinaan tidak dilakukan secara merata tanpa prioritas.
- **Cara Menghitung Tingkat Kehadiran per Kelas:**
  $$\text{Kehadiran Kelas (\%)} = \frac{\sum \text{Log Hadir (Tepat Waktu + Terlambat) di Kelas}}{\sum \text{Total Log Absensi di Kelas}} \times 100\%$$
- **Cara Menghitung Rata-rata Nilai per Kelas:**
  $$\text{Rata-rata Nilai Kelas} = \frac{\sum \text{nilai\_akhir seluruh siswa di Kelas}}{\text{Jumlah entri nilai di Kelas}}$$
- **Cara Membaca Grafik:** Grouped Vertical Bar Chart (`adminChartKelas`, skala Y 0–100) yang menyandingkan dua batang per kelas:
  - Batang **Hijau (`#14532d`)**: Persentase **Kehadiran (%)**.
  - Batang **Abu-abu (`#6b7280`)**: **Rata-rata Nilai**.
  - Nilai angka langsung ditampilkan di tengah batang (`datalabels`).
- **Cara Menemukan Kelas yang Membutuhkan Perhatian:**
  - Pada KPI **Kelas Perlu Perhatian** dan kolom **Status Capaian** di tabel `Rekapitulasi per Kelas`: kelas berstatus **Perlu Pembinaan** (badge amber) jika **`kehadiran < 85%` ATAU `rataNilai < 75`**. Jika keduanya memenuhi (`kehadiran >= 85%` dan `rataNilai >= 75`), berstatus **Optimal** (badge hijau).
- **Hubungan Kehadiran & Pencapaian Akademik (Interpretasi yang Dapat Dipertanggungjawabkan):**
  - Pada backend (`insights[0]`), sistem mengelompokkan siswa aktif menjadi dua segmen: kehadiran $\ge 85\%$ vs $< 85\%$, lalu menghitung selisih rata-rata nilainya.
  - **Aturan Ketat Presentasi:** Sampaikan ini sebagai **asosiasi/pola kecenderungan pada data** (*"siswa dengan kehadiran lebih tinggi cenderung memiliki rata-rata nilai lebih baik"*), **JANGAN** mengklaim hubungan sebab-akibat mutlak hanya dari perbandingan grafik.
- **Rekomendasi:** Kelas dengan status `Perlu Pembinaan` menjadi prioritas supervisi wali kelas dan evaluasi pembelajaran bersama guru mata pelajaran.

### 2.3 Menu C: Rata-rata Nilai & Ketuntasan per Mata Pelajaran (`Ketuntasan Mapel`)
- **Tujuan:** Mengidentifikasi mata pelajaran mana yang memiliki rata-rata nilai rendah atau tingkat ketuntasan KKM rendah agar sekolah dapat merancang klinik remedial secara tepat sasaran.
- **Cara Menghitung Rata-rata Nilai:**
  $$\text{Rata-rata Mapel} = \frac{\sum \text{nilai\_akhir pada mapel tersebut}}{\text{Jumlah entri nilai mapel tersebut}}$$
- **Cara Menghitung Persentase Ketuntasan & Penggunaan KKM 75:**
  - Sistem menggunakan ambang batas standar **KKM = 75** (`if ($val >= 75)` di `handlers-analytics.php` baris 690).
  $$\text{Ketuntasan KKM (\%)} = \frac{\text{Jumlah entri nilai dengan } \text{nilai\_akhir} \ge 75}{\text{Total entri nilai mapel tersebut}} \times 100\%$$
- **Cara Mengidentifikasi Mapel Terendah:**
  - KPI **Di Bawah KKM (<75)** menghitung berapa mapel yang memiliki `rataNilai < 75`.
  - Di tabel **Capaian per Mata Pelajaran**, mapel dengan `rataNilai < 75` diberi badge merah **Di Bawah KKM**, sedangkan `rataNilai >= 75` diberi badge hijau **Di Atas KKM**.
- **Fungsi Filter Kelas & Pencarian:** Dropdown **Filter Kelas** (`#statMapelKelas`) memungkinkan analisis spesifik di satu kelas (misalnya membandingkan apakah Matematika rendah di semua kelas atau hanya di kelas tertentu), sementara **Cari Mapel** (`#statMapelSearch`) memfilter baris tabel secara instan.
- **Cara Membaca Grafik:** Horizontal Bar Chart (`adminChartMapel`, `indexAxis: 'y'`, skala X 0–100) yang menampilkan `Rata-rata Nilai` (hijau) dan `Ketuntasan KKM (%)` (abu-abu) berjajar per mata pelajaran, memudahkan pembacaan label nama mapel yang panjang.
- **Rekomendasi Remedial / Evaluasi:** Menjadwalkan klinik remedial terfokus pada mapel berstatus `Di Bawah KKM` atau dengan ketuntasan terendah, serta meninjau metode pengajaran/soal pada topik terkait.

### 2.4 Menu D: Distribusi Segmen Risiko Siswa (`Segmen Risiko`) — **KLIMAKS & FITUR UNGGULAN**
- **Tujuan Sistem Deteksi Dini:** Mengubah data kehadiran, keterlambatan, nilai, dan administrasi SPP menjadi **sistem peringatan dini (*Early Warning System*)** agar siswa yang mengalami penurunan tidak luput dari perhatian sebelum terlambat.
- **Metode Klasifikasi Risiko yang Sebenarnya:**
  - Sistem menggunakan **Rule-Based Deterministic Classification** (klasifikasi berbasis aturan ambang batas yang eksplisit dan transparan di `computeAnalyticsPayload()` baris 742–751), **BUKAN** Machine Learning atau prediksi probabilistik.
- **Variabel yang Digunakan dalam Klasifikasi:**
  1. `kehadiranPct` — Persentase kehadiran siswa: $\frac{\text{Hadir (Tepat Waktu + Terlambat)}}{\text{Total Log Absen}} \times 100$ (default `100.0` jika belum ada log absen).
  2. `terlambat` — Frekuensi keterlambatan siswa (jumlah log `Terlambat`).
  3. `rataNilai` (`avgNil`) — Rata-rata `nilai_akhir` seluruh mata pelajaran siswa tersebut (hanya dievaluasi jika `nilaiCount > 0`).
  4. `belumLunas` — Jumlah tagihan SPP berstatus selain `Lunas`.
  *(Catatan: Variabel `prestasi` juga diambil dan ditampilkan di CSV/payload sebagai informasi pendukung, namun tidak masuk dalam kondisi `if/elseif` penentu kategori risiko).*
- **Urutan Logika & Ambang Batas Setiap Kategori (Berjenjang `if → elseif → else`):**
  1. **Risiko Tinggi (`tinggi`) — Prioritas Intervensi Utama:**
     - Kondisi: **`kehadiranPct < 78%` ATAU (`nilaiCount > 0` DAN `rataNilai < 70`)**.
     - Rekomendasi otomatis sistem: *"Panggil pembinaan wali kelas, pantau kehadiran harian, & remedial mapel"*.
  2. **Perlu Pantauan (`pantauan`) — Indikasi Penurunan Awal:**
     - Kondisi (jika tidak masuk Risiko Tinggi): **`kehadiranPct < 90%` ATAU `terlambat >= 3` ATAU (`nilaiCount > 0` DAN `rataNilai < 78`) ATAU `belumLunas >= 2`**.
     - Rekomendasi otomatis sistem: *"Kirim notifikasi pengingat kehadiran & evaluasi belajar berkala"*.
  3. **Baik (`baik`) — Kondisi Aman:**
     - Kondisi: Tidak memenuhi kondisi Risiko Tinggi maupun Perlu Pantauan (kehadiran $\ge 90\%$, terlambat $< 3\times$, rata-rata nilai $\ge 78$, tunggakan SPP $< 2$).
     - Rekomendasi otomatis sistem: *"Pertahankan performa & dorong ikut kompetisi prestasi"*.
- **Cara Membaca Diagram Distribusi Risiko:** Doughnut Chart (`adminChartRisiko`, `cutout: '64%'`) dengan warna semantik: Hijau (`Baik`), Amber (`Perlu Pantauan`), Merah (`Risiko Tinggi`). Persentase proporsi setiap segmen tampil langsung di dalam cincin diagram.
- **Fungsi Filter:** 5 kontrol filter sekaligus: `Cari Siswa / Kode` (`#statRisikoSearch`), `Kelas` (`#statRisikoKelas`), `Periode Kehadiran` (`#statRisikoPeriode`: `all`, `14d`, `7d`), `Kategori Risiko` (`#statRisikoKategori`: `tinggi`, `pantauan`, `baik`), dan `Reset Filter`.
- **Panel Temuan & Rekomendasi Aksi:** Menampilkan hingga 3 kartu rekomendasi dinamis berbasis hasil agregasi filter aktif:
  1. *Peringatan Dini Kehadiran* (jumlah siswa dengan kehadiran $< 85\%$ atau terlambat $\ge 3\times$).
  2. *Klinik Remedial Terfokus* (menyebutkan mapel dengan rata-rata terendah & kelas prioritas).
  3. *Pengingat SPP & Konseling* (menghitung siswa dengan tagihan belum lunas dan mengidentifikasi *dual risk*—siswa berisiko tinggi yang juga memiliki tunggakan SPP).
- **Daftar Prioritas Intervensi Siswa:** Tabel yang otomatis diurutkan (`usort`) menempatkan **Risiko Tinggi** di baris teratas, diikuti **Perlu Pantauan**, lalu **Baik**; dalam kategori yang sama diurutkan dari persentase kehadiran terendah.
- **Pemanfaatan oleh Wali Kelas & Pengambilan Keputusan:** Ketika login sebagai **Wali Kelas**, menu `Segmen Risiko` otomatis terkunci hanya menampilkan siswa di kelas wali binaannya, sehingga wali kelas langsung mengetahui siswa mana yang harus dipanggil pembinaan, diremedial, atau dikirimkan pengingat melalui menu **Kirim Pesan**.

---

## BAB 3 — Metode dan Rumus Analisis Data

### 3.1 Ringkasan Rumus Statistik yang Digunakan
1. **Persentase Kehadiran (Siswa / Harian / Kelas / Global):**
   $$\text{Kehadiran (\%)} = \text{round}\left(\frac{\text{Jumlah Hadir Tepat Waktu} + \text{Jumlah Terlambat}}{\text{Total Log Absensi}}, 1\right) \times 100$$
2. **Nilai Akhir per Mata Pelajaran (pada Seeding & Input Nilai):**
   $$\text{Nilai Akhir} = \text{round}\left(0.30 \times \text{Tugas} + 0.30 \times \text{UTS} + 0.40 \times \text{UAS},\ 1\right)$$
3. **Rata-rata Nilai (Siswa / Kelas / Mapel / Global):**
   $$\bar{x} = \text{round}\left(\frac{\sum_{i=1}^{n} x_i}{n},\ 1\right)$$
4. **Persentase Ketuntasan KKM 75 per Mata Pelajaran:**
   $$\text{Ketuntasan (\%)} = \text{round}\left(\frac{\text{Jumlah Nilai} \ge 75}{\text{Total Entri Nilai Mapel}} \times 100,\ 1\right)$$
5. **Tingkat Kepatuhan Pembayaran SPP:**
   $$\text{Kepatuhan SPP (\%)} = \text{round}\left(\frac{\text{Jumlah Tagihan Lunas}}{\text{Total Tagihan}} \times 100,\ 1\right)$$
6. **Selisih Capaian Nilai Berdasarkan Kehadiran (Komparasi Deskriptif):**
   $$\Delta \bar{x} = \bar{x}_{(\text{kehadiran} \ge 85\%)} - \bar{x}_{(\text{kehadiran} < 85\%)}$$

### 3.2 Alasan Pemilihan Jenis Grafik
| Menu Statistika | Jenis Grafik | Alasan Pemilihan Visualisasi |
| :--- | :--- | :--- |
| **Tren Kehadiran** | *Multi-series Line Chart* (area terisi pada Hadir Tepat Waktu) | Paling efektif membaca perubahan deret waktu (*time-series*) harian dan melihat lonjakan anomali pada tanggal tertentu. |
| **Perbandingan Kelas** | *Grouped Vertical Bar Chart* | Memudahkan perbandingan dua metrik berskala sama (0–100) secara berdampingan antar kategori kelas (`VII A`–`IX B`). |
| **Ketuntasan Mapel** | *Horizontal Bar Chart* (`indexAxis: 'y'`) | Memberi ruang lega untuk label nama mata pelajaran yang panjang dan memudahkan pembandingan panjang batang antara Rata-rata Nilai vs % Ketuntasan KKM. |
| **Segmen Risiko** | *Doughnut Chart* (`cutout: '64%'`) | Langsung menonjolkan proporsi bagian-terhadap-keseluruhan (*part-to-whole*) dari 3 segmen risiko dengan warna semantik yang kontras. |

### 3.3 Jenis Analisis: Deskriptif, Diagnostik, dan Prediktif
- **Analisis Deskriptif:** Menjawab *"Apa yang sedang terjadi?"* — melalui KPI, tren harian, perbandingan kelas, dan ketuntasan KKM.
- **Analisis Diagnostik:** Menjawab *"Mengapa / di mana letak masalahnya?"* — melalui *drill-down* daftar siswa pada tanggal tertentu, pemetaan kelas dengan kehadiran/nilai terendah, identifikasi mapel di bawah KKM 75, serta komparasi rata-rata nilai antara kelompok kehadiran $\ge 85\%$ dan $< 85\%$.
- **Analisis Prediktif:** Menjawab *"Apa yang kemungkinan terjadi di masa depan?"* — menggunakan pemodelan statistik/machine learning (seperti regresi atau klasifikasi terlatih) atas data historis multi-periode.
- **Posisi EduInsight Saat Ini:** EduInsight menerapkan **Analisis Deskriptif dan Diagnostik Awal berbasis aturan (*Rule-Based Early Warning*)**. EduInsight **tidak** menggunakan *Machine Learning* dan **tidak** memprediksi nilai ujian masa depan; sistem mengklasifikasikan **kondisi risiko saat ini** secara deterministik agar sekolah dapat bertindak cepat.

### 3.4 Dasar Pemilihan Parameter Risiko
- **Kehadiran `< 78%` (Risiko Tinggi) & `< 90%` (Perlu Pantauan):** Mengacu pada standar minimal disiplin kehadiran sekolah (target optimal $\ge 90\%$ seperti tertera di kartu KPI `Target minimal 90%`), dengan batas toleransi kritis di bawah $78\%$ (kehilangan lebih dari ~20% jam belajar aktif).
- **KKM `75` & Ambang Nilai `< 70` / `< 78`:** KKM `75.0` digunakan sebagai standar ketuntasan minimal mata pelajaran (`view-stat-mapel`). Nilai rata-rata `< 70` menandakan ketertinggalan signifikan di bawah KKM (Risiko Tinggi), sedangkan `70–77.9` berada di zona rawan sekitar KKM (Perlu Pantauan).
- **Keterlambatan `>= 3x` & Tunggakan SPP `>= 2`:** Mengindikasikan pola kebiasaan berulang (bukan insiden tunggal 1 kali) dan potensi hambatan administrasi/ekonomi keluarga yang memerlukan pendekatan konseling.

### 3.5 Kelebihan, Keterbatasan Metode, & Keterbatasan Dataset Sintetik
- **Kelebihan Rule-Based:** Transparan (*explainable*), mudah diaudit oleh guru dan kepala sekolah, deterministik (input sama selalu menghasilkan status sama), tidak membutuhkan data latih ribuan baris, dan langsung menghasilkan rekomendasi aksi yang spesifik.
- **Keterbatasan Rule-Based:** Bobot antarindikator belum adaptif secara otomatis (menggunakan ambang batas tetap), sehingga belum menangkap interaksi kompleks antarfitur seperti model ML.
- **Keunggulan vs Pencatatan Konvensional:** Pencatatan manual/spreadsheet terpisah membutuhkan rekap akhir semester untuk melihat masalah; EduInsight menggabungkan absensi, nilai, dan SPP secara otomatis setiap kali data diperbarui.
- **Keterbatasan Dataset Sintetik:** Data sintetik berguna untuk menguji alur, rumus, dan visualisasi tanpa melanggar privasi siswa nyata, namun pola distribusinya bersifat simulasi sehingga **belum dapat dijadikan dasar klaim dampak peningkatan prestasi sekolah** sebelum diuji pada data operasional sekolah nyata dalam periode evaluasi tertentu.

---

## BAB 4 — Daftar Menu yang Harus Di-shooting

Analisis terhadap 11 menu pada aplikasi EduInsight:

### 4.1 Klasifikasi Menu untuk Video Kompetisi
1. **Menu Wajib Ditampilkan (Core Story & Penilaian Juri 70%+):**
   - **Landing Page EduInsight & Dashboard Analitik Publik** (`views/public-analytics.php`): Membuka cerita lomba, menunjukkan transparansi dataset sintetik teranonimkan, tombol **Dataset CSV**, KPI ringkas, dan gambaran 4 grafik sekaligus.
   - **Login Demo (Akses Demo Peran 1-Klik)** (`Akses Demo Peran` di `public-analytics.php`): Menunjukkan kemudahan akses juri/pengguna tanpa hambatan login manual.
   - **Statistika (4 Sub-menu Lengkap: `Tren Kehadiran`, `Perbandingan Kelas`, `Ketuntasan Mapel`, `Segmen Risiko`)**: Inti penilaian **Analisis Data (20%)**, **Visualisasi (15%)**, dan **Insight & Rekomendasi (15%)**.
   - **Kirim Pesan / Notifikasi** (`views/pages/kirim-pesan.php` & `views/pages/notifikasi.php`): Menutup alur *From Insight to Solution*—membuktikan rekomendasi pada `Segmen Risiko` benar-benar bisa ditindaklanjuti menjadi pesan/notifikasi ke Wali Kelas atau Siswa.

2. **Menu Pendukung (Konteks Sumber Data — Cukup Sekilas 5–10 Detik):**
   - **Monitoring Kehadiran** (`views/pages/monitoring.php`) & **Nilai Siswa** (`views/pages/nilai-siswa.php`): Menunjukkan dari mana data mentah absensi dan nilai berasal sebelum masuk ke Statistika.
   - **Dashboard Admin** (`views/pages/admin-dashboard.php`): Sebagai titik transit setelah klik tombol demo `Admin` sebelum masuk ke kategori **Statistika** di sidebar.

3. **Menu Opsional (Ditampilkan Hanya Jika Masih Ada Sisa Durasi di Versi 5 Menit):**
   - **Scan QR Absensi** (`views/pages/scan-absensi.php`): Boleh ditampilkan 4–5 detik sebagai bukti pengumpulan data harian modern (QR/GPS), namun jangan berlama-lama agar tidak menggeser fokus analitik.
   - **Rekap Bulanan** (`views/pages/rekap-bulanan.php`) / **Laporan Kehadiran** (`views/pages/rekap-absensi.php`).

4. **Menu Tidak Perlu Ditampilkan (Hindari Distraksi):**
   - **Data Siswa** (cukup disinggung secara verbal atau 2 detik jika perlu, tidak perlu demo CRUD tambah/hapus siswa), **Data Alumni**, **Data Inventaris**, **Tabungan Siswa**, **Pendaftaran Siswa**, **Pengaturan**, **E-Journal**, **Manajemen User**. Menampilkan terlalu banyak menu administratif membuat presentasi terasa seperti *demo aplikasi SIAKAD biasa*, bukan *Dashboard Analitik Deteksi Dini*.

### 4.2 Urutan Navigasi Screen Recording yang Direkomendasikan
1. Buka **Halaman Utama / Dashboard Analitik Publik** (`index.php` tanpa login) → sorot judul karya, kotak **Permasalahan & Tujuan Analisis**, dan **Sumber & Deskripsi Dataset**.
2. Scroll ke **Dashboard Analitik & Visualisasi Data** → uji filter `#pubFilterKelas` / `#pubFilterPeriode` atau tunjukkan **Daftar Deteksi Dini Siswa Berisiko (Teranonimkan)** (`SIS-XXXX` / `Siswa-XXX`) dan tombol **Dataset CSV** di header kanan atas.
3. Scroll kembali ke kartu **Akses Demo Peran** → klik tombol hijau **Admin**.
4. Masuk ke **Dashboard Admin** (`#view-admin-dashboard`) → tunjukkan sekilas kartu ringkasan (`Siswa`, `Guru`, `Alumni`, `Kelas`).
5. *(Opsional singkat)* Klik **Monitoring** / **Nilai Siswa** di sidebar (atau langsung ke Statistika untuk menjaga tempo).
6. Pada sidebar grup **STATISTIKA**, klik berurutan:
   - **Tren Kehadiran** → pilih filter **Kelas** (`#statTrenKelas`), ubah **Periode** (`#statTrenPeriode`) ke `14 Hari Terakhir` lalu `Semua Hari Aktif`, lihat grafik berubah, scroll ke tabel **Rincian Harian Kehadiran**, klik salah satu angka di kolom **Terlambat** atau **Tidak Hadir** untuk membuka modal detail siswa (`openStatistikaTrenDetail`), lalu tutup modal (`closeModal`).
   - **Perbandingan Kelas** → tunjukkan KPI **Kelas Perlu Perhatian**, arahkan kursor ke batang grafik kelas dengan kehadiran terendah, scroll ke tabel **Rekapitulasi per Kelas** (sorot badge **Perlu Pembinaan**).
   - **Ketuntasan Mapel** → tunjukkan KPI **Di Bawah KKM (<75)**, ubah filter **Filter Kelas** (`#statMapelKelas`) untuk melihat perbedaan capaian mapel di kelas tertentu, scroll ke tabel **Capaian per Mata Pelajaran**.
   - **Segmen Risiko** *(Klimaks)* → tunjukkan 4 KPI (`Total Siswa Terfilter`, `Segmen Baik`, `Perlu Pantauan`, `Risiko Tinggi`), sorot Doughnut Chart **Proporsi Segmen Risiko**, sorot panel **Temuan & Rekomendasi Aksi**, filter **Kategori Risiko** (`#statRisikoKategori`) ke `Risiko Tinggi`, lalu scroll ke tabel **Daftar Prioritas Intervensi Siswa**.
7. Pada sidebar grup **KOMUNIKASI**, klik **Kirim Pesan** → pilih **Tujuan Penerima**: `Berdasarkan Role` (`Wali Kelas`) atau `Pengguna Tertentu`, pilih **Kategori**: `Informasi Absensi`, tulis pesan tindak lanjut hasil deteksi dini, lalu klik **Kirim Pesan** (atau tunjukkan ikon lonceng **Notifikasi** di topbar).

---

## BAB 5 — Storyboard Video 5 Menit (Versi A — Submission)

**Target Durasi:** `05:00` (300 detik).  
**Alur:** `Permasalahan → Data → Pengolahan Data → Analisis → Visualisasi → Insight → Rekomendasi → Solusi → Dampak`.

| No | Timestamp | Durasi | Menu yang Ditampilkan | Aktivitas di Website | Narasi Lengkap (Siap Ucap) | Bagian Layar yang Disorot | Arahan Zoom, Cursor, Scroll, & Transisi | Teks Overlay | Tujuan Terhadap Penilaian Juri |
| :---: | :---: | :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | 00:00–00:30 | 30 dtk | *Intro Presenter + Motion Graphic* | Presenter berbicara ke kamera, diselingi grafis ilustrasi data sekolah terpisah. | "Bayangkan di sebuah sekolah, ada siswa yang mulai sering terlambat, absensinya turun, dan nilainya merosot di bawah KKM. Sayangnya, sekolah sering baru menyadarinya saat pembagian rapor—ketika waktu intervensi sudah terlambat. Mengapa? Karena data kehadiran, nilai akademik, dan administrasi masih tersebar di catatan yang terpisah. Untuk menjawab masalah tersebut, kami menghadirkan **EduInsight**: sistem deteksi dini risiko akademik siswa berbasis data terpadu." | Wajah presenter & animasi 3 sumber data (Absensi, Nilai, SPP) menyatu menjadi satu dashboard. | *Cut* dari kamera presenter ke *motion graphic* logo EduInsight, transisi *dissolve* ke browser. | **EDUINSIGHT**<br>Deteksi Dini Risiko Akademik Siswa | **Relevansi Masalah (10%)** & Hook pembuka yang kuat. |
| 2 | 00:30–01:05 | 35 dtk | **Landing Page & Dashboard Analitik Publik** (`public-analytics.php`) | Tampilkan bagian atas landing page, scroll ke kotak *Permasalahan*, *Tujuan Analisis*, dan *Sumber & Deskripsi Dataset*, lalu arahkan kursor ke tombol *Dataset CSV*. | "Di halaman utama EduInsight, siapa pun dapat langsung melihat transparansi data dan ringkasan analitik tanpa harus login. Kami menggunakan **data sintetik teranonimkan** sebanyak **[JUMLAH SISWA] siswa aktif** di 6 kelas selama 20 hari efektif terakhir dan Semester 1. Seluruh identitas pribadi disamarkan menggunakan kode anonim seperti `Siswa-001` demi menjaga privasi data. Juri juga dapat mengunduh dataset teranonimkan secara langsung melalui tombol Dataset CSV ini." | Kotak *Sumber & Deskripsi Dataset*, angka volume data (`#metaVolume`), dan tombol `Dataset CSV`. | *Scroll* halus ke bawah, *zoom-in* 120% pada kotak *Sumber & Deskripsi Dataset*, arahkan kursor ke tombol `Dataset CSV`. | **Kualitas & Privasi Data**<br>Data Sintetik Teranonimkan (Tanpa PII) | **Kualitas Data (15%)** & kepatuhan etika data lomba. |
| 3 | 01:05–01:35 | 30 dtk | **Dashboard Analitik Publik → Login Demo (`Admin`) → Dashboard Admin** | Scroll ke kartu KPI Publik, lalu klik tombol **Admin** pada *Akses Demo Peran*. Masuk ke *Dashboard Admin*. | "Pada dashboard publik ini, terlihat ringkasan **[PERSENTASE KEHADIRAN]%** tingkat kehadiran dan rata-rata nilai **[RATA-RATA NILAI]**. Untuk masuk ke analisis mendalam dan tindak lanjut, pengguna cukup menggunakan *Akses Demo Peran* satu klik. Mari kita masuk sebagai **Admin**. Di balik layar, data dari proses harian seperti absensi, input nilai, dan tagihan SPP terhubung otomatis ke dalam empat modul utama **Statistika**." | Kartu `Akses Demo Peran` (tombol `Admin`), lalu beralih ke *Dashboard Admin* dan sidebar grup `STATISTIKA`. | *Cursor* klik tombol `Admin`, transisi cepat saat reload, lalu sorot sidebar kiri grup `STATISTIKA`. | **Akses Demo 1-Klik**<br>Integrasi Data Operasional → Analitik | **Fungsi Produk (15%)** & integrasi antarmenu. |
| 4 | 01:35–02:20 | 45 dtk | **Statistika: Tren Kehadiran** (`view-stat-tren`) | Klik menu `Tren Kehadiran`. Ubah filter `Periode` ke `14 Hari Terakhir` lalu kembalikan ke `Semua Hari Aktif`. Scroll ke tabel `Rincian Harian Kehadiran`, klik angka di kolom `Terlambat` untuk membuka modal detail siswa, lalu tutup modal. | "Modul pertama adalah **Tren Kehadiran & Keterlambatan Harian**. Grafik garis ini memetakan pola siswa hadir tepat waktu berwarna hijau, terlambat berwarna kuning, dan tidak hadir berwarna merah. Dengan filter **Kelas** dan **Periode**, sekolah dapat mengamati lonjakan keterlambatan pada tanggal tertentu. Menariknya, pada tabel **Rincian Harian Kehadiran** di bawahnya, kita bisa mengklik angka keterlambatan atau ketidakhadiran untuk langsung melihat daftar siswa beserta jam datangnya. Dari sini, sekolah tidak hanya melihat angka agregat, tetapi langsung tahu siapa yang perlu dikonfirmasi hari itu juga." | Grafik `adminChartTren`, dropdown `#statTrenKelas` & `#statTrenPeriode`, tabel harian, dan pop-up modal detail siswa. | *Zoom-in* ke grafik garis, *cursor* ubah filter periode, *scroll* ke tabel, klik angka terlambat → *zoom* ke modal daftar siswa. | **Tren Harian & Drill-Down**<br>Deteksi Anomali Kehadiran per Tanggal | **Visualisasi (15%)** & **Fungsi Produk (15%)**. |
| 5 | 02:20–03:00 | 40 dtk | **Statistika: Perbandingan Kelas** (`view-stat-kelas`) | Klik menu `Perbandingan Kelas`. Arahkan kursor ke bar grafik kelas terendah, sorot KPI `Kelas Perlu Perhatian`, scroll ke tabel `Rekapitulasi per Kelas`. | "Selanjutnya, menu **Perbandingan Kelas** menyandingkan persentase kehadiran dan rata-rata nilai antar kelas dalam satu grafik batang berkelompok. Pada data saat ini, kelas **[KELAS DENGAN KEHADIRAN TERENDAH]** mencatat tingkat kehadiran terendah dibandingkan kelas lainnya. Pada tabel rekapitulasi, kelas dengan kehadiran di bawah 85 persen atau rata-rata nilai di bawah 75 otomatis ditandai **Perlu Pembinaan**. Berdasarkan komparasi data di sistem, siswa dengan kehadiran minimal 85 persen tercatat memiliki rata-rata nilai lebih tinggi dibanding yang di bawah 85 persen—ini menjadi dasar penting bagi sekolah untuk memprioritaskan pembinaan disiplin di kelas terkait." | Grafik `adminChartKelas`, KPI `#statKelasKpiLow`, dan badge `Perlu Pembinaan` pada tabel. | *Cursor* hover pada batang grafik kelas terendah untuk memunculkan tooltip, *scroll* ke tabel `Rekapitulasi per Kelas`. | **Komparasi Antarkelas**<br>Ambang Optimal: Hadir ≥ 85% & Nilai ≥ 75 | **Analisis Data (20%)** & interpretasi objektif tanpa klaim kausalitas berlebih. |
| 6 | 03:00–03:35 | 35 dtk | **Statistika: Ketuntasan Mapel** (`view-stat-mapel`) | Klik menu `Ketuntasan Mapel`. Pilih satu kelas pada `Filter Kelas`, perhatikan grafik horizontal berubah, lalu kembalikan ke `Semua Kelas`. Sorot KPI `Di Bawah KKM (<75)` dan tabel. | "Modul ketiga adalah **Rata-rata Nilai & Ketuntasan per Mata Pelajaran** dengan acuan **KKM 75**. Grafik batang horizontal ini membandingkan rata-rata nilai dengan persentase siswa yang tuntas KKM di tiap mata pelajaran. Terlihat mata pelajaran **[MAPEL DENGAN KETUNTASAN TERENDAH]** memiliki capaian terendah. Dengan filter kelas, guru dan kepala sekolah dapat mengecek apakah kendala terjadi merata atau hanya di kelas tertentu, lalu merancang klinik remedial yang tepat sasaran." | Grafik `adminChartMapel`, KPI `#statMapelKpiLow`, filter `#statMapelKelas`, dan badge `Di Bawah KKM`. | *Cursor* pilih salah satu kelas di `#statMapelKelas`, tunggu grafik update, lalu *scroll* ke tabel `Capaian per Mata Pelajaran`. | **Pemetaan KKM 75**<br>Identifikasi Prioritas Klinik Remedial | **Analisis Data (20%)** & **Insight (15%)**. |
| 7 | 03:35–04:25 | 50 dtk | **Statistika: Segmen Risiko** (`view-stat-risiko`) — **KLIMAKS** | Klik menu `Segmen Risiko`. Sorot 4 KPI dan Doughnut Chart. Sorot panel `Temuan & Rekomendasi Aksi`. Ubah filter `Kategori Risiko` ke `Risiko Tinggi`, lalu scroll ke tabel `Daftar Prioritas Intervensi Siswa`. | "Inilah fitur unggulan EduInsight: **Distribusi Segmen Risiko Siswa**. Alih-alih menunggu akhir semester, sistem mengklasifikasikan setiap siswa secara deterministik menggunakan aturan ambang batas yang transparan. Siswa masuk kategori **Risiko Tinggi** apabila kehadirannya di bawah 78 persen atau rata-rata nilainya di bawah 70. Masuk kategori **Perlu Pantauan** jika kehadiran di bawah 90 persen, terlambat minimal 3 kali, nilai di bawah 78, atau memiliki minimal 2 tagihan SPP belum lunas. Sisanya berada di kategori **Baik**. Dari hasil klasifikasi saat ini, terdeteksi **[JUMLAH SISWA RISIKO TINGGI] siswa** pada segmen Risiko Tinggi. Di sebelah kanan, panel **Temuan & Rekomendasi Aksi** langsung merangkum langkah prioritas, dan tabel di bawahnya mengurutkan siswa risiko tinggi di baris teratas lengkap dengan rekomendasi tindakan bagi wali kelas." | 4 KPI Risiko, Doughnut Chart `adminChartRisiko`, panel `#statRisikoInsights`, filter `#statRisikoKategori`, dan tabel `Daftar Prioritas Intervensi Siswa`. | *Zoom-in* pada Doughnut Chart, *pan* ke kanan ke panel `Temuan & Rekomendasi Aksi`, pilih `Risiko Tinggi` di dropdown, *scroll* ke tabel. | **Rule-Based Early Warning**<br>Risiko Tinggi: Hadir < 78% atau Nilai < 70 | **Analisis Data (20%)**, **Visualisasi (15%)**, **Insight & Rekomendasi (15%)**. |
| 8 | 04:25–04:45 | 20 dtk | **Kirim Pesan** (`view-kirim-pesan`) & **Notifikasi** | Klik menu `Kirim Pesan` di sidebar. Pilih `Berdasarkan Role` → `Wali Kelas`, kategori `Informasi Absensi`, isi judul & pesan singkat tindak lanjut, klik `Kirim Pesan`. | "Insight tanpa tindakan tidak akan mengubah apa pun. Karena itu, hasil analisis EduInsight langsung terhubung ke fitur **Kirim Pesan**. Admin atau kepala sekolah dapat langsung mengirim instruksi pembinaan ke **Wali Kelas** atau pengingat ke siswa terkait, sehingga deteksi dini berubah menjadi tindakan nyata." | Form `Tulis Pesan Baru` (`#pesanTargetType`, `#pesanTargetRole`, `#pesanKategori`, tombol `Kirim Pesan`). | *Cursor* isi form cepat (dipercepat 1.25x saat mengetik), klik `Kirim Pesan`, sorot notifikasi sukses. | **From Insight to Solution**<br>Tindak Lanjut Langsung ke Wali Kelas | **Fungsi Produk (15%)** & **Dampak**. |
| 9 | 04:45–05:00 | 15 dtk | *Outro Presenter / Tim* | Presenter (bersama tim) menghadap kamera dengan latar bersih + logo EduInsight. | "Dengan EduInsight, sekolah beralih dari penanganan yang terlambat menjadi deteksi dini berbasis data yang terukur, transparan, dan mudah ditindaklanjuti. **EduInsight: From Data to Insight, From Insight to Solution.** Terima kasih." | Presenter / Tim di depan kamera + *lower-third* nama tim & universitas. | *Cut* ke kamera tim, tampilkan logo EduInsight & tagar kompetisi, *fade out*. | **EDUINSIGHT**<br>From Data to Insight, From Insight to Solution | **Presentasi & Penguasaan (10%)** + Closing berkesan. |

---

## BAB 6 — Naskah Voice-over Lengkap (Siap Baca Teleprompter)

> [!TIP]
> Tanda `[JEDA]` berarti berhenti 0.5–1 detik untuk memberi ruang transisi visual. Kata yang **ditebalkan** diberi penekanan intonasi. Angka di dalam `[...]` wajib Anda isi sesuai angka aktual pada layar sebelum rekaman.

### 6.1 Naskah Lengkap Versi 5 Menit (Teleprompter & Voice-Over)

**[ON-CAMERA — PRESENTER]**  
Bayangkan di sebuah sekolah, ada siswa yang mulai sering terlambat, tingkat kehadirannya menurun, dan nilainya merosot di bawah KKM. Sayangnya, sekolah sering baru menyadarinya saat pembagian rapor—ketika waktu untuk membantu siswa sudah sangat sempit. Mengapa hal ini terjadi? Karena data absensi, nilai akademik, dan administrasi masih tersebar di catatan yang terpisah. `[JEDA]`  
Untuk menjawab masalah tersebut, kami menghadirkan **EduInsight**: dashboard deteksi dini risiko akademik siswa berbasis data terpadu.

**[SCREEN RECORDING + VOICE-OVER — LANDING PAGE & DATASET]**  
Di halaman utama EduInsight, siapa pun dapat melihat ringkasan analitik secara langsung tanpa harus login. Kami menggunakan **data sintetik teranonimkan** yang mencakup **[JUMLAH SISWA] siswa aktif** di 6 kelas pada 20 hari efektif terakhir dan Semester 1. `[JEDA]`  
Seluruh identitas pribadi siswa disamarkan menggunakan kode anonim seperti `Siswa-001` demi menjaga privasi. Juri maupun penguji juga dapat mengunduh dataset teranonimkan ini secara langsung melalui tombol **Dataset CSV**.

**[SCREEN RECORDING + VOICE-OVER — AKSES DEMO & ARSITEKTUR DATA]**  
Pada dashboard publik ini, terlihat tingkat kehadiran sebesar **[PERSENTASE KEHADIRAN] persen** dengan rata-rata nilai **[RATA-RATA NILAI]**. Untuk melakukan analisis lebih rinci, tersedia fitur **Akses Demo Peran** satu klik. Mari kita masuk sebagai **Admin**. `[JEDA]`  
Di balik layar, data dari proses operasional sekolah—mulai dari pencatatan absensi, input nilai, hingga tagihan SPP—terintegrasi secara otomatis ke dalam empat modul utama **Statistika**.

**[SCREEN RECORDING + VOICE-OVER — MENU 1: TREN KEHADIRAN]**  
Modul pertama adalah **Tren Kehadiran dan Keterlambatan Harian**. Grafik garis ini memetakan pola harian siswa yang hadir tepat waktu berwarna hijau, terlambat berwarna kuning, dan tidak hadir berwarna merah. `[JEDA]`  
Dengan filter **Kelas** dan **Periode**, pihak sekolah dapat melacak kapan lonjakan keterlambatan terjadi. Dan pada tabel **Rincian Harian Kehadiran** di bawahnya, kita dapat mengklik angka keterlambatan atau ketidakhadiran untuk langsung melihat daftar siswa beserta jam kedatangannya. Sekolah tidak hanya melihat angka, tetapi langsung mengetahui siapa yang perlu dikonfirmasi hari itu juga.

**[SCREEN RECORDING + VOICE-OVER — MENU 2: PERBANDINGAN KELAS]**  
Modul kedua adalah **Perbandingan Kehadiran dan Nilai per Kelas**. Grafik batang berkelompok ini menyandingkan persentase kehadiran dan rata-rata nilai antar kelas. `[JEDA]`  
Pada data saat ini, kelas **[KELAS DENGAN KEHADIRAN TERENDAH]** tercatat memiliki tingkat kehadiran terendah. Sistem otomatis menandai kelas dengan kehadiran di bawah 85 persen atau nilai di bawah 75 sebagai **Perlu Pembinaan**. Selain itu, komparasi data di sistem menunjukkan bahwa kelompok siswa dengan kehadiran minimal 85 persen memiliki rata-rata nilai yang lebih tinggi dibanding kelompok di bawah 85 persen—menjadi sinyal penting bagi sekolah untuk memprioritaskan pendampingan di kelas tersebut.

**[SCREEN RECORDING + VOICE-OVER — MENU 3: KETUNTASAN MAPEL]**  
Modul ketiga adalah **Rata-rata Nilai dan Ketuntasan per Mata Pelajaran** dengan acuan **KKM 75**. Grafik batang horizontal ini membandingkan rata-rata nilai dengan persentase siswa yang tuntas KKM. `[JEDA]`  
Terlihat bahwa **[MAPEL DENGAN KETUNTASAN TERENDAH]** memiliki capaian terendah. Dengan filter kelas, guru dapat mengevaluasi apakah kendala terjadi di seluruh kelas atau hanya di kelas tertentu, sehingga program klinik remedial dapat difokuskan secara tepat.

**[SCREEN RECORDING + VOICE-OVER — MENU 4: SEGMEN RISIKO (KLIMAKS)]**  
Dan inilah fitur unggulan EduInsight: **Distribusi Segmen Risiko Siswa**. `[JEDA]`  
Sistem ini menggunakan klasifikasi berbasis aturan ambang batas yang transparan dan dapat diaudit. Siswa masuk kategori **Risiko Tinggi** apabila kehadirannya di bawah 78 persen atau rata-rata nilainya di bawah 70. Masuk kategori **Perlu Pantauan** jika kehadiran di bawah 90 persen, terlambat minimal 3 kali, nilai di bawah 78, atau memiliki minimal 2 tagihan SPP belum lunas. Sisanya masuk kategori **Baik**. `[JEDA]`  
Saat ini, terdeteksi **[JUMLAH SISWA RISIKO TINGGI] siswa** pada kategori Risiko Tinggi. Di sebelah kanan, panel **Temuan dan Rekomendasi Aksi** langsung menyajikan langkah tindak lanjut, sementara tabel **Daftar Prioritas Intervensi Siswa** mengurutkan siswa risiko tinggi di posisi teratas untuk segera ditangani wali kelas.

**[SCREEN RECORDING + VOICE-OVER — KIRIM PESAN & PENUTUP]**  
Karena insight harus bermuara pada solusi, hasil deteksi ini terhubung langsung ke menu **Kirim Pesan**. Admin atau kepala sekolah dapat langsung mengirimkan arahan pembinaan ke **Wali Kelas** atau pengingat ke siswa terkait. `[JEDA]`

**[ON-CAMERA — PRESENTER & TIM]**  
Dengan EduInsight, sekolah beralih dari penanganan yang terlambat menjadi deteksi dini berbasis data yang terukur, transparan, dan siap ditindaklanjuti. **EduInsight: From Data to Insight, From Insight to Solution.** Terima kasih.

---

### 6.2 Pembagian Jenis Pengambilan Gambar (Production Breakdown)
| Jenis Visual | Segmen / Timestamp (Versi 5 Menit) | Catatan Produksi |
| :--- | :--- | :--- |
| **Presenter menghadap kamera** | Scene 1 (00:00–00:22) & Scene 9 (04:45–05:00) | Pencahayaan wajah merata, latar belakang rapi, posisi kamera setinggi mata (*eye-level*). |
| **Motion graphic** | Scene 1 (00:22–00:30) & overlay transisi antar bab | Ilustrasi 3 sumber data (Absensi, Nilai, SPP) menyatu menjadi logo EduInsight; *lower-third* rumus ambang risiko. |
| **Screen recording website** | Scene 2 s.d. Scene 8 (00:30–04:45) | Rekam 1080p 60fps, *browser zoom* 100%–110%, tutup bookmark bar & tab lain. |
| **Tampilan grafik close-up** | Scene 4 (Tren), Scene 5 (Kelas), Scene 6 (Mapel), Scene 7 (Doughnut Risiko) | Lakukan *digital zoom-in* 120%–135% saat editing untuk menyorot garis/batang/segmen yang sedang dibahas. |
| **Voice-over** | Seluruh Scene 2 s.d. Scene 8 | Rekam terpisah dengan mikrofon kondensor/clip-on di ruangan sunyi agar suara jernih tanpa gema. |
| **Penutup bersama anggota tim** | Scene 9 (04:45–05:00) | Seluruh anggota tim tampil rapi, sebutkan tagline penutup secara kompak atau diwakili presenter utama. |

---

## BAB 7 — Storyboard Demo Final 3 Menit (Versi B — Tepat 03:00)

Dirancang untuk presentasi langsung / demo babak final dengan durasi **tepat 180 detik**.

| No | Timestamp | Durasi | Menu yang Ditampilkan | Aktivitas di Website | Narasi Lengkap (Siap Ucap) | Bagian Layar yang Disorot | Arahan Zoom, Cursor, Scroll, & Transisi | Teks Overlay | Tujuan Terhadap Penilaian Juri |
| :---: | :---: | :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | 00:00–00:20 | 20 dtk | *Presenter + Landing Page EduInsight* | Tampilkan hero `public-analytics.php` & kotak *Permasalahan*. | "Di banyak sekolah, penurunan kehadiran dan nilai siswa sering terlambat ditangani karena datanya terpisah. **EduInsight** menyatukan data absensi, nilai, dan SPP untuk mendeteksi dini siswa berisiko akademik sebelum pembagian rapor." | Judul hero & kotak *Permasalahan*. | *Cut* cepat ke layar landing page, *zoom* ke judul & kotak *Sumber Dataset*. | **EDUINSIGHT**<br>Deteksi Dini Risiko Akademik | **Relevansi Masalah (10%)** |
| 2 | 00:20–00:40 | 20 dtk | **Dashboard Analitik Publik → Login Demo (`Admin`)** | Sorot meta dataset sintetik teranonimkan (`[JUMLAH SISWA]` siswa) & tombol `Dataset CSV`, lalu klik demo `Admin`. | "Kami menggunakan data sintetik teranonimkan sebanyak **[JUMLAH SISWA] siswa** dengan kode anonim `Siswa-001` demi privasi, serta tombol unduh CSV untuk transparansi. Melalui **Akses Demo 1-Klik**, mari kita masuk ke dashboard **Admin**." | `#metaVolume`, `Dataset CSV`, tombol `Admin`. | *Cursor* tunjuk `Dataset CSV`, lalu klik `Admin`. | **Data Teranonimkan**<br>Akses Demo 1-Klik | **Kualitas Data (15%)** |
| 3 | 00:40–01:05 | 25 dtk | **Statistika: Tren Kehadiran** (`view-stat-tren`) | Klik `Tren Kehadiran`, sorot grafik garis, scroll ke tabel dan klik 1 angka `Terlambat` untuk buka modal detail siswa, tutup modal. | "Menu **Tren Kehadiran** memetakan pola harian hadir tepat waktu, terlambat, dan tidak hadir. Dari tabel rincian harian, kita cukup mengklik angka keterlambatan untuk langsung melihat daftar siswa dan jam kedatangannya." | Grafik `adminChartTren` & modal `openStatistikaTrenDetail`. | *Zoom* ke grafik, *scroll* ke tabel, klik angka terlambat → tampilkan modal 3 detik. | **Tren Harian & Drill-Down** | **Visualisasi (15%)** & **Fungsi Produk (15%)** |
| 4 | 01:05–01:30 | 25 dtk | **Statistika: Perbandingan Kelas** (`view-stat-kelas`) | Klik `Perbandingan Kelas`, sorot grafik batang dan KPI `Kelas Perlu Perhatian` / tabel badge `Perlu Pembinaan`. | "Menu **Perbandingan Kelas** mengidentifikasi kelas **[KELAS DENGAN KEHADIRAN TERENDAH]** sebagai kelas dengan kehadiran terendah. Kelas dengan kehadiran di bawah 85 persen atau nilai di bawah 75 otomatis ditandai **Perlu Pembinaan**." | Grafik `adminChartKelas` & badge `Perlu Pembinaan`. | *Hover* batang grafik kelas terendah, *scroll* singkat ke tabel. | **Komparasi Kelas**<br>Optimal: Hadir ≥ 85%, Nilai ≥ 75 | **Analisis Data (20%)** |
| 5 | 01:30–01:55 | 25 dtk | **Statistika: Ketuntasan Mapel** (`view-stat-mapel`) | Klik `Ketuntasan Mapel`, ubah `Filter Kelas` sekali, sorot mapel di bawah KKM 75. | "Menu **Ketuntasan Mapel** memetakan rata-rata nilai dan persentase tuntas **KKM 75**. Mata pelajaran **[MAPEL DENGAN KETUNTASAN TERENDAH]** tercatat paling rendah sehingga menjadi prioritas klinik remedial." | Grafik `adminChartMapel` & KPI `#statMapelKpiLow`. | *Zoom* ke batang horizontal mapel terendah, pilih 1 filter kelas. | **Pemetaan KKM 75**<br>Prioritas Remedial | **Analisis Data (20%)** |
| 6 | 01:55–02:35 | 40 dtk | **Statistika: Segmen Risiko** (`view-stat-risiko`) | Klik `Segmen Risiko`, sorot Doughnut Chart, panel `Temuan & Rekomendasi Aksi`, filter `Risiko Tinggi`, sorot tabel prioritas. | "Puncaknya adalah **Segmen Risiko Siswa**. Dengan klasifikasi *rule-based* yang transparan, siswa dengan kehadiran di bawah 78 persen atau nilai di bawah 70 masuk **Risiko Tinggi**, dan saat ini terdeteksi **[JUMLAH SISWA RISIKO TINGGI] siswa**. Panel kanan otomatis memberi rekomendasi aksi, dan tabel di bawah mengurutkan daftar prioritas intervensi bagi wali kelas." | Doughnut `adminChartRisiko`, `#statRisikoInsights`, tabel prioritas. | *Zoom* ke Doughnut Chart → *pan* ke rekomendasi → filter `Risiko Tinggi` → *scroll* ke tabel. | **Early Warning Rule-Based**<br>Risiko Tinggi: Hadir < 78% / Nilai < 70 | **Analisis (20%)** & **Insight/Rekomendasi (15%)** |
| 7 | 02:35–02:50 | 15 dtk | **Kirim Pesan** (`view-kirim-pesan`) | Klik `Kirim Pesan`, pilih role `Wali Kelas`, kategori `Informasi Absensi`, klik `Kirim Pesan`. | "Hasil deteksi tersebut langsung ditindaklanjuti melalui menu **Kirim Pesan** ke **Wali Kelas** atau siswa, mengubah data menjadi aksi nyata." | Form `Tulis Pesan Baru` & tombol `Kirim Pesan`. | Klik `Kirim Pesan`, sorot toast sukses. | **Insight → Aksi Nyata** | **Fungsi Produk (15%)** |
| 8 | 02:50–03:00 | 10 dtk | *Closing Presenter / Tim* | Presenter menghadap kamera + logo EduInsight. | "EduInsight: deteksi dini risiko akademik yang terukur dan siap ditindaklanjuti. **From Data to Insight, From Insight to Solution.** Terima kasih." | Presenter / Tim. | *Cut* ke kamera, *fade out*. | **EDUINSIGHT** | **Presentasi (10%)** |

---

## BAB 8 — Panduan Pengambilan Gambar dan Editing

### 8.1 Petunjuk Mengambil Angka Aktual untuk Mengganti Placeholder
Sebelum mulai merekam, buka aplikasi EduInsight di browser, pastikan filter dalam kondisi default (`Semua Kelas`, `Semua Periode`, `Semua Risiko`), lalu catat angka aktual dari lokasi berikut:

| Placeholder | Menu Sumber di Website | Elemen / Kartu KPI yang Dibaca |
| :--- | :--- | :--- |
| `[JUMLAH SISWA]` | **Dashboard Analitik Publik** (`public-analytics.php`) | Teks `#metaVolume` pada kotak *Sumber & Deskripsi Dataset* (atau kartu `Siswa` di Dashboard Admin). |
| `[PERSENTASE KEHADIRAN]` | **Dashboard Analitik Publik** / **Tren Kehadiran** | Kartu KPI **Tingkat Kehadiran** (`#pubKpiAtt`) atau **Rata-rata Kehadiran** (`#statTrenKpiRate`). |
| `[RATA-RATA NILAI]` | **Dashboard Analitik Publik** / **Ketuntasan Mapel** | Kartu KPI **Rata-rata Nilai** (`#pubKpiNilai` atau `#statMapelKpiAvg`). |
| `[KELAS DENGAN KEHADIRAN TERENDAH]` | **Dashboard Analitik Publik** / **Perbandingan Kelas** | Panel **Temuan Utama** poin ke-2 (`Titik Konsentrasi Risiko Kehadiran per Kelas`) atau batang terpendek pada grafik `adminChartKelas`. |
| `[MAPEL DENGAN KETUNTASAN TERENDAH]` | **Dashboard Analitik Publik** / **Ketuntasan Mapel** | Panel **Temuan Utama** poin ke-3 (`Mata Pelajaran yang Memerlukan Penguatan Materi`) atau baris berstatus `Di Bawah KKM` di tabel. |
| `[JUMLAH SISWA RISIKO TINGGI]` | **Segmen Risiko** (`view-stat-risiko`) | Kartu KPI **Risiko Tinggi** (`#statRisikoKpiTinggi`) atau `#pubKpiRisiko`. |

### 8.2 Standar Teknis Recording & Editing
1. **Resolusi & Rasio:** Rekam layar pada **1920×1080 (Full HD), 60 fps**. Gunakan mode jendela penuh (*F11* atau sembunyikan *bookmark bar* browser).
2. **Konsistensi Tema:** Pilih **Light Mode** secara konsisten selama *shooting* karena warna hijau `#14532d`, amber `#d97706`, dan merah `#dc2626` memiliki kontras paling tajam di layar proyektor juri.
3. **Pergerakan Kursor & Scroll:** Gerakkan mouse dengan tempo tenang (jangan bergetar cepat). Gunakan efek *cursor highlight* atau *zoom-in* 120% pada saat mengklik filter atau modal detail.
4. **Audio Voice-Over:** Rekam audio terpisah menggunakan mikrofon eksternal/clip-on, normalkan volume di `-14 LUFS`, dan tambahkan musik latar instrumental lembut (`-24 dB` hingga `-28 dB`) agar narasi tetap dominan.
5. **Validasi Layar Sebelum Export Video:** Pastikan di layar hanya tampil kode anonim (`Siswa-001`, dst.) pada menu publik dan `Segmen Risiko`—hindari menampilkan data sensitif apa pun.

---

## BAB 9 — Simulasi Pertanyaan dan Jawaban Juri (20 Q&A Kritis)

1. **Q: Mengapa Anda memilih klasifikasi *rule-based* dibanding *Machine Learning* untuk deteksi risiko?**  
   **A:** Dalam konteks sekolah, kepala sekolah dan wali kelas membutuhkan alasan yang transparan dan bisa langsung diaudit—misalnya mengapa `Siswa-005` masuk Risiko Tinggi. Dengan *rule-based* (`kehadiran < 78%` atau `nilai < 70`), setiap status langsung terhubung ke ambang batas yang jelas dan rekomendasi tindakan yang spesifik, serta dapat berjalan akurat tanpa memerlukan dataset latih ribuan baris terlebih dahulu.

2. **Q: Apakah EduInsight bisa memprediksi nilai ujian siswa di akhir semester nanti?**  
   **A:** Tidak. Secara jujur sesuai implementasi saat ini, EduInsight melakukan **klasifikasi kondisi risiko saat ini** (*early warning*) berdasarkan akumulasi data berjalan, bukan prediksi nilai masa depan berbasis model regresi/ML.

3. **Q: Dari grafik Perbandingan Kelas, apakah absensi rendah *pasti menyebabkan* nilai rendah?**  
   **A:** Kita tidak boleh mengklaim hubungan sebab-akibat hanya dari perbandingan grafik. Yang ditunjukkan sistem adalah **pola asosiasi deskriptif**: ketika siswa dikelompokkan menjadi kehadiran $\ge 85\%$ dan $< 85\%$, kelompok dengan kehadiran lebih tinggi tercatat memiliki rata-rata nilai lebih tinggi. Faktor lain seperti metode belajar atau kondisi keluarga tetap perlu digali oleh wali kelas.

4. **Q: Dari mana asal data yang Anda tampilkan di dashboard? Apakah data sekolah asli?**  
   **A:** Untuk keperluan kompetisi dan perlindungan privasi, kami menggunakan **dataset sintetik teranonimkan** yang di-generate secara terstruktur di `handlers-analytics.php` (120 siswa aktif, 6 kelas, 6 mapel, 20 hari kerja terakhir). Seluruh identitas asli disamarkan menjadi kode `Siswa-001` s.d. `Siswa-120`.

5. **Q: Bagaimana jika nanti sistem ini dipakai di sekolah sungguhan? Apakah datanya harus diinput ulang?**  
   **A:** Tidak perlu. Arsitektur EduInsight sudah terintegrasi penuh dengan modul SIAKAD harian (`absensi`, `nilai`, `tagihan`, `siswa`). Begitu sekolah menggunakan fitur absensi dan input nilai harian, seluruh grafik dan klasifikasi risiko di Statistika otomatis menghitung data riil sekolah tersebut.

6. **Q: Mengapa variabel tunggakan SPP (`belumLunas >= 2`) dimasukkan ke kategori `Perlu Pantauan`?**  
   **A:** Tunggakan SPP tidak langsung membuat siswa masuk `Risiko Tinggi`, melainkan menjadi sinyal pendukung di kategori `Perlu Pantauan`. Tujuannya agar wali kelas dan bendahara dapat berkoordinasi melakukan pendekatan konseling jika ada kendala administrasi/ekonomi sebelum berdampak pada motivasi belajar siswa.

7. **Q: Bagaimana jika seorang siswa baru masuk dan belum memiliki nilai sama sekali (`nilaiCount = 0`)?**  
   **A:** Di kode backend (`computeAnalyticsPayload()`), kondisi `avgNil < 70` atau `avgNil < 78` hanya dievaluasi jika `nilaiCount > 0`. Jadi siswa yang belum memiliki entri nilai tidak akan keliru divonis Risiko Tinggi hanya karena nilai default 0; sistem tetap mengevaluasi dari sisi kehadirannya.

8. **Q: Bagaimana jika siswa belum memiliki log absensi sama sekali (`totalAbsen = 0`)?**  
   **A:** Sistem menetapkan nilai default `attPct = 100.0` ketika `totalAbsen === 0`, sehingga siswa baru tidak langsung dianggap bolos sebelum pencatatan absensi berjalan.

9. **Q: Apakah siswa yang datang terlambat dianggap tidak hadir dalam perhitungan persentase kehadiran?**  
   **A:** Tidak. Di backend (`handlers-analytics.php`), siswa dengan `status = 'Hadir'` dan `keterangan_waktu = 'Terlambat'` tetap dihitung sebagai hadir dalam persentase kehadiran, namun dipisahkan pada grafik tren dan dihitung sebagai frekuensi `terlambat`. Jika terlambat $\ge 3$ kali, siswa otomatis masuk kategori `Perlu Pantauan`.

10. **Q: Apakah grafik Tren Kehadiran bisa diklik langsung pada titik garisnya?**  
    **A:** Pada implementasi saat ini, interaksi *drill-down* tidak diletakkan di titik grafik garis, melainkan pada **tombol angka di tabel Rincian Harian Kehadiran** tepat di bawah grafik. Mengklik angka tersebut akan membuka modal daftar siswa beserta jam datang dan keterangannya.

11. **Q: Mengapa memilih standar KKM 75 pada menu Ketuntasan Mapel?**  
    **A:** Angka 75 digunakan sebagai standar acuan KKM umum pada dataset simulasi sekolah ini untuk menghitung persentase ketuntasan (`nilai_akhir >= 75`) dan menandai mapel `Di Bawah KKM`.

12. **Q: Bagaimana cara guru atau wali kelas melihat data tanpa melihat kelas lain yang bukan tanggung jawabnya?**  
    **A:** Sistem memiliki fungsi `_resolveWaliKelasForSession()` di backend dan penguncian dropdown di `statistika.js`. Saat login sebagai Wali Kelas, filter kelas otomatis terkunci hanya pada kelas binaannya, dan menu `Perbandingan Kelas` disembunyikan.

13. **Q: Bagaimana menjaga privasi siswa jika Dashboard Analitik Publik bisa diakses tanpa login?**  
    **A:** Endpoint publik (`getAnalyticsShowcase` dan `exportAnalyticsCsv`) hanya mengembalikan kode anonim (`Siswa-001`, dst.) dan metrik agregat/statistik—tanpa nama asli, NISN asli, nomor HP, alamat, atau NIK.

14. **Q: Apa perbedaan Analisis Deskriptif, Diagnostik, dan Prediktif, dan di mana posisi EduInsight?**  
    **A:** Deskriptif menggambarkan kondisi saat ini, Diagnostik menelusuri letak/faktor penyertanya, sedangkan Prediktif meramalkan kejadian mendatang. EduInsight berada pada tahap **Deskriptif dan Diagnostik Awal berbasis aturan** (*rule-based early warning*).

15. **Q: Apakah EduInsight sudah terbukti meningkatkan prestasi siswa di sekolah?**  
    **A:** Belum bisa diklaim sebagai peningkatan prestasi, karena pengujian saat ini menggunakan dataset sintetik untuk validasi fungsional dan analitik. Klaim dampak peningkatan prestasi baru dapat disampaikan setelah uji coba longitudinal di sekolah mitra.

16. **Q: Apa kelebihan utama EduInsight dibanding rekap Excel manual oleh tata usaha?**  
    **A:** Rekap Excel manual biasanya dilakukan di akhir bulan/semester secara terpisah antara guru mapel, piket absensi, dan bendahara. EduInsight menyatukan ketiganya secara *real-time* dengan filter dinamis, pengurutan prioritas risiko otomatis, dan integrasi langsung ke menu Kirim Pesan.

17. **Q: Mengapa menu Ketuntasan Mapel memakai Horizontal Bar Chart, bukan Vertical Bar seperti Perbandingan Kelas?**  
    **A:** Karena nama mata pelajaran (seperti *Bahasa Indonesia*, *Bahasa Inggris*) lebih panjang daripada kode kelas (`VII A`, `IX B`). *Horizontal Bar Chart* (`indexAxis: 'y'`) membuat label terbaca utuh tanpa miring atau terpotong.

18. **Q: Bagaimana bobot Nilai Akhir dihitung di sistem?**  
    **A:** Pada dataset standar sistem (`handlers-analytics.php` baris 215), Nilai Akhir dihitung dari bobot **30% Nilai Tugas + 30% UTS + 40% UAS**.

19. **Q: Apa keterbatasan metode *rule-based* yang Anda gunakan dan bagaimana rencana pengembangannya?**  
    **A:** Keterbatasannya adalah ambang batas masih statis (misalnya `78%` dan `70`) dan belum menyesuaikan karakteristik tiap sekolah secara otomatis. Pengembangan ke depan adalah menambahkan konfigurasi ambang batas dinamis per sekolah serta model *scoring* multi-semester setelah data historis riil terkumpul.

20. **Q: Siapa pengguna utama yang paling terbantu oleh EduInsight?**  
    **A:** Pertama, **Wali Kelas** untuk memantau prioritas siswa binaan dan melakukan pembinaan cepat; kedua, **Kepala Sekolah & Admin** untuk mengevaluasi ketimpangan antarkelas dan mapel yang butuh klinik remedial; ketiga, **Guru Mapel** untuk melihat ketuntasan KKM 75.

---

## BAB 10 — Checklist Sebelum Recording

- [ ] **Verifikasi Angka Aktual:** Buka Dashboard Analitik Publik & 4 menu Statistika, catat seluruh angka pengganti `[JUMLAH SISWA]`, `[PERSENTASE KEHADIRAN]`, `[RATA-RATA NILAI]`, `[KELAS DENGAN KEHADIRAN TERENDAH]`, `[MAPEL DENGAN KETUNTASAN TERENDAH]`, dan `[JUMLAH SISWA RISIKO TINGGI]`.
- [ ] **Reset Filter Sebelum Take:** Pastikan semua dropdown filter pada halaman yang akan direkam berada pada posisi default (`Semua Kelas`, `Semua Hari Aktif`, `Semua Kategori`).
- [ ] **Uji Alur Klik:** Latih klik modal detail harian di `Tren Kehadiran`, pergantian filter kelas di `Ketuntasan Mapel`, filter `Risiko Tinggi` di `Segmen Risiko`, dan pengiriman pesan di `Kirim Pesan` agar tidak ada jeda canggung.
- [ ] **Cek Konsistensi Tema:** Pastikan browser dalam **Light Mode** yang bersih, zoom browser 100%–110%, bookmark bar tersembunyi, dan tidak ada notifikasi OS yang muncul (*Do Not Disturb* aktif).
- [ ] **Audit Klaim Naskah:** Pastikan tidak ada kata *"memprediksi masa depan"*, *"machine learning"*, atau *"terbukti meningkatkan nilai"* dalam pengucapan narasi.
- [ ] **Cek Audio & Durasi:** Uji mikrofon di ruangan tenang; pastikan Versi A pas di kisaran **4:45–5:00** dan Versi B pas di **02:55–03:00**.
