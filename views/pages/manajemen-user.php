<div id="view-data-guru" class="view-section animate-fade-in">
  <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden">
      <div class="p-4 md:p-5 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
          <div>
              <h3 class="font-bold text-base text-gray-800">Manajemen User</h3>
              <p class="text-sm text-gray-500 mt-0.5">Kelola akun Admin, Kepala Sekolah, Sekretaris, Bendahara, serta Inventaris &amp; Prestasi.</p>
          </div>
          <div class="grid grid-cols-2 gap-2 w-full sm:w-auto sm:flex sm:flex-wrap sm:justify-end">
              <button onclick="downloadTemplate('guru')"
                class="min-w-0 flex items-center justify-center gap-1.5 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 px-2 sm:px-3 py-2 rounded-xl text-xs sm:text-sm font-bold transition shadow-sm whitespace-nowrap"
                title="Download Template Excel">
                  <i class="fas fa-download text-[#434343] shrink-0"></i>
                  <span class="truncate">Template</span>
              </button>
              <button onclick="triggerImportGuru()"
                class="min-w-0 flex items-center justify-center gap-1.5 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 px-2 sm:px-3 py-2 rounded-xl text-xs sm:text-sm font-bold transition shadow-sm whitespace-nowrap">
                  <i class="fas fa-file-excel text-[#434343] shrink-0"></i>
                  <span class="truncate">Import</span>
              </button>
            <input type="file" id="fileInputGuru" accept=".xlsx, .xls, .csv" class="hidden" onchange="handleFileImportGuru(this)" autocomplete="off">
            <button onclick="showAddGuruModal()"
              class="col-span-2 sm:col-span-1 min-w-0 flex items-center justify-center gap-1.5 bg-[#14532d] hover:bg-[#123c25] text-white px-3 py-2 rounded-xl text-xs sm:text-sm font-bold transition shadow whitespace-nowrap">
                <i class="fas fa-plus shrink-0"></i>
                <span class="truncate">Tambah</span>
            </button>
          </div>
      </div>
      <div class="tbl-toolbar">
          <div class="tbl-toolbar-left">
              <select id="filterRoleGuru" onchange="handleTableRoleFilter('guru', this.value)" class="tbl-select" style="min-width:130px;font-weight:700">
                  <option value="">Semua Role</option>
                  <option value="admin">Admin</option>
                  <option value="kepsek">Kepala Sekolah</option>
                  <option value="sekretaris">Sekretaris</option>
                  <option value="bendahara">Bendahara</option>
                  <option value="inventaris">Inventaris &amp; Prestasi</option>
              </select>
              <button type="button" class="selection-all-button selection-all-mobile" data-selection-for="checkAllGuru" title="Pilih atau batalkan semua pada halaman ini" onclick="document.getElementById('checkAllGuru').click()"><i class="fas fa-list-check" aria-hidden="true"></i> Pilih semua</button>
          </div>
          <div class="tbl-toolbar-right">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <i class="fas fa-search text-gray-400 text-xs"></i>
              </div>
              <input type="text" oninput="handleTableSearch('guru', this.value)" class="bg-gray-50 border border-gray-200 text-gray-900 text-xs rounded-lg focus:ring-[#4a7456] focus:border-[#14532d] block w-full pl-10 p-2" placeholder="Cari Username..." autocomplete="off">
          </div>
      </div>
      <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-gray-50 text-gray-500 text-[10px] uppercase font-semibold border-b border-gray-200">
                <tr>
                    <th class="guru-col-checkbox p-3 text-center w-10 hidden md:table-cell"><input type="checkbox" hidden tabindex="-1" id="checkAllGuru" onchange="toggleSelectAllGuru(this)" class="w-3.5 h-3.5 rounded border-gray-300 cursor-pointer accent-[#14532d]" autocomplete="off"></th>
                    <th class="p-3 text-center w-8"><span class="selection-table-heading">No<button type="button" class="selection-all-button" onclick="document.getElementById('checkAllGuru').click()" title="Pilih atau batalkan semua pada halaman ini" aria-label="Pilih atau batalkan semua pada halaman ini"><i class="fas fa-list-check" aria-hidden="true"></i></button></span></th>
                    <th class="p-3">Username</th>
                    <th class="guru-col-role p-3">Role</th>
                    <th class="p-3 text-center w-12">Aksi</th>
                </tr>
            </thead>
            <tbody id="tbody-guru" class="divide-y divide-gray-50 bg-white text-xs">
            </tbody>
          </table>
      </div>
      <div id="footer-guru" class="p-4 border-t border-gray-100 bg-gray-50/30 flex justify-between items-center text-xs text-gray-500">
          <span id="info-guru"></span>
          <div class="tbl-pagination-controls">
                                          <select onchange="handleTableLimit('guru', this.value)" class="tbl-select">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="all">Semua</option>
                            </select>
              
              <button onclick="changePage('guru', -1)" class="px-3 py-1 bg-white border border-gray-200 rounded hover:bg-gray-100 disabled:opacity-50 transition" id="btn-prev-guru">Prev</button>
              <button onclick="changePage('guru', 1)" class="px-3 py-1 bg-white border border-gray-200 rounded hover:bg-gray-100 disabled:opacity-50 transition" id="btn-next-guru">Next</button>
          </div>
      </div>
  </div>
</div>
