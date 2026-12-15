<?php
// handlers-ejournal.php - E-Journal Kegiatan & Arsip Dokumen (Admin, Kepala Sekolah, Sekretaris)

if (!function_exists('ensureEjournalTableAndSeed')) {
    function ensureEjournalTableAndSeed(PDO $pdo) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `e_journal` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `tanggal` DATE NOT NULL,
            `judul` VARCHAR(200) NOT NULL,
            `kategori` VARCHAR(80) NOT NULL DEFAULT 'Kegiatan Sekolah',
            `penulis` VARCHAR(120) NOT NULL DEFAULT 'Sekretaris',
            `ringkasan` TEXT NOT NULL,
            `lampiran_nama` VARCHAR(200) DEFAULT NULL,
            `lampiran_data` LONGTEXT DEFAULT NULL,
            `status_review` VARCHAR(50) NOT NULL DEFAULT 'Menunggu',
            `catatan_review` VARCHAR(255) DEFAULT NULL,
            `created_by` VARCHAR(100) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $cnt = (int)$pdo->query("SELECT COUNT(*) FROM e_journal")->fetchColumn();
        if ($cnt === 0) {
            $today = date('Y-m-d');
            $d1 = date('Y-m-d', strtotime('-1 day'));
            $d2 = date('Y-m-d', strtotime('-3 days'));
            $d3 = date('Y-m-d', strtotime('-5 days'));
            $d4 = date('Y-m-d', strtotime('-7 days'));
            $samples = [
                [$today, 'Notulensi Rapat Evaluasi Kehadiran & Akademik Semester 1', 'Notulensi Rapat', 'Sekretaris', 'Membahas tindak lanjut 18 siswa segmen Risiko Tinggi serta jadwal klinik remedial Matematika untuk kelas VIII B dan IX A.', 'Disetujui', 'Lanjutkan koordinasi dengan wali kelas VII-IX.', 'sekretaris'],
                [$d1, 'Jurnal Pelaksanaan Monitoring Absensi QR & Keterlambatan', 'Kegiatan Sekolah', 'Sekretaris', 'Rekapitulasi kedisiplinan masuk pagi selama 20 hari aktif. Rata-rata kehadiran mencapai 91,3% dengan tren keterlambatan menurun.', 'Disetujui', 'Pertahankan pemantauan gerbang pagi.', 'sekretaris'],
                [$d2, 'Arsip Surat Edaran Pemberitahuan Tagihan SPP H-10', 'Surat & Arsip', 'Sekretaris', 'Dokumentasi pengumuman pengingat jatuh tempo SPP Bulanan dan layanan tabungan siswa melalui modul notifikasi otomatis.', 'Menunggu', null, 'sekretaris'],
                [$d3, 'Jurnal Pembinaan Wali Kelas & Konseling Siswa Pantauan', 'Bimbingan & Konseling', 'Guru-001', 'Catatan pendampingan berkala siswa kategori Perlu Pantauan bersama guru mata pelajaran dan orang tua/wali.', 'Menunggu', 'Lampirkan daftar hadir pertemuan wali murid minggu depan.', 'sekretaris'],
                [$d4, 'Laporan Inventarisasi Sarana & Prestasi Siswa Triwulan', 'Laporan Administrasi', 'Sekretaris', 'Rekapitulasi 10 aset inventaris utama serta 20 capaian prestasi akademik tingkat kota, provinsi, dan nasional.', 'Disetujui', 'Arsip sudah sesuai data master.', 'sekretaris'],
            ];
            $ins = $pdo->prepare("INSERT INTO e_journal (tanggal, judul, kategori, penulis, ringkasan, status_review, catatan_review, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($samples as $s) {
                $ins->execute($s);
            }
        }
    }
}

switch ($action) {
    case 'getEjournalList':
        requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
        ensureEjournalTableAndSeed($pdo);
        $stmt = $pdo->query("SELECT id, tanggal, judul, kategori, penulis, ringkasan, lampiran_nama,
            (CASE WHEN lampiran_data IS NOT NULL AND lampiran_data <> '' THEN 1 ELSE 0 END) AS has_lampiran,
            status_review, catatan_review, created_by, created_at
            FROM e_journal ORDER BY tanggal DESC, id DESC");
        sendJson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;

    case 'getEjournalAttachment':
        requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
        ensureEjournalTableAndSeed($pdo);
        $id = (int)($input['id'] ?? $input['args'][0] ?? 0);
        $st = $pdo->prepare("SELECT lampiran_nama, lampiran_data FROM e_journal WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row || empty($row['lampiran_data'])) {
            sendJson(['success' => false, 'message' => 'Lampiran tidak ditemukan.']);
        }
        sendJson(['success' => true, 'nama' => $row['lampiran_nama'] ?: 'lampiran', 'data' => $row['lampiran_data']]);
        break;

    case 'saveEjournal':
        $sessJ = $currentSession ?? requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
        ensureEjournalTableAndSeed($pdo);
        $p = isset($input['data']) && is_array($input['data']) ? $input['data'] : $input;
        $id = (int)($p['id'] ?? 0);
        $tanggal = trim((string)($p['tanggal'] ?? date('Y-m-d')));
        $judul = trim((string)($p['judul'] ?? ''));
        $kategori = trim((string)($p['kategori'] ?? 'Kegiatan Sekolah'));
        $penulis = trim((string)($p['penulis'] ?? ''));
        $ringkasan = trim((string)($p['ringkasan'] ?? ''));
        $lampNama = trim((string)($p['lampiranNama'] ?? ''));
        $lampData = trim((string)($p['lampiranData'] ?? ''));

        if ($judul === '' || $ringkasan === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            sendJson(['success' => false, 'message' => 'Tanggal, judul, dan isi/ringkasan jurnal wajib diisi.']);
        }
        if ($penulis === '') {
            $penulis = ucfirst($sessJ['role'] ?? 'Staf') . ' (' . ($sessJ['identifier'] ?? '-') . ')';
        }
        // Validasi lampiran base64 max ~3MB
        if ($lampData !== '') {
            if (!preg_match('/^data:(application\/pdf|image\/(png|jpeg|jpg|webp));base64,[A-Za-z0-9+\/=]+$/', $lampData)) {
                sendJson(['success' => false, 'message' => 'Format lampiran harus PDF, PNG, JPG, atau WEBP.']);
            }
            if (strlen($lampData) > 4500000) {
                sendJson(['success' => false, 'message' => 'Ukuran lampiran maksimal 3 MB.']);
            }
        }

        if ($id > 0) {
            if ($lampData !== '') {
                $st = $pdo->prepare("UPDATE e_journal SET tanggal = ?, judul = ?, kategori = ?, penulis = ?, ringkasan = ?, lampiran_nama = ?, lampiran_data = ? WHERE id = ?");
                $st->execute([$tanggal, $judul, $kategori, $penulis, $ringkasan, $lampNama ?: null, $lampData, $id]);
            } else {
                $st = $pdo->prepare("UPDATE e_journal SET tanggal = ?, judul = ?, kategori = ?, penulis = ?, ringkasan = ? WHERE id = ?");
                $st->execute([$tanggal, $judul, $kategori, $penulis, $ringkasan, $id]);
            }
            sendJson(['success' => true, 'message' => 'Jurnal berhasil diperbarui.']);
        } else {
            $st = $pdo->prepare("INSERT INTO e_journal (tanggal, judul, kategori, penulis, ringkasan, lampiran_nama, lampiran_data, status_review, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, 'Menunggu', ?)");
            $st->execute([$tanggal, $judul, $kategori, $penulis, $ringkasan, $lampNama ?: null, $lampData ?: null, $sessJ['identifier'] ?? '']);
            sendJson(['success' => true, 'message' => 'Jurnal baru berhasil disimpan.']);
        }
        break;

    case 'updateStatusEjournal':
        requireAuth($pdo, $input, ['admin', 'kepsek']);
        ensureEjournalTableAndSeed($pdo);
        $id = (int)($input['id'] ?? $input['args'][0] ?? 0);
        $status = trim((string)($input['status'] ?? $input['args'][1] ?? 'Disetujui'));
        $catatan = trim((string)($input['catatan'] ?? $input['args'][2] ?? ''));
        if ($id <= 0 || !in_array($status, ['Menunggu', 'Disetujui'], true)) {
            sendJson(['success' => false, 'message' => 'Data atau status review tidak valid.']);
        }
        $st = $pdo->prepare("UPDATE e_journal SET status_review = ?, catatan_review = ? WHERE id = ?");
        $st->execute([$status, $catatan !== '' ? $catatan : null, $id]);
        sendJson(['success' => true, 'message' => 'Status review jurnal diperbarui.']);
        break;

    case 'deleteEjournal':
        requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
        ensureEjournalTableAndSeed($pdo);
        $id = (int)($input['id'] ?? $input['args'][0] ?? 0);
        if ($id <= 0) {
            sendJson(['success' => false, 'message' => 'ID jurnal tidak valid.']);
        }
        $st = $pdo->prepare("DELETE FROM e_journal WHERE id = ?");
        $st->execute([$id]);
        sendJson(['success' => true, 'message' => 'Jurnal berhasil dihapus.']);
        break;
}
