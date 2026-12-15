          <div id="view-perizinan-siswa-guru" class="view-section animate-fade-in hidden">
            <div class="space-y-5 pb-6">
              
              <!-- Header Section -->
              <div class="summary-panel bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                <div>
                  <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
                     Perizinan Siswa
                  </h3>
                  <p class="text-xs text-gray-500 mt-1">Perizinan siswa yang ditujukan ke mata pelajaran Anda</p>
                </div>
                <div class="summary-grid" id="statPzSiswaGuruWrap">
                  <div class="summary-metric" data-tone="pending">
                    <span class="summary-label"><i class="fas fa-hourglass-half" aria-hidden="true"></i><span>Menunggu</span></span>
                    <strong class="summary-value" id="statPzSGMenunggu">–</strong>
                  </div>
                  <div class="summary-metric" data-tone="positive">
                    <span class="summary-label"><i class="fas fa-check" aria-hidden="true"></i><span>Disetujui</span></span>
                    <strong class="summary-value" id="statPzSGDisetujui">–</strong>
                  </div>
                  <div class="summary-metric" data-tone="negative">
                    <span class="summary-label"><i class="fas fa-times" aria-hidden="true"></i><span>Ditolak</span></span>
                    <strong class="summary-value" id="statPzSGDitolak">–</strong>
                  </div>
                </div>
              </div>

              <!-- Filters Card -->
              <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
                <div class="pz-filter-grid grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                  <div>
                    <label class="block text-[10px] font-bold text-gray-500 mb-1 uppercase tracking-wider">
                      Bulan
                    </label>
                    <input type="month" id="filterPzSGBulan" onchange="loadPerizinanSiswaUntukGuru()" class="w-full bg-gray-50 border border-gray-200 text-gray-800 text-xs rounded-xl px-3 py-2.5 outline-none focus:bg-white focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition" autocomplete="off">
                  </div>
                  <div>
                    <label class="block text-[10px] font-bold text-gray-500 mb-1 uppercase tracking-wider">
                      Kelas
                    </label>
                    <select id="filterPzSGKelas" onchange="loadPerizinanSiswaUntukGuru()" class="w-full bg-gray-50 border border-gray-200 text-gray-800 text-xs rounded-xl px-3 py-2.5 outline-none cursor-pointer focus:bg-white focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition">
                      <option value="">Semua Kelas</option>
                    </select>
                  </div>
                  <div>
                    <label class="block text-[10px] font-bold text-gray-500 mb-1 uppercase tracking-wider">
                      Status
                    </label>
                    <select id="filterPzSGStatus" onchange="loadPerizinanSiswaUntukGuru()" class="w-full bg-gray-50 border border-gray-200 text-gray-800 text-xs rounded-xl px-3 py-2.5 outline-none cursor-pointer focus:bg-white focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition">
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
                <div class="pz-table-scroll" tabindex="0" role="region" aria-label="Tabel Izin Siswa">
                  <table class="w-full text-sm">
                    <thead>
                      <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="px-4 py-3.5 text-center text-xs font-bold text-gray-400 uppercase tracking-wider w-16">No</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Tgl Izin</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Nama Siswa</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Kelas / Mapel</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider w-24">Jenis</th>
                        <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Alasan</th>
                        <th class="px-4 py-3.5 text-center text-xs font-bold text-gray-400 uppercase tracking-wider w-28">Aksi</th>
                      </tr>
                    </thead>
                    <tbody id="tbody-perizinan-siswa-guru" class="divide-y divide-gray-100">
                      <tr><td colspan="7" class="p-10 text-center text-gray-400"><i class="fas fa-inbox mr-2 text-lg"></i>Klik <b>Tampilkan</b> untuk memuat data perizinan</td></tr>
                    </tbody>
                  </table>
                </div>
                <div id="perizinan-siswa-guru-empty" class="hidden p-14 text-center text-gray-400">
                  <div class="w-16 h-16 bg-[#e8f1e9] rounded-full flex items-center justify-center mx-auto mb-4 text-[#434343] text-2xl"><i class="fas fa-inbox"></i></div>
                  <p class="text-base font-bold text-gray-700 mb-1">Belum ada perizinan masuk</p>
                  <p class="text-xs text-gray-500">Perizinan siswa akan muncul di sini setelah siswa mengajukan izin</p>
                </div>
                <div id="footer-perizinan-siswa-guru" class="hidden p-4 border-t border-gray-100 bg-[#f5faf7]/30 [&:not(.hidden)]:flex flex-wrap gap-2 justify-between items-center text-xs text-[#696969]">
                  <span id="info-perizinan-siswa-guru" class="font-medium"></span>
                  <div class="flex gap-1.5">
                    <button type="button" id="btn-prev-perizinan-siswa-guru" onclick="pzChangePage('siswaGuru', -1)" class="inline-flex items-center gap-1 bg-white border border-[#d4e4d7] hover:bg-[#f5faf7] text-[#313131] px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>
                    <button type="button" id="btn-next-perizinan-siswa-guru" onclick="pzChangePage('siswaGuru', 1)" class="inline-flex items-center gap-1 bg-white border border-[#d4e4d7] hover:bg-[#f5faf7] text-[#313131] px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>
                  </div>
                </div>
              </div>

            </div>
          </div>

          <!-- VIEW: KELOLA PERIZINAN GURU (ADMIN) -->
