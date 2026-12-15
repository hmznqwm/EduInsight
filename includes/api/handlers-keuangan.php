<?php
switch ($action) {
        case 'getStudents':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $rows = $pdo->query("SELECT * FROM siswa WHERE status_siswa = 'aktif' ORDER BY nama ASC")->fetchAll();
            $mapped = array_map(function ($r) {
                return [
                    'ID' => (string)$r['id'],
                    'Nama' => $r['nama'],
                    'NISN' => $r['nisn'],
                    'Kelas' => $r['kelas'],
                    'Status' => ($r['status_siswa'] ?? 'aktif') === 'aktif' ? 'Aktif' : 'Tidak Aktif',
                    'Email' => $r['email'] ?? '',
                    'NoHP Ortu' => $r['no_hp'] ?? $r['nohp_ortu'] ?? '',
                ];
            }, $rows);
            sendJson($mapped);
            break;

        case 'getBills':
            $sessBills = requireAuth($pdo, $input, ['admin', 'bendahara', 'siswa', 'alumni']);
            // KEAMANAN: siswa/alumni HANYA boleh melihat tagihannya sendiri —
            // paksa nisn filter dari sesi, abaikan parameter nisn dari klien.
            if ($sessBills && in_array($sessBills['role'], ['siswa', 'alumni'])) {
                $input['nisn'] = $sessBills['identifier'];
            }
            $filterNisn = trim($input['nisn'] ?? '');
            if ($filterNisn !== '') {
                $stmt = $pdo->prepare("SELECT id FROM siswa WHERE nisn = ? AND status_siswa IN ('aktif', 'alumni')");
                $stmt->execute([$filterNisn]);
                $sRow = $stmt->fetch();
                $siswaId = $sRow ? (string)$sRow['id'] : '__none__';
                $stmt = $pdo->prepare('SELECT t.* FROM tagihan t INNER JOIN siswa s ON CAST(t.siswa_id AS CHAR) = CAST(s.id AS CHAR) WHERE t.siswa_id = ? AND s.status_siswa IN (\'aktif\', \'alumni\') ORDER BY t.dibuat_pada DESC, t.id DESC');
                $stmt->execute([$siswaId]);
                $rows = $stmt->fetchAll();
            } else {
                // Hanya ambil tagihan milik siswa yang masih aktif (bukan yang sudah dihapus)
                $rows = $pdo->query("SELECT t.* FROM tagihan t INNER JOIN siswa s ON CAST(t.siswa_id AS CHAR) = CAST(s.id AS CHAR) WHERE s.status_siswa IN ('aktif', 'alumni') ORDER BY t.dibuat_pada DESC, t.id DESC")->fetchAll();
            }
            $mapped = array_map(function ($r) {
                return [
                    'ID' => (string)$r['id'],
                    'SiswaID' => (string)$r['siswa_id'],
                    'JenisTagihan' => $r['jenis_tagihan'],
                    'Nominal' => (float)$r['nominal'],
                    'JatuhTempo' => $r['jatuh_tempo'],
                    'Status' => $r['status'],
                    'Bulan' => $r['bulan'],
                    'DibuatPada' => $r['dibuat_pada'] ?? '',
                ];
            }, $rows);
            sendJson($mapped);
            break;

        case 'getTransactions':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $rows = $pdo->query('SELECT * FROM transaksi ORDER BY tanggal DESC')->fetchAll();
            // Pre-load semua tagihan untuk lookup jenis_tagihan
            $allBills = $pdo->query('SELECT id, jenis_tagihan FROM tagihan')->fetchAll(PDO::FETCH_KEY_PAIR);
            // Pre-load semua siswa (aktif + alumni + deleted) agar nama tetap muncul di riwayat
            $allSiswaRows = $pdo->query('SELECT id, nama, nisn, kelas, status_siswa FROM siswa')->fetchAll();
            $allSiswaMap = [];
            foreach ($allSiswaRows as $sr) { $allSiswaMap[(string)$sr['id']] = $sr; }
            $mapped = array_map(function ($r) use ($allBills, $allSiswaMap) {
                // tagihan_id bisa berupa satu ID atau beberapa ID dipisah koma
                $tagihanIds = array_filter(array_map('trim', explode(',', $r['tagihan_id'] ?? '')));
                $jenisArr = [];
                foreach ($tagihanIds as $tid) {
                    if (!empty($allBills[$tid])) {
                        $jenisArr[] = $allBills[$tid];
                    }
                }
                $kategori = !empty($jenisArr) ? implode(', ', array_unique($jenisArr)) : '-';
                $sid = (string)$r['siswa_id'];
                $siswaInfo = $allSiswaMap[$sid] ?? null;
                $namaSiswa = $siswaInfo ? $siswaInfo['nama'] : ('Siswa #' . $sid);
                $statusSiswa = $siswaInfo ? $siswaInfo['status_siswa'] : '';
                return [
                    'ID' => (string)$r['id'],
                    'SiswaID' => $sid,
                    'NamaSiswa' => $namaSiswa,
                    'StatusSiswa' => $statusSiswa,
                    'TagihanID' => $r['tagihan_id'],
                    'Nominal' => (float)$r['nominal'],
                    'MetodeBayar' => $r['metode_bayar'],
                    'Tanggal' => $r['tanggal'],
                    'NomorResi' => $r['nomor_resi'],
                    'Kategori' => $kategori,
                ];
            }, $rows);
            sendJson($mapped);
            break;

        case 'addStudent':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $studentData = $input['siswaData'] ?? $input['studentData'] ?? $input;
            $nisnVal = trim($studentData['nisn'] ?? $studentData['NISN'] ?? '');
            $check = $pdo->prepare("SELECT id FROM siswa WHERE nisn = ?");
            $check->execute([$nisnVal]);
            if ($check->fetch()) {
                sendJson(['success' => false, 'error' => 'NISN sudah terdaftar']);
            }
            $ins = $pdo->prepare("INSERT INTO siswa (nama, nisn, jenis_kelamin, tanggal_lahir, agama, nama_ayah, nama_ibu, no_hp, kelas, alamat, status_siswa) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'aktif')");
            $ins->execute([
                $studentData['Nama'] ?? $studentData['nama'] ?? '',
                $nisnVal,
                $studentData['jenisKelamin'] ?? $studentData['Jenis Kelamin'] ?? '',
                $studentData['tanggalLahir'] ?? null,
                $studentData['agama'] ?? '',
                $studentData['namaAyah'] ?? $studentData['Nama Ayah'] ?? '',
                $studentData['namaIbu'] ?? $studentData['Nama Ibu'] ?? '',
                $studentData['NoHP Ortu'] ?? $studentData['noHp'] ?? $studentData['no_hp'] ?? '',
                $studentData['Kelas'] ?? $studentData['kelas'] ?? '',
                $studentData['alamat'] ?? '',
            ]);
            sendJson(['success' => true, 'id' => (string)$pdo->lastInsertId()]);
            break;

        case 'updateStudent':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $studentId = $input['id'] ?? $input['ID'] ?? $input['siswaId'] ?? '';
            $studentData = $input['siswaData'] ?? $input['studentData'] ?? $input;
            $stmt = $pdo->prepare("UPDATE siswa SET nama = ?, nisn = ?, kelas = ?, email = ?, no_hp = ? WHERE id = ?");
            $stmt->execute([
                $studentData['Nama'] ?? $studentData['nama'] ?? '',
                $studentData['NISN'] ?? $studentData['nisn'] ?? '',
                $studentData['Kelas'] ?? $studentData['kelas'] ?? '',
                $studentData['Email'] ?? $studentData['email'] ?? '',
                $studentData['NoHP Ortu'] ?? $studentData['noHp'] ?? $studentData['no_hp'] ?? '',
                $studentId,
            ]);
            sendJson(['success' => true]);
            break;

        case 'deleteStudent':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $studentId = (string)($input['id'] ?? $input['ID'] ?? $input['siswaId'] ?? '');
            $stmt = $pdo->prepare('DELETE FROM siswa WHERE id = ?');
            $stmt->execute([$studentId]);
            // Riwayat tagihan & transaksi TETAP disimpan
            sendJson(['success' => true]);
            break;

        case 'deleteStudentsBulk':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $ids = $input['ids'] ?? $input['nisnArray'] ?? $input['idArray'] ?? [];
            if (is_array($ids) && count($ids) > 0) {
                $ids = array_map('strval', $ids);
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $pdo->prepare("DELETE FROM siswa WHERE id IN ($ph)");
                $stmt->execute($ids);
                // Riwayat tagihan & transaksi TETAP disimpan
            }
            sendJson(['success' => true, 'deleted' => $stmt->rowCount() ?? 0]);
            break;

        case 'addBill':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $billData = $input['billData'] ?? $input;
            // ANTI TAGIHAN GANDA: tolak jika entri identik sudah ada hari ini
            // (nama sama + nominal sama + jatuh tempo sama + dibuat tgl sama).
            if (tagihanAdaGanda(
                $pdo,
                $billData['SiswaID'] ?? $billData['siswaId'] ?? '',
                $billData['JenisTagihan'] ?? $billData['jenisTagihan'] ?? '',
                $billData['Nominal'] ?? $billData['nominal'] ?? 0,
                $billData['JatuhTempo'] ?? $billData['jatuhTempo'] ?? date('Y-m-d')
            )) {
                sendJson(['success' => false, 'error' => 'Tagihan ganda: entri dengan nama, nominal, dan jatuh tempo yang sama sudah dibuat hari ini.']);
            }
            $billSiswaId = $billData['SiswaID'] ?? $billData['siswaId'] ?? '';
            $billJenis = $billData['JenisTagihan'] ?? $billData['jenisTagihan'] ?? '';
            $billNominal = $billData['Nominal'] ?? $billData['nominal'] ?? 0;
            $billJatuhTempo = $billData['JatuhTempo'] ?? $billData['jatuhTempo'] ?? date('Y-m-d');
            $billStatus = $billData['Status'] ?? $billData['status'] ?? 'Belum Lunas';
            $billBulan = $billData['Bulan'] ?? $billData['bulan'] ?? '';
            $billId = 'B' . date('YmdHis') . bin2hex(random_bytes(4));
            $stmt = $pdo->prepare('INSERT INTO tagihan (id, siswa_id, jenis_tagihan, nominal, jatuh_tempo, status, bulan) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $billId,
                $billSiswaId,
                $billJenis,
                $billNominal,
                $billJatuhTempo,
                $billStatus,
                $billBulan,
            ]);
            try {
                if ($billSiswaId !== '') {
                    $stNisn = $pdo->prepare("SELECT nisn FROM siswa WHERE id = ? LIMIT 1");
                    $stNisn->execute([$billSiswaId]);
                    $nisnTarget = trim((string)($stNisn->fetchColumn() ?: ''));
                    if ($nisnTarget !== '') {
                        $nomFmt = number_format((float)$billNominal, 0, ',', '.');
                        createNotification(
                            $pdo,
                            'user',
                            $nisnTarget,
                            'spp',
                            'Tagihan Baru: ' . $billJenis,
                            "Tagihan {$billJenis}" . ($billBulan !== '' ? " ({$billBulan})" : '') . " sebesar Rp {$nomFmt} telah diterbitkan. Jatuh tempo: {$billJatuhTempo}.",
                            'Bendahara'
                        );
                    }
                }
            } catch (Exception $e) {}
            sendJson(['success' => true, 'id' => $billId]);
            break;

        case 'updateBillStatus':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $billId = $input['id'] ?? $input['billId'] ?? $input['ID'] ?? '';
            $newStatus = $input['status'] ?? $input['newStatus'] ?? '';
            $stmt = $pdo->prepare('UPDATE tagihan SET status = ? WHERE id = ?');
            $stmt->execute([$newStatus, $billId]);
            try {
                if (mb_strtolower(trim($newStatus)) === 'lunas' && $billId !== '') {
                    $stBill = $pdo->prepare("SELECT t.jenis_tagihan, t.nominal, t.bulan, s.nisn FROM tagihan t JOIN siswa s ON t.siswa_id = s.id WHERE t.id = ? LIMIT 1");
                    $stBill->execute([$billId]);
                    $bRow = $stBill->fetch();
                    if ($bRow && !empty($bRow['nisn'])) {
                        $nomFmt = number_format((float)$bRow['nominal'], 0, ',', '.');
                        createNotification(
                            $pdo,
                            'user',
                            trim($bRow['nisn']),
                            'spp',
                            'Pembayaran SPP Lunas',
                            "Pembayaran {$bRow['jenis_tagihan']}" . (!empty($bRow['bulan']) ? " ({$bRow['bulan']})" : '') . " sebesar Rp {$nomFmt} telah dikonfirmasi Lunas.",
                            'Bendahara'
                        );
                    }
                }
            } catch (Exception $e) {}
            sendJson(['success' => true]);
            break;

        case 'deleteBill':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $billId = $input['id'] ?? $input['billId'] ?? $input['ID'] ?? '';
            $stmt = $pdo->prepare('DELETE FROM tagihan WHERE id = ?');
            $stmt->execute([$billId]);
            sendJson(['success' => true]);
            break;

        case 'deleteTransaction':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $trxId = $input['id'] ?? $input['trxId'] ?? $input['ID'] ?? '';
            // Ambil daftar tagihan terkait lalu kembalikan statusnya ke Belum Lunas
            $stmt = $pdo->prepare('SELECT tagihan_id FROM transaksi WHERE id = ?');
            $stmt->execute([$trxId]);
            $trx = $stmt->fetch();
            if ($trx && !empty($trx['tagihan_id'])) {
                $billIds = array_filter(array_map('trim', explode(',', (string)$trx['tagihan_id'])));
                if (count($billIds) > 0) {
                    $ph = implode(',', array_fill(0, count($billIds), '?'));
                    $stmt = $pdo->prepare("UPDATE tagihan SET status = 'Belum Lunas' WHERE id IN ($ph)");
                    $stmt->execute($billIds);
                }
            }
            $stmt = $pdo->prepare('DELETE FROM transaksi WHERE id = ?');
            $stmt->execute([$trxId]);
            sendJson(['success' => true]);
            break;

        case 'getMasterTagihan':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $rows = $pdo->query('SELECT * FROM master_tagihan ORDER BY nama_tagihan ASC')->fetchAll();
            $mapped = array_map(function ($r) {
                return [
                    'ID' => (string)$r['id'],
                    'NamaTagihan' => $r['nama_tagihan'],
                    'NominalDefault' => (float)$r['nominal_default'],
                    'TipeTagihan' => $r['tipe_tagihan'],
                ];
            }, $rows);
            sendJson($mapped);
            break;

        case 'addMasterTagihan':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $data = $input['data'] ?? $input['masterData'] ?? $input;
            $mNama = $data['NamaTagihan'] ?? $data['nama'] ?? '';
            $mNominal = $data['NominalDefault'] ?? $data['nominal'] ?? 0;
            $mTipe = $data['TipeTagihan'] ?? $data['tipe'] ?? 'Bulanan';
            $mid = 'M' . date('YmdHis') . bin2hex(random_bytes(4));
            $stmt = $pdo->prepare('INSERT INTO master_tagihan (id, nama_tagihan, nominal_default, tipe_tagihan) VALUES (?, ?, ?, ?)');
            $stmt->execute([$mid, $mNama, $mNominal, $mTipe]);
            // MASTER SAJA: TIDAK otomatis membuat tagihan siswa. Tagihan baru
            // HANYA dibuat setelah admin/bendahara menjalankan
            // Generate Tagihan Massal (menu Tagihan).
            sendJson(['success' => true, 'id' => $mid, 'generated' => 0]);
            break;

        case 'updateMasterTagihan':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $mid = $input['id'] ?? $input['ID'] ?? '';
            $data = $input['data'] ?? $input['masterData'] ?? $input;
            // Ambil nama lama untuk sinkronisasi tagihan siswa yang sudah ter-generate
            $oldStmt = $pdo->prepare('SELECT nama_tagihan FROM master_tagihan WHERE id = ?');
            $oldStmt->execute([$mid]);
            $oldNama = $oldStmt->fetchColumn();
            $newNama = $data['NamaTagihan'] ?? $data['nama'] ?? '';
            $stmt = $pdo->prepare('UPDATE master_tagihan SET nama_tagihan = ?, nominal_default = ?, tipe_tagihan = ? WHERE id = ?');
            $stmt->execute([
                $newNama,
                $data['NominalDefault'] ?? $data['nominal'] ?? 0,
                $data['TipeTagihan'] ?? $data['tipe'] ?? 'Bulanan',
                $mid,
            ]);
            // Jika nama berubah, ikutkan tagihan siswa yang belum lunas agar tidak yatim
            if ($oldNama && $newNama && $oldNama !== $newNama) {
                try {
                    $pdo->prepare("UPDATE tagihan SET jenis_tagihan = ? WHERE jenis_tagihan = ? AND status = 'Belum Lunas'")
                        ->execute([$newNama, $oldNama]);
                } catch (Exception $e) {}
            }
            sendJson(['success' => true]);
            break;

        case 'deleteMasterTagihan':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $mid = $input['id'] ?? $input['ID'] ?? '';
            // Ambil nama master dulu agar bisa cari tagihan terkait
            $stmt = $pdo->prepare('SELECT nama_tagihan FROM master_tagihan WHERE id = ?');
            $stmt->execute([$mid]);
            $master = $stmt->fetch();
            if ($master) {
                // Hapus semua tagihan siswa dengan jenis tagihan tsb
                $stmt = $pdo->prepare('SELECT id FROM tagihan WHERE jenis_tagihan = ?');
                $stmt->execute([$master['nama_tagihan']]);
                $billIds = array_column($stmt->fetchAll(), 'id');
                if (count($billIds) > 0) {
                    // Hapus transaksi terkait tagihan tsb
                    foreach ($billIds as $bid) {
                        $stmt = $pdo->prepare("DELETE FROM transaksi WHERE tagihan_id LIKE ? OR tagihan_id LIKE ?");
                        $stmt->execute(["$bid,%", "%,$bid"]);
                        $stmt = $pdo->prepare("DELETE FROM transaksi WHERE tagihan_id = ?");
                        $stmt->execute([$bid]);
                    }
                    $ph = implode(',', array_fill(0, count($billIds), '?'));
                    $stmt = $pdo->prepare("DELETE FROM tagihan WHERE id IN ($ph)");
                    $stmt->execute($billIds);
                }
            }
            $stmt = $pdo->prepare('DELETE FROM master_tagihan WHERE id = ?');
            $stmt->execute([$mid]);
            sendJson(['success' => true]);
            break;

        case 'generateBulkBills':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $payload = $input['payload'] ?? $input;
            if (($payload['targetSiswa'] ?? '') === 'Semua Siswa') {
                $targetList = $pdo->query("SELECT * FROM siswa WHERE status_siswa = 'aktif'")->fetchAll();
            } else {
                $stmt = $pdo->prepare('SELECT * FROM siswa WHERE id = ?');
                $stmt->execute([$payload['targetSiswa'] ?? '']);
                $targetList = $stmt->fetchAll();
            }
            if (count($targetList) === 0) {
                sendJson(['success' => false, 'error' => 'Tidak ada siswa yang dipilih atau aktif']);
            }
            $durasi = (int)($payload['durasiBulan'] ?? 1);
            $baseDate = new DateTime($payload['jatuhTempoAwal'] ?? 'now');
            $addedRows = 0;
            $skippedRows = 0;
            $notifiedSiswa = [];
            $monthsStr = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            $insertStmt = $pdo->prepare('INSERT INTO tagihan (id, siswa_id, jenis_tagihan, nominal, jatuh_tempo, status, bulan) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($targetList as $s) {
                for ($m = 0; $m < $durasi; $m++) {
                    $dp = clone $baseDate;
                    if ($m > 0) $dp->modify('+' . $m . ' month');
                    // ANTI TAGIHAN GANDA: nama sama + nominal sama + jatuh tempo
                    // sama + dibuat di tanggal yang sama -> lewati, jangan insert.
                    if (tagihanAdaGanda($pdo, $s['id'], $payload['jenisTagihan'] ?? '', $payload['nominal'] ?? 0, $dp->format('Y-m-d'))) {
                        $skippedRows++;
                        continue;
                    }
                    $blnLabel = $monthsStr[(int)$dp->format('n') - 1] . ' ' . $dp->format('Y');
                    $billId = 'B' . date('YmdHis') . bin2hex(random_bytes(3)) . str_pad($m, 2, '0', STR_PAD_LEFT);
                    $insertStmt->execute([
                        $billId,
                        $s['id'],
                        $payload['jenisTagihan'] ?? '',
                        $payload['nominal'] ?? 0,
                        $dp->format('Y-m-d'),
                        'Belum Lunas',
                        $blnLabel,
                    ]);
                    $addedRows++;
                    $sNisn = trim((string)($s['nisn'] ?? ''));
                    if ($sNisn !== '') {
                        if (!isset($notifiedSiswa[$sNisn])) {
                            $notifiedSiswa[$sNisn] = 0;
                        }
                        $notifiedSiswa[$sNisn]++;
                    }
                }
            }
            if ($addedRows > 0) {
                try {
                    $jnsTagihan = trim((string)($payload['jenisTagihan'] ?? 'Tagihan SPP'));
                    $nomFmt = number_format((float)($payload['nominal'] ?? 0), 0, ',', '.');
                    foreach ($notifiedSiswa as $sNisn => $jmlBln) {
                        createNotification(
                            $pdo,
                            'user',
                            $sNisn,
                            'spp',
                            'Tagihan Baru: ' . $jnsTagihan,
                            "{$jmlBln} tagihan {$jnsTagihan} sebesar Rp {$nomFmt}/bulan telah diterbitkan untuk akun Anda.",
                            'Bendahara'
                        );
                    }
                    // Sesuai kebijakan: guru & walikelas tidak menerima notifikasi tagihan massal SPP
                    createNotificationForRoles(
                        $pdo,
                        ['admin', 'bendahara', 'kepsek', 'wakel'],
                        'spp',
                        'Tagihan Massal Diterbitkan',
                        "{$addedRows} tagihan {$jnsTagihan} (Rp {$nomFmt}) telah diterbitkan untuk " . count($notifiedSiswa) . " siswa.",
                        'Sistem Keuangan'
                    );
                } catch (Exception $e) {}
            }
            sendJson(['success' => true, 'count' => $addedRows, 'skipped' => $skippedRows]);
            break;

        case 'processPayment':
            // PERBAIKAN KEAMANAN: hanya bendahara/admin yang bisa proses pembayaran (kepsek tidak bisa akses kasir)
            requireAuth($pdo, $input, ['admin', 'bendahara']);
            $studentData = $input['studentData'] ?? $input['siswa'] ?? [];
            $billIds = $input['billIds'] ?? $input['tagihanIds'] ?? [];
            $paymentMethod = $input['metode'] ?? $input['metodeBayar'] ?? 'Tunai';
            $totalAmount = $input['total'] ?? $input['nominal'] ?? 0;

            $now = new DateTime();
            $resiNum = 'TRX-' . $now->format('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));

            if (is_array($billIds) && count($billIds) > 0) {
                $ph = implode(',', array_fill(0, count($billIds), '?'));
                $stmt = $pdo->prepare("UPDATE tagihan SET status = 'Lunas' WHERE id IN ($ph)");
                $stmt->execute($billIds);
                $stmt = $pdo->prepare("SELECT jenis_tagihan FROM tagihan WHERE id IN ($ph)");
                $stmt->execute($billIds);
                $categories = array_column($stmt->fetchAll(), 'jenis_tagihan');
            } else {
                $categories = [];
            }

            $trxId = 'T' . date('YmdHis') . bin2hex(random_bytes(4));
            $stmt = $pdo->prepare('INSERT INTO transaksi (id, siswa_id, tagihan_id, nominal, metode_bayar, tanggal, nomor_resi) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $trxId,
                (string)($studentData['id'] ?? ''),
                is_array($billIds) ? implode(',', $billIds) : '',
                $totalAmount,
                $paymentMethod,
                $now->format('Y-m-d H:i:s'),
                $resiNum,
            ]);

            try {
                $targetSiswaId = trim((string)($studentData['id'] ?? ''));
                $nisnPay = trim((string)($studentData['nisn'] ?? ''));
                if ($nisnPay === '' && $targetSiswaId !== '') {
                    $stNisnPay = $pdo->prepare("SELECT nisn FROM siswa WHERE id = ? LIMIT 1");
                    $stNisnPay->execute([$targetSiswaId]);
                    $nisnPay = trim((string)($stNisnPay->fetchColumn() ?: ''));
                }
                if ($nisnPay !== '') {
                    $nomPayFmt = number_format((float)$totalAmount, 0, ',', '.');
                    $katStr = !empty($categories) ? implode(', ', $categories) : 'Pembayaran SPP';
                    createNotification(
                        $pdo,
                        'user',
                        $nisnPay,
                        'spp',
                        'Pembayaran Berhasil',
                        "Pembayaran {$katStr} sebesar Rp {$nomPayFmt} via {$paymentMethod} telah berhasil (Resi: {$resiNum}).",
                        'Bendahara'
                    );
                }
            } catch (Exception $e) {}

            sendJson([
                'success' => true,
                'resi' => $resiNum,
                'tanggal' => $now->format('Y-m-d'),
                'waktu' => $now->format('H:i'),
                'kategori' => implode(', ', $categories),
            ]);
            break;

        case 'getDashboardStats':
            // PERBAIKAN KEAMANAN & PERFORMA: agregasi langsung di SQL (tanpa memuat seluruh tabel ke PHP)
            requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $filterJenis = trim($input['jenis'] ?? '');

            $sAgg = $pdo->query("SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN COALESCE(status_siswa, 'aktif') = 'aktif' THEN 1 ELSE 0 END), 0) AS aktif FROM siswa")->fetch();
            $totalSiswa = (int)($sAgg['total'] ?? 0);
            $siswaAktif = (int)($sAgg['aktif'] ?? 0);

            $billWhere = $filterJenis !== '' ? ' WHERE jenis_tagihan = ?' : '';
            $billParams = $filterJenis !== '' ? [$filterJenis] : [];
            $bStmt = $pdo->prepare("SELECT
                COALESCE(SUM(nominal), 0) AS total_tagihan,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(status)) = 'belum lunas' THEN 1 ELSE 0 END), 0) AS belum_count,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(status)) = 'belum lunas' THEN nominal ELSE 0 END), 0) AS total_belum,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(status)) = 'lunas' THEN nominal ELSE 0 END), 0) AS total_terbayar,
                COUNT(DISTINCT siswa_id) AS siswa_total,
                COUNT(DISTINCT CASE WHEN LOWER(TRIM(status)) = 'belum lunas' THEN siswa_id END) AS siswa_belum
                FROM tagihan" . $billWhere);
            $bStmt->execute($billParams);
            $bAgg = $bStmt->fetch();

            $totalTagihan = (float)($bAgg['total_tagihan'] ?? 0);
            $belumLunasCount = (int)($bAgg['belum_count'] ?? 0);
            $totalBelumLunas = (float)($bAgg['total_belum'] ?? 0);
            $totalTerbayar = (float)($bAgg['total_terbayar'] ?? 0);
            $siswaTotalTagihan = (int)($bAgg['siswa_total'] ?? 0);
            $siswaBelumBayarCount = (int)($bAgg['siswa_belum'] ?? 0);
            $siswaSudahBayarCount = max(0, $siswaTotalTagihan - $siswaBelumBayarCount);

            $ovSql = "SELECT s.id AS siswaId, t.id AS billId, COALESCE(s.nama, '') AS nama, COALESCE(s.nisn, '') AS nisn,
                COALESCE(s.kelas, '') AS kelas, COALESCE(NULLIF(s.no_hp, ''), '') AS telp,
                t.jenis_tagihan AS jenis, t.nominal, DATEDIFF(CURDATE(), t.jatuh_tempo) AS terlambat
                FROM tagihan t
                INNER JOIN siswa s ON s.id = t.siswa_id
                WHERE LOWER(TRIM(t.status)) = 'belum lunas' AND DATEDIFF(CURDATE(), t.jatuh_tempo) > 7"
                . ($filterJenis !== '' ? ' AND t.jenis_tagihan = ?' : '')
                . " ORDER BY terlambat DESC LIMIT 10";
            $ovStmt = $pdo->prepare($ovSql);
            $ovStmt->execute($billParams);
            $limitedOverdue = array_map(function($r) {
                return [
                    'siswaId' => (string)$r['siswaId'],
                    'billId' => (string)$r['billId'],
                    'nama' => $r['nama'],
                    'nisn' => $r['nisn'],
                    'kelas' => $r['kelas'],
                    'telp' => $r['telp'],
                    'jenis' => $r['jenis'],
                    'nominal' => (float)$r['nominal'],
                    'terlambat' => (int)$r['terlambat'],
                ];
            }, $ovStmt->fetchAll());

            $tAgg = $pdo->query("SELECT
                COUNT(*) AS total_trx,
                COALESCE(SUM(CASE WHEN YEAR(tanggal) = YEAR(CURDATE()) AND MONTH(tanggal) = MONTH(CURDATE()) THEN nominal ELSE 0 END), 0) AS trx_bulan_ini,
                COALESCE(SUM(CASE WHEN YEAR(tanggal) = YEAR(CURDATE()) AND MONTH(tanggal) = MONTH(CURDATE()) THEN 1 ELSE 0 END), 0) AS trx_count_bulan_ini
                FROM transaksi")->fetch();
            $jumlahTransaksi = (int)($tAgg['total_trx'] ?? 0);
            $trxBulanIni = (float)($tAgg['trx_bulan_ini'] ?? 0);
            $trxCountBulanIni = (int)($tAgg['trx_count_bulan_ini'] ?? 0);

            $jenisTagihanSet = [];
            $masterJenisRows = $pdo->query('SELECT DISTINCT nama_tagihan FROM master_tagihan ORDER BY nama_tagihan ASC')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($masterJenisRows as $mj) {
                if ($mj !== null && trim((string)$mj) !== '') $jenisTagihanSet[trim($mj)] = true;
            }
            $tagihanJenisRows = $pdo->query('SELECT DISTINCT jenis_tagihan FROM tagihan')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tagihanJenisRows as $tj) {
                if ($tj !== null && trim((string)$tj) !== '') $jenisTagihanSet[trim($tj)] = true;
            }

            sendJson([
                'success' => true,
                'totalSiswa' => $totalSiswa,
                'siswaAktif' => $siswaAktif,
                'siswaTidakAktif' => $totalSiswa - $siswaAktif,
                'totalTagihan' => $totalTagihan,
                'totalBelumLunas' => $totalBelumLunas,
                'belumLunasCount' => $belumLunasCount,
                'siswaBelumBayar' => $siswaBelumBayarCount,
                'siswaTotalTagihan' => $siswaTotalTagihan,
                'siswaSudahBayarCount' => $siswaSudahBayarCount,
                'totalTerbayar' => $totalTerbayar,
                'jumlahTransaksi' => $jumlahTransaksi,
                'trxBulanIni' => $trxBulanIni,
                'trxCountBulanIni' => $trxCountBulanIni,
                'overdueStudents' => $limitedOverdue,
                'jenisFilter' => $filterJenis,
                'jenisTagihanOptions' => array_keys($jenisTagihanSet),
            ]);
            break;

        // ==========================================
        // TABUNGAN SISWA (Bendahara, Admin, Siswa)
        // ==========================================
        case 'getTabunganList':
            $sess = $currentSession ?? requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $rows = $pdo->query(
                "SELECT t.id AS tab_id, t.saldo, t.created_at,
                        s.id AS siswa_id, s.nama AS nama_siswa, s.nisn, s.kelas, s.status_siswa
                 FROM siswa s
                 LEFT JOIN tabungan t ON t.siswa_id = s.id
                 WHERE s.status_siswa IN ('aktif', 'alumni')
                 ORDER BY s.status_siswa ASC, s.nama ASC"
            )->fetchAll();
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id' => $r['tab_id'] ? (string)$r['tab_id'] : '',
                    'siswaId' => (string)$r['siswa_id'],
                    'nisn' => $r['nisn'] ?? '',
                    'namaSiswa' => $r['nama_siswa'] ?? '',
                    'kelas' => $r['kelas'] ?? '',
                    'saldo' => (float)($r['saldo'] ?? 0),
                    'punyaTabungan' => $r['tab_id'] ? 1 : 0,
                    'createdAt' => $r['created_at'] ?? '',
                    'statusSiswa' => $r['status_siswa'] ?? 'aktif',
                ];
            }
            sendJson(['success' => true, 'data' => $out]);
            break;

        case 'getTabunganSaya':
            $sess = $currentSession ?? requireAuth($pdo, $input, ['siswa']);
            $stmt = $pdo->prepare("SELECT id FROM siswa WHERE nisn = ?");
            $stmt->execute([$sess['identifier']]);
            $sRow = $stmt->fetch();
            if (!$sRow) sendJson(['success' => false, 'message' => 'Data siswa tidak ditemukan']);
            $siswaId = (string)$sRow['id'];
            $tab = $pdo->prepare("SELECT * FROM tabungan WHERE siswa_id = ?");
            $tab->execute([$siswaId]);
            $tRow = $tab->fetch();
            $saldo = $tRow ? (float)$tRow['saldo'] : 0;
            $trx = $pdo->prepare(
                "SELECT * FROM tabungan_transaksi tt
                 JOIN tabungan t ON t.id = tt.tabungan_id
                 WHERE t.siswa_id = ? ORDER BY tt.tanggal DESC, tt.id DESC LIMIT 200"
            );
            $trx->execute([$siswaId]);
            $list = [];
            foreach ($trx->fetchAll() as $r) {
                $list[] = [
                    'id' => (string)$r['id'],
                    'tipe' => $r['tipe'],
                    'nominal' => (float)$r['nominal'],
                    'keterangan' => $r['keterangan'] ?? '',
                    'tanggal' => $r['tanggal'] ?? '',
                    'petugas' => $r['petugas'] ?? '',
                ];
            }
            sendJson(['success' => true, 'saldo' => $saldo, 'transaksi' => $list]);
            break;

        case 'tabunganTransaksi':
            $sess = $currentSession ?? requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $siswaId = trim($input['siswaId'] ?? '');
            $tipe = ($input['tipe'] ?? 'setor') === 'tarik' ? 'tarik' : 'setor';
            $nominal = (float)($input['nominal'] ?? 0);
            $keterangan = trim($input['keterangan'] ?? '');
            if ($siswaId === '' || $nominal <= 0) {
                sendJson(['success' => false, 'message' => 'Data tidak lengkap']);
            }
            // Ambil nama petugas (username role aktif)
            $petugas = $sess['identifier'] ?? '';
            $trxId = 'TBT' . date('YmdHis') . bin2hex(random_bytes(4));
            $saldoBaru = 0;
            $pdo->beginTransaction();
            try {
                // Pastikan baris tabungan ada tanpa race condition, lalu kunci baris dengan FOR UPDATE
                $initTid = 'TBN' . date('YmdHis') . bin2hex(random_bytes(4));
                $pdo->prepare("INSERT IGNORE INTO tabungan (id, siswa_id, saldo) VALUES (?, ?, 0)")
                    ->execute([$initTid, $siswaId]);

                $stmt = $pdo->prepare("SELECT id, saldo FROM tabungan WHERE siswa_id = ? FOR UPDATE");
                $stmt->execute([$siswaId]);
                $tRow = $stmt->fetch();
                if (!$tRow) {
                    $pdo->rollBack();
                    sendJson(['success' => false, 'message' => 'Akun tabungan tidak ditemukan']);
                }
                $tid = $tRow['id'];
                $saldoLama = (float)$tRow['saldo'];
                if ($tipe === 'tarik' && $nominal > $saldoLama) {
                    $pdo->rollBack();
                    sendJson(['success' => false, 'message' => 'Saldo tidak mencukupi']);
                }
                if ($tipe === 'tarik') {
                    $upd = $pdo->prepare("UPDATE tabungan SET saldo = saldo - ? WHERE id = ? AND saldo >= ?");
                    $upd->execute([$nominal, $tid, $nominal]);
                    if ($upd->rowCount() === 0) {
                        $pdo->rollBack();
                        sendJson(['success' => false, 'message' => 'Saldo tidak mencukupi']);
                    }
                    $saldoBaru = $saldoLama - $nominal;
                } else {
                    $pdo->prepare("UPDATE tabungan SET saldo = saldo + ? WHERE id = ?")
                        ->execute([$nominal, $tid]);
                    $saldoBaru = $saldoLama + $nominal;
                }
                $pdo->prepare("INSERT INTO tabungan_transaksi (id, tabungan_id, tipe, nominal, keterangan, petugas) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$trxId, $tid, $tipe, $nominal, $keterangan, $petugas]);
                $pdo->commit();
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                sendJson(['success' => false, 'message' => 'Gagal simpan transaksi']);
            }
            try {
                $stTabNisn = $pdo->prepare("SELECT nisn FROM siswa WHERE id = ? LIMIT 1");
                $stTabNisn->execute([$siswaId]);
                $tabNisn = trim((string)($stTabNisn->fetchColumn() ?: ''));
                if ($tabNisn !== '') {
                    $nomTabFmt = number_format((float)$nominal, 0, ',', '.');
                    $saldoTabFmt = number_format((float)$saldoBaru, 0, ',', '.');
                    $judulTab = ($tipe === 'tarik') ? 'Penarikan Tabungan Berhasil' : 'Setoran Tabungan Berhasil';
                    $aksiTab = ($tipe === 'tarik') ? 'penarikan' : 'setoran';
                    createNotification(
                        $pdo,
                        'user',
                        $tabNisn,
                        'tabungan',
                        $judulTab,
                        "Transaksi {$aksiTab} tabungan sebesar Rp {$nomTabFmt} telah berhasil. Saldo Anda saat ini: Rp {$saldoTabFmt}.",
                        'Bendahara'
                    );
                }
            } catch (Exception $e) {}
            sendJson(['success' => true, 'saldo' => $saldoBaru]);
            break;

        case 'getTabunganRiwayat':
            $sess = $currentSession ?? requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $siswaId = trim($input['siswaId'] ?? '');
            if ($siswaId === '') sendJson(['success' => false, 'message' => 'Data tidak lengkap']);
            $stmt = $pdo->prepare(
                "SELECT tt.id, tt.tipe, tt.nominal, tt.keterangan, tt.petugas, tt.tanggal,
                        s.nama AS nama_siswa, s.nisn, s.kelas, t.saldo
                 FROM tabungan_transaksi tt
                 JOIN tabungan t ON t.id = tt.tabungan_id
                 JOIN siswa s ON s.id = t.siswa_id
                 WHERE t.siswa_id = ?
                 ORDER BY tt.tanggal DESC, tt.id DESC"
            );
            $stmt->execute([$siswaId]);
            $list = [];
            foreach ($stmt->fetchAll() as $r) {
                $list[] = [
                    'id' => (string)$r['id'],
                    'tipe' => $r['tipe'],
                    'nominal' => (float)$r['nominal'],
                    'keterangan' => $r['keterangan'] ?? '',
                    'petugas' => $r['petugas'] ?? '',
                    'tanggal' => $r['tanggal'] ?? '',
                    'namaSiswa' => $r['nama_siswa'] ?? '',
                    'nisn' => $r['nisn'] ?? '',
                    'kelas' => $r['kelas'] ?? '',
                    'saldo' => (float)($r['saldo'] ?? 0),
                ];
            }
            sendJson(['success' => true, 'data' => $list]);
            break;

        case 'hapusTabungan':
            $sess = $currentSession ?? requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $siswaId = trim($input['siswaId'] ?? '');
            if ($siswaId === '') sendJson(['success' => false, 'message' => 'Data tidak lengkap']);
            $stmt = $pdo->prepare("SELECT id FROM tabungan WHERE siswa_id = ?");
            $stmt->execute([$siswaId]);
            $tRow = $stmt->fetch();
            if (!$tRow) sendJson(['success' => false, 'message' => 'Tabungan tidak ditemukan']);
            $pdo->beginTransaction();
            try {
                $pdo->prepare("DELETE FROM tabungan_transaksi WHERE tabungan_id = ?")->execute([$tRow['id']]);
                $pdo->prepare("DELETE FROM tabungan WHERE id = ?")->execute([$tRow['id']]);
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                sendJson(['success' => false, 'message' => 'Gagal menghapus tabungan']);
            }
            sendJson(['success' => true, 'message' => 'Tabungan & riwayat transaksi dihapus']);
            break;

        case 'hapusTabunganMasal':
            $sess = $currentSession ?? requireAuth($pdo, $input, ['admin', 'kepsek', 'bendahara']);
            $ids = $input['siswaIds'] ?? [];
            if (!is_array($ids) || !count($ids)) sendJson(['success' => false, 'message' => 'Tidak ada data dipilih']);
            $ids = array_values(array_unique(array_map('strval', $ids)));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $pdo->beginTransaction();
            try {
                // Ambil semua tabungan id utk siswa tsb
                $stmt = $pdo->prepare("SELECT id FROM tabungan WHERE siswa_id IN ($placeholders)");
                $stmt->execute($ids);
                $tabIds = array_map(function ($r) { return $r['id']; }, $stmt->fetchAll());
                if ($tabIds) {
                    $ph2 = implode(',', array_fill(0, count($tabIds), '?'));
                    $pdo->prepare("DELETE FROM tabungan_transaksi WHERE tabungan_id IN ($ph2)")->execute($tabIds);
                    $pdo->prepare("DELETE FROM tabungan WHERE id IN ($ph2)")->execute($tabIds);
                }
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                sendJson(['success' => false, 'message' => 'Gagal menghapus tabungan masal']);
            }
            sendJson(['success' => true, 'message' => count($ids) . ' tabungan dihapus']);
            break;

}
