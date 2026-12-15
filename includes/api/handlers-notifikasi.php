<?php
ensureNotifikasiTable($pdo);

switch ($action) {
        case 'getNotifikasiSaya':
            $sessN = $currentSession ?? requireAuth($pdo, $input);
            $roleN = $sessN['role'] ?? '';
            $identN = trim((string)($sessN['identifier'] ?? ''));

            if ($roleN === 'siswa' && $identN !== '') {
                syncDueSppNotifications($pdo, $identN);
            }

            $userKeys = [$identN];
            if (!in_array($roleN, ['siswa', 'alumni'], true)) {
                try {
                    $stU = $pdo->prepare("SELECT username, nip FROM users WHERE username = ? OR nip = ? LIMIT 1");
                    $stU->execute([$identN, $identN]);
                    if ($uRow = $stU->fetch()) {
                        if (!empty($uRow['username'])) $userKeys[] = trim((string)$uRow['username']);
                        if (!empty($uRow['nip'])) $userKeys[] = trim((string)$uRow['nip']);
                    }
                } catch (Throwable $e) {}
            }
            $userKeys = array_values(array_unique(array_filter($userKeys)));
            $readKey = $roleN . ':' . $identN;

            $inUser = implode(',', array_fill(0, count($userKeys), '?'));
            $params = array_merge([$readKey, $roleN], $userKeys);

            $sql = "SELECT n.id, n.target_type, n.target_identifier, n.kategori, n.judul, n.pesan, n.pengirim, n.created_at,
                           (nb.notif_id IS NOT NULL) AS is_read
                    FROM notifikasi n
                    LEFT JOIN notifikasi_baca nb ON nb.notif_id = n.id AND nb.user_key = ?
                    WHERE (n.target_type = 'all')
                       OR (n.target_type = 'role' AND n.target_identifier = ?)
                       OR (n.target_type = 'user' AND n.target_identifier IN ($inUser))
                    ORDER BY n.created_at DESC, n.id DESC
                    LIMIT 100";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $unread = 0;
            $data = array_map(function($r) use (&$unread) {
                $isRead = (bool)$r['is_read'];
                if (!$isRead) $unread++;
                return [
                    'id' => (int)$r['id'],
                    'kategori' => $r['kategori'],
                    'judul' => $r['judul'],
                    'pesan' => $r['pesan'],
                    'pengirim' => $r['pengirim'],
                    'isRead' => $isRead,
                    'createdAt' => $r['created_at'],
                ];
            }, $rows);

            sendJson(['success' => true, 'data' => $data, 'unreadCount' => $unread]);
            break;

        case 'markNotifikasiRead':
            $sessR = $currentSession ?? requireAuth($pdo, $input);
            $roleR = $sessR['role'] ?? '';
            $identR = trim((string)($sessR['identifier'] ?? ''));
            $readKey = $roleR . ':' . $identR;
            $notifId = $input['id'] ?? 'all';

            if ($notifId === 'all' || $notifId === '' || $notifId === null) {
                $userKeys = [$identR];
                if (!in_array($roleR, ['siswa', 'alumni'], true)) {
                    try {
                        $stU = $pdo->prepare("SELECT username, nip FROM users WHERE username = ? OR nip = ? LIMIT 1");
                        $stU->execute([$identR, $identR]);
                        if ($uRow = $stU->fetch()) {
                            if (!empty($uRow['username'])) $userKeys[] = trim((string)$uRow['username']);
                            if (!empty($uRow['nip'])) $userKeys[] = trim((string)$uRow['nip']);
                        }
                    } catch (Throwable $e) {}
                }
                $userKeys = array_values(array_unique(array_filter($userKeys)));
                $inUser = implode(',', array_fill(0, count($userKeys), '?'));
                $params = array_merge([$readKey, $roleR], $userKeys);
                $ins = $pdo->prepare("INSERT IGNORE INTO notifikasi_baca (notif_id, user_key)
                    SELECT id, ? FROM notifikasi
                    WHERE (target_type = 'all')
                       OR (target_type = 'role' AND target_identifier = ?)
                       OR (target_type = 'user' AND target_identifier IN ($inUser))");
                $ins->execute($params);
            } else {
                $idInt = (int)$notifId;
                if ($idInt > 0) {
                    $ins = $pdo->prepare("INSERT IGNORE INTO notifikasi_baca (notif_id, user_key) VALUES (?, ?)");
                    $ins->execute([$idInt, $readKey]);
                }
            }
            sendJson(['success' => true]);
            break;

        case 'sendPesanNotifikasi':
            $sessP = $currentSession ?? requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
            $targetType = trim((string)($input['targetType'] ?? 'all'));
            $targetIdent = trim((string)($input['targetIdentifier'] ?? ''));
            $judul = trim((string)($input['judul'] ?? ''));
            $pesan = trim((string)($input['pesan'] ?? ''));

            if ($judul === '' || $pesan === '') {
                sendJson(['success' => false, 'message' => 'Judul dan isi pesan wajib diisi.']);
            }
            if (!in_array($targetType, ['all', 'role', 'user'], true)) {
                sendJson(['success' => false, 'message' => 'Target penerima tidak valid.']);
            }
            if ($targetType !== 'all' && $targetIdent === '') {
                sendJson(['success' => false, 'message' => 'Pilih penerima atau role tujuan.']);
            }
            $pengirim = 'Admin (' . ($sessP['identifier'] ?? 'admin') . ')';
            createNotification($pdo, $targetType, $targetType === 'all' ? null : $targetIdent, 'pesan', $judul, $pesan, $pengirim);
            sendJson(['success' => true, 'message' => 'Pesan berhasil dikirim ke notifikasi pengguna.']);
            break;

        case 'getPesanTerkirim':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
            $stmt = $pdo->query("SELECT id, target_type, target_identifier, judul, pesan, pengirim, created_at
                FROM notifikasi WHERE kategori = 'pesan' ORDER BY created_at DESC, id DESC LIMIT 50");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            sendJson(['success' => true, 'data' => $rows]);
            break;

        case 'getNotifikasiRecipients':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
            $users = [];
            try {
                $st1 = $pdo->query("SELECT username, COALESCE(NULLIF(nama, ''), username) AS nama, role, COALESCE(nip, '') AS nip FROM users ORDER BY role ASC, nama ASC");
                foreach ($st1->fetchAll(PDO::FETCH_ASSOC) as $u) {
                    $users[] = [
                        'id' => $u['username'],
                        'label' => $u['nama'] . ' (' . strtoupper($u['role']) . ($u['nip'] ? ' · ' . $u['nip'] : '') . ')'
                    ];
                }
            } catch (Throwable $e) {}
            try {
                $st2 = $pdo->query("SELECT nisn, nama, kelas FROM siswa WHERE status_siswa = 'aktif' ORDER BY kelas ASC, nama ASC");
                foreach ($st2->fetchAll(PDO::FETCH_ASSOC) as $s) {
                    $users[] = [
                        'id' => $s['nisn'],
                        'label' => $s['nama'] . ' (SISWA ' . $s['kelas'] . ' · ' . $s['nisn'] . ')'
                    ];
                }
            } catch (Throwable $e) {}
            sendJson(['success' => true, 'data' => $users]);
            break;
}
