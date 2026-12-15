          <div id="view-kirim-pesan" class="view-section animate-fade-in hidden w-full min-w-0 max-w-full overflow-x-hidden">
            <div class="space-y-4 pb-6 min-w-0">

              <!-- Header -->
              <div class="bg-white dark:bg-[#1e2420] p-4 sm:p-5 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 min-w-0">
                <div class="min-w-0">
                  <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Kirim Pesan</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Kirim pemberitahuan atau pesan langsung ke semua pengguna, per role, atau pengguna tertentu</p>
                </div>
                <button type="button" onclick="loadKirimPesan()" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl text-xs font-medium border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#252c28] text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-[#2c3430] transition">
                  <i class="fas fa-rotate text-gray-500"></i>
                  <span>Muat Ulang Riwayat</span>
                </button>
              </div>

              <!-- Main Responsive Grid -->
              <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start min-w-0">

                <!-- Composer -->
                <div class="lg:col-span-5 min-w-0 w-full bg-white dark:bg-[#1e2420] p-4 sm:p-5 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm">
                  <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Tulis Pesan Baru</h4>
                  <form id="formKirimPesan" onsubmit="submitKirimPesan(event)" class="space-y-3.5">
                    <div>
                      <label for="pesanTargetType" class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1.5">Tujuan Penerima</label>
                      <select id="pesanTargetType" onchange="onPesanTargetTypeChange()" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-100 text-sm rounded-xl px-3 py-2.5 outline-none focus:bg-white dark:focus:bg-[#1e2420] focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition">
                        <option value="all">Semua Pengguna</option>
                        <option value="role">Berdasarkan Role</option>
                        <option value="user">Pengguna Tertentu</option>
                      </select>
                    </div>

                    <div id="pesanTargetRoleWrap" class="hidden">
                      <label for="pesanTargetRole" class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1.5">Pilih Role</label>
                      <select id="pesanTargetRole" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-100 text-sm rounded-xl px-3 py-2.5 outline-none focus:bg-white dark:focus:bg-[#1e2420] focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition">
                        <option value="siswa">Siswa</option>
                        <option value="guru">Guru Pengajar</option>
                        <option value="walikelas">Wali Kelas</option>
                        <option value="bendahara">Bendahara</option>
                        <option value="kepsek">Kepala Sekolah</option>
                        <option value="wakel">Wakil Kepala Sekolah</option>
                        <option value="pencatat">Pencatat Barang &amp; Prestasi</option>
                        <option value="alumni">Alumni</option>
                        <option value="admin">Admin</option>
                      </select>
                    </div>

                    <div id="pesanTargetUserWrap" class="hidden space-y-2 min-w-0">
                      <label for="pesanUserSearch" class="block text-xs font-medium text-gray-600 dark:text-gray-300">Cari &amp; Pilih Pengguna</label>
                      <input type="text" id="pesanUserSearch" oninput="filterPesanRecipients()" placeholder="Ketik nama, NISN, atau username" class="w-full min-w-0 max-w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-100 text-sm rounded-xl px-3 py-2 outline-none focus:bg-white dark:focus:bg-[#1e2420] focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition" autocomplete="off">
                      <select id="pesanTargetUser" size="5" class="w-full min-w-0 max-w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-100 text-xs rounded-xl px-2.5 py-2 outline-none focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition">
                        <option value="">Memuat daftar pengguna...</option>
                      </select>
                    </div>

                    <div>
                      <label for="pesanKategori" class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1.5">Kategori</label>
                      <select id="pesanKategori" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-100 text-sm rounded-xl px-3 py-2.5 outline-none focus:bg-white dark:focus:bg-[#1e2420] focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition">
                        <option value="pesan">Pesan Langsung</option>
                        <option value="pengumuman">Pengumuman</option>
                        <option value="libur">Informasi Libur</option>
                        <option value="spp">Informasi SPP</option>
                        <option value="izin">Informasi Perizinan</option>
                        <option value="nilai">Informasi Nilai</option>
                        <option value="absensi">Informasi Absensi</option>
                      </select>
                    </div>

                    <div>
                      <label for="pesanJudul" class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1.5">Judul Pesan</label>
                      <input type="text" id="pesanJudul" maxlength="160" required placeholder="Tulis judul pesan" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-100 text-sm rounded-xl px-3 py-2.5 outline-none focus:bg-white dark:focus:bg-[#1e2420] focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition" autocomplete="off">
                    </div>

                    <div>
                      <label for="pesanIsi" class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1.5">Isi Pesan</label>
                      <textarea id="pesanIsi" rows="5" required placeholder="Tulis isi pesan yang akan diterima pengguna" class="w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-100 text-sm rounded-xl px-3 py-2.5 outline-none focus:bg-white dark:focus:bg-[#1e2420] focus:ring-2 focus:ring-[#bed2c4] focus:border-[#14532d] transition resize-y"></textarea>
                    </div>

                    <button type="submit" id="btnSubmitKirimPesan" class="w-full inline-flex items-center justify-center gap-2 bg-[#14532d] hover:bg-[#123c25] text-white text-sm font-medium px-4 py-2.5 rounded-xl transition shadow-sm">
                      <i class="fas fa-paper-plane"></i>
                      <span>Kirim Pesan</span>
                    </button>
                  </form>
                </div>

                <!-- Sent History -->
                <div class="lg:col-span-7 min-w-0 w-full bg-white dark:bg-[#1e2420] p-4 sm:p-5 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm">
                  <div class="flex items-center justify-between gap-2 mb-4">
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Riwayat Pesan Terkirim</h4>
                    <span id="pesanTerkirimCount" class="text-xs text-gray-500 dark:text-gray-400 tabular-nums">0 pesan</span>
                  </div>
                  <div id="pesanTerkirimList" class="space-y-2.5">
                    <div class="p-6 text-center text-xs text-gray-500">Memuat riwayat pesan...</div>
                  </div>
                  <div id="footer-pesan-terkirim" class="hidden pt-3 mt-3 border-t border-gray-100 dark:border-gray-800 [&:not(.hidden)]:flex flex-wrap gap-2 justify-between items-center text-xs text-gray-500 dark:text-gray-400">
                    <span id="info-pesan-terkirim" class="font-medium"></span>
                    <div class="flex gap-1.5">
                      <button type="button" id="btn-prev-pesan-terkirim" onclick="pesanTerkirimChangePage(-1)" class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>
                      <button type="button" id="btn-next-pesan-terkirim" onclick="pesanTerkirimChangePage(1)" class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] dark:hover:bg-gray-700 text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>
                    </div>
                  </div>
                </div>

              </div>
            </div>
          </div>
