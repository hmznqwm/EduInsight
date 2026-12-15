<div id="view-pendaftar" class="view-section animate-fade-in hidden">
  <div class="summary-panel bg-white p-5 rounded-2xl border border-gray-100 shadow-sm mb-4">
    <div>
      <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-user-plus text-[#434343]"></i> Pendaftaran Siswa Baru
      </h3>
      <p class="text-xs text-gray-500 mt-1">Kelola data calon siswa dari formulir pendaftaran online</p>
    </div>
    <div class="summary-grid summary-grid-four" id="pendaftar-summary">
      <div class="summary-metric" data-tone="pending">
        <span class="summary-label"><i class="fas fa-hourglass-half" aria-hidden="true"></i><span>Menunggu</span></span>
        <strong class="summary-value" id="statPendaftarMenunggu">0</strong>
      </div>
      <div class="summary-metric" data-tone="positive">
        <span class="summary-label"><i class="fas fa-check" aria-hidden="true"></i><span>Diterima</span></span>
        <strong class="summary-value" id="statPendaftarDiterima">0</strong>
      </div>
      <div class="summary-metric" data-tone="negative">
        <span class="summary-label"><i class="fas fa-times" aria-hidden="true"></i><span>Ditolak</span></span>
        <strong class="summary-value" id="statPendaftarDitolak">0</strong>
      </div>
      <div class="summary-metric" data-tone="neutral">
        <span class="summary-label"><i class="fas fa-list-ul" aria-hidden="true"></i><span>Total</span></span>
        <strong class="summary-value" id="statPendaftarTotal">0</strong>
      </div>
    </div>
  </div>
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <div class="pendaftar-list-header p-4 border-b border-gray-100">
      <div>
        <h3 class="text-sm font-extrabold text-gray-800">Daftar Pendaftar</h3>
        <p class="text-[10px] text-gray-400 mt-0.5">Data masuk dari link formulir pendaftaran</p>
      </div>
      <div class="pendaftar-filters">
        <div class="relative min-w-0 pendaftar-search-wrap">
          <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
          <input id="pfSearch" aria-label="Cari pendaftar" name="cari_pendaftar_kotak" type="text" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-form-type="other" oninput="searchPendaftar(this.value)" placeholder="Cari nama / NISN / email / kelas..."
            class="pl-9 pr-3 py-1.5 h-[34px] rounded-lg text-xs font-medium border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 transition shadow-sm outline-none w-full focus:ring-4 focus:ring-[#4a7456]/20 focus:border-[#14532d]">
        </div>
        <div class="relative min-w-0 pendaftar-status-wrap">
          <i class="fas fa-filter absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
          <select id="pfDropdown" aria-label="Filter status pendaftar" onchange="filterPendaftar(this.value)" class="pl-9 pr-8 py-1.5 h-[34px] rounded-lg text-xs font-bold border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 transition cursor-pointer shadow-sm appearance-none w-full">
            <option value="">Semua Status</option>
            <option value="Menunggu" selected>Menunggu</option>
            <option value="Diterima">Diterima</option>
            <option value="Ditolak">Ditolak</option>
          </select>
          <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-[10px] pointer-events-none"></i>
        </div>
        <button type="button" class="selection-all-button pendaftar-select-all" data-selection-for="pfCheckAll" onclick="document.getElementById('pfCheckAll').click()">
          <i class="fas fa-list-check" aria-hidden="true"></i>
          <span class="selection-choose-label">Pilih semua</span>
          <span class="selection-clear-label">Batalkan semua</span>
        </button>
      </div>
    </div>
    <div class="pendaftar-selection-toolbar px-4 py-2 border-b border-gray-100">
      <div id="pendaftarBulkBar" class="hidden pendaftar-bulk-actions">
        <span class="text-xs font-bold text-gray-400 whitespace-nowrap mr-1"><span id="pendaftarSelectedCount">0</span> dipilih</span>
        <button onclick="pendaftarMasal('Diterima')" title="Setujui Massal" class="w-8 h-8 flex items-center justify-center rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-600 transition"><i class="fas fa-check text-xs"></i></button>
        <button onclick="pendaftarMasal('Ditolak')" title="Tolak Massal" class="w-8 h-8 flex items-center justify-center rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 transition"><i class="fas fa-times text-xs"></i></button>
        <button onclick="pendaftarHapusMasal()" aria-label="Hapus pendaftar terpilih" title="Hapus Massal" class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 hover:bg-red-100 text-red-500 transition"><i class="fas fa-trash text-xs"></i></button>
        <button onclick="pendaftarClearSelection()" class="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-gray-100 text-gray-400 transition" title="Bersihkan"><i class="fas fa-xmark text-xs"></i></button>
      </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
      <div class="pendaftar-table-wrap md:overflow-x-auto">
        <table class="w-full text-left text-sm border-collapse">
          <thead>
            <tr class="bg-gray-50 border-b border-gray-100">
              <th class="w-12 p-3 text-center hidden md:table-cell"><input type="checkbox" hidden tabindex="-1" id="pfCheckAll" onchange="pendaftarToggleAll(this)" autocomplete="off"></th>
              <th class="p-2 text-center text-[10px] font-bold text-gray-500 uppercase tracking-wider w-8">No</th>
              <th class="p-2 sm:p-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Calon Siswa</th>
              <th class="p-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider hidden sm:table-cell">No HP</th>
              <th class="p-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider text-center hidden sm:table-cell">Kelas</th>
              <th class="p-2 sm:p-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider text-center">Aksi</th>
            </tr>
          </thead>
          <tbody id="tbody-pendaftar" class="divide-y divide-gray-50 mobile-pendaftar-list"></tbody>
        </table>
      </div>
      <div id="footer-pendaftar" class="p-4 border-t border-gray-100 bg-[#f5faf7]/30 flex flex-wrap gap-2 justify-between items-center text-xs text-[#696969]">
        <span id="info-pendaftar" class="font-medium">0 dari 0</span>
        <div class="flex gap-1.5">
          <button type="button" id="btn-prev-pendaftar" onclick="pendaftarChangePage(-1)" disabled class="inline-flex items-center gap-1 bg-white border border-[#d4e4d7] hover:bg-[#f5faf7] text-[#313131] px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>
          <button type="button" id="btn-next-pendaftar" onclick="pendaftarChangePage(1)" disabled class="inline-flex items-center gap-1 bg-white border border-[#d4e4d7] hover:bg-[#f5faf7] text-[#313131] px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>
        </div>
      </div>
    </div>
  </div>
</div>
