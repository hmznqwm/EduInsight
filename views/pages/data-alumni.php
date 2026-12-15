<div id="view-data-alumni" class="view-section animate-fade-in">
  <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden">
      <div class="p-4 md:p-5 border-b border-gray-100 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-3">
        <div class="shrink-0">
            <h3 class="font-bold text-base text-gray-800">Data Alumni</h3>
            <p class="text-sm text-gray-500 mt-0.5">Daftar siswa yang telah lulus beserta tahun kelulusannya.</p>
        </div>
        <div class="w-full lg:w-auto lg:ml-auto flex flex-wrap items-center justify-end gap-1.5 table-action-toolbar">
            <select id="filterTahunAlumni" aria-label="Filter tahun lulus" onchange="handleAlumniYearFilter(this.value)" class="tbl-select w-full sm:w-auto font-bold h-[34px]" style="min-width:140px;">
                <option value="">Semua Tahun Lulus</option>
            </select>
            <div class="tbl-toolbar-right">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400 text-xs"></i>
                </div>
                <input type="text" aria-label="Cari nama atau ID alumni" oninput="handleTableSearch('alumni', this.value)" class="h-[34px] bg-gray-50 border border-gray-200 text-gray-900 text-xs rounded-lg focus:ring-[#4a7456] focus:border-[#14532d] block w-full pl-10 px-3 transition-all" placeholder="Cari Nama / Id..." autocomplete="off">
            </div>
            <button type="button" class="selection-all-button selection-all-mobile" data-selection-for="checkAllAlumni" title="Pilih atau batalkan semua pada halaman ini" onclick="document.getElementById('checkAllAlumni').click()"><i class="fas fa-list-check" aria-hidden="true"></i> Pilih semua</button>
            <button id="btnBulkDeleteAlumni" onclick="bulkDeleteAlumni()" class="hidden bg-red-600 text-white px-4 py-2 rounded-xl text-sm font-bold shadow-sm hover:bg-red-700 transition [&:not(.hidden)]:flex items-center gap-2">
                <i class="fas fa-trash-alt"></i> Hapus Massal (<span class="bulk-count">0</span>)
            </button>
        </div>
      </div>
      <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
              <thead class="bg-gray-50 text-gray-500 text-[10px] uppercase font-semibold border-b border-gray-200">
                  <tr>
                      <th class="p-3 text-center w-10 hidden md:table-cell"><input type="checkbox" hidden tabindex="-1" id="checkAllAlumni" onchange="toggleSelectAllAlumni(this)" class="w-3.5 h-3.5 rounded border-gray-300 cursor-pointer accent-[#14532d]" autocomplete="off"></th>
                      <th class="p-3 text-center w-12 alumni-no-col"><span class="selection-table-heading">No<button type="button" class="selection-all-button" onclick="document.getElementById('checkAllAlumni').click()" title="Pilih atau batalkan semua pada halaman ini" aria-label="Pilih atau batalkan semua pada halaman ini"><i class="fas fa-list-check" aria-hidden="true"></i></button></span></th>
                      <th class="p-3">Nama Lengkap</th>
                      <th class="p-3 hidden md:table-cell">Id</th>
                      <th class="p-3 hidden sm:table-cell">Kelas Terakhir</th>
                      <th class="p-3 text-center">Tahun Lulus</th>
                      <th class="p-3 hidden lg:table-cell">Nomor Hp</th>
                      <th class="p-3 text-center w-20">Aksi</th>
                  </tr>
              </thead>
              <tbody id="tbody-alumni" class="divide-y divide-gray-50 bg-white text-xs text-gray-700">
                  </tbody>
          </table>
      </div>
      <div id="footer-alumni" class="p-4 border-t border-gray-100 bg-gray-50/30 flex justify-between items-center text-xs text-gray-500">
          <span id="info-alumni"></span>
          <div class="tbl-pagination-controls">
                                          <select aria-label="Jumlah baris per halaman" onchange="handleTableLimit('alumni', this.value)" class="tbl-select">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="all">Semua</option>
                            </select>
              
              <button onclick="changePage('alumni', -1)" class="px-3 py-1 bg-white border border-gray-200 rounded hover:bg-gray-100 disabled:opacity-50 transition shadow-sm" id="btn-prev-alumni">Prev</button>
              <button onclick="changePage('alumni', 1)" class="px-3 py-1 bg-white border border-gray-200 rounded hover:bg-gray-100 disabled:opacity-50 transition shadow-sm" id="btn-next-alumni">Next</button>
          </div>
      </div>
  </div>
</div>
