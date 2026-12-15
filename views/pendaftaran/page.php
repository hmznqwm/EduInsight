<div class="wrap">

<!-- HERO -->
<div class="hero">
    <div class="hero-grid"></div>
    <div class="hero-glow"></div>
    <div class="hero-main">
        <img class="hero-logo" src="assets/img/logo-eduinsight-white.png?v=2" width="56" height="56" alt="Logo EduInsight">
        <div class="hero-content">
            <div class="hero-title">Formulir Pendaftaran Siswa Baru</div>
            <div class="hero-sub">Tahun Ajaran <?php echo htmlspecialchars($ppdbTahun ?? '2026/2027', ENT_QUOTES, 'UTF-8'); ?> — Isi dengan lengkap dan benar</div>
        </div>
    </div>
    <div class="hero-steps">
        <div class="step-dot active"></div>
        <div class="step-dot"></div>
        <div class="step-dot"></div>
    </div>
</div>

<?php if (isset($ppdbEnabled) && !$ppdbEnabled): ?>
<div class="card" style="text-align:center;padding:36px 24px;">
    <div style="width:48px;height:48px;margin:0 auto 14px;border-radius:12px;background:#fef3c7;color:#b45309;display:flex;align-items:center;justify-content:center;">
        <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
    </div>
    <h3 style="font-size:17px;font-weight:700;margin:0 0 6px;">Pendaftaran Siswa Baru Ditutup</h3>
    <p style="font-size:13px;opacity:.78;margin:0 auto;max-width:420px;line-height:1.6;">
        Formulir pendaftaran untuk Tahun Ajaran <?php echo htmlspecialchars($ppdbTahun ?? '2026/2027', ENT_QUOTES, 'UTF-8'); ?> saat ini sedang dinonaktifkan. Silakan hubungi pihak sekolah untuk informasi jadwal pendaftaran berikutnya.
    </p>
</div>
<?php else: ?>

<!-- NOTICE -->
<div class="notice-bar">
    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
    Pastikan data sesuai dokumen resmi. Pendaftaran yang sudah dikirim tidak dapat diubah.
</div>

<!-- FORM SHELL -->
<div class="form-shell" id="formShell">

    <?php if (!isset($ppdbRequireGoogle) || $ppdbRequireGoogle): ?>
    <div class="card" id="daftarGoogleGate" style="margin-bottom:16px;">
        <div class="sec" style="margin-bottom:12px;">
            <div class="sec-num">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M21.35 11.1h-9.17v2.73h6.51c-.33 3.81-3.5 5.44-6.5 5.44C8.36 19.27 5 16.25 5 12c0-4.1 3.2-7.27 7.2-7.27 3.09 0 4.9 1.97 4.9 1.97L19 4.72S16.56 2 12.1 2C6.42 2 2.03 6.8 2.03 12c0 5.05 4.13 10 10.22 10 5.35 0 9.25-3.67 9.25-9.09 0-1.15-.15-1.81-.15-1.81z"/></svg>
            </div>
            <div>
                <div class="sec-label">Masuk dengan Akun Google</div>
                <div class="sec-sub">Verifikasi email Google Anda sebelum mengisi formulir pendaftaran</div>
            </div>
        </div>
        <div id="daftarGooglePending">
            <div id="daftarGoogleBtn"></div>
            <button type="button" id="btnPreviewFormDaftar" onclick="previewPendaftaranTanpaGoogle()" style="width:100%;margin-top:10px;padding:10px 14px;border-radius:8px;border:1px solid rgba(20,83,45,.28);background:#f8fbf9;color:#14532d;font-size:13px;font-weight:700;cursor:pointer;text-align:center;transition:background .15s ease;">Lihat Formulir Pendaftaran</button>
            <style>
                .daftar-back-link{display:inline-block;font-size:12px;font-weight:600;color:#64748b;text-decoration:none;padding:4px 6px;cursor:pointer;transition:color .15s ease}
                .daftar-back-link:hover{color:#14532d;text-decoration:underline;text-underline-offset:4px}
                html.dark .daftar-back-link{color:#9ca3af}
                html.dark .daftar-back-link:hover{color:#4ade80}
            </style>
            <div style="margin-top:10px;text-align:center;">
                <a href="index.php" class="daftar-back-link">Kembali ke awal</a>
            </div>
            <p id="daftarGoogleStatus" style="font-size:12px;opacity:.75;margin:6px 0 0;"></p>
        </div>
        <div id="daftarGoogleVerified" style="display:none;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:10px 14px;border-radius:10px;background:rgba(20,83,45,.08);border:1px solid rgba(20,83,45,.2);">
            <div style="min-width:0;">
                <div style="font-size:11px;font-weight:700;color:#14532d;text-transform:uppercase;letter-spacing:.04em;">Akun Google Terverifikasi</div>
                <div id="daftarGoogleEmail" style="font-size:13px;font-weight:700;margin-top:2px;word-break:break-all;"></div>
            </div>
            <button type="button" id="btnGantiGoogle" style="padding:6px 12px;border-radius:8px;border:1px solid rgba(20,83,45,.3);background:#fff;color:#14532d;font-size:12px;font-weight:700;cursor:pointer;">Ganti Akun</button>
        </div>
    </div>
    <?php endif; ?>

    <div id="formSectionsWrap"<?php echo (!isset($ppdbRequireGoogle) || $ppdbRequireGoogle) ? ' style="display:none;"' : ''; ?>>

    <!-- SECTION 1: IDENTITAS -->
    <div class="card">
        <div class="sec">
            <div class="sec-num">1</div>
            <div>
                <div class="sec-label">Identitas Calon Siswa</div>
                <div class="sec-sub">Data pribadi sesuai akta kelahiran / KK</div>
            </div>
        </div>

        <div class="field">
            <label for="dNama" class="req">Nama Lengkap</label>
            <div class="input-wrap has-ico">
                <span class="input-ico">
                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zm-4 7a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7z"/></svg>
                </span>
                <input type="text" id="dNama" placeholder="Sesuai akta kelahiran" autocomplete="name">
            </div>
            <span class="err-hint">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                Nama lengkap wajib diisi
            </span>
        </div>

        <div class="field">
            <label for="dNisn" class="req">NISN</label>
            <div class="input-wrap has-ico">
                <span class="input-ico">
                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path stroke-linecap="round" d="M3 10h18"/></svg>
                </span>
                <input type="text" id="dNisn" placeholder="Nomor Induk Siswa Nasional" inputmode="numeric">
            </div>
            <span class="err-hint">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                NISN wajib diisi
            </span>
        </div>

        <div class="row">
            <div class="field">
                <label for="dJk" class="req">Jenis Kelamin</label>
                <div class="sel-wrap">
                    <select id="dJk">
                        <option value="">— Pilih —</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <span class="err-hint">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                    Wajib dipilih
                </span>
            </div>
            <div class="field">
                <label for="dAgama" class="req">Agama</label>
                <div class="sel-wrap">
                    <select id="dAgama">
                        <option value="">— Pilih —</option>
                        <option>Islam</option>
                        <option>Kristen</option>
                        <option>Katolik</option>
                        <option>Hindu</option>
                        <option>Buddha</option>
                        <option>Lainnya</option>
                    </select>
                </div>
                <span class="err-hint">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                    Wajib dipilih
                </span>
            </div>
        </div>

        <div class="row">
            <div class="field">
                <label for="dTempat" class="req">Tempat Lahir</label>
                <input type="text" id="dTempat" placeholder="Mis. Malang">
                <span class="err-hint">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                    Wajib diisi
                </span>
            </div>
            <div class="field">
                <label for="dTgl" class="req">Tanggal Lahir</label>
                <input type="date" id="dTgl">
                <span class="err-hint">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                    Wajib diisi
                </span>
            </div>
        </div>
    </div>

    <div class="section-divider"></div>

    <!-- SECTION 2: ORANG TUA & KONTAK -->
    <div class="card">
        <div class="sec">
            <div class="sec-num">2</div>
            <div>
                <div class="sec-label">Orang Tua &amp; Kontak</div>
                <div class="sec-sub">Data orang tua dan nomor yang dapat dihubungi</div>
            </div>
        </div>

        <div class="row">
            <div class="field">
                <label for="dAyah" class="req">Nama Ayah</label>
                <input type="text" id="dAyah" placeholder="Nama lengkap ayah">
                <span class="err-hint">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                    Nama ayah wajib diisi
                </span>
            </div>
            <div class="field">
                <label for="dIbu" class="req">Nama Ibu</label>
                <input type="text" id="dIbu" placeholder="Nama lengkap ibu">
                <span class="err-hint">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                    Nama ibu wajib diisi
                </span>
            </div>
        </div>

        <div class="row">
            <div class="field">
                <label for="dHp" class="req">No. Handphone</label>
                <div class="input-wrap has-ico">
                    <span class="input-ico">
                        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 0 1 2-2h1.586a1 1 0 0 1 .707.293l2.414 2.414a1 1 0 0 1 0 1.414L8.293 8.535a11.05 11.05 0 0 0 5.172 5.172l1.414-1.414a1 1 0 0 1 1.414 0l2.414 2.414A1 1 0 0 1 19 16H19a2 2 0 0 1-2 2h-1C7.163 18 2 12.837 2 6V5z"/></svg>
                    </span>
                    <input type="tel" id="dHp" placeholder="08xxxxxxxxxx" inputmode="tel">
                </div>
                <span class="err-hint">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                    No. HP wajib diisi
                </span>
            </div>
            <div class="field">
                <label for="dEmail" class="req">Email</label>
                <div class="input-wrap has-ico">
                    <span class="input-ico">
                        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 0 0 2.22 0L21 8M5 19h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2z"/></svg>
                    </span>
                    <input type="email" id="dEmail" placeholder="nama@email.com" inputmode="email">
                </div>
                <span class="err-hint">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                    Email tidak valid
                </span>
            </div>
        </div>

        <div class="field">
            <label for="dAlamat" class="req">Alamat Lengkap</label>
            <textarea id="dAlamat" placeholder="Jl. Nama Jalan No. xx, RT/RW, Kelurahan, Kecamatan, Kab/Kota"></textarea>
            <span class="err-hint">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                Alamat wajib diisi
            </span>
        </div>
    </div>

    <div class="section-divider"></div>

    <!-- SECTION 3: BERKAS -->
    <div class="card">
        <div class="sec">
            <div class="sec-num">3</div>
            <div>
                <div class="sec-label">Unggah Berkas</div>
                <div class="sec-sub">Akta lahir, KK, atau foto siswa — JPG/PNG/PDF, maks 2 MB</div>
            </div>
        </div>

        <div class="field">
            <label for="dBerkas" class="req">Berkas Pendukung</label>
            <label class="upload-zone" id="uploadZone">
                <input type="file" id="dBerkas" accept=".jpg,.jpeg,.png,.pdf">
                <div class="upload-icon" id="uploadIcoWrap">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" id="uploadIco"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M12 12V4m0 0-3 3m3-3 3 3"/></svg>
                </div>
                <div class="upload-name" id="upName">Pilih atau seret berkas ke sini</div>
                <div class="upload-hint" id="upHint">JPG, PNG, atau PDF — maksimal 2 MB</div>
            </label>
            <span class="err-hint">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                Berkas wajib diunggah (JPG/PNG/PDF, maks 2 MB)
            </span>
        </div>
    </div>

    <!-- SUBMIT -->
    <div class="submit-card">
        <button type="button" id="btnDaftar" class="btn-submit">
            <svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
            Kirim Pendaftaran
        </button>
        <p class="submit-note">Data Anda diproses secara aman dan hanya digunakan untuk keperluan pendaftaran.</p>
    </div>

    </div><!-- /formSectionsWrap -->
</div><!-- /form-shell -->
<?php endif; ?>

<!-- SUCCESS SCREEN -->
<div id="sukses-screen">
    <div class="sukses-ico">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
    </div>
    <div class="sukses-title">Pendaftaran Terkirim!</div>
    <p class="sukses-msg" id="suksesMsg">Formulir Anda berhasil kami terima dan sedang dalam antrean verifikasi oleh pihak sekolah. Mohon simpan informasi berikut sebagai tanda bukti.</p>
    <div class="sukses-card" id="suksesSummary"></div>
</div>

</div><!-- /wrap -->

<!-- TOAST CONTAINER -->
<div class="toast-container" id="toastContainer"></div>

<!-- MODAL KONFIRMASI -->
<div class="backdrop" id="modalBackdrop">
    <div class="modal">
        <div class="modal-ico">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        </div>
        <h3>Periksa Kembali Data Anda</h3>
        <p class="modal-body">Pastikan semua data <strong>sudah benar</strong> sebelum mengirim. Data yang sudah terkirim tidak dapat diubah.</p>
        <div class="modal-divider"></div>
        <div class="modal-summary" id="modalSummary"></div>
        <div class="modal-actions">
            <button type="button" class="btn-cancel" id="btnBatalModal">← Periksa Lagi</button>
            <button type="button" class="btn-confirm" id="btnYakin">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                Ya, Kirim!
            </button>
        </div>
    </div>
</div>

