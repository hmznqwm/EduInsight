<div id="view-data-inventaris" class="view-section animate-fade-in">
  <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden">
      <div class="p-4 md:p-5 border-b border-gray-100 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-3">
        <div class="shrink-0">
            <h3 class="font-bold text-base text-gray-800">Data Inventaris Sekolah</h3>
            <p class="text-sm text-gray-500 mt-0.5">Daftar barang / aset inventaris sekolah.</p>
        </div>
        <div class="grid grid-cols-2 lg:flex lg:flex-wrap lg:items-center lg:justify-end gap-1.5 w-full lg:w-auto lg:ml-auto table-action-toolbar">
            <div class="col-span-2 lg:col-span-1 tbl-toolbar-right">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400 text-xs"></i>
                </div>
                <input type="text" oninput="handleTableSearch('inventaris', this.value)" class="h-[34px] bg-gray-50 border border-gray-200 text-gray-900 text-xs rounded-lg focus:ring-[#14532d] focus:border-[#14532d] block w-full pl-10 px-3 transition-all" placeholder="Cari Nama / Kode Barang..." autocomplete="off">
            </div>
            <button id="btnBulkDeleteInventaris" onclick="bulkDeleteInventaris()" class="hidden col-span-2 lg:col-span-1 items-center justify-center gap-1.5 bg-red-600 text-white px-3 py-2 rounded-xl text-xs font-bold shadow-sm hover:bg-red-700 transition whitespace-nowrap">
                <i class="fas fa-trash-alt"></i> <span>Hapus Massal (<span class="bulk-count">0</span>)</span>
            </button>
            <button onclick="downloadTemplate('inventaris')"
              class="w-full lg:w-auto flex items-center justify-center gap-1.5 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 px-3 py-2 rounded-xl text-xs font-bold transition shadow-sm whitespace-nowrap"
              title="Download Template Excel">
                <i class="fas fa-download text-[#434343]"></i>
                <span>Template</span>
            </button>
            <button onclick="triggerImportInventaris()"
              class="w-full lg:w-auto flex items-center justify-center gap-1.5 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 px-3 py-2 rounded-xl text-xs font-bold transition shadow-sm whitespace-nowrap">
                <i class="fas fa-file-excel text-[#434343]"></i>
                <span>Import</span>
            </button>
            <input type="file" id="fileInputInventaris" accept=".xlsx, .xls, .csv" class="hidden" onchange="handleFileImportInventaris(this)" autocomplete="off">
            <button onclick="showAddInventarisModal()"
              class="col-span-2 lg:col-span-1 w-full lg:w-auto flex items-center justify-center gap-1.5 bg-[#14532d] hover:bg-[#123c25] text-white px-3 py-2 rounded-xl text-xs font-bold transition shadow whitespace-nowrap">
                <i class="fas fa-plus"></i>
                <span>Tambah</span>
            </button>
            <button type="button" class="col-span-2 lg:col-span-1 selection-all-button selection-all-mobile justify-center" data-selection-for="checkAllInventaris" title="Pilih atau batalkan semua pada halaman ini" onclick="document.getElementById('checkAllInventaris').click()"><i class="fas fa-list-check" aria-hidden="true"></i> Pilih semua</button>
        </div>
      </div>
      <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-gray-50 text-gray-500 text-[10px] uppercase font-semibold">
                <tr>
                    <th class="p-3 text-center w-10 hidden md:table-cell"><input type="checkbox" hidden tabindex="-1" id="checkAllInventaris" onchange="toggleSelectAllInventaris(this)" class="w-3.5 h-3.5 rounded border-gray-300 cursor-pointer accent-[#14532d]" autocomplete="off"></th>
                    <th class="p-3 text-center w-10"><span class="selection-table-heading">No<button type="button" class="selection-all-button" onclick="document.getElementById('checkAllInventaris').click()" title="Pilih atau batalkan semua pada halaman ini" aria-label="Pilih atau batalkan semua pada halaman ini"><i class="fas fa-list-check" aria-hidden="true"></i></button></span></th>
                    <th class="p-3 min-w-[150px]">Nama Barang</th>
                    <th class="p-3 min-w-[120px]">Kode Barang</th>
                    <th class="p-3 min-w-[110px]">Kategori</th>
                    <th class="p-3 text-center min-w-[80px]">Jumlah</th>
                    <th class="p-3 min-w-[100px]">Kondisi</th>
                    <th class="p-3 min-w-[120px]">Lokasi</th>
                    <th class="p-3 text-center min-w-[90px]">Aksi</th>
                </tr>
            </thead>
              <tbody id="tbody-inventaris" class="divide-y divide-gray-50 bg-white text-xs">
                  </tbody>
          </table>
      </div>
      <div id="footer-inventaris" class="p-4 border-t border-gray-100 bg-gray-50/30 flex justify-between items-center text-xs text-gray-500">
          <span id="info-inventaris"></span>
          <div class="tbl-pagination-controls">
                                          <select onchange="handleTableLimit('inventaris', this.value)" class="tbl-select">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="all">Semua</option>
                            </select>
              
              <button onclick="changePage('inventaris', -1)" class="px-3 py-1 bg-white border border-gray-200 rounded hover:bg-gray-100 disabled:opacity-50 transition" id="btn-prev-inventaris">Prev</button>
              <button onclick="changePage('inventaris', 1)" class="px-3 py-1 bg-white border border-gray-200 rounded hover:bg-gray-100 disabled:opacity-50 transition" id="btn-next-inventaris">Next</button>
          </div>
      </div>
  </div>
</div>

