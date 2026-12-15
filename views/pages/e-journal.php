<div id="view-e-journal" class="view-section">
  <div class="max-w-7xl mx-auto space-y-4">
    <!-- Header & Summary -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 p-4 sm:p-5 shadow-sm">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">E-Journal Kegiatan &amp; Arsip</h3>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Arsip jurnal kegiatan sekolah, notulensi rapat, bimbingan, dan dokumen administrasi.</p>
        </div>
        <button type="button" onclick="openEjournalFormModal()" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-[#14532d] hover:bg-[#123c25] text-white transition shadow-sm shrink-0">
          <i class="fas fa-plus"></i>
          <span>Tambah Jurnal</span>
        </button>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3 mt-4">
        <div class="bg-gray-50 dark:bg-[#252c28] rounded-xl p-3.5 border border-gray-100 dark:border-gray-700/70 flex items-center justify-between sm:block">
          <span class="text-xs sm:text-[11px] font-medium text-gray-500 dark:text-gray-400">Total Jurnal</span>
          <strong id="statEjTotal" class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white tabular-nums sm:block sm:mt-0.5">0</strong>
        </div>
        <div class="bg-gray-50 dark:bg-[#252c28] rounded-xl p-3.5 border border-gray-100 dark:border-gray-700/70 flex items-center justify-between sm:block">
          <span class="text-xs sm:text-[11px] font-medium text-gray-500 dark:text-gray-400">Disetujui</span>
          <strong id="statEjApproved" class="text-lg sm:text-xl font-bold text-[#14532d] dark:text-[#4ade80] tabular-nums sm:block sm:mt-0.5">0</strong>
        </div>
        <div class="bg-gray-50 dark:bg-[#252c28] rounded-xl p-3.5 border border-gray-100 dark:border-gray-700/70 flex items-center justify-between sm:block">
          <span class="text-xs sm:text-[11px] font-medium text-gray-500 dark:text-gray-400">Menunggu</span>
          <strong id="statEjPending" class="text-lg sm:text-xl font-bold text-amber-600 dark:text-amber-400 tabular-nums sm:block sm:mt-0.5">0</strong>
        </div>
      </div>
    </div>

    <!-- Filter & Table -->
    <div class="bg-white dark:bg-[#1e2420] rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm overflow-hidden">
      <div class="p-4 border-b border-gray-100 dark:border-gray-800 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
        <select id="ejFilterKategori" onchange="ejournalFilterChanged()" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
          <option value="">Semua Kategori</option>
          <option value="Kegiatan Sekolah">Kegiatan Sekolah</option>
          <option value="Notulensi Rapat">Notulensi Rapat</option>
          <option value="Bimbingan & Konseling">Bimbingan &amp; Konseling</option>
          <option value="Surat & Arsip">Surat &amp; Arsip</option>
          <option value="Laporan Administrasi">Laporan Administrasi</option>
        </select>
        <select id="ejFilterStatus" onchange="ejournalFilterChanged()" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
          <option value="">Semua Status</option>
          <option value="Menunggu">Menunggu</option>
          <option value="Disetujui">Disetujui</option>
        </select>
        <div class="relative">
          <i class="fas fa-search text-gray-400 text-xs absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="text" id="ejSearchInput" oninput="ejournalFilterChanged()" placeholder="Cari judul atau penulis..." class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl pl-8 pr-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">
        </div>
      </div>

      <!-- Mobile Card View -->
      <div id="ejournal-mobile-cards" class="md:hidden p-3 space-y-3">
        <div class="py-8 text-center text-xs text-gray-400">Memuat data jurnal...</div>
      </div>

      <!-- Desktop Table View -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead class="bg-gray-50 dark:bg-[#252c28] text-gray-500 dark:text-gray-400 uppercase text-[10px] font-bold border-b border-gray-100 dark:border-gray-800">
            <tr>
              <th class="px-4 py-3 w-12 text-center">No</th>
              <th class="px-4 py-3 whitespace-nowrap">Tanggal</th>
              <th class="px-4 py-3">Judul Jurnal</th>
              <th class="px-4 py-3 whitespace-nowrap">Kategori</th>
              <th class="px-4 py-3 whitespace-nowrap">Penulis</th>
              <th class="px-4 py-3 whitespace-nowrap">Status</th>
              <th class="px-4 py-3 text-center whitespace-nowrap">Aksi</th>
            </tr>
          </thead>
          <tbody id="tbody-ejournal" class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-200">
            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">Memuat data jurnal...</td></tr>
          </tbody>
        </table>
      </div>

      <div id="footer-ejournal" class="p-4 border-t border-gray-100 dark:border-gray-800 bg-[#f5faf7]/30 dark:bg-[#252c28]/40 flex flex-wrap gap-2 justify-between items-center text-xs text-gray-500 dark:text-gray-400">
        <span id="info-ejournal" class="font-medium tabular-nums">0 dari 0</span>
        <div class="flex gap-1.5">
          <button type="button" id="btn-prev-ejournal" onclick="ejournalChangePage(-1)" disabled class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>
          <button type="button" id="btn-next-ejournal" onclick="ejournalChangePage(1)" disabled class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>
        </div>
      </div>
    </div>
  </div>
</div>
