<div id="view-siswa-dashboard" class="view-section animate-fade-in min-h-full">

  <div class="sd-wrap">
    <!-- Row 1, Col 1: Top bar (greeting + status) -->
    <div id="heroCard" class="sd-topbar">
      <div class="sd-topbar-left">
        <p id="dashDate" class="sd-date">…</p>
        <h2 class="sd-greeting">Selamat datang, <span id="dashGreeting">Siswa</span></h2>
        <p class="sd-sub">Semangat belajar hari ini!</p>
      </div>

      <!-- status badge (top-right) -->
      <div id="dashStatusBadge" class="sd-badge">
        <i class="fas fa-circle-notch fa-spin" style="font-size:9px;"></i> Memuat…
      </div>
    </div>

    <!-- Row 1, Col 2: Profile -->
    <div class="sd-profile">
      <div class="sd-profile-band"></div>
      <div class="sd-profile-body">
        <div class="sd-avatar"><i class="fas fa-user"></i></div>
        <div class="sd-profile-info">
          <div id="profileNameSidebar" class="sd-profile-name">Nama Siswa</div>
          <span id="profileNisnSidebar" class="sd-profile-nisn">1234567890</span>
        </div>
      </div>
      <div class="sd-profile-footer">
        <div class="sd-pf-item">
          <div class="sd-pf-label">Kelas</div>
          <div id="profileKelasSidebar" class="sd-pf-val">—</div>
        </div>
        <div class="sd-pf-item">
          <div class="sd-pf-label">Status</div>
          <div id="profileStatusSidebar" class="sd-pf-val val-active">Aktif</div>
        </div>
      </div>
    </div>

    <!-- Row 2, Col 1: Jadwal Hari Ini -->
    <div class="sd-schedule-wrap">
      <div class="sd-schedule-hdr">
        <div class="sd-schedule-hdr-left">
          <i class="fas fa-calendar-day" style="color:#7d7d7d;font-size:12px;"></i>
          <span class="sd-schedule-title">Jadwal Hari Ini</span>
          <span id="jadwalHariLabel" class="sd-schedule-sub"></span>
        </div>
        <span id="jadwalHariCount" class="sd-schedule-count"></span>
      </div>
      <div id="jadwalSiswaList">
        <div style="padding:24px 0;text-align:center;color:#7d7d7d;">
          <i class="fas fa-circle-notch fa-spin" style="font-size:14px;display:block;margin-bottom:6px;"></i>
          <span style="font-size:11px;">Memuat jadwal…</span>
        </div>
      </div>
    </div>

    <!-- Row 2, Col 2: Rekap Nilai (sejajar dengan Jadwal Hari Ini) -->
    <div id="nilaiChartWrap" class="hidden sd-nilai-wrap">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:12px;">
        <div style="min-width:0;">
          <h3 style="font-size:13px;font-weight:700;color:var(--ink2);">Rekap Nilai</h3>
          <p style="font-size:11px;color:var(--ink3);margin-top:2px;">Rata-rata per mapel</p>
        </div>
        <span id="nilaiChartAvg" style="font-size:12px;font-weight:800;color:var(--ink);white-space:nowrap;flex-shrink:0;"></span>
      </div>
      <div style="position:relative;width:100%;flex:1;min-height:220px;min-width:0;">
        <canvas id="siswaNilaiChart"></canvas>
      </div>
    </div>
  </div>
</div>