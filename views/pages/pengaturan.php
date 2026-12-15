<div id="view-pengaturan" class="view-section animate-fade-in hidden">
  <div class="max-w-3xl mx-auto space-y-4">
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 md:p-5">
      <h3 class="font-bold text-base text-gray-800 dark:text-gray-100 flex items-center gap-2">
        <i class="fas fa-sliders text-[#14532d]"></i> Pengaturan Absensi Scan
      </h3>
      <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Atur pembatasan jam scan hadir/pulang dan radius lokasi GPS.</p>
    </div>

    <!-- Pengaturan Waktu Scan -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 md:p-5 space-y-4">
      <div class="flex items-center justify-between gap-3 pb-3 border-b border-gray-100 dark:border-gray-700">
        <div>
          <h4 class="font-bold text-sm text-gray-800 dark:text-gray-100">Pembatasan Waktu Scan</h4>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tentukan jam buka scan hadir dan scan pulang</p>
        </div>
        <label class="inline-flex items-center gap-2 cursor-pointer shrink-0">
          <input type="checkbox" id="cfgScanTimeEnabled" onchange="toggleCfgSection('cfgScanTimeFields', this.checked)" class="w-4 h-4 accent-[#14532d] rounded cursor-pointer">
          <span class="text-xs font-bold text-gray-700 dark:text-gray-200">Terapkan</span>
        </label>
      </div>

      <div id="cfgScanTimeFields" class="grid grid-cols-1 sm:grid-cols-2 gap-4 transition-opacity">
        <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-700/40 border border-gray-200 dark:border-gray-600 space-y-2.5">
          <p class="text-xs font-bold text-[#14532d] dark:text-green-300 flex items-center gap-1.5">
            <i class="fas fa-sun"></i> Jam Scan Hadir
          </p>
          <div class="grid grid-cols-2 gap-2">
            <div>
              <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Mulai</label>
              <input type="time" id="cfgMasukMulai" value="06:00" class="w-full h-[36px] bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 text-xs font-bold text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
            </div>
            <div>
              <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Selesai</label>
              <input type="time" id="cfgMasukAkhir" value="08:00" class="w-full h-[36px] bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 text-xs font-bold text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
            </div>
          </div>
        </div>

        <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-700/40 border border-gray-200 dark:border-gray-600 space-y-2.5">
          <p class="text-xs font-bold text-[#14532d] dark:text-green-300 flex items-center gap-1.5">
            <i class="fas fa-moon"></i> Jam Scan Pulang
          </p>
          <div class="grid grid-cols-2 gap-2">
            <div>
              <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Mulai</label>
              <input type="time" id="cfgPulangMulai" value="12:00" class="w-full h-[36px] bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 text-xs font-bold text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
            </div>
            <div>
              <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Selesai</label>
              <input type="time" id="cfgPulangAkhir" value="17:00" class="w-full h-[36px] bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 text-xs font-bold text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Pengaturan Radius Lokasi GPS -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 md:p-5 space-y-4">
      <div class="flex items-center justify-between gap-3 pb-3 border-b border-gray-100 dark:border-gray-700">
        <div>
          <h4 class="font-bold text-sm text-gray-800 dark:text-gray-100">Pembatasan Radius Lokasi (GPS)</h4>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Scan hanya dapat dilakukan dalam radius titik lokasi sekolah</p>
        </div>
        <label class="inline-flex items-center gap-2 cursor-pointer shrink-0">
          <input type="checkbox" id="cfgGpsEnabled" onchange="renderCfgGpsMap()" class="w-4 h-4 accent-[#14532d] rounded cursor-pointer">
          <span class="text-xs font-bold text-gray-700 dark:text-gray-200">Terapkan</span>
        </label>
      </div>

      <div id="cfgGpsFields" class="space-y-3 transition-opacity">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label for="cfgGpsLat" class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Latitude</label>
            <input type="text" id="cfgGpsLat" inputmode="decimal" oninput="renderCfgGpsMap()" placeholder="-7.123456" class="w-full h-[36px] bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 text-xs font-bold text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
          </div>
          <div>
            <label for="cfgGpsLng" class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Longitude</label>
            <input type="text" id="cfgGpsLng" inputmode="decimal" oninput="renderCfgGpsMap()" placeholder="112.123456" class="w-full h-[36px] bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 text-xs font-bold text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
          </div>
          <div>
            <label for="cfgGpsRadius" class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Radius (Meter)</label>
            <input type="number" id="cfgGpsRadius" oninput="renderCfgGpsMap()" min="10" max="10000" value="100" class="w-full h-[36px] bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 text-xs font-bold text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" id="cfgGpsLocate" onclick="ambilLokasiSekarang()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-[#e8f1e9] hover:bg-[#d4e4d7] text-[#14532d] dark:bg-[#23392a] dark:hover:bg-[#2d4a36] dark:text-[#d8f3dc] text-xs font-bold border border-[#bed2c4] dark:border-[#3b5844] transition">
            <i class="fas fa-location-crosshairs"></i> Ambil Lokasi Saat Ini
          </button>
        </div>
        <p id="cfgGpsStatus" role="status" class="text-xs text-gray-600 dark:text-gray-300"></p>
        <div class="rounded-xl border border-gray-200 dark:border-gray-600 overflow-hidden">
          <div class="flex flex-wrap p-3 text-xs font-bold text-gray-700 dark:text-gray-200" style="gap:.5rem 1rem">
            <button type="button" id="cfgGpsFocus" disabled onclick="fokusPetaSekolahGps()" class="underline">Fokus radius</button>
            <button type="button" onclick="tampilkanJawaTimurGps()" class="underline">Lihat Jawa Timur</button>
          </div>
          <div id="cfgGpsMap" role="region" aria-label="Peta Jawa Timur, radius absensi, dan akurasi GPS" style="height:clamp(220px,38vh,340px);isolation:isolate;background-color:#e9ede7;background-image:linear-gradient(to right,#d4ddd1 1px,transparent 1px),linear-gradient(to bottom,#d4ddd1 1px,transparent 1px);background-size:24px 24px"></div>
          <div class="flex flex-wrap p-3 text-xs text-gray-700 dark:text-gray-200" style="column-gap:1rem;row-gap:.5rem">
            <span style="display:inline-flex;align-items:center;gap:.375rem"><i class="fas fa-circle text-[#14532d]" aria-hidden="true"></i> Radius absensi</span>
            <span style="display:inline-flex;align-items:center;gap:.375rem"><i class="far fa-circle" style="color:#b45309" aria-hidden="true"></i> Perkiraan akurasi GPS</span>
          </div>
          <p id="cfgGpsMapStatus" role="status" class="px-3 text-xs text-gray-700 dark:text-gray-200"></p>
          <p id="cfgGpsDetailStatus" role="status" class="px-3 text-xs text-gray-700 dark:text-gray-200"></p>
        </div>
      </div>
    </div>

    <!-- Pengaturan Formulir Pendaftaran (PPDB) -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 md:p-5 space-y-4">
      <div class="flex items-center justify-between gap-3 pb-3 border-b border-gray-100 dark:border-gray-700">
        <div>
          <h4 class="font-bold text-sm text-gray-800 dark:text-gray-100">Formulir Pendaftaran Siswa Baru</h4>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola status aktif formulir, wajib login Google, dan tahun ajaran pendaftaran</p>
        </div>
        <label class="inline-flex items-center gap-2 cursor-pointer shrink-0">
          <input type="checkbox" id="cfgPendaftaranEnabled" onchange="toggleCfgSection('cfgPendaftaranFields', this.checked)" class="w-4 h-4 accent-[#14532d] rounded cursor-pointer">
          <span class="text-xs font-bold text-gray-700 dark:text-gray-200">Aktifkan</span>
        </label>
      </div>

      <div id="cfgPendaftaranFields" class="grid grid-cols-1 sm:grid-cols-2 gap-4 transition-opacity">
        <div>
          <label for="cfgPendaftaranTahun" class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Tahun Ajaran Pendaftaran</label>
          <input type="text" id="cfgPendaftaranTahun" maxlength="30" placeholder="2026/2027" class="w-full h-[36px] bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg px-2.5 text-xs font-bold text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
        </div>
        <div class="flex items-end">
          <label class="w-full h-[36px] px-3 rounded-lg bg-gray-50 dark:bg-gray-700/40 border border-gray-200 dark:border-gray-600 inline-flex items-center justify-between gap-2 cursor-pointer">
            <span class="text-xs font-bold text-gray-700 dark:text-gray-200">Wajib Login Akun Google</span>
            <input type="checkbox" id="cfgPendaftaranGoogle" class="w-4 h-4 accent-[#14532d] rounded cursor-pointer">
          </label>
        </div>
      </div>
    </div>

    <button type="button" onclick="simpanPengaturanAbsensi()" class="w-full bg-[#14532d] hover:bg-[#123c25] text-white py-3 rounded-xl font-bold text-sm transition shadow-sm flex items-center justify-center gap-2">
      <i class="fas fa-save"></i> Simpan Pengaturan
    </button>
  </div>
</div>
