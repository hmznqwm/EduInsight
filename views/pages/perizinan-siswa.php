          <div id="view-perizinan-siswa" class="view-section animate-fade-in hidden">
            <div class="space-y-5 pb-6">
              
              <!-- Header Section -->
              <div class="summary-panel bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                <div>
                  <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-hand-paper text-[#434343]"></i> Perizinan Saya
                  </h3>
                  <p class="text-xs text-gray-500 mt-1">Ajukan izin atau sakit ke guru mata pelajaran</p>
                </div>
                <div class="summary-actions">
                  <div class="summary-grid" id="statPzSiswaWrap">
                    <div class="summary-metric" data-tone="pending">
                      <span class="summary-label"><i class="fas fa-hourglass-half" aria-hidden="true"></i><span>Menunggu</span></span>
                      <strong class="summary-value" id="statPzSiswaMenunggu">–</strong>
                    </div>
                    <div class="summary-metric" data-tone="positive">
                      <span class="summary-label"><i class="fas fa-check" aria-hidden="true"></i><span>Disetujui</span></span>
                      <strong class="summary-value" id="statPzSiswaDisetujui">–</strong>
                    </div>
                    <div class="summary-metric" data-tone="negative">
                      <span class="summary-label"><i class="fas fa-times" aria-hidden="true"></i><span>Ditolak</span></span>
                      <strong class="summary-value" id="statPzSiswaDitolak">–</strong>
                    </div>
                  </div>
                  <button onclick="openModalAjukanIzinSiswa()" class="btn-ajukan-izin-siswa inline-flex items-center gap-2 bg-[#14532d] hover:bg-[#123c25] text-white text-sm font-bold px-4 py-2.5 rounded-xl transition shadow-sm whitespace-nowrap">
                    <i class="fas fa-plus"></i> Ajukan Izin / Sakit
                  </button>
                </div>
              </div>

                  <!-- Filters Card -->
              <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
                <div class="pz-filter-grid grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label class="block text-[10px] font-bold text-gray-500 mb-1.5 uppercase tracking-wider">
                      Bulan
                    </label>
                    <input type="month" id="filterPzSiswaBulan" onchange="loadPerizinanSiswaMilikSaya()" class="w-full bg-gray-50 border border-gray-200 text-gray-800 text-sm rounded-xl px-3 py-2 outline-none focus:bg-white focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition" autocomplete="off">
                  </div>
                  <div>
                    <label class="block text-[10px] font-bold text-gray-500 mb-1.5 uppercase tracking-wider">
                      Status
                    </label>
                    <select id="filterPzSiswaStatus" onchange="loadPerizinanSiswaMilikSaya()" class="w-full bg-gray-50 border border-gray-200 text-gray-800 text-sm rounded-xl px-3 py-2 outline-none cursor-pointer focus:bg-white focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition">
                      <option value="">Semua Status</option>
                      <option value="Menunggu" selected>Menunggu</option>
                      <option value="Disetujui">Disetujui</option>
                      <option value="Ditolak">Ditolak</option>
                    </select>
                  </div>
                </div>
              </div>

              <!-- Table Card -->
              <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                  <table class="w-full text-sm">
                    <thead>
                      <tr class="bg-gray-50 border-b border-gray-100 hidden md:table-row">
                        <th class="px-4 py-3.5 text-center text-xs font-bold text-gray-400 uppercase tracking-wider w-16">No</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Tanggal Izin</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Mapel / Guru</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider w-24">Jenis</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Keterangan</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider w-32">Status</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Catatan Guru</th>
                      </tr>
                    </thead>
                    <tbody id="tbody-perizinan-siswa" class="divide-y divide-gray-100 md:table-row-group">
                      <tr><td colspan="7" class="p-10 text-center text-gray-400"><i class="fas fa-hand-paper mr-2 text-lg"></i>Data perizinan sedang dimuat...</td></tr>
                    </tbody>
                  </table>
                </div>
                <div id="perizinan-siswa-empty" class="hidden p-14 text-center text-gray-400">
                  <div class="w-16 h-16 bg-[#e8f1e9] rounded-full flex items-center justify-center mx-auto mb-4 text-[#434343] text-2xl"><i class="fas fa-clipboard-check"></i></div>
                  <p class="text-base font-bold text-gray-700 mb-1">Belum ada pengajuan</p>
                  <p class="text-xs text-gray-500">Klik tombol "Ajukan Izin / Sakit" untuk membuat pengajuan baru</p>
                </div>
                <div id="footer-perizinan-siswa" class="hidden p-4 border-t border-gray-100 bg-[#f5faf7]/30 flex justify-between items-center text-xs text-[#696969]">
                  <span id="info-perizinan-siswa" class="font-medium"></span>
                  <div class="flex gap-1.5">
                    <button type="button" id="btn-prev-perizinan-siswa" onclick="pzChangePage('siswa', -1)" class="inline-flex items-center gap-1 bg-white border border-[#d4e4d7] hover:bg-[#f5faf7] text-[#313131] px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>
                    <button type="button" id="btn-next-perizinan-siswa" onclick="pzChangePage('siswa', 1)" class="inline-flex items-center gap-1 bg-white border border-[#d4e4d7] hover:bg-[#f5faf7] text-[#313131] px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>
                  </div>
                </div>
              </div>

            </div>
          </div>

          <!-- VIEW: KELOLA PERIZINAN SISWA (GURU/WALI/ADMIN) -->
