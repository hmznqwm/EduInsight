<?php
$managedRoles = ['admin', 'bendahara', 'kepsek', 'sekretaris', 'pencatat', 'inventaris'];
switch ($action) {
        case 'getGuruList':
            // PERBAIKAN KEAMANAN: hanya user terautentikasi
            requireAuth($pdo, $input, ['admin', 'guru', 'walikelas']);
            $stmt = $pdo->query("
                SELECT u.username, u.role, u.kelas, u.nip, u.kelas_wali,
                       COALESCE(pg.nama_guru, u.username) AS nama
                FROM users u
                LEFT JOIN profil_guru pg ON pg.nip = u.nip
                ORDER BY u.role ASC, u.username ASC
            ");
            $rows = $stmt->fetchAll();
            $data = array_map(function($r) {
                return [
                    'username'  => $r['username'],
                    'role'      => $r['role'],
                    'kelas'     => $r['kelas'],
                    'kelasWali' => $r['kelas_wali'],
                    'nip'       => $r['nip'],
                    'nama'      => $r['nama'],
                ];
            }, $rows);
            sendJson(['success' => true, 'data' => $data]);
            break;

        case 'getManagedUsers':
            requireAuth($pdo, $input, ['admin']);
            $stmt = $pdo->query("SELECT username, role FROM users WHERE role IN ('admin', 'bendahara', 'kepsek', 'sekretaris', 'pencatat', 'inventaris') ORDER BY role, username");
            sendJson(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'addGuru':
        case 'updateGuru':
            $session = requireAuth($pdo, $input, ['admin']);
            $fields = $input['guruData'] ?? $input;
            $username = trim($fields['username'] ?? '');
            $password = trim($fields['password'] ?? '');
            $role = trim($fields['role'] ?? '');
            $editing = $action === 'updateGuru';
            $oldUsername = trim($fields['oldUsername'] ?? $input['oldUsername'] ?? $username);
            if ($username === '' || !in_array($role, $managedRoles, true) || (!$editing && $password === '')) {
                sendJson(['success' => false, 'message' => 'Isi username, password untuk akun baru, dan pilih role staf yang tersedia.']);
            }

            $pdo->beginTransaction();
            try {
                if ($editing) {
                    $lookup = $pdo->prepare("SELECT id, username, role, password FROM users WHERE username = ? AND role IN ('admin', 'bendahara', 'pencatat') FOR UPDATE");
                    $lookup->execute([$oldUsername]);
                    $previous = $lookup->fetch();
                    if (!$previous || ($previous['username'] === $session['identifier'] &&
                        ($role !== 'admin' || $username !== $previous['username']))) {
                        throw new DomainException('Akun tidak dapat diperbarui dari Manajemen User.');
                    }
                    $hash = $password === '' ? $previous['password'] : password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET username = ?, role = ?, password = ? WHERE id = ?")
                        ->execute([$username, $role, $hash, $previous['id']]);
                    if ($username !== $previous['username'] || $role !== $previous['role'] || $password !== '') {
                        $pdo->prepare("DELETE FROM sessions WHERE identifier = ? AND role IN ('admin', 'bendahara', 'pencatat')")
                            ->execute([$previous['username']]);
                    }
                } else {
                    $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)")
                        ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
                }
                $pdo->commit();
            } catch (DomainException $error) {
                $pdo->rollBack();
                sendJson(['success' => false, 'message' => $error->getMessage()]);
            } catch (PDOException $error) {
                $pdo->rollBack();
                if ($error->getCode() !== '23000') throw $error;
                sendJson(['success' => false, 'message' => 'Username sudah digunakan akun lain.']);
            }
            sendJson(['success' => true, 'message' => $editing ? 'Akun staf diperbarui.' : 'Akun staf dibuat.']);
            break;

        case 'deleteGuru':
        case 'deleteMultipleGuru':
            $session = requireAuth($pdo, $input, ['admin']);
            $ids = $action === 'deleteGuru' ? [$input['username'] ?? ''] : ($input['usernameArray'] ?? $input['ids'] ?? []);
            if (!is_array($ids) || !$ids) sendJson(['success' => false, 'message' => 'Pilih akun staf yang akan dihapus.']);
            $ids = array_values(array_unique(array_map('strval', $ids)));
            if (in_array(strtolower($session['identifier']), array_map('strtolower', $ids), true)) {
                sendJson(['success' => false, 'message' => 'Akun yang sedang dipakai tidak dapat dihapus.']);
            }
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $where = "username IN ($placeholders) AND role IN ('admin', 'bendahara', 'pencatat')";
            $pdo->beginTransaction();
            try {
                $del = $pdo->prepare("DELETE FROM users WHERE $where");
                $del->execute($ids);
                if ($del->rowCount() !== count($ids)) throw new DomainException('Pilihan berisi akun di luar Manajemen User.');
                $pdo->prepare("DELETE FROM sessions WHERE identifier IN ($placeholders) AND role IN ('admin', 'bendahara', 'pencatat')")->execute($ids);
                $pdo->commit();
            } catch (DomainException $error) {
                $pdo->rollBack();
                sendJson(['success' => false, 'message' => $error->getMessage()]);
            } catch (Throwable $error) {
                $pdo->rollBack();
                throw $error;
            }
            sendJson(['success' => true, 'message' => 'Akun staf dihapus.']);
            break;

        case 'getProfilGuruList':
            $stmt = $pdo->query("SELECT * FROM profil_guru ORDER BY nama_guru ASC");
            $rows = $stmt->fetchAll();
            $data = array_map(function($r) {
                return [
                    'nip' => $r['nip'],
                    'nama' => $r['nama_guru'],
                    'namaGuru' => $r['nama_guru'],
                    'mapel' => $r['mata_pelajaran'],
                    'mataPelajaran' => $r['mata_pelajaran'],
                    'noHp' => $r['no_hp'],
                    'email' => $r['email'],
                    'statusKepegawaian' => $r['status_kepegawaian'],
                    'jabatan' => $r['jabatan'],
                    'jenisKelamin' => $r['jenis_kelamin'] ?? null,
                    'tanggalLahir' => $r['tanggal_lahir'] ?? null,
                    'agama' => $r['agama'] ?? null,
                    'alamat' => $r['alamat'] ?? null,
                ];
            }, $rows);
            sendJson(['success' => true, 'data' => $data]);
            break;

        case 'addProfilGuru':
            $g = $input['profilData'] ?? $input;
            $nipBaru  = trim($g['nip'] ?? '');
            $namaBaru = trim($g['nama'] ?? $g['namaGuru'] ?? '');
            $tanggalLahir = $g['tanggalLahir'] ?? null;
            if ($nipBaru === '' || $namaBaru === '' || passwordFromBirthDate($tanggalLahir) === null) {
                sendJson(['success' => false, 'message' => 'Nama, NIP, dan tanggal lahir yang valid wajib diisi.']);
            }
            $emailGuruBaru = strtolower(trim($g['email'] ?? ''));
            if ($emailGuruBaru === $nipBaru) $emailGuruBaru = '';

            // Cek duplikat NIP
            if ($nipBaru !== '') {
                $chkNipG = $pdo->prepare("SELECT id FROM profil_guru WHERE nip = ?");
                $chkNipG->execute([$nipBaru]);
                if ($chkNipG->fetch()) {
                    sendJson(['success' => false, 'message' => 'NIP "' . $nipBaru . '" sudah terdaftar. Gunakan NIP lain.']);
                }
            }

            // Cek duplikat Email guru (hanya jika email diisi)
            if ($emailGuruBaru !== '') {
                $chkEmailG = $pdo->prepare("SELECT id FROM profil_guru WHERE LOWER(email) = ?");
                $chkEmailG->execute([$emailGuruBaru]);
                if ($chkEmailG->fetch()) {
                    sendJson(['success' => false, 'message' => 'Email "' . $emailGuruBaru . '" sudah digunakan oleh guru lain.']);
                }
            }

            $pdo->beginTransaction();
            try {
                $ins = $pdo->prepare("INSERT INTO profil_guru (nip, nama_guru, mata_pelajaran, no_hp, email, status_kepegawaian, jabatan, jenis_kelamin, tanggal_lahir, agama, alamat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([
                    $nipBaru,
                    $namaBaru,
                    $g['mapel'] ?? $g['mataPelajaran'] ?? '',
                    $g['noHp'] ?? '',
                    $emailGuruBaru !== '' ? $emailGuruBaru : null,
                    $g['statusKepegawaian'] ?? '',
                    $g['jabatan'] ?? '',
                    $g['jenisKelamin'] ?? null,
                    $tanggalLahir,
                    $g['agama'] ?? null,
                    $g['alamat'] ?? null,
                ]);
                $akunBaru = createTeacherLogin($pdo, $nipBaru, $namaBaru, $tanggalLahir);
                $mengajar = $g['mengajar'] ?? $g['assignments'] ?? [];
                if (is_array($mengajar) && $mengajar) saveMengajarForNip($pdo, $nipBaru, $mengajar);
                $pdo->commit();
            } catch (Throwable $error) {
                $pdo->rollBack();
                throw $error;
            }
            $msg = 'Profil guru ditambahkan.';
            if ($akunBaru) $msg .= ' Akses login aktif dengan NIP dan tanggal lahir (DDMMYYYY).';
            sendJson(['success' => true, 'message' => $msg, 'akunBaru' => $akunBaru, 'username' => $nipBaru]);
            break;

        case 'updateProfilGuru':
            $g = $input['profilData'] ?? $input;
            $nipLama  = trim($input['oldNip'] ?? $g['oldNip'] ?? $g['nip'] ?? '');
            $nipBaru  = trim($g['nip'] ?? $nipLama);
            $namaBaru = trim($g['nama'] ?? $g['namaGuru'] ?? '');
            $tanggalLahirUpd = !empty($g['tanggalLahir']) ? $g['tanggalLahir'] : null;
            $emailGuruUpd = strtolower(trim($g['email'] ?? ''));

            // Cek duplikat NIP (hanya jika NIP berubah)
            if ($nipBaru !== '' && $nipBaru !== $nipLama) {
                $chkNipUpd = $pdo->prepare("SELECT id FROM profil_guru WHERE nip = ?");
                $chkNipUpd->execute([$nipBaru]);
                if ($chkNipUpd->fetch()) {
                    sendJson(['success' => false, 'message' => 'NIP "' . $nipBaru . '" sudah digunakan oleh guru lain.']);
                }
            }

            // Cek duplikat Email (hanya jika email diisi, kecualikan guru yang sedang diedit)
            if ($emailGuruUpd !== '') {
                $chkEmailUpd = $pdo->prepare("SELECT id FROM profil_guru WHERE LOWER(email) = ? AND nip != ?");
                $chkEmailUpd->execute([$emailGuruUpd, $nipLama]);
                if ($chkEmailUpd->fetch()) {
                    sendJson(['success' => false, 'message' => 'Email "' . $emailGuruUpd . '" sudah digunakan oleh guru lain.']);
                }
            }

            if ($nipBaru === '' || $namaBaru === '' ||
                ($tanggalLahirUpd !== null && passwordFromBirthDate($tanggalLahirUpd) === null)) {
                sendJson(['success' => false, 'message' => 'Lengkapi NIP, nama, dan tanggal lahir dengan format yang valid.']);
            }
            $pdo->beginTransaction();
            try {
                $profile = $pdo->prepare("SELECT tanggal_lahir FROM profil_guru WHERE nip = ? FOR UPDATE");
                $profile->execute([$nipLama]);
                $previous = $profile->fetch();
                if (!$previous) throw new DomainException('Profil guru tidak ditemukan.');
                $account = $pdo->prepare("SELECT id, nip, username, password FROM users WHERE (nip = ? OR (username = ? AND (nip IS NULL OR nip = ''))) AND role IN ('guru', 'walikelas', 'kepsek', 'wakel') FOR UPDATE");
                $account->execute([$nipLama, $nipLama]);
                $teacher = $account->fetch();
                if ($nipBaru !== $nipLama) {
                    $collision = $pdo->prepare("SELECT id FROM users WHERE username = ? OR nip = ?");
                    $collision->execute([$nipBaru, $nipBaru]);
                    if ($collision->fetch()) throw new DomainException('NIP baru sudah digunakan oleh akun lain.');
                    $pdo->prepare("UPDATE guru_mengajar SET nip = ? WHERE nip = ?")->execute([$nipBaru, $nipLama]);
                }
                $upd = $pdo->prepare("UPDATE profil_guru SET nip=?, nama_guru=?, mata_pelajaran=?, no_hp=?, email=?, status_kepegawaian=?, jabatan=?, jenis_kelamin=?, tanggal_lahir=?, agama=?, alamat=? WHERE nip=?");
                $upd->execute([
                    $nipBaru, $namaBaru, $g['mapel'] ?? $g['mataPelajaran'] ?? '', $g['noHp'] ?? '',
                    $emailGuruUpd !== '' ? $emailGuruUpd : null, $g['statusKepegawaian'] ?? '',
                    $g['jabatan'] ?? '', $g['jenisKelamin'] ?? null, $tanggalLahirUpd,
                    $g['agama'] ?? null, $g['alamat'] ?? null, $nipLama
                ]);
                if ($teacher) {
                    $oldDefault = passwordFromBirthDate($previous['tanggal_lahir']);
                    $newDefault = passwordFromBirthDate($tanggalLahirUpd);
                    $hash = $teacher['password'];
                    if ($newDefault !== null && $previous['tanggal_lahir'] !== $tanggalLahirUpd &&
                        (($oldDefault !== null && password_verify($oldDefault, $hash)) ||
                            password_verify($nipLama, $hash) || $hash === $nipLama || $hash === '')) {
                        $hash = password_hash($newDefault, PASSWORD_DEFAULT);
                    }
                    $username = $teacher['username'] === $nipLama ? $nipBaru : $teacher['username'];
                    $pdo->prepare("UPDATE users SET username=?, nip=?, nama=?, password=? WHERE id=?")
                        ->execute([$username, $nipBaru, $namaBaru, $hash, $teacher['id']]);
                    if ($username !== $teacher['username']) {
                        $pdo->prepare("UPDATE kelas_master SET wali_kelas=? WHERE wali_kelas=?")->execute([$username, $teacher['username']]);
                        $pdo->prepare("DELETE FROM sessions WHERE identifier=? AND role IN ('guru', 'walikelas', 'kepsek', 'wakel')")->execute([$teacher['username']]);
                    }
                } elseif ($tanggalLahirUpd !== null) {
                    createTeacherLogin($pdo, $nipBaru, $namaBaru, $tanggalLahirUpd);
                }
                $mengajarUpd = $g['mengajar'] ?? $g['assignments'] ?? null;
                if (is_array($mengajarUpd)) saveMengajarForNip($pdo, $nipBaru, $mengajarUpd);
                $pdo->commit();
            } catch (DomainException $error) {
                $pdo->rollBack();
                sendJson(['success' => false, 'message' => $error->getMessage()]);
            } catch (Throwable $error) {
                $pdo->rollBack();
                throw $error;
            }
            sendJson(['success' => true, 'message' => 'Profil guru diperbarui']);
            break;

        case 'deleteProfilGuru':
            requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
            $nip = $input['nip'] ?? $_GET['nip'] ?? '';
            $del = $pdo->prepare("DELETE FROM profil_guru WHERE nip = ?");
            $del->execute([$nip]);
            // Ikut bersihkan assignment kelas+mapel guru ini
            try { $pdo->prepare("DELETE FROM guru_mengajar WHERE nip = ?")->execute([$nip]); } catch (Exception $e) {}
            // SINKRON: hapus akun users & sesi guru ini (match by nip atau username)
            $pdo->prepare("DELETE FROM users WHERE nip = ? OR username = ?")->execute([$nip, $nip]);
            $pdo->prepare("DELETE FROM sessions WHERE identifier = ?")->execute([$nip]);
            sendJson(['success' => true, 'message' => 'Profil guru dan akun login dihapus']);
            break;

        // ==========================================
        // 3b. GURU MENGAJAR (MULTI KELAS & MULTI MAPEL)
        // Satu guru bisa punya banyak baris (kelas, mata_pelajaran).
        // 'kelas_wali' (homeroom) diatur terpisah lewat setWaliKelas.
        // ==========================================
        case 'getGuruMengajarList':
            $nip = $_GET['nip'] ?? $input['nip'] ?? $input['args'][0] ?? '';
            if ($nip === '') sendJson(['success' => false, 'message' => 'nip wajib diisi']);
            $nip = resolveGuruUsername($pdo, $nip);
            $rows = getMengajarByNip($pdo, $nip);
            $userStmt = $pdo->prepare("SELECT kelas_wali FROM users WHERE username = ? OR nip = ?");
            $userStmt->execute([$nip, $nip]);
            $u = $userStmt->fetch();
            sendJson([
                'success' => true,
                'data' => $rows,
                'kelasWali' => $u['kelas_wali'] ?? ''
            ]);
            break;

        case 'setGuruMengajarList':
            // assignments: [{kelas: 'X-A', mata_pelajaran: 'Matematika'}, ...]
            $nip = $input['nip'] ?? $_GET['nip'] ?? '';
            $assignments = $input['assignments'] ?? $input['args'][1] ?? [];
            if ($nip === '') sendJson(['success' => false, 'message' => 'nip wajib diisi']);
            if (!is_array($assignments)) sendJson(['success' => false, 'message' => 'assignments harus berupa array']);
            $nip = resolveGuruUsername($pdo, $nip);

            try {
                saveMengajarForNip($pdo, $nip, $assignments);
            } catch (Exception $e) {
                error_log('[SIAKAD] setGuruMengajarList gagal: ' . $e->getMessage());
                sendJson(['success' => false, 'message' => APP_IS_LOCAL ? 'Gagal menyimpan: ' . $e->getMessage() : 'Gagal menyimpan penugasan guru. Silakan coba lagi.']);
            }

            sendJson(['success' => true, 'message' => 'Penugasan kelas & mapel guru berhasil disimpan', 'data' => getMengajarByNip($pdo, $nip)]);
            break;

        case 'setKelasWali':
            // Menetapkan/menghapus kelas yang diwalikan (homeroom) seorang guru,
            // TANPA mempengaruhi kelas-kelas lain yang dia ajar (guru_mengajar).
            $nip = $input['nip'] ?? $_GET['nip'] ?? '';
            $kelasWali = trim($input['kelasWali'] ?? $input['kelas_wali'] ?? '');
            if ($nip === '') sendJson(['success' => false, 'message' => 'nip wajib diisi']);
            $nip = resolveGuruUsername($pdo, $nip);

            $pdo->prepare("UPDATE users SET kelas_wali = ? WHERE username = ? OR nip = ?")
                ->execute([$kelasWali !== '' ? $kelasWali : null, $nip, $nip]);

            sendJson(['success' => true, 'message' => $kelasWali !== '' ? "Guru ditetapkan sebagai walikelas $kelasWali" : 'Status walikelas dilepas']);
            break;

        // ==========================================
        // 4. MANAJEMEN KELAS & MAPEL MASTER
        // ==========================================
        case 'syncGuruRoles':
            // Sinkron massal semua role guru berdasarkan kelas_master (wali kelas) dan jadwal (pengajar)
            requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
            // 1. User yang jadi wali kelas → tetap role guru & simpan kelas_wali
            $pdo->exec("
                UPDATE users u
                JOIN kelas_master km ON km.wali_kelas = u.username
                SET u.role = 'guru', u.kelas_wali = km.nama_kelas
                WHERE u.role NOT IN ('admin','kepsek','wakel','pencatat','inventaris','bendahara')
            ");
            // 2. User yang ada di jadwal sebagai pengajar (via profil_guru) → role guru
            $pdo->exec("
                UPDATE users u
                JOIN profil_guru pg ON (u.nip = pg.nip OR u.username = pg.nip)
                JOIN (SELECT DISTINCT nama_guru FROM jadwal WHERE nama_guru IS NOT NULL AND nama_guru != '') j
                     ON TRIM(pg.nama_guru) = TRIM(j.nama_guru)
                SET u.role = 'guru'
                WHERE u.role NOT IN ('admin','kepsek','wakel','pencatat','inventaris','bendahara')
            ");
            sendJson(['success' => true, 'message' => 'Sinkronisasi role guru selesai']);
            break;

        case 'deleteMultipleProfilGuru':
            // PERBAIKAN KEAMANAN: hanya admin / kepala sekolah
            requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
            $nipArray = $input['nipArray'] ?? $input['ids'] ?? [];
            if (!empty($nipArray)) {
                $inQuery = implode(',', array_fill(0, count($nipArray), '?'));
                $del = $pdo->prepare("DELETE FROM profil_guru WHERE nip IN ($inQuery)");
                $del->execute($nipArray);
                // SINKRON: hapus akun users & sesi guru-guru ini
                $pdo->prepare("DELETE FROM users WHERE nip IN ($inQuery) OR username IN ($inQuery)")->execute(array_merge($nipArray, $nipArray));
                $pdo->prepare("DELETE FROM sessions WHERE identifier IN ($inQuery)")->execute($nipArray);
                try {
                    $pdo->prepare("DELETE FROM guru_mengajar WHERE nip IN ($inQuery)")->execute($nipArray);
                } catch (Exception $e) {}
            }
            sendJson(['success' => true, 'message' => 'Profil guru dan akun login berhasil dihapus']);
            break;

        case 'getInfoGuru':
            $row = $currentSession ?? requireAuth($pdo, $input);
            $guru = $pdo->prepare("SELECT * FROM profil_guru WHERE nip = ?");
            $guru->execute([$row['identifier']]);
            $gData = $guru->fetch();
            if ($gData) {
                sendJson(['success' => true, 'data' => [
                    'nip' => $gData['nip'],
                    'nama' => $gData['nama_guru'],
                    'jabatan' => $gData['jabatan'],
                    'mapel' => $gData['mata_pelajaran'],
                    'noHp' => $gData['no_hp'],
                    'email' => $gData['email'],
                    'status' => $gData['status_kepegawaian']
                ]]);
            } else {
                $user = $pdo->prepare("SELECT * FROM users WHERE username = ?");
                $user->execute([$row['identifier']]);
                $uData = $user->fetch();
                sendJson(['success' => true, 'data' => [
                    'nip' => $uData['nip'] ?? '',
                    'nama' => $uData['username'] ?? '',
                    'jabatan' => $uData['role'] ?? '',
                    'mapel' => '',
                    'noHp' => '',
                    'email' => '',
                    'status' => ''
                ]]);
            }
            break;

        case 'getProfilSaya':
            // Profil lengkap user yang sedang login (siswa/alumni dari tabel siswa; pegawai dari profil_guru + users)
            $sessPs = requireAuth($pdo, $input);
            $identPs = $sessPs['identifier'];
            if (in_array($sessPs['role'], ['siswa', 'alumni'], true)) {
                $rPs = resolveSiswaByNisn($pdo, $identPs);
                if (!$rPs) {
                    sendJson(['success' => false, 'message' => 'Biodata siswa tidak ditemukan']);
                    break;
                }
                sendJson(['success' => true, 'data' => [
                    'nisn' => $rPs['nisn'] ?? $identPs,
                    'nama' => $rPs['nama'] ?? '',
                    'kelas' => $rPs['kelas'] ?? '',
                    'statusSiswa' => $rPs['status_siswa'] ?? ($sessPs['role'] === 'alumni' ? 'alumni' : 'aktif'),
                    'jenisKelamin' => $rPs['jenis_kelamin'] ?? '',
                    'tempatLahir' => $rPs['tempat_lahir'] ?? '',
                    'tanggalLahir' => $rPs['tanggal_lahir'] ?? '',
                    'agama' => $rPs['agama'] ?? '',
                    'alamat' => $rPs['alamat'] ?? '',
                    'namaAyah' => $rPs['nama_ayah'] ?? '',
                    'namaIbu' => $rPs['nama_ibu'] ?? '',
                    'noHp' => $rPs['no_hp'] ?? '',
                    'email' => $rPs['email'] ?? '',
                    'foto' => $rPs['foto'] ?? null,
                    'username' => $rPs['nisn'] ?? $identPs,
                    'role' => $sessPs['role']
                ]]);
                break;
            }
            foreach (['profil_guru', 'users'] as $tblFoto) {
                try {
                    if (!$pdo->query("SHOW COLUMNS FROM `$tblFoto` LIKE 'foto'")->fetch()) {
                        $pdo->exec("ALTER TABLE `$tblFoto` ADD COLUMN `foto` LONGTEXT DEFAULT NULL");
                    }
                } catch (Throwable $e) {}
            }
            // Resolve akun user dulu (username & nip bisa berbeda)
            $stPsU = $pdo->prepare("SELECT username, role, kelas_wali, nip, nama, foto FROM users WHERE username = ? OR nip = ? LIMIT 1");
            $stPsU->execute([$identPs, $identPs]);
            $uPs = $stPsU->fetch();
            $nipPs = $uPs['nip'] ?? $identPs;
            $stPs = $pdo->prepare("SELECT * FROM profil_guru WHERE nip = ? OR REPLACE(nip, ' ', '') = ? OR REPLACE(nip, ' ', '') = ?");
            $stPs->execute([$nipPs, $nipPs, $identPs]);
            $pPs = $stPs->fetch();
            // Fallback nama dari users jika profil_guru tidak ditemukan
            $namaPs = $pPs['nama_guru'] ?? ($uPs['nama'] ?? ($uPs['username'] ?? ''));
            $fotoPs = (!empty($pPs['foto']) ? $pPs['foto'] : ($uPs['foto'] ?? null));
            sendJson(['success' => true, 'data' => [
                'nip' => $pPs['nip'] ?? $nipPs,
                'nama' => $namaPs,
                'jabatan' => $pPs['jabatan'] ?? '',
                'mapel' => $pPs['mata_pelajaran'] ?? '',
                'noHp' => $pPs['no_hp'] ?? '',
                'email' => $pPs['email'] ?? '',
                'statusKepegawaian' => $pPs['status_kepegawaian'] ?? '',
                'jenisKelamin' => $pPs['jenis_kelamin'] ?? '',
                'tanggalLahir' => $pPs['tanggal_lahir'] ?? '',
                'agama' => $pPs['agama'] ?? '',
                'alamat' => $pPs['alamat'] ?? '',
                'foto' => $fotoPs,
                'username' => $uPs['username'] ?? $identPs,
                'role' => $sessPs['role'],
                'kelasWali' => $uPs['kelas_wali'] ?? ''
            ]]);
            break;

        case 'updateFotoPegawai':
            $sessFp = requireAuth($pdo, $input);
            $identFp = $sessFp['identifier'];
            $foto = $input['foto'] ?? '';
            if (!$foto) {
                sendJson(['success' => false, 'message' => 'Foto wajib diisi']);
                break;
            }
            if (!preg_match('#^data:image/(jpeg|png|webp);base64,#i', $foto)) {
                sendJson(['success' => false, 'message' => 'Format foto tidak valid. Gunakan JPG/PNG/WebP.']);
                break;
            }
            $raw = base64_decode(preg_replace('#^data:image/[a-z]+;base64,#i', '', $foto));
            if ($raw === false || strlen($raw) > 2 * 1024 * 1024) {
                sendJson(['success' => false, 'message' => 'Ukuran foto maksimal 2MB.']);
                break;
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detectedFotoMime = $finfo->buffer($raw);
            if (!in_array($detectedFotoMime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                sendJson(['success' => false, 'message' => 'Format foto tidak valid. Hanya JPG/PNG/WebP.']);
                break;
            }
            foreach (['profil_guru', 'users'] as $tblFoto) {
                try {
                    if (!$pdo->query("SHOW COLUMNS FROM `$tblFoto` LIKE 'foto'")->fetch()) {
                        $pdo->exec("ALTER TABLE `$tblFoto` ADD COLUMN `foto` LONGTEXT DEFAULT NULL");
                    }
                } catch (Throwable $e) {}
            }

            $rootDir = dirname(__DIR__, 2);
            $fotoDir = $rootDir . '/uploads/foto';
            if (!is_dir($fotoDir)) { @mkdir($fotoDir, 0775, true); }
            $fotoExt = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$detectedFotoMime];
            $fotoPath = 'uploads/foto/' . bin2hex(random_bytes(12)) . '.' . $fotoExt;
            if (file_put_contents($rootDir . '/' . $fotoPath, $raw) === false) {
                sendJson(['success' => false, 'message' => 'Gagal menyimpan foto, coba lagi.']);
                break;
            }

            $stFpU = $pdo->prepare("SELECT username, nip, foto FROM users WHERE username = ? OR nip = ? LIMIT 1");
            $stFpU->execute([$identFp, $identFp]);
            $uFp = $stFpU->fetch();
            $nipFp = $uFp['nip'] ?? $identFp;

            $stFpG = $pdo->prepare("SELECT nip, foto FROM profil_guru WHERE nip = ? OR REPLACE(nip, ' ', '') = ? OR REPLACE(nip, ' ', '') = ? LIMIT 1");
            $stFpG->execute([$nipFp, $nipFp, $identFp]);
            $pFp = $stFpG->fetch();

            foreach ([$uFp['foto'] ?? '', $pFp['foto'] ?? ''] as $oldFoto) {
                if ($oldFoto && strpos($oldFoto, 'uploads/') === 0) {
                    $oldPath = $rootDir . '/' . $oldFoto;
                    if (file_exists($oldPath)) { @unlink($oldPath); }
                }
            }

            $updU = $pdo->prepare("UPDATE users SET foto = ? WHERE username = ? OR nip = ?");
            $updU->execute([$fotoPath, $identFp, $identFp]);
            if ($pFp) {
                $updG = $pdo->prepare("UPDATE profil_guru SET foto = ? WHERE nip = ?");
                $updG->execute([$fotoPath, $pFp['nip']]);
            }
            sendJson(['success' => true, 'foto' => $fotoPath]);
            break;

        case 'getJadwalMengajarSaya':
            // Jadwal mengajar guru yang sedang login (dicocokkan lewat nama di tabel jadwal).
            // Format data sama dengan getJadwalList agar tampilannya konsisten.
            $sessJm = requireAuth($pdo, $input);
            $identJm = $sessJm['identifier'];
            $namaJm = null;
            $stJmU = $pdo->prepare("SELECT nip, nama FROM users WHERE username = ? OR nip = ? LIMIT 1");
            $stJmU->execute([$identJm, $identJm]);
            $uJm = $stJmU->fetch();
            $stJm = $pdo->prepare("SELECT nama_guru FROM profil_guru WHERE nip = ? OR REPLACE(nip, ' ', '') = ?");
            $stJm->execute([$uJm['nip'] ?? $identJm, $identJm]);
            $namaJm = $stJm->fetchColumn();
            if (!$namaJm) $namaJm = $uJm['nama'] ?? null;
            if (!$namaJm || trim($namaJm) === '') sendJson(['success' => true, 'data' => []]);
            $stmtJm = $pdo->prepare("
                SELECT hari, kelas, mata_pelajaran, jam_ke, waktu, nama_guru
                FROM jadwal
                WHERE TRIM(LOWER(nama_guru)) = TRIM(LOWER(?))
                ORDER BY FIELD(LOWER(hari), 'senin','selasa','rabu','kamis','jumat','sabtu','minggu'), jam_ke ASC, waktu ASC
            ");
            $stmtJm->execute([trim($namaJm)]);
            $dataJm = array_map(function($r) {
                $waktuArrJm = array_map('trim', explode('-', $r['waktu'] ?? ''));
                return [
                    'hari' => $r['hari'],
                    'kelas' => $r['kelas'],
                    'mapel' => $r['mata_pelajaran'],
                    'mata_pelajaran' => $r['mata_pelajaran'],
                    'pengajar' => $r['nama_guru'],
                    'jamKe' => $r['jam_ke'],
                    'jam_ke' => $r['jam_ke'],
                    'waktu' => $r['waktu'],
                    'jam_mulai' => $waktuArrJm[0] ?? ($r['waktu'] ?? '-'),
                    'jam_selesai' => $waktuArrJm[1] ?? '-'
                ];
            }, $stmtJm->fetchAll());
            sendJson(['success' => true, 'data' => $dataJm]);
            break;

        case 'getGuruForScanCache':
            $stmt = $pdo->query("SELECT nip, nama_guru, jabatan FROM profil_guru ORDER BY nama_guru ASC");
            $rows = $stmt->fetchAll();
            $data = array_map(function($r) {
                return ['nip' => $r['nip'], 'nama' => $r['nama_guru'], 'jabatan' => $r['jabatan'] ?? ''];
            }, $rows);
            sendJson(['success' => true, 'data' => $data]);
            break;

        case 'importGuruBulk':
            requireAuth($pdo, $input, ['admin']);
            $rows = $input['data'] ?? $input['formattedData'] ?? [];
            $insert = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $added = $skipped = 0;
            foreach ($rows as $row) {
                $username = trim($row['username'] ?? $row['Username'] ?? '');
                $password = trim($row['password'] ?? $row['Password'] ?? '');
                $role = strtolower(trim($row['role'] ?? $row['Role'] ?? ''));
                if ($username === '' || $password === '' || !in_array($role, $managedRoles, true)) {
                    $skipped++;
                    continue;
                }
                try {
                    $insert->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
                    $added++;
                } catch (PDOException $error) {
                    if ($error->getCode() !== '23000') throw $error;
                    $skipped++;
                }
            }
            sendJson(['success' => true, 'message' => "Import selesai: $added ditambahkan, $skipped dilewati", 'added' => $added, 'skipped' => $skipped]);
            break;

        case 'importProfilGuruBulk':
            // PERBAIKAN KEAMANAN: hanya admin / kepala sekolah
            requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris']);
            $dataArr = $input['data'] ?? $input['formattedData'] ?? [];
            $added = 0; $skipped = 0; $akunDibuat = 0;
            $chk = $pdo->prepare("SELECT id FROM profil_guru WHERE nip = ?");
            $chkEG = $pdo->prepare("SELECT id FROM profil_guru WHERE LOWER(email) = ?");
            $ins = $pdo->prepare("INSERT INTO profil_guru (nip, nama_guru, mata_pelajaran, no_hp, email, status_kepegawaian, jabatan, jenis_kelamin, tanggal_lahir, agama, alamat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($dataArr as $g) {
                $nip = trim($g['nip'] ?? $g['NIP'] ?? '');
                $birthDate = $g['tanggalLahir'] ?? $g['Tanggal Lahir'] ?? null;
                $namaGuru = trim($g['namaGuru'] ?? $g['nama'] ?? $g['Nama'] ?? '');
                if ($nip === '' || $namaGuru === '' || passwordFromBirthDate($birthDate) === null) {
                    $skipped++;
                    continue;
                }
                // Cek duplikat NIP
                $chk->execute([$nip]);
                if ($chk->fetch()) { $skipped++; continue; }
                // Cek duplikat Email (hanya jika email diisi)
                $emailBulkGuru = strtolower(trim($g['email'] ?? $g['Email'] ?? ''));
                if ($emailBulkGuru === $nip) $emailBulkGuru = '';
                if ($emailBulkGuru !== '') {
                    $chkEG->execute([$emailBulkGuru]);
                    if ($chkEG->fetch()) { $skipped++; continue; }
                }
                $pdo->beginTransaction();
                try {
                    $ins->execute([
                        $nip,
                        $namaGuru,
                        $g['mapel'] ?? $g['mataPelajaran'] ?? $g['Bidang Studi'] ?? '',
                        $g['noHp'] ?? $g['No Telepon'] ?? '',
                        $emailBulkGuru !== '' ? $emailBulkGuru : null,
                        $g['statusKepegawaian'] ?? '',
                        $g['jabatan'] ?? $g['Jabatan'] ?? '',
                        $g['jenisKelamin'] ?? $g['Jenis Kelamin'] ?? '',
                        $birthDate,
                        $g['agama'] ?? $g['Agama'] ?? '',
                        $g['alamat'] ?? $g['Alamat'] ?? ''
                    ]);
                    $created = createTeacherLogin($pdo, $nip, $namaGuru, $birthDate);
                    $pdo->commit();
                    $added++;
                    if ($created) $akunDibuat++;
                } catch (DomainException $error) {
                    $pdo->rollBack();
                    $skipped++;
                } catch (PDOException $error) {
                    $pdo->rollBack();
                    if ($error->getCode() !== '23000') throw $error;
                    $skipped++;
                }
            }
            sendJson(['success' => true, 'message' => "Import selesai: $added ditambahkan, $skipped dilewati, $akunDibuat akun login otomatis dibuat", 'added' => $added, 'skipped' => $skipped, 'akunDibuat' => $akunDibuat]);
            break;

}