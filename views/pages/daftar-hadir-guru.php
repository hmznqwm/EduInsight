<div id="view-daftar-hadir-guru" class="view-section animate-fade-in hidden">
  <div class="max-w-lg mx-auto" id="dhScanCard">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden" id="dhScanCardInner">
      <div id="dhScanCardHeader" class="p-4 border-b border-gray-100 bg-white">
        <h3 class="font-bold text-sm text-gray-800" id="dhScanCardTitle">Scan QR Absensi</h3>
        <p class="text-[10px] text-gray-400 mt-0.5" id="dhScanCardSub">Universal untuk guru dan siswa — tersimpan otomatis</p>
      </div>
      <div class="p-4 space-y-3">
        <!-- Kamera Live Langsung Menyala -->
        <div id="dhCamBox" class="relative w-full aspect-[4/3] bg-gray-900 rounded-xl overflow-hidden flex items-center justify-center">
          <video id="dhCamVideo" autoplay playsinline muted class="w-full h-full object-cover"></video>
          <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
            <div class="w-48 h-48 border-2 border-white/75 rounded-2xl shadow-[0_0_0_9999px_rgba(0,0,0,0.28)]"></div>
          </div>
          <div id="dhCamStatus" class="hidden absolute inset-0 bg-gray-900/85 text-white text-xs font-semibold flex flex-col items-center justify-center p-4 text-center gap-2"></div>
        </div>

        <!-- Tombol Ganti Kamera -->
        <button type="button" id="dhSwitchCamBtn" onclick="dhSwitchInlineCamera()"
          class="w-full bg-[#14532d] hover:bg-[#123c25] active:scale-[0.99] text-white py-2.5 rounded-xl font-bold text-xs transition flex items-center justify-center gap-2 shadow-sm">
          <i class="fas fa-camera-rotate"></i>
          <span id="dhSwitchCamLabel">Ganti Kamera</span>
        </button>

        <!-- Notifikasi Hasil Scan -->
        <div id="dhScanNotif" class="hidden rounded-xl p-3 text-sm font-semibold text-center"></div>

        <!-- Input Id Manual -->
        <div class="pt-1">
          <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1.5">Input Id Manual</label>
          <div class="flex gap-2">
            <input type="text" id="dhManualNisn" placeholder="Ketik NISN / NIP..."
              class="flex-1 border border-gray-200 bg-gray-50 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-[#a9c3b1] focus:bg-white outline-none transition"
              onkeydown="if(event.key==='Enter') dhSubmitManual()" autocomplete="off">
            <button type="button" onclick="dhSubmitManual()" class="bg-[#14532d] hover:bg-[#123c25] text-white px-4 py-2.5 rounded-xl text-sm font-bold transition">
              <i class="fas fa-check"></i>
            </button>
          </div>
        </div>

        <!-- 3 Data Scan Terbaru (Bergantian, Max 3) -->
        <div id="dhRecentScansWrap" class="hidden pt-2 border-t border-gray-100">
          <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Baru Saja Scan</p>
          <div id="dhRecentScansList" class="space-y-2"></div>
        </div>
      </div>
    </div>
  </div>
</div>
