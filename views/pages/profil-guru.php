<div id="view-profil-guru" class="view-section animate-fade-in">
  <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden">
      <div class="p-4 md:p-5 border-b border-gray-100 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-3">
        <div class="shrink-0">
            <h3 class="font-bold text-base text-gray-800">Data Guru</h3>
            <p class="text-sm text-gray-500 mt-0.5">Data dan profil guru.</p>
        </div>
        <div class="grid grid-cols-2 gap-1.5 w-full lg:w-auto lg:ml-auto lg:flex lg:flex-wrap lg:items-center lg:justify-end table-action-toolbar">
            <div class="col-span-2 lg:col-span-1 tbl-toolbar-right">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400 text-xs"></i>
                </div>
                <input type="text" aria-label="Cari nama atau NIP guru" oninput="handleTableSearch('guruprofil', this.value)" class="h-[34px] bg-gray-50 border border-gray-200 text-gray-900 text-xs rounded-lg focus:ring-[#4a7456] focus:border-[#14532d] block w-full pl-10 px-3 transition-all" placeholder="Cari Nama / NIP..." autocomplete="off">
            </div>
            <button id="btnBulkDeleteProfilGuru" onclick="bulkDeleteProfilGuru()" class="hidden col-span-2 lg:col-span-1 min-w-0 bg-red-600 text-white px-3 py-2 rounded-xl text-xs sm:text-sm font-bold shadow-sm hover:bg-red-700 transition [&:not(.hidden)]:flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-trash-alt shrink-0"></i> <span class="truncate">Hapus Massal (<span class="bulk-count">0</span>)</span>
            </button>
            <button onclick="downloadTemplate('guruprofil')"
              class="w-full lg:w-auto min-w-0 flex items-center justify-center gap-1.5 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 px-3 py-2 rounded-xl text-xs sm:text-sm font-bold transition shadow-sm whitespace-nowrap"
              title="Download Template Excel">
                <i class="fas fa-download text-[#434343] shrink-0"></i>
                <span class="truncate">Template</span>
            </button>
            <button onclick="triggerImportProfilGuru()"
              class="w-full lg:w-auto min-w-0 flex items-center justify-center gap-1.5 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 px-3 py-2 rounded-xl text-xs sm:text-sm font-bold transition shadow-sm whitespace-nowrap">
                <i class="fas fa-file-excel text-[#434343] shrink-0"></i>
                <span class="truncate">Import</span>
            </button>
            <input type="file" id="fileInputProfilGuru" accept=".xlsx, .xls, .csv" class="hidden" onchange="handleFileImportProfilGuru(this)" autocomplete="off">
            <button onclick="showAddProfilGuruModal()"
              class="col-span-2 lg:col-span-1 w-full lg:w-auto min-w-0 flex items-center justify-center gap-1.5 bg-[#14532d] hover:bg-[#123c25] text-white px-3 py-2 rounded-xl text-xs sm:text-sm font-bold transition shadow whitespace-nowrap">
                <i class="fas fa-plus shrink-0"></i>
                <span class="truncate">Tambah</span>
            </button>
            <button type="button" class="col-span-2 lg:col-span-1 selection-all-button selection-all-mobile justify-center" data-selection-for="checkAllProfilGuru" title="Pilih atau batalkan semua pada halaman ini" onclick="document.getElementById('checkAllProfilGuru').click()"><i class="fas fa-list-check" aria-hidden="true"></i> Pilih semua</button>
        </div>
      </div>
      <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead class="bg-gray-50 text-gray-500 text-[10px] uppercase font-semibold border-b border-gray-200">
                <tr>
                    <th class="p-3 text-center w-10 hidden md:table-cell"><input type="checkbox" hidden tabindex="-1" id="checkAllProfilGuru" onchange="toggleSelectAllProfilGuru(this)" class="w-3.5 h-3.5 rounded border-gray-300 cursor-pointer accent-[#14532d]" autocomplete="off"></th>
                    <th class="p-3 text-center w-10"><span class="selection-table-heading">No<button type="button" class="selection-all-button" onclick="document.getElementById('checkAllProfilGuru').click()" title="Pilih atau batalkan semua pada halaman ini" aria-label="Pilih atau batalkan semua pada halaman ini"><i class="fas fa-list-check" aria-hidden="true"></i></button></span></th>
                    <th class="p-3">Nama Lengkap</th>
                    <th class="p-3 hidden sm:table-cell">Jabatan</th>
                    <th class="p-3 hidden md:table-cell">Mata Pelajaran</th>
                    <th class="p-3 hidden lg:table-cell">Status</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>
              <tbody id="tbody-guruprofil" class="divide-y divide-gray-50 bg-white text-xs text-gray-700">
                  </tbody>
          </table>
      </div>
      <div id="footer-guruprofil" class="p-4 border-t border-gray-100 bg-gray-50/30 flex justify-between items-center text-xs text-gray-500">
          <span id="info-guruprofil"></span>
          <div class="tbl-pagination-controls">
                                          <select aria-label="Jumlah baris per halaman" onchange="handleTableLimit('guruprofil', this.value)" class="tbl-select">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="all">Semua</option>
                            </select>
              
              <button onclick="changePage('guruprofil', -1)" class="px-3 py-1 bg-white border border-gray-200 rounded hover:bg-gray-100 disabled:opacity-50 transition" id="btn-prev-guruprofil">Prev</button>
              <button onclick="changePage('guruprofil', 1)" class="px-3 py-1 bg-white border border-gray-200 rounded hover:bg-gray-100 disabled:opacity-50 transition" id="btn-next-guruprofil">Next</button>
          </div>
      </div>
  </div>
</div>
