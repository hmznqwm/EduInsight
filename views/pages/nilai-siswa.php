              <div id="view-nilai-siswa" class="view-section animate-fade-in hidden">
                <div class="p-4 md:p-6 space-y-5">
                  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                      <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Nilai Siswa</h2>
                      <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Input dan kelola data nilai per mata pelajaran</p>
                    </div>
                    <div id="btnTambahNilaiWrap" class="grid grid-cols-2 sm:flex sm:flex-row gap-2 w-full sm:w-auto">
                      <button onclick="downloadTemplateNilai()" class="flex items-center justify-center gap-1.5 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 px-3 py-2 rounded-xl text-xs font-bold transition shadow-sm whitespace-nowrap">
                        <i class="fas fa-download text-[#434343] dark:text-blue-300"></i>
                        <span>Template</span>
                      </button>
                      <button onclick="triggerImportNilai()" class="flex items-center justify-center gap-1.5 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 px-3 py-2 rounded-xl text-xs font-bold transition shadow-sm whitespace-nowrap">
                        <i class="fas fa-file-excel text-[#434343] dark:text-blue-300"></i>
                        <span>Import</span>
                      </button>
                      <input type="file" id="fileInputNilai" accept=".xlsx,.xls,.csv" class="hidden" onchange="handleFileImportNilai(this)" autocomplete="off">
                      <button onclick="showAddNilaiModal()" class="col-span-2 sm:col-span-1 flex items-center justify-center gap-1.5 bg-[#14532d] dark:bg-blue-600 hover:bg-[#123c25] dark:hover:bg-blue-700 text-white px-3 py-2 rounded-xl text-xs font-bold transition shadow whitespace-nowrap">
                        <i class="fas fa-plus"></i>
                        <span>Tambah</span>
                      </button>
                    </div>
                  </div>
                  <div class="bg-white dark:bg-gray-800 rounded-2xl shadow border border-gray-100 dark:border-gray-700 p-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                      <div>
                        <label for="filterNilaiKelas" class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Filter Kelas</label>
                        <select id="filterNilaiKelas" aria-label="Filter kelas" onchange="loadDataNilai()" class="w-full bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 text-sm text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-[#a9c3b1] outline-none">
                          <option value="">Semua Kelas</option>
                        </select>
                      </div>
                      <div>
                        <label for="filterNilaiSemester" class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Filter Semester</label>
                        <select id="filterNilaiSemester" aria-label="Filter semester" onchange="loadDataNilai()" class="w-full bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 text-sm text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-[#a9c3b1] outline-none">
                          <option value="">Semua Semester</option>
                          <option value="1">Semester 1</option>
                          <option value="2">Semester 2</option>
                        </select>
                      </div>
                      <div>
                        <label for="filterNilaiKeterangan" class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Filter Keterangan</label>
                        <select id="filterNilaiKeterangan" aria-label="Filter keterangan" onchange="filterNilaiTable()" class="w-full bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 text-sm text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-[#a9c3b1] outline-none">
                          <option value="">Semua Keterangan</option>
                          <option value="Tugas">Tugas</option>
                          <option value="Ulangan">Ulangan</option>
                          <option value="Ujian Harian">Ujian Harian (UH)</option>
                          <option value="UTS">UTS</option>
                          <option value="UAS">UAS</option>
                        </select>
                      </div>
                      <div>
                        <label for="searchNilai" class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Cari Siswa</label>
                        <input type="text" id="searchNilai" aria-label="Cari nama atau NISN siswa" oninput="filterNilaiTable()" placeholder="Nama / NISN..."
                          class="w-full bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:ring-2 focus:ring-[#a9c3b1] outline-none" autocomplete="off">
                      </div>
                    </div>
                  </div>
                  <div class="bg-white dark:bg-gray-800 rounded-2xl shadow border border-gray-100 dark:border-gray-700 overflow-hidden">
                    <div id="nilaiOuterWrap" style="overflow-x:visible">
                      <div id="nilaiMobileCards" class="hidden"></div>
                      <table class="w-full text-sm" id="tabel-nilai-siswa">
                        <thead style="display:none;"></thead>
                        <tbody id="tbody-nilai">
                          <tr><td colspan="10" class="p-10 text-center text-gray-400 dark:text-gray-500">Memuat data...</td></tr>
                        </tbody>
                      </table>
                    </div>
                    <div id="footer-nilai" class="hidden p-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/30 dark:bg-gray-800/60 [&:not(.hidden)]:flex justify-between items-center text-xs text-gray-500 dark:text-gray-400">
                      <span id="info-nilai"></span>
                      <div class="tbl-pagination-controls">
                        <select id="limit-nilai" aria-label="Jumlah baris per halaman" onchange="handleNilaiLimit(this.value)" class="tbl-select">
                          <option value="10" selected>10</option>
                          <option value="25">25</option>
                          <option value="50">50</option>
                          <option value="100">100</option>
                          <option value="all">Semua</option>
                        </select>
                        <button type="button" onclick="changeNilaiPage(-1)" class="px-3 py-1 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded hover:bg-gray-100 dark:hover:bg-gray-600 disabled:opacity-50 transition shadow-sm" id="btn-prev-nilai">Prev</button>
                        <button type="button" onclick="changeNilaiPage(1)" class="px-3 py-1 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded hover:bg-gray-100 dark:hover:bg-gray-600 disabled:opacity-50 transition shadow-sm" id="btn-next-nilai">Next</button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
          <!-- VIEW: PERIZINAN SISWA -->
