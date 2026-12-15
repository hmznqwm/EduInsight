<!-- ═══════════════════════════════════════════════════════════════════════
     KATEGORI STATISTIKA (4 MENU TERPISAH ROLE ADMIN)
     1. Tren Kehadiran & Keterlambatan Harian
     2. Perbandingan Kehadiran & Nilai per Kelas
     3. Rata-rata Nilai & Ketuntasan per Mata Pelajaran
     4. Distribusi Segmen Risiko Siswa
     ═══════════════════════════════════════════════════════════════════════ -->

<!-- 1. TREN KEHADIRAN & KETERLAMBATAN HARIAN -->
<div id="view-stat-tren" class="view-section">
  <div class="max-w-7xl mx-auto space-y-4">
    <!-- Filter Bar -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
        <div>
          <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Tren Kehadiran &amp; Keterlambatan Harian</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pola harian siswa hadir tepat waktu, terlambat, dan tidak hadir</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 w-full lg:w-auto lg:min-w-[460px]">
          <div>
            <label for="statTrenKelas" class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Kelas</label>
            <select id="statTrenKelas" onchange="loadAdminStatistika('tren')" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:ring-2 focus:ring-[#14532d]/20 focus:border-[#14532d]">
              <option value="">Semua Kelas</option>
            </select>
          </div>
          <div>
            <label for="statTrenPeriode" class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Periode</label>
            <select id="statTrenPeriode" onchange="loadAdminStatistika('tren')" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:ring-2 focus:ring-[#14532d]/20 focus:border-[#14532d]">
              <option value="all">Semua Hari Aktif</option>
              <option value="14d">14 Hari Terakhir</option>
              <option value="7d">7 Hari Terakhir</option>
            </select>
          </div>
          <div class="flex items-end">
            <button type="button" onclick="resetStatistikaFilter('tren')" class="w-full px-3 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#252c28] text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-[#2f3833] transition">
              Reset Filter
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Hadir Tepat Waktu</span>
        <p id="statTrenKpiHadir" class="text-xl sm:text-2xl font-bold text-[#14532d] dark:text-[#4ade80] mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Total log tepat waktu</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Terlambat</span>
        <p id="statTrenKpiTelat" class="text-xl sm:text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Total log keterlambatan</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Tidak Hadir</span>
        <p id="statTrenKpiAbsen" class="text-xl sm:text-2xl font-bold text-red-600 dark:text-red-400 mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Sakit / Izin / Alpa</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Rata-rata Kehadiran</span>
        <p id="statTrenKpiRate" class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mt-1 tabular-nums">–%</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Target minimal 90%</p>
      </div>
    </div>

    <!-- Chart -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
      <div class="h-64 sm:h-72 lg:h-80 relative">
        <canvas id="adminChartTren"></canvas>
      </div>
    </div>

    <!-- Paginated Table -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm overflow-hidden">
      <div class="p-4 sm:p-5 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
          <h4 class="text-sm font-bold text-gray-900 dark:text-white">Rincian Harian Kehadiran</h4>
          <p class="text-xs text-gray-500 dark:text-gray-400">Diurutkan dari tanggal terbaru (10 data per halaman)</p>
        </div>
        <span id="statTrenCount" class="text-xs font-semibold text-gray-500 dark:text-gray-400 tabular-nums">0 hari</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead class="bg-gray-50 dark:bg-[#252c28] text-gray-500 dark:text-gray-400 uppercase text-[10px] font-bold border-b border-gray-100 dark:border-gray-800">
            <tr>
              <th class="px-4 py-3 w-12 text-center">No</th>
              <th class="px-4 py-3">Tanggal</th>
              <th class="px-4 py-3 text-right">Hadir Tepat Waktu</th>
              <th class="px-4 py-3 text-right">Terlambat</th>
              <th class="px-4 py-3 text-right">Tidak Hadir</th>
              <th class="px-4 py-3 text-right">% Kehadiran</th>
            </tr>
          </thead>
          <tbody id="tbody-stat-tren" class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-200">
            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">Memuat data tren kehadiran...</td></tr>
          </tbody>
        </table>
      </div>
      <div id="footer-stat-tren" class="p-4 border-t border-gray-100 dark:border-gray-800 bg-[#f5faf7]/30 dark:bg-[#252c28]/40 flex flex-wrap gap-2 justify-between items-center text-xs text-gray-500 dark:text-gray-400">
        <span id="info-stat-tren" class="font-medium tabular-nums">0 dari 0</span>
        <div class="flex gap-1.5">
          <button type="button" id="btn-prev-stat-tren" onclick="statistikaChangePage('tren', -1)" disabled class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>
          <button type="button" id="btn-next-stat-tren" onclick="statistikaChangePage('tren', 1)" disabled class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- 2. PERBANDINGAN KEHADIRAN & NILAI PER KELAS -->
<div id="view-stat-kelas" class="view-section">
  <div class="max-w-7xl mx-auto space-y-4">
    <!-- Filter Bar -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
        <div>
          <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Perbandingan Kehadiran &amp; Nilai per Kelas</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Identifikasi kesenjangan kehadiran (%) dan rata-rata nilai antar kelas</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 w-full lg:w-auto lg:min-w-[460px]">
          <div>
            <label for="statKelasSearch" class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Cari Kelas</label>
            <input type="text" id="statKelasSearch" oninput="renderStatistikaKelasTable()" placeholder="Contoh: IX A..." class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:ring-2 focus:ring-[#14532d]/20 focus:border-[#14532d]">
          </div>
          <div>
            <label for="statKelasPeriode" class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Periode Kehadiran</label>
            <select id="statKelasPeriode" onchange="loadAdminStatistika('kelas')" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:ring-2 focus:ring-[#14532d]/20 focus:border-[#14532d]">
              <option value="all">Semua Hari Aktif</option>
              <option value="14d">14 Hari Terakhir</option>
              <option value="7d">7 Hari Terakhir</option>
            </select>
          </div>
          <div class="flex items-end">
            <button type="button" onclick="resetStatistikaFilter('kelas')" class="w-full px-3 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#252c28] text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-[#2f3833] transition">
              Reset Filter
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Total Kelas</span>
        <p id="statKelasKpiTotal" class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Kelas aktif terpantau</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Kehadiran Tertinggi</span>
        <p id="statKelasKpiBestAtt" class="text-xl sm:text-2xl font-bold text-[#14532d] dark:text-[#4ade80] mt-1 tabular-nums">–</p>
        <p id="statKelasKpiBestAttSub" class="text-[11px] text-gray-400 mt-0.5">–</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Nilai Tertinggi</span>
        <p id="statKelasKpiBestNil" class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mt-1 tabular-nums">–</p>
        <p id="statKelasKpiBestNilSub" class="text-[11px] text-gray-400 mt-0.5">–</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Kelas Perlu Perhatian</span>
        <p id="statKelasKpiLow" class="text-xl sm:text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Kehadiran &lt; 85% atau Nilai &lt; 75</p>
      </div>
    </div>

    <!-- Chart -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
      <div class="h-64 sm:h-72 lg:h-80 relative">
        <canvas id="adminChartKelas"></canvas>
      </div>
    </div>

    <!-- Paginated Table -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm overflow-hidden">
      <div class="p-4 sm:p-5 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
          <h4 class="text-sm font-bold text-gray-900 dark:text-white">Rekapitulasi per Kelas</h4>
          <p class="text-xs text-gray-500 dark:text-gray-400">Perbandingan persentase kehadiran dan rata-rata nilai akademik (10 data per halaman)</p>
        </div>
        <span id="statKelasCount" class="text-xs font-semibold text-gray-500 dark:text-gray-400 tabular-nums">0 kelas</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead class="bg-gray-50 dark:bg-[#252c28] text-gray-500 dark:text-gray-400 uppercase text-[10px] font-bold border-b border-gray-100 dark:border-gray-800">
            <tr>
              <th class="px-4 py-3 w-12 text-center">No</th>
              <th class="px-4 py-3">Kelas</th>
              <th class="px-4 py-3 text-right">Kehadiran (%)</th>
              <th class="px-4 py-3 text-right">Rata-rata Nilai</th>
              <th class="px-4 py-3">Status Capaian</th>
            </tr>
          </thead>
          <tbody id="tbody-stat-kelas" class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-200">
            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Memuat data perbandingan kelas...</td></tr>
          </tbody>
        </table>
      </div>
      <div id="footer-stat-kelas" class="p-4 border-t border-gray-100 dark:border-gray-800 bg-[#f5faf7]/30 dark:bg-[#252c28]/40 flex flex-wrap gap-2 justify-between items-center text-xs text-gray-500 dark:text-gray-400">
        <span id="info-stat-kelas" class="font-medium tabular-nums">0 dari 0</span>
        <div class="flex gap-1.5">
          <button type="button" id="btn-prev-stat-kelas" onclick="statistikaChangePage('kelas', -1)" disabled class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>
          <button type="button" id="btn-next-stat-kelas" onclick="statistikaChangePage('kelas', 1)" disabled class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- 3. RATA-RATA NILAI & KETUNTASAN PER MATA PELAJARAN -->
<div id="view-stat-mapel" class="view-section">
  <div class="max-w-7xl mx-auto space-y-4">
    <!-- Filter Bar -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
        <div>
          <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Rata-rata Nilai &amp; Ketuntasan per Mata Pelajaran</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pemetaan mata pelajaran dengan capaian nilai rata-rata dan % tuntas KKM 75</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 w-full lg:w-auto lg:min-w-[460px]">
          <div>
            <label for="statMapelSearch" class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Cari Mapel</label>
            <input type="text" id="statMapelSearch" oninput="renderStatistikaMapelTable()" placeholder="Contoh: Matematika..." class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:ring-2 focus:ring-[#14532d]/20 focus:border-[#14532d]">
          </div>
          <div>
            <label for="statMapelKelas" class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Filter Kelas</label>
            <select id="statMapelKelas" onchange="loadAdminStatistika('mapel')" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:ring-2 focus:ring-[#14532d]/20 focus:border-[#14532d]">
              <option value="">Semua Kelas</option>
            </select>
          </div>
          <div class="flex items-end">
            <button type="button" onclick="resetStatistikaFilter('mapel')" class="w-full px-3 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#252c28] text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-[#2f3833] transition">
              Reset Filter
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Total Mata Pelajaran</span>
        <p id="statMapelKpiTotal" class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Mapel memiliki data nilai</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Rata-rata Nilai</span>
        <p id="statMapelKpiAvg" class="text-xl sm:text-2xl font-bold text-[#14532d] dark:text-[#4ade80] mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Batas KKM standar: 75.0</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Mapel Tertinggi</span>
        <p id="statMapelKpiBest" class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mt-1 tabular-nums">–</p>
        <p id="statMapelKpiBestSub" class="text-[11px] text-gray-400 mt-0.5 truncate">–</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Di Bawah KKM (&lt;75)</span>
        <p id="statMapelKpiLow" class="text-xl sm:text-2xl font-bold text-red-600 dark:text-red-400 mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Perlu klinik remedial</p>
      </div>
    </div>

    <!-- Chart -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
      <div class="h-72 sm:h-80 lg:h-96 relative">
        <canvas id="adminChartMapel"></canvas>
      </div>
    </div>

    <!-- Paginated Table -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm overflow-hidden">
      <div class="p-4 sm:p-5 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
          <h4 class="text-sm font-bold text-gray-900 dark:text-white">Capaian per Mata Pelajaran</h4>
          <p class="text-xs text-gray-500 dark:text-gray-400">Rata-rata nilai dan persentase ketuntasan KKM 75 (10 data per halaman)</p>
        </div>
        <span id="statMapelCount" class="text-xs font-semibold text-gray-500 dark:text-gray-400 tabular-nums">0 mapel</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead class="bg-gray-50 dark:bg-[#252c28] text-gray-500 dark:text-gray-400 uppercase text-[10px] font-bold border-b border-gray-100 dark:border-gray-800">
            <tr>
              <th class="px-4 py-3 w-12 text-center">No</th>
              <th class="px-4 py-3">Mata Pelajaran</th>
              <th class="px-4 py-3 text-right">Rata-rata Nilai</th>
              <th class="px-4 py-3 text-right">Ketuntasan KKM (%)</th>
              <th class="px-4 py-3">Status KKM</th>
            </tr>
          </thead>
          <tbody id="tbody-stat-mapel" class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-200">
            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Memuat data ketuntasan mata pelajaran...</td></tr>
          </tbody>
        </table>
      </div>
      <div id="footer-stat-mapel" class="p-4 border-t border-gray-100 dark:border-gray-800 bg-[#f5faf7]/30 dark:bg-[#252c28]/40 flex flex-wrap gap-2 justify-between items-center text-xs text-gray-500 dark:text-gray-400">
        <span id="info-stat-mapel" class="font-medium tabular-nums">0 dari 0</span>
        <div class="flex gap-1.5">
          <button type="button" id="btn-prev-stat-mapel" onclick="statistikaChangePage('mapel', -1)" disabled class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>
          <button type="button" id="btn-next-stat-mapel" onclick="statistikaChangePage('mapel', 1)" disabled class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- 4. DISTRIBUSI SEGMEN RISIKO SISWA -->
<div id="view-stat-risiko" class="view-section">
  <div class="max-w-7xl mx-auto space-y-4">
    <!-- Filter Bar -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
      <div class="flex flex-col gap-3">
        <div>
          <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Distribusi Segmen Risiko Siswa</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Proporsi siswa kategori Baik, Perlu Pantauan, dan Risiko Tinggi beserta daftar prioritas intervensi</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
          <div>
            <label for="statRisikoSearch" class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Cari Siswa / Kode</label>
            <input type="text" id="statRisikoSearch" oninput="renderStatistikaRisikoTable()" placeholder="Kode / kelas..." class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:ring-2 focus:ring-[#14532d]/20 focus:border-[#14532d]">
          </div>
          <div>
            <label for="statRisikoKelas" class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Kelas</label>
            <select id="statRisikoKelas" onchange="loadAdminStatistika('risiko')" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:ring-2 focus:ring-[#14532d]/20 focus:border-[#14532d]">
              <option value="">Semua Kelas</option>
            </select>
          </div>
          <div>
            <label for="statRisikoPeriode" class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Periode Kehadiran</label>
            <select id="statRisikoPeriode" onchange="loadAdminStatistika('risiko')" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:ring-2 focus:ring-[#14532d]/20 focus:border-[#14532d]">
              <option value="all">Semua Hari Aktif</option>
              <option value="14d">14 Hari Terakhir</option>
              <option value="7d">7 Hari Terakhir</option>
            </select>
          </div>
          <div>
            <label for="statRisikoKategori" class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Kategori Risiko</label>
            <select id="statRisikoKategori" onchange="loadAdminStatistika('risiko')" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:ring-2 focus:ring-[#14532d]/20 focus:border-[#14532d]">
              <option value="">Semua Kategori</option>
              <option value="tinggi">Risiko Tinggi</option>
              <option value="pantauan">Perlu Pantauan</option>
              <option value="baik">Baik</option>
            </select>
          </div>
          <div class="flex items-end">
            <button type="button" onclick="resetStatistikaFilter('risiko')" class="w-full px-3 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#252c28] text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-[#2f3833] transition">
              Reset Filter
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Total Siswa Terfilter</span>
        <p id="statRisikoKpiTotal" class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Siswa aktif teranalisis</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Segmen Baik</span>
        <p id="statRisikoKpiBaik" class="text-xl sm:text-2xl font-bold text-[#14532d] dark:text-[#4ade80] mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Kehadiran &amp; nilai aman</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Perlu Pantauan</span>
        <p id="statRisikoKpiPantauan" class="text-xl sm:text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Indikasi penurunan awal</p>
      </div>
      <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 shadow-sm">
        <span class="text-xs text-gray-500 dark:text-gray-400">Risiko Tinggi</span>
        <p id="statRisikoKpiTinggi" class="text-xl sm:text-2xl font-bold text-red-600 dark:text-red-400 mt-1 tabular-nums">–</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Kehadiran &lt; 78% atau Nilai &lt; 70</p>
      </div>
    </div>

    <!-- Chart + Recommendations -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
      <div class="lg:col-span-5 bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
        <h4 class="text-sm font-bold text-gray-900 dark:text-white mb-1">Proporsi Segmen Risiko</h4>
        <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">Distribusi persentase risiko siswa</p>
        <div class="h-64 relative flex items-center justify-center">
          <canvas id="adminChartRisiko"></canvas>
        </div>
      </div>
      <div class="lg:col-span-7 bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
        <h4 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Temuan &amp; Rekomendasi Aksi</h4>
        <div id="statRisikoInsights" class="space-y-2.5 text-xs">
          <div class="p-3 rounded-xl bg-gray-50 dark:bg-[#252c28] text-gray-500">Memuat ringkasan analisis...</div>
        </div>
      </div>
    </div>

    <!-- Paginated Table -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm overflow-hidden">
      <div class="p-4 sm:p-5 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
          <h4 class="text-sm font-bold text-gray-900 dark:text-white">Daftar Prioritas Intervensi Siswa</h4>
          <p class="text-xs text-gray-500 dark:text-gray-400">Menampilkan 10 data per halaman</p>
        </div>
        <span id="statRisikoCount" class="text-xs font-semibold text-gray-500 dark:text-gray-400 tabular-nums">0 siswa</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead class="bg-gray-50 dark:bg-[#252c28] text-gray-500 dark:text-gray-400 uppercase text-[10px] font-bold border-b border-gray-100 dark:border-gray-800">
            <tr>
              <th class="px-4 py-3 w-12 text-center">No</th>
              <th class="px-4 py-3">Kode Siswa</th>
              <th class="px-4 py-3">Kelas</th>
              <th class="px-4 py-3 text-right">Kehadiran</th>
              <th class="px-4 py-3 text-right">Terlambat</th>
              <th class="px-4 py-3 text-right">Rata-rata Nilai</th>
              <th class="px-4 py-3 text-right">SPP Belum Lunas</th>
              <th class="px-4 py-3">Status Risiko</th>
              <th class="px-4 py-3">Rekomendasi Aksi</th>
            </tr>
          </thead>
          <tbody id="tbody-stat-risiko" class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-200">
            <tr><td colspan="9" class="px-4 py-8 text-center text-gray-400">Memuat data segmen risiko...</td></tr>
          </tbody>
        </table>
      </div>
      <div id="footer-stat-risiko" class="p-4 border-t border-gray-100 dark:border-gray-800 bg-[#f5faf7]/30 dark:bg-[#252c28]/40 flex flex-wrap gap-2 justify-between items-center text-xs text-gray-500 dark:text-gray-400">
        <span id="info-stat-risiko" class="font-medium tabular-nums">0 dari 0</span>
        <div class="flex gap-1.5">
          <button type="button" id="btn-prev-stat-risiko" onclick="statistikaChangePage('risiko', -1)" disabled class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>
          <button type="button" id="btn-next-stat-risiko" onclick="statistikaChangePage('risiko', 1)" disabled class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>
        </div>
      </div>
    </div>
  </div>
</div>
