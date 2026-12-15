          <div id="view-notifikasi" class="view-section animate-fade-in hidden w-full min-w-0 max-w-full overflow-x-hidden">
            <div class="space-y-4 pb-6 min-w-0">

              <!-- Header Section -->
              <div class="bg-white dark:bg-[#1e2420] p-4 sm:p-5 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4 min-w-0">
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Notifikasi</h3>
                    <span id="notifikasiUnreadCountPill" class="hidden text-xs font-medium px-2.5 py-0.5 rounded-full bg-[#14532d]/10 text-[#14532d] dark:bg-[#22c55e]/15 dark:text-[#4ade80] tabular-nums">0 baru</span>
                  </div>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Pemberitahuan sistem, pengumuman, pembayaran, absensi, izin, dan nilai</p>
                </div>
                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 w-full sm:w-auto">
                  <button type="button" onclick="loadNotifikasi()" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3.5 py-2.5 sm:py-2 rounded-xl text-xs font-medium border border-gray-200 dark:border-gray-700 bg-white dark:bg-[#252c28] text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-[#2c3430] transition whitespace-nowrap">
                    <i class="fas fa-rotate text-gray-500 shrink-0"></i>
                    <span>Muat Ulang</span>
                  </button>
                  <button type="button" id="btnMarkAllNotifRead" onclick="markAllNotifikasiRead()" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3.5 py-2.5 sm:py-2 rounded-xl text-xs font-medium bg-[#14532d] hover:bg-[#123c25] text-white transition shadow-sm whitespace-nowrap">
                    <i class="fas fa-check-double shrink-0"></i>
                    <span>Tandai Semua Dibaca</span>
                  </button>
                </div>
              </div>

              <!-- Filter Tabs -->
              <div class="bg-white dark:bg-[#1e2420] p-2 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm min-w-0 max-w-full overflow-hidden">
                <div id="notifikasiFilterTabs" class="flex flex-nowrap items-center gap-1.5 overflow-x-auto scrollbar-hide w-full max-w-full" style="-webkit-overflow-scrolling: touch;">
                  <button type="button" data-filter="all" onclick="setNotifikasiFilter('all')" class="notif-tab-btn active shrink-0 px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap bg-[#14532d] text-white transition">Semua</button>
                  <button type="button" data-filter="unread" onclick="setNotifikasiFilter('unread')" class="notif-tab-btn shrink-0 px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition">Belum Dibaca</button>
                  <button type="button" data-filter="pesan" onclick="setNotifikasiFilter('pesan')" class="notif-tab-btn shrink-0 px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition">Pesan</button>
                  <button type="button" data-filter="libur" onclick="setNotifikasiFilter('libur')" class="notif-tab-btn shrink-0 px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition">Hari Libur</button>
                  <button type="button" data-filter="spp" onclick="setNotifikasiFilter('spp')" class="notif-tab-btn shrink-0 px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition">SPP</button>
                  <button type="button" data-filter="tabungan" onclick="setNotifikasiFilter('tabungan')" class="notif-tab-btn shrink-0 px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition">Tabungan</button>
                  <button type="button" data-filter="izin" onclick="setNotifikasiFilter('izin')" class="notif-tab-btn shrink-0 px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition">Perizinan</button>
                  <button type="button" data-filter="nilai" onclick="setNotifikasiFilter('nilai')" class="notif-tab-btn shrink-0 px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition">Nilai</button>
                  <button type="button" data-filter="absensi" onclick="setNotifikasiFilter('absensi')" class="notif-tab-btn shrink-0 px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition">Absensi</button>
                </div>
              </div>

              <!-- Notification List -->
              <div id="notifikasiListContainer" class="space-y-2.5">
                <div class="bg-white dark:bg-[#1e2420] p-8 rounded-2xl border border-gray-100 dark:border-gray-800 text-center text-xs text-gray-500">
                  Memuat notifikasi...
                </div>
              </div>

            </div>
          </div>
