<div id="publicShowcase" class="min-h-screen flex flex-col bg-[#f7f9f8] dark:bg-[#111613] text-gray-800 dark:text-gray-100">
  <!-- Top Bar -->
  <header class="sticky top-0 z-30 shrink-0 bg-white/95 dark:bg-[#171d19]/95 backdrop-blur border-b border-gray-200/80 dark:border-gray-800">
    <div class="max-w-5xl mx-auto px-3 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-2 sm:gap-3">
      <div class="flex items-center gap-2 sm:gap-3 min-w-0">
        <img src="assets/img/logo-eduinsight-nobg.png?v=2" width="36" height="36" class="w-8 h-8 sm:w-9 sm:h-9 object-contain shrink-0 dark:hidden" alt="Logo EduInsight">
        <img src="assets/img/logo-eduinsight-white.png?v=2" width="36" height="36" class="w-8 h-8 sm:w-9 sm:h-9 object-contain shrink-0 hidden dark:block" alt="Logo EduInsight">
        <div class="min-w-0">
          <span class="block text-sm sm:text-base font-bold tracking-tight text-gray-900 dark:text-white leading-tight whitespace-nowrap">EduInsight</span>
          <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 leading-tight whitespace-nowrap">Analitik Pendidikan</p>
        </div>
      </div>

      <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
        <a id="btnExportDatasetCsv" href="api.php?action=exportAnalyticsCsv" class="inline-flex items-center gap-1 sm:gap-1.5 px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg sm:rounded-xl text-[11px] sm:text-xs font-medium border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#1e2621] text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-[#252f29] transition whitespace-nowrap">
          <i class="fas fa-download text-gray-500 text-[11px]"></i>
          <span class="hidden sm:inline">Dataset CSV</span>
          <span class="sm:hidden">CSV</span>
        </a>
        <button type="button" onclick="toggleSiakadTheme()" title="Ganti tampilan gelap/terang" aria-label="Ganti tampilan gelap/terang" class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-lg sm:rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#1e2621] text-gray-500 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-[#252f29] transition shrink-0">
          <i class="fas fa-moon text-xs sm:text-sm"></i>
        </button>
        <button type="button" onclick="openLoginForm()" class="inline-flex items-center gap-1 sm:gap-1.5 px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-lg sm:rounded-xl text-[11px] sm:text-xs font-semibold bg-[#14532d] hover:bg-[#123c25] text-white transition shadow-sm whitespace-nowrap">
          <i class="fas fa-right-to-bracket text-[11px]"></i>
          <span class="hidden sm:inline">Masuk Akun</span>
          <span class="sm:hidden">Masuk</span>
        </button>
      </div>
    </div>
  </header>

  <main class="flex-1 flex flex-col w-full max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
    <section class="w-full bg-white dark:bg-[#171d19] rounded-2xl border border-gray-200/80 dark:border-gray-800 p-6 sm:p-8 shadow-sm">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <div class="space-y-2.5 max-w-xl">
          <h1 class="text-xl sm:text-2xl lg:text-[26px] font-bold text-gray-900 dark:text-white tracking-tight leading-snug">
            EduInsight: Dashboard Deteksi Dini Risiko Kehadiran dan Penurunan Akademik Siswa Berbasis Data Terpadu
          </h1>
          <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
            Memadukan data absensi, nilai, dan SPP untuk memetakan capaian kelas, ketuntasan mata pelajaran, serta prioritas siswa berisiko.
          </p>
        </div>

        <!-- 1-Click Demo Access -->
        <div class="w-full lg:w-[310px] bg-gray-50 dark:bg-[#1e2621] border border-gray-200/80 dark:border-gray-700/80 rounded-xl p-4 space-y-2.5 shrink-0">
          <span class="block text-xs font-semibold text-gray-800 dark:text-gray-100">Akses Demo Peran</span>
          <div class="grid grid-cols-2 gap-2">
            <button type="button" onclick="triggerDemoLogin('admin')" class="col-span-2 px-3 py-2.5 rounded-lg text-xs font-semibold bg-[#14532d] hover:bg-[#123c25] text-white transition flex items-center justify-center gap-1.5 whitespace-nowrap">
              <i class="fas fa-user-shield text-[11px] shrink-0"></i><span>Admin</span>
            </button>
            <button type="button" onclick="triggerDemoLogin('kepsek')" class="px-2 sm:px-3 py-2.5 rounded-lg text-[11px] sm:text-xs font-medium bg-white dark:bg-[#252f29] border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-[#2c3831] transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap min-w-0">
              <i class="fas fa-user-tie text-[11px] shrink-0"></i><span class="truncate">Kepala Sekolah</span>
            </button>
            <button type="button" onclick="triggerDemoLogin('sekretaris')" class="px-2 sm:px-3 py-2.5 rounded-lg text-[11px] sm:text-xs font-medium bg-white dark:bg-[#252f29] border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-[#2c3831] transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap min-w-0">
              <i class="fas fa-file-signature text-[11px] shrink-0"></i><span class="truncate">Sekretaris</span>
            </button>
            <button type="button" onclick="triggerDemoLogin('guru')" class="px-2 sm:px-3 py-2.5 rounded-lg text-[11px] sm:text-xs font-medium bg-white dark:bg-[#252f29] border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-[#2c3831] transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap min-w-0">
              <i class="fas fa-chalkboard-user text-[11px] shrink-0"></i><span class="truncate">Guru</span>
            </button>
            <button type="button" onclick="triggerDemoLogin('walikelas')" class="px-2 sm:px-3 py-2.5 rounded-lg text-[11px] sm:text-xs font-medium bg-white dark:bg-[#252f29] border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-[#2c3831] transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap min-w-0">
              <i class="fas fa-chalkboard text-[11px] shrink-0"></i><span class="truncate">Wali Kelas</span>
            </button>
            <button type="button" onclick="triggerDemoLogin('bendahara')" class="px-2 sm:px-3 py-2.5 rounded-lg text-[11px] sm:text-xs font-medium bg-white dark:bg-[#252f29] border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-[#2c3831] transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap min-w-0">
              <i class="fas fa-wallet text-[11px] shrink-0"></i><span class="truncate">Bendahara</span>
            </button>
            <button type="button" onclick="triggerDemoLogin('siswa')" class="px-2 sm:px-3 py-2.5 rounded-lg text-[11px] sm:text-xs font-medium bg-white dark:bg-[#252f29] border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-[#2c3831] transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap min-w-0">
              <i class="fas fa-user-graduate text-[11px] shrink-0"></i><span class="truncate">Siswa</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Core Features Strip -->
      <div class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
        <div>
          <span class="text-[#14532d] dark:text-[#4ade80] font-semibold block mb-0.5">1. Tren Kehadiran Harian</span>
          <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Grafik pola hadir tepat waktu, terlambat, &amp; tidak hadir per hari.</p>
        </div>
        <div>
          <span class="text-[#14532d] dark:text-[#4ade80] font-semibold block mb-0.5">2. Komparasi Kelas</span>
          <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Perbandingan persentase kehadiran &amp; rata-rata nilai antar kelas.</p>
        </div>
        <div>
          <span class="text-[#14532d] dark:text-[#4ade80] font-semibold block mb-0.5">3. Ketuntasan Mapel</span>
          <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Pemetaan nilai rata-rata &amp; persentase tuntas KKM 75 tiap mapel.</p>
        </div>
        <div>
          <span class="text-[#14532d] dark:text-[#4ade80] font-semibold block mb-0.5">4. Deteksi Risiko &amp; QR</span>
          <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Segmentasi risiko siswa, absensi QR/GPS, notifikasi otomatis &amp; SPP.</p>
        </div>
      </div>

      <!-- Guidebook Compliance: Permasalahan, Tujuan & Dataset Sintetik -->
      <div class="mt-5 pt-5 border-t border-gray-100 dark:border-gray-800 grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
        <div class="rounded-xl bg-gray-50 dark:bg-[#1e2621] border border-gray-200/80 dark:border-gray-700/80 p-4 space-y-2.5">
          <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#14532d] dark:text-[#4ade80] block mb-0.5">Permasalahan</span>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Penurunan kehadiran, keterlambatan berulang, dan nilai di bawah KKM sering terlambat ditangani karena data absensi, akademik, dan administrasi masih terpisah.</p>
          </div>
          <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#14532d] dark:text-[#4ade80] block mb-0.5">Tujuan Analisis</span>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Menyatukan data kehadiran, nilai, dan SPP untuk memetakan tren harian, ketuntasan KKM 75, serta mendeteksi dini siswa berisiko agar wali kelas dapat bertindak lebih cepat.</p>
          </div>
        </div>

        <div class="rounded-xl bg-gray-50 dark:bg-[#1e2621] border border-gray-200/80 dark:border-gray-700/80 p-4 space-y-2">
          <span class="text-[11px] font-bold uppercase tracking-wider text-[#14532d] dark:text-[#4ade80] block">Sumber &amp; Deskripsi Dataset</span>
          <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
            <strong>Sumber &amp; Tujuan:</strong> Basis data terpadu EduInsight (<code class="font-mono text-[11px]">siakad_db</code>) menggunakan <strong>data sintetik teranonimkan</strong> untuk simulasi dan pengujian sistem deteksi dini risiko siswa tanpa menampilkan nama asli, no. HP, alamat, atau NIK.
          </p>
          <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
            <strong>Cakupan &amp; Variabel:</strong> <span id="metaVolume">120 Siswa, Log Absen &amp; Nilai</span> (semester aktif 2026, 6 kelas) dengan variabel <code class="font-mono text-[11px]">kode_siswa</code>, <code class="font-mono text-[11px]">kelas</code>, <code class="font-mono text-[11px]">kehadiran_pct</code>, <code class="font-mono text-[11px]">terlambat</code>, <code class="font-mono text-[11px]">rata_nilai</code>, <code class="font-mono text-[11px]">prestasi</code>, <code class="font-mono text-[11px]">tagihan_belum_lunas</code>, dan <code class="font-mono text-[11px]">kategori_risiko</code>.
          </p>
        </div>
      </div>
    </section>

    <!-- Interactive Public Analytics Dashboard (No Login Required) -->
    <section class="w-full mt-5 space-y-5">
      <!-- Filter Bar + KPI -->
      <div class="bg-white dark:bg-[#171d19] rounded-2xl border border-gray-200/80 dark:border-gray-800 p-4 sm:p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">Dashboard Analitik &amp; Visualisasi Data</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">Filter interaktif berdasarkan kelas, periode, dan kategori risiko siswa.</p>
          </div>
          <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full sm:w-auto">
            <select id="pubFilterKelas" onchange="loadPublicAnalytics()" class="w-full sm:w-auto appearance-none px-3 pr-7 py-2 sm:py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#1e2621] text-xs text-gray-700 dark:text-gray-200">
              <option value="">Semua Kelas</option>
            </select>
            <select id="pubFilterPeriode" onchange="loadPublicAnalytics()" class="w-full sm:w-auto appearance-none px-3 pr-7 py-2 sm:py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#1e2621] text-xs text-gray-700 dark:text-gray-200">
              <option value="all">Semua Periode</option>
              <option value="30d">30 Hari Terakhir</option>
              <option value="14d">14 Hari Terakhir</option>
              <option value="7d">7 Hari Terakhir</option>
            </select>
            <select id="pubFilterRisiko" onchange="loadPublicAnalytics()" class="w-full sm:w-auto appearance-none px-3 pr-7 py-2 sm:py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#1e2621] text-xs text-gray-700 dark:text-gray-200">
              <option value="">Semua Risiko</option>
              <option value="tinggi">Risiko Tinggi</option>
              <option value="pantauan">Perlu Pantauan</option>
              <option value="baik">Baik</option>
            </select>
            <button type="button" onclick="resetPublicAnalyticsFilters()" class="w-full sm:w-auto px-3 py-2 sm:py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-[#252f29] hover:bg-gray-100 dark:hover:bg-[#2c3831] text-xs font-medium text-gray-600 dark:text-gray-200 transition text-center">Reset</button>
          </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
          <div class="rounded-xl bg-gray-50 dark:bg-[#1e2621] border border-gray-200/70 dark:border-gray-700/70 p-3.5">
            <span class="text-[11px] text-gray-500 dark:text-gray-400 block">Tingkat Kehadiran</span>
            <strong id="pubKpiAtt" class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white mt-0.5 block">—</strong>
          </div>
          <div class="rounded-xl bg-gray-50 dark:bg-[#1e2621] border border-gray-200/70 dark:border-gray-700/70 p-3.5">
            <span class="text-[11px] text-gray-500 dark:text-gray-400 block">Rata-rata Nilai</span>
            <strong id="pubKpiNilai" class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white mt-0.5 block">—</strong>
          </div>
          <div class="rounded-xl bg-gray-50 dark:bg-[#1e2621] border border-gray-200/70 dark:border-gray-700/70 p-3.5">
            <span class="text-[11px] text-gray-500 dark:text-gray-400 block">Kepatuhan SPP</span>
            <strong id="pubKpiSpp" class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white mt-0.5 block">—</strong>
          </div>
          <div class="rounded-xl bg-gray-50 dark:bg-[#1e2621] border border-gray-200/70 dark:border-gray-700/70 p-3.5">
            <span class="text-[11px] text-gray-500 dark:text-gray-400 block">Siswa Berisiko</span>
            <strong id="pubKpiRisiko" class="text-lg sm:text-xl font-bold text-red-600 dark:text-red-400 mt-0.5 block">—</strong>
            <span id="pubKpiRisikoSub" class="text-[10px] text-gray-500 dark:text-gray-400 block mt-0.5">—</span>
          </div>
        </div>
      </div>

      <!-- 4 Charts -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-[#171d19] rounded-2xl border border-gray-200/80 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
          <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-0.5">1. Tren Kehadiran Harian</h3>
          <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-3">Pola hadir tepat waktu, terlambat, dan tidak hadir per hari</p>
          <div class="relative h-56"><canvas id="pubChartTrend"></canvas></div>
        </div>
        <div class="bg-white dark:bg-[#171d19] rounded-2xl border border-gray-200/80 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
          <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-0.5">2. Perbandingan Kehadiran &amp; Nilai per Kelas</h3>
          <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-3">Komparasi tingkat kehadiran (%) dan rata-rata nilai antar kelas</p>
          <div class="relative h-56"><canvas id="pubChartKelas"></canvas></div>
        </div>
        <div class="bg-white dark:bg-[#171d19] rounded-2xl border border-gray-200/80 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
          <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-0.5">3. Ketuntasan Mata Pelajaran (KKM 75)</h3>
          <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-3">Rata-rata nilai dan persentase siswa tuntas KKM tiap mapel</p>
          <div class="relative h-56"><canvas id="pubChartMapel"></canvas></div>
        </div>
        <div class="bg-white dark:bg-[#171d19] rounded-2xl border border-gray-200/80 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
          <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-0.5">4. Segmentasi Risiko Siswa</h3>
          <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-3">Distribusi siswa kategori Baik, Perlu Pantauan, dan Risiko Tinggi</p>
          <div class="relative h-56"><canvas id="pubChartRisiko"></canvas></div>
        </div>
      </div>

      <!-- Insights & Recommendations -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
        <div class="bg-white dark:bg-[#171d19] rounded-2xl border border-gray-200/80 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
          <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-3">Temuan Utama (Insights)</h3>
          <div id="pubInsightsList" class="space-y-2.5"></div>
        </div>
        <div class="bg-white dark:bg-[#171d19] rounded-2xl border border-gray-200/80 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
          <h3 class="text-xs font-bold text-gray-900 dark:text-white mb-3">Rekomendasi Aksi</h3>
          <div id="pubRecommendationsList" class="space-y-2.5"></div>
        </div>
      </div>

      <!-- Paginated Early Warning Table -->
      <div class="bg-white dark:bg-[#171d19] rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-sm overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 border-b border-gray-100 dark:border-gray-800 flex items-start sm:items-center justify-between gap-3">
          <div class="min-w-0 flex-1">
            <h3 class="text-xs font-bold text-gray-900 dark:text-white">Daftar Deteksi Dini Siswa Berisiko (Teranonimkan)</h3>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Identitas siswa disamarkan menggunakan kode anonim (<code class="font-mono">SIS-XXXX</code>).</p>
          </div>
          <span id="pubTableCount" class="shrink-0 inline-flex items-center text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-[#1e2621] text-gray-700 dark:text-gray-200 whitespace-nowrap">0 siswa</span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-gray-50 dark:bg-[#1e2621] text-[10px] uppercase text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800">
              <tr>
                <th class="px-4 py-2.5">Kode</th>
                <th class="px-4 py-2.5">Kelas</th>
                <th class="px-4 py-2.5 text-right">Hadir</th>
                <th class="px-4 py-2.5 text-right">Telat</th>
                <th class="px-4 py-2.5 text-right">Rata Nilai</th>
                <th class="px-4 py-2.5 text-right">SPP</th>
                <th class="px-4 py-2.5">Status Risiko</th>
                <th class="px-4 py-2.5">Rekomendasi</th>
              </tr>
            </thead>
            <tbody id="pubEarlyWarningBody" class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
          </table>
        </div>
        <div class="px-4 sm:px-5 py-3 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs">
          <span id="pubTablePageInfo" class="text-gray-500 dark:text-gray-400 text-center sm:text-left">Menampilkan 0 data</span>
          <div class="flex items-center justify-center sm:justify-end gap-2 shrink-0">
            <button type="button" id="btnPubPrev" onclick="changePublicTablePage(-1)" class="px-3.5 py-1.5 sm:py-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#1e2621] text-gray-700 dark:text-gray-200 disabled:opacity-40 whitespace-nowrap">Prev</button>
            <span id="pubTablePageNum" class="px-2 font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">1 / 1</span>
            <button type="button" id="btnPubNext" onclick="changePublicTablePage(1)" class="px-3.5 py-1.5 sm:py-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#1e2621] text-gray-700 dark:text-gray-200 disabled:opacity-40 whitespace-nowrap">Next</button>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="shrink-0 text-center text-[11px] text-gray-400 py-4">
    EduInsight · Analitik Akademik &amp; Kehadiran
  </footer>
</div>
