<?php
// handlers-analytics.php - Endpoint Publik Analitik EduInsight, Export Dataset Sintetik, & Demo Juri

if (!function_exists('ensureCompetitionSyntheticDataset')) {
    function ensureCompetitionSyntheticDataset(PDO $pdo) {
        $v1Seeded = false;
        try {
            $chkV6 = $pdo->prepare("SELECT value_name FROM konfigurasi WHERE key_name = 'eduinsight_seeded_v6' LIMIT 1");
            $chkV6->execute();
            if ($chkV6->fetchColumn() === '1') {
                return;
            }
            $chkV1 = $pdo->prepare("SELECT value_name FROM konfigurasi WHERE key_name = 'eduinsight_seeded_v1' LIMIT 1");
            $chkV1->execute();
            $v1Seeded = ($chkV1->fetchColumn() === '1');
        } catch (Exception $e) {
            return;
        }

        $classes = ['VII A', 'VII B', 'VIII A', 'VIII B', 'IX A', 'IX B'];
        $mapels  = ['Matematika', 'IPA', 'Bahasa Indonesia', 'Bahasa Inggris', 'IPS', 'Informatika'];
        $agama   = 'Islam';

        try {
            $pdo->beginTransaction();

            // Pastikan kelas & mata pelajaran tersedia di kelas_master dan mapel_master
            foreach ($classes as $idxK => $klName) {
                try {
                    $waliNip = 'GURU' . str_pad((string)($idxK + 1), 3, '0', STR_PAD_LEFT);
                    $pdo->prepare("INSERT IGNORE INTO kelas_master (nama_kelas, wali_kelas) VALUES (?, ?)")->execute([$klName, $waliNip]);
                } catch (Exception $e) {}
            }
            foreach ($mapels as $mpName) {
                try {
                    $pdo->prepare("INSERT IGNORE INTO mapel_master (nama_mapel) VALUES (?)")->execute([$mpName]);
                } catch (Exception $e) {}
            }

            // Seed 12 guru teranonimkan (Guru-001 .. Guru-012) beserta profil lengkap & akun login
            $insGuru = $pdo->prepare("INSERT IGNORE INTO profil_guru (nip, nama_guru, mata_pelajaran, no_hp, email, status_kepegawaian, jabatan, jenis_kelamin, tanggal_lahir, agama, alamat) VALUES (?, ?, ?, ?, ?, 'Tetap', ?, ?, ?, ?, ?)");
            $updGuru = $pdo->prepare("UPDATE profil_guru SET no_hp = COALESCE(NULLIF(no_hp, ''), ?), email = COALESCE(NULLIF(email, ''), ?), tanggal_lahir = COALESCE(tanggal_lahir, ?), alamat = COALESCE(NULLIF(alamat, ''), ?) WHERE nip = ?");
            $insUserGuru = $pdo->prepare("INSERT IGNORE INTO users (username, password, role, kelas, nip, nama, email, kelas_wali) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

            $guruData = [];
            for ($g = 1; $g <= 12; $g++) {
                $nip = 'GURU' . str_pad((string)$g, 3, '0', STR_PAD_LEFT);
                $namaG = 'Guru-' . str_pad((string)$g, 3, '0', STR_PAD_LEFT);
                $mpl = $mapels[($g - 1) % count($mapels)];
                $isWali = ($g <= 6);
                $kelasWali = $isWali ? $classes[$g - 1] : null;
                $jab = $isWali ? ('Wali Kelas ' . $kelasWali) : 'Guru Mata Pelajaran';
                $jk = ($g % 2 === 0) ? 'P' : 'L';
                $noHp = '08123456' . str_pad((string)(7800 + $g), 4, '0', STR_PAD_LEFT);
                $emailG = strtolower($nip) . '@sekolah.sch.id';
                $tglLahirG = (1984 + $g) . '-' . str_pad((string)(($g % 12) + 1), 2, '0', STR_PAD_LEFT) . '-' . str_pad((string)(($g % 27) + 1), 2, '0', STR_PAD_LEFT);
                $alamatG = 'Jl. Pendidikan No. ' . (10 + $g) . ', Malang';

                $insGuru->execute([$nip, $namaG, $mpl, $noHp, $emailG, $jab, $jk, $tglLahirG, $agama, $alamatG]);
                $updGuru->execute([$noHp, $emailG, $tglLahirG, $alamatG, $nip]);

                // Kelas yang diajar: GURU001..006 mengajar kelompok A (VII A, VII B, VIII A), GURU007..012 mengajar kelompok B (VIII B, IX A, IX B)
                $taughtClasses = $isWali ? array_slice($classes, 0, 3) : array_slice($classes, 3, 3);
                $kelasStr = implode(',', $taughtClasses);
                $roleG = $isWali ? 'walikelas' : 'guru';
                $passPlain = substr($tglLahirG, 8, 2) . substr($tglLahirG, 5, 2) . substr($tglLahirG, 0, 4);
                $passHash = password_hash($passPlain, PASSWORD_DEFAULT);

                $insUserGuru->execute([$nip, $passHash, $roleG, $kelasStr, $nip, $namaG, $emailG, $kelasWali]);

                $guruData[$g] = [
                    'nip' => $nip,
                    'nama' => $namaG,
                    'mapel' => $mpl,
                    'jabatan' => $jab,
                    'kelas' => $taughtClasses,
                ];
            }

            // Sinkronkan guru_mengajar agar hak akses guru & nilai sesuai dengan jadwal
            $cntMengajar = (int)$pdo->query("SELECT COUNT(*) FROM guru_mengajar")->fetchColumn();
            if ($cntMengajar === 0) {
                $insMengajar = $pdo->prepare("INSERT INTO guru_mengajar (nip, kelas, mata_pelajaran) VALUES (?, ?, ?)");
                foreach ($guruData as $gd) {
                    foreach ($gd['kelas'] as $klAjar) {
                        $insMengajar->execute([$gd['nip'], $klAjar, $gd['mapel']]);
                    }
                }
            }

            // Sinkronkan jadwal pelajaran lengkap (Senin - Jumat, 6 jam/hari, bebas bentrok guru & kelas)
            $cntJadwal = (int)$pdo->query("SELECT COUNT(*) FROM jadwal")->fetchColumn();
            if ($cntJadwal === 0) {
                $hariSekolah = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
                $slotWaktu = [
                    1 => '07:00 - 07:45',
                    2 => '07:45 - 08:30',
                    3 => '08:45 - 09:30',
                    4 => '09:30 - 10:15',
                    5 => '10:30 - 11:15',
                    6 => '11:15 - 12:00',
                ];
                $insJadwal = $pdo->prepare("INSERT INTO jadwal (hari, kelas, mata_pelajaran, jam_ke, waktu, nama_guru) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($hariSekolah as $dIdx => $hariNama) {
                    foreach ($slotWaktu as $jamKe => $waktuStr) {
                        foreach ($classes as $cIdx => $klName) {
                            $isGroupA = ($cIdx < 3);
                            $localIdx = $cIdx % 3;
                            $mIdx = (($jamKe - 1) + $localIdx + $dIdx) % count($mapels);
                            $mplNama = $mapels[$mIdx];
                            $guruNum = ($isGroupA ? 1 : 7) + $mIdx;
                            $guruNama = $guruData[$guruNum]['nama'];
                            $insJadwal->execute([$hariNama, $klName, $mplNama, $jamKe, $waktuStr, $guruNama]);
                        }
                    }
                }
            }

            // Tanggal hari efektif (20 hari kerja terakhir)
            $today = new DateTime();
            $schoolDates = [];
            $cursor = clone $today;
            while (count($schoolDates) < 20) {
                $dow = (int)$cursor->format('N');
                if ($dow <= 5) {
                    $schoolDates[] = $cursor->format('Y-m-d');
                }
                $cursor->modify('-1 day');
            }
            $schoolDates = array_reverse($schoolDates);

            // Seed 120 siswa teranonimkan + absensi + nilai + tagihan + prestasi jika belum v1
            if (!$v1Seeded) {
                $insSiswa = $pdo->prepare("INSERT IGNORE INTO siswa (id, nama, nisn, jenis_kelamin, tanggal_lahir, agama, nama_ayah, nama_ibu, no_hp, kelas, alamat, status_siswa, tempat_lahir) VALUES (?, ?, ?, ?, ?, ?, '', '', '', ?, '', 'aktif', 'Indonesia')");
                $insAbs = $pdo->prepare("INSERT INTO absensi (tanggal, nisn, nama, kelas, jam_datang, jam_pulang, keterangan_waktu, status, mata_pelajaran) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $insNilai = $pdo->prepare("INSERT INTO nilai (nisn, nama_siswa, kelas, mata_pelajaran, semester, nilai_tugas, nilai_uts, nilai_uas, nilai_akhir, keterangan) VALUES (?, ?, ?, ?, '1', ?, ?, ?, ?, 'UTS')");
                $insTag = $pdo->prepare("INSERT IGNORE INTO tagihan (id, siswa_id, jenis_tagihan, nominal, jatuh_tempo, status, bulan) VALUES (?, ?, 'SPP Bulanan', 150000, ?, ?, ?)");
                $insPres = $pdo->prepare("INSERT INTO prestasi (tanggal, nisn, nama_siswa, kelas, nama_prestasi, tingkat, peringkat, kategori, satuan, tanggal_masuk, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, 'Akademik', 'Individu', ?, 'Data sintetik teranonimkan')");

                $tingkatList = ['Kota/Kabupaten', 'Provinsi', 'Nasional'];
                $peringkatList = ['Juara 1', 'Juara 2', 'Juara 3'];
                $lombaList = ['Olimpiade Sains', 'Lomba Literasi Digital', 'Kompetisi Matematika', 'Karya Ilmiah Remaja', 'Lomba Coding Siswa'];

                for ($i = 1; $i <= 120; $i++) {
                    $sid = 'SYN-' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $nisn = 'SYN' . str_pad((string)$i, 4, '0', STR_PAD_LEFT);
                    $nama = 'Siswa-' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $kelas = $classes[($i - 1) % count($classes)];
                    $jk = ($i % 2 === 0) ? 'P' : 'L';
                    $tglLahir = '2011-' . str_pad((string)(($i % 12) + 1), 2, '0', STR_PAD_LEFT) . '-' . str_pad((string)(($i % 27) + 1), 2, '0', STR_PAD_LEFT);

                    $insSiswa->execute([$sid, $nama, $nisn, $jk, $tglLahir, $agama, $kelas]);
                    $realSidStmt = $pdo->prepare("SELECT id FROM siswa WHERE nisn = ? LIMIT 1");
                    $realSidStmt->execute([$nisn]);
                    $realSid = (string)($realSidStmt->fetchColumn() ?: $i);

                    $mod = ($i * 7 + (($kelas === 'VIII B' || $kelas === 'IX A') ? 3 : 0)) % 20;
                    if ($mod <= 2) {
                        $tier = 'tinggi';
                    } elseif ($mod <= 6) {
                        $tier = 'pantauan';
                    } else {
                        $tier = 'baik';
                    }

                    foreach ($schoolDates as $dIdx => $tgl) {
                        $r = ($i * 13 + $dIdx * 17) % 100;
                        if ($tier === 'tinggi') {
                            if ($r < 54) {
                                $st = 'Hadir'; $ketW = 'Tepat Waktu'; $jd = '06:55:00';
                            } elseif ($r < 72) {
                                $st = 'Hadir'; $ketW = 'Terlambat'; $jd = '07:42:00';
                            } elseif ($r < 84) {
                                $st = 'Izin'; $ketW = '-'; $jd = null;
                            } elseif ($r < 92) {
                                $st = 'Sakit'; $ketW = '-'; $jd = null;
                            } else {
                                $st = 'Alpha'; $ketW = '-'; $jd = null;
                            }
                        } elseif ($tier === 'pantauan') {
                            if ($r < 74) {
                                $st = 'Hadir'; $ketW = 'Tepat Waktu'; $jd = '06:52:00';
                            } elseif ($r < 88) {
                                $st = 'Hadir'; $ketW = 'Terlambat'; $jd = '07:36:00';
                            } elseif ($r < 95) {
                                $st = 'Izin'; $ketW = '-'; $jd = null;
                            } else {
                                $st = 'Alpha'; $ketW = '-'; $jd = null;
                            }
                        } else {
                            if ($r < 92) {
                                $st = 'Hadir'; $ketW = 'Tepat Waktu'; $jd = '06:48:00';
                            } elseif ($r < 97) {
                                $st = 'Hadir'; $ketW = 'Terlambat'; $jd = '07:32:00';
                            } else {
                                $st = 'Izin'; $ketW = '-'; $jd = null;
                            }
                        }
                        $jp = ($st === 'Hadir') ? '13:30:00' : null;
                        $mplAbs = $mapels[($dIdx + $i) % count($mapels)];
                        $insAbs->execute([$tgl, $nisn, $nama, $kelas, $jd, $jp, $ketW, $st, $mplAbs]);
                    }

                    foreach ($mapels as $mIdx => $mpl) {
                        $base = ($tier === 'baik') ? 85 : (($tier === 'pantauan') ? 74 : 62);
                        if ($mpl === 'Matematika' || $mpl === 'IPA') {
                            $base -= 5;
                        } elseif ($mpl === 'Informatika') {
                            $base += 3;
                        }
                        $jitter = (($i * 5 + $mIdx * 3) % 11) - 5;
                        $tugas = max(45, min(98, $base + $jitter + 2));
                        $uts   = max(42, min(97, $base + $jitter - 1));
                        $uas   = max(44, min(99, $base + $jitter));
                        $akhir = round(($tugas * 0.3) + ($uts * 0.3) + ($uas * 0.4), 1);
                        $insNilai->execute([$nisn, $nama, $kelas, $mpl, $tugas, $uts, $uas, $akhir]);
                    }

                    $b1 = date('Y-m-10', strtotime('-1 month'));
                    $b2 = date('Y-m-10');
                    $st1 = ($tier === 'tinggi' && ($i % 2 === 0)) ? 'Belum Lunas' : 'Lunas';
                    $st2 = ($tier === 'baik' && ($i % 5 !== 0)) ? 'Lunas' : 'Belum Lunas';
                    $insTag->execute(['SYN-B1-' . $i, $realSid, $b1, $st1, date('F Y', strtotime('-1 month'))]);
                    $insTag->execute(['SYN-B2-' . $i, $realSid, $b2, $st2, date('F Y')]);

                    if ($tier === 'baik' && ($i % 4 === 0)) {
                        $tglP = $schoolDates[($i * 3) % count($schoolDates)];
                        $insPres->execute([
                            $tglP,
                            $nisn,
                            $nama,
                            $kelas,
                            $lombaList[$i % count($lombaList)],
                            $tingkatList[$i % count($tingkatList)],
                            $peringkatList[$i % count($peringkatList)],
                            $tglP,
                        ]);
                    }
                }
            }

            // Seed absensi_guru (20 hari kerja untuk 12 guru) agar Dashboard & Rekap Guru sinkron
            $cntAbsGuru = (int)$pdo->query("SELECT COUNT(*) FROM absensi_guru")->fetchColumn();
            if ($cntAbsGuru === 0) {
                $insAbsG = $pdo->prepare("INSERT INTO absensi_guru (tanggal, nip, nama_guru, jam_masuk, jam_pulang, status, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?)");
                foreach ($schoolDates as $dIdx => $tgl) {
                    foreach ($guruData as $gNum => $gd) {
                        $rg = ($gNum * 11 + $dIdx * 7) % 50;
                        if ($rg === 0) {
                            $stG = 'Izin'; $jmG = null; $jpG = null; $ketG = 'Keperluan dinas luar';
                        } elseif ($rg === 1) {
                            $stG = 'Sakit'; $jmG = null; $jpG = null; $ketG = 'Istirahat sakit';
                        } else {
                            $stG = 'Hadir';
                            $jmG = ($rg < 5) ? '07:20:00' : '06:45:00';
                            $jpG = '14:00:00';
                            $ketG = ($rg < 5) ? 'Terlambat' : 'Tepat Waktu';
                        }
                        $insAbsG->execute([$tgl, $gd['nip'], $gd['nama'], $jmG, $jpG, $stG, $ketG]);
                    }
                }
            }

            // Seed inventaris sekolah agar menu Data Inventaris terisi
            $cntInv = (int)$pdo->query("SELECT COUNT(*) FROM inventaris WHERE kode_barang LIKE 'INV-%'")->fetchColumn();
            if ($cntInv === 0) {
                $insInv = $pdo->prepare("INSERT IGNORE INTO inventaris (kode_barang, nama_barang, kategori, jumlah, satuan, kondisi, lokasi, tanggal_masuk, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $invItems = [
                    ['INV-001', 'Proyektor LCD Epson', 'Elektronik', 6, 'Unit', 'Baik', 'Ruang Kelas VII-IX', $schoolDates[0], 'Terpasang di ruang kelas'],
                    ['INV-002', 'Komputer Lab Informatika', 'Elektronik', 24, 'Unit', 'Baik', 'Lab Komputer', $schoolDates[0], 'Perangkat praktik siswa'],
                    ['INV-003', 'Meja & Kursi Siswa', 'Furnitur', 120, 'Set', 'Baik', 'Ruang Kelas VII-IX', $schoolDates[0], 'Kapasitas 20 set per kelas'],
                    ['INV-004', 'Papan Tulis Whiteboard', 'Perlengkapan Kelas', 6, 'Buah', 'Baik', 'Ruang Kelas VII-IX', $schoolDates[0], 'Standar ruang belajar'],
                    ['INV-005', 'Mikroskop Binokuler', 'Alat Lab IPA', 10, 'Unit', 'Baik', 'Lab IPA', $schoolDates[1], 'Praktikum biologi'],
                    ['INV-006', 'Kit Praktikum Fisika & Kimia', 'Alat Lab IPA', 8, 'Set', 'Baik', 'Lab IPA', $schoolDates[1], 'Alat peraga sains'],
                    ['INV-007', 'Printer Laser TU', 'Elektronik', 2, 'Unit', 'Baik', 'Ruang Tata Usaha', $schoolDates[2], 'Cetak rapor dan administrasi'],
                    ['INV-008', 'Router WiFi Sekolah', 'Jaringan', 6, 'Unit', 'Baik', 'Area Kelas & Guru', $schoolDates[2], 'Akses internet pembelajaran'],
                    ['INV-009', 'Bola Basket & Voli', 'Olahraga', 12, 'Buah', 'Baik', 'Gudang Olahraga', $schoolDates[3], 'Kegiatan PJOK'],
                    ['INV-010', 'Buku Paket Kurikulum', 'Pustaka', 360, 'Eksemplar', 'Baik', 'Perpustakaan', $schoolDates[4], 'Koleksi mata pelajaran inti'],
                ];
                foreach ($invItems as $item) {
                    $insInv->execute($item);
                }
            }

            // Seed perizinan_guru & perizinan_siswa agar menu Perizinan terisi
            $cntPzG = (int)$pdo->query("SELECT COUNT(*) FROM perizinan_guru")->fetchColumn();
            if ($cntPzG === 0) {
                $insPzG = $pdo->prepare("INSERT INTO perizinan_guru (tanggal, nip, nama_guru, jabatan, jenis, keterangan, status, catatan_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $insPzG->execute([$schoolDates[18], 'GURU003', 'Guru-003', 'Wali Kelas VIII A', 'Izin', 'Mengikuti MGMP Bahasa Indonesia tingkat kota', 'Disetujui', 'Disetujui kepala sekolah']);
                $insPzG->execute([$schoolDates[19], 'GURU009', 'Guru-009', 'Guru Mata Pelajaran', 'Sakit', 'Demam, istirahat sesuai surat dokter', 'Menunggu', null]);
            }

            $cntPzS = (int)$pdo->query("SELECT COUNT(*) FROM perizinan_siswa WHERE nisn LIKE 'SYN%'")->fetchColumn();
            if ($cntPzS === 0) {
                $insPzS = $pdo->prepare("INSERT INTO perizinan_siswa (tanggal, nisn, nama_siswa, kelas, mata_pelajaran, jenis, alasan, status_izin, catatan_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $insPzS->execute([$schoolDates[17], 'SYN0003', 'Siswa-003', 'VIII A', 'Matematika', 'Sakit', 'Sakit flu dan demam', 'Disetujui', 'Diterima wali kelas']);
                $insPzS->execute([$schoolDates[18], 'SYN0010', 'Siswa-010', 'VIII B', 'IPA', 'Izin', 'Acara keluarga di luar kota', 'Disetujui', 'Surat izin orang tua terlampir']);
                $insPzS->execute([$schoolDates[19], 'SYN0015', 'Siswa-015', 'IX A', 'Informatika', 'Izin', 'Kontrol kesehatan berkala', 'Menunggu', null]);
            }

            // Seed pendaftar PPDB agar menu Pendaftar terisi
            $cntPend = (int)$pdo->query("SELECT COUNT(*) FROM pendaftar")->fetchColumn();
            if ($cntPend === 0) {
                $insPend = $pdo->prepare("INSERT INTO pendaftar (nama, nisn, jenis_kelamin, tempat_lahir, tanggal_lahir, agama, nama_ayah, nama_ibu, no_hp, email, alamat, kelas_minat, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $insPend->execute(['Calon Siswa-001', '3201001001', 'L', 'Malang', '2013-04-12', 'Islam', 'Wali A', 'Ibu A', '081230001001', 'calon1@contoh.sch.id', 'Jl. Merdeka No. 1, Malang', 'VII A', 'Menunggu']);
                $insPend->execute(['Calon Siswa-002', '3201001002', 'P', 'Malang', '2013-07-21', 'Islam', 'Wali B', 'Ibu B', '081230001002', 'calon2@contoh.sch.id', 'Jl. Ahmad Yani No. 8, Malang', 'VII B', 'Menunggu']);
                $insPend->execute(['Calon Siswa-003', '3201001003', 'L', 'Surabaya', '2013-02-15', 'Islam', 'Wali C', 'Ibu C', '081230001003', 'calon3@contoh.sch.id', 'Jl. Soekarno Hatta No. 14, Malang', 'VII A', 'Diterima']);
            }

            // Bersihkan baris yatim/legacy dari pengujian lama agar semua menu 100% sinkron
            try {
                $pdo->exec("DELETE FROM nilai WHERE nisn NOT IN (SELECT nisn FROM siswa)");
                $pdo->exec("DELETE FROM nilai_kolom WHERE kelas NOT IN (SELECT nama_kelas FROM kelas_master) OR mata_pelajaran NOT IN (SELECT nama_mapel FROM mapel_master)");
                $pdo->exec("DELETE FROM absensi WHERE nisn NOT IN (SELECT nisn FROM siswa)");
                $pdo->exec("DELETE FROM perizinan_siswa WHERE nisn NOT IN (SELECT nisn FROM siswa)");
                $pdo->exec("DELETE FROM prestasi WHERE nisn NOT IN (SELECT nisn FROM siswa)");
                $pdo->exec("DELETE FROM inventaris WHERE kode_barang = 'INV01' AND lokasi = 'Kelas 1A'");
            } catch (Exception $e) {}

            // Perbaiki siswa_id pada tagihan & transaksi sintetik agar cocok dengan siswa.id (INT auto_increment)
            try {
                $synStudents = $pdo->query("SELECT id, nisn FROM siswa WHERE nisn LIKE 'SYN%'")->fetchAll();
                $updTagSid = $pdo->prepare("UPDATE tagihan SET siswa_id = ? WHERE id IN (?, ?)");
                $updTrxSid = $pdo->prepare("UPDATE transaksi SET siswa_id = ? WHERE id IN (?, ?)");
                foreach ($synStudents as $ss) {
                    if (preg_match('/^SYN0*(\d+)$/', $ss['nisn'], $m)) {
                        $num = (int)$m[1];
                        $realIdStr = (string)$ss['id'];
                        $updTagSid->execute([$realIdStr, 'SYN-B1-' . $num, 'SYN-B2-' . $num]);
                        $updTrxSid->execute([$realIdStr, 'TRX-SYN-B1-' . $num, 'TRX-SYN-B2-' . $num]);
                    }
                }
                try { $pdo->exec("DELETE t FROM tagihan t LEFT JOIN siswa s ON BINARY t.siswa_id = BINARY CAST(s.id AS CHAR) WHERE s.id IS NULL OR (t.id NOT LIKE 'SYN-%' AND t.jenis_tagihan IN ('SPP Desember', 'SPP Januari', 'IURAN'))"); } catch (Exception $e) {}
                try { $pdo->exec("DELETE tr FROM transaksi tr LEFT JOIN siswa s ON BINARY tr.siswa_id = BINARY CAST(s.id AS CHAR) WHERE s.id IS NULL"); } catch (Exception $e) {}
                try { $pdo->exec("DELETE tb FROM tabungan tb LEFT JOIN siswa s ON BINARY tb.siswa_id = BINARY CAST(s.id AS CHAR) WHERE s.id IS NULL"); } catch (Exception $e) {}
                try { $pdo->exec("DELETE tt FROM tabungan_transaksi tt LEFT JOIN tabungan tb ON BINARY tt.tabungan_id = BINARY tb.id WHERE tb.id IS NULL"); } catch (Exception $e) {}
                try { $pdo->exec("DELETE FROM master_tagihan WHERE nama_tagihan IN ('SPP BULANAN', 'IURAN', 'SPP Desember', 'SPP Januari')"); } catch (Exception $e) {}
            } catch (Exception $e) {}

            // Sinkronkan transaksi untuk tagihan Lunas agar Keuangan (Tagihan vs Riwayat Transaksi) konsisten
            $cntTrx = (int)$pdo->query("SELECT COUNT(*) FROM transaksi WHERE id LIKE 'TRX-SYN-%'")->fetchColumn();
            if ($cntTrx === 0) {
                $lunasRows = $pdo->query("SELECT id, siswa_id, nominal, jatuh_tempo FROM tagihan WHERE id LIKE 'SYN-%' AND status = 'Lunas'")->fetchAll();
                $insTrx = $pdo->prepare("INSERT IGNORE INTO transaksi (id, siswa_id, tagihan_id, nominal, metode_bayar, tanggal, nomor_resi) VALUES (?, ?, ?, ?, ?, ?, ?)");
                foreach ($lunasRows as $idxT => $lr) {
                    $trxId = 'TRX-' . $lr['id'];
                    $resi = 'RESI-' . str_pad((string)($idxT + 1), 5, '0', STR_PAD_LEFT);
                    $metode = ($idxT % 2 === 0) ? 'Tunai' : 'Transfer Bank';
                    $tglBayar = ($lr['jatuh_tempo'] ?: date('Y-m-d')) . ' 09:30:00';
                    $insTrx->execute([$trxId, $lr['siswa_id'], $lr['id'], $lr['nominal'], $metode, $tglBayar, $resi]);
                }
            }

            // Seed contoh tabungan siswa agar menu Tabungan Siswa & Tabungan Saya sinkron
            try {
                $cntTab = (int)$pdo->query("SELECT COUNT(*) FROM tabungan")->fetchColumn();
                if ($cntTab === 0) {
                    $tabStudents = $pdo->query("SELECT id, nisn FROM siswa WHERE nisn LIKE 'SYN%' ORDER BY id ASC LIMIT 10")->fetchAll();
                    $insTab = $pdo->prepare("INSERT IGNORE INTO tabungan (id, siswa_id, saldo) VALUES (?, ?, ?)");
                    $insTabTrx = $pdo->prepare("INSERT IGNORE INTO tabungan_transaksi (id, tabungan_id, tipe, nominal, keterangan, tanggal, petugas) VALUES (?, ?, 'setor', ?, ?, ?, 'Bendahara')");
                    foreach ($tabStudents as $tIdx => $ts) {
                        $tabId = 'TBN-SYN-' . str_pad((string)($tIdx + 1), 3, '0', STR_PAD_LEFT);
                        $nominalTab = 50000 + (($tIdx + 1) * 25000);
                        $insTab->execute([$tabId, (string)$ts['id'], $nominalTab]);
                        $insTabTrx->execute(['TBNTRX-SYN-' . ($tIdx + 1), $tabId, $nominalTab, 'Setoran awal tabungan siswa', $schoolDates[min($tIdx, count($schoolDates) - 1)] . ' 08:30:00']);
                    }
                }
            } catch (Exception $e) {}

            // Pastikan master_tagihan memiliki SPP Bulanan 150000
            $chkMt = $pdo->query("SELECT COUNT(*) FROM master_tagihan WHERE nama_tagihan = 'SPP Bulanan' AND nominal_default = 150000")->fetchColumn();
            if ((int)$chkMt === 0) {
                $pdo->prepare("INSERT INTO master_tagihan (id, nama_tagihan, nominal_default, tipe_tagihan) VALUES (?, 'SPP Bulanan', 150000.00, 'Bulanan')")
                    ->execute(['M' . date('YmdHis') . 'spp150']);
            }

            // Pastikan konfigurasi default lengkap (Pengaturan, Scan, GPS, PPDB, Jadwal Harian)
            $defaultJadwalHarian = [];
            for ($d = 1; $d <= 7; $d++) {
                $defaultJadwalHarian[(string)$d] = [
                    'libur' => ($d >= 6), // Sabtu & Minggu libur, Senin-Jumat aktif (selaras jadwal & absensi)
                    'masuk_mulai' => '06:00',
                    'masuk_akhir' => '07:15',
                    'libur_rutinan' => true,
                    'ket_libur' => ($d >= 6) ? 'Akhir Pekan' : '',
                ];
            }
            $defaultConfigs = [
                ['mode_absen', 'masuk_pulang', 'Mode: masuk_saja | masuk_pulang | masuk_sholat_pulang'],
                ['jadwal_harian', json_encode($defaultJadwalHarian), 'Jadwal Harian'],
                ['jam_masuk_mulai', '06:00', 'Jam Masuk Mulai'],
                ['jam_masuk_akhir', '07:15', 'Jam Masuk Akhir'],
                ['scan_time_enabled', '0', 'Aktifkan Pembatasan Waktu Scan'],
                ['scan_masuk_mulai', '06:00', 'Jam Mulai Scan Hadir'],
                ['scan_masuk_akhir', '08:00', 'Jam Selesai Scan Hadir'],
                ['scan_pulang_mulai', '12:00', 'Jam Mulai Scan Pulang'],
                ['scan_pulang_akhir', '17:00', 'Jam Selesai Scan Pulang'],
                ['gps_radius_enabled', '0', 'Aktifkan Pembatasan Radius GPS'],
                ['gps_lat', '-7.966620', 'Latitude Lokasi Sekolah'],
                ['gps_lng', '112.632632', 'Longitude Lokasi Sekolah'],
                ['gps_radius_meters', '100', 'Radius Maksimal GPS (meter)'],
                ['pendaftaran_enabled', '1', 'Aktifkan Formulir Pendaftaran'],
                ['pendaftaran_require_google', '1', 'Wajib Login Google pada Pendaftaran'],
                ['pendaftaran_tahun', '2026/2027', 'Tahun Ajaran Pendaftaran'],
            ];
            $insCfg = $pdo->prepare("INSERT IGNORE INTO konfigurasi (key_name, value_name, keterangan) VALUES (?, ?, ?)");
            foreach ($defaultConfigs as $cfgRow) {
                $insCfg->execute($cfgRow);
            }

            // ─── V5: Tambahan Data Alumni, >=10 Transaksi/Siswa, Nilai Smt 2, Izin, & Tabungan Semua Siswa ───
            // 1. Seed 15 data Alumni teranonimkan (status_siswa = 'alumni')
            $insAlumni = $pdo->prepare("INSERT IGNORE INTO siswa (nama, nisn, jenis_kelamin, tanggal_lahir, agama, nama_ayah, nama_ibu, no_hp, kelas, alamat, status_siswa, tahun_lulus, tempat_lahir) VALUES (?, ?, ?, ?, ?, '', '', '', ?, '', 'alumni', ?, 'Indonesia')");
            $alumniYears = ['2024', '2025', '2026'];
            for ($al = 1; $al <= 15; $al++) {
                $alNisn = 'ALM' . str_pad((string)$al, 4, '0', STR_PAD_LEFT);
                $alNama = 'Alumni-' . str_pad((string)$al, 3, '0', STR_PAD_LEFT);
                $alJk = ($al % 2 === 0) ? 'P' : 'L';
                $alTgl = '2009-' . str_pad((string)(($al % 12) + 1), 2, '0', STR_PAD_LEFT) . '-' . str_pad((string)(($al % 27) + 1), 2, '0', STR_PAD_LEFT);
                $alKelas = ($al % 2 === 0) ? 'IX B' : 'IX A';
                $alTahun = $alumniYears[($al - 1) % count($alumniYears)];
                $insAlumni->execute([$alNama, $alNisn, $alJk, $alTgl, $agama, $alKelas, $alTahun]);
            }

            // 2. Pastikan setiap siswa aktif punya minimal 10 transaksi pembayaran (sinkron tagihan Lunas + transaksi)
            $activeStudentsAll = $pdo->query("SELECT id, nisn, nama, kelas FROM siswa WHERE status_siswa = 'aktif' ORDER BY id ASC")->fetchAll();
            $stTrxCount = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE siswa_id = ?");
            $insHistBill = $pdo->prepare("INSERT IGNORE INTO tagihan (id, siswa_id, jenis_tagihan, nominal, jatuh_tempo, status, bulan) VALUES (?, ?, ?, ?, ?, 'Lunas', ?)");
            $insHistTrx = $pdo->prepare("INSERT IGNORE INTO transaksi (id, siswa_id, tagihan_id, nominal, metode_bayar, tanggal, nomor_resi) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $histMonths = [
                ['Januari 2026', '2026-01-10', 'SPP Bulanan', 150000],
                ['Februari 2026', '2026-02-10', 'SPP Bulanan', 150000],
                ['Maret 2026', '2026-03-10', 'SPP Bulanan', 150000],
                ['April 2026', '2026-04-10', 'SPP Bulanan', 150000],
                ['Mei 2026', '2026-05-10', 'SPP Bulanan', 150000],
                ['Juni 2026', '2026-06-10', 'SPP Bulanan', 150000],
                ['Juli 2026', '2026-07-10', 'Daftar Ulang & Modul', 200000],
                ['Agustus 2026', '2026-08-10', 'SPP Bulanan', 150000],
                ['September 2026', '2026-09-10', 'SPP Bulanan', 150000],
                ['Oktober 2026', '2026-10-10', 'Kegiatan Praktikum', 100000],
            ];
            $histMethods = ['Tunai', 'QRIS', 'Transfer Bank'];
            foreach ($activeStudentsAll as $stIdx => $stRow) {
                $sidStr = (string)$stRow['id'];
                $stTrxCount->execute([$sidStr]);
                $curCnt = (int)$stTrxCount->fetchColumn();
                $need = 10 - $curCnt;
                for ($k = 0; $k < $need && $k < count($histMonths); $k++) {
                    $hm = $histMonths[$k];
                    $hbId = 'SYN-H-' . $sidStr . '-' . ($k + 1);
                    $htId = 'TRX-H-' . $sidStr . '-' . ($k + 1);
                    $hMetode = $histMethods[($stIdx + $k) % 3];
                    $hTgl = $hm[1] . ' ' . str_pad((string)(8 + ($k % 5)), 2, '0', STR_PAD_LEFT) . ':15:00';
                    $hResi = 'RESI-H-' . $sidStr . '-' . ($k + 1);
                    $insHistBill->execute([$hbId, $sidStr, $hm[2], $hm[3], $hm[1], $hm[0]]);
                    $insHistTrx->execute([$htId, $sidStr, $hbId, $hm[3], $hMetode, $hTgl, $hResi]);
                }
            }

            // 3. Satukan ke Semester 1 dengan 3 kolom nilai (Tugas, UTS, UAS) agar 1 matkul+kelas tampil 1 kartu
            $pdo->exec("DELETE FROM nilai WHERE semester = '2' AND nisn LIKE 'SYN%'");
            $pdo->exec("DELETE FROM nilai_kolom WHERE semester = '2'");
            try {
                $insKol = $pdo->prepare("INSERT IGNORE INTO nilai_kolom (mata_pelajaran, kelas, semester, nama_kolom) VALUES (?, ?, '1', ?)");
                foreach ($classes as $klName) {
                    foreach ($mapels as $mpName) {
                        $insKol->execute([$mpName, $klName, 'Tugas']);
                        $insKol->execute([$mpName, $klName, 'UTS']);
                        $insKol->execute([$mpName, $klName, 'UAS']);
                    }
                }
            } catch (Exception $e) {}
            $smt1UtsRows = $pdo->query("SELECT nisn, nama_siswa, kelas, mata_pelajaran, nilai_tugas, nilai_uts, nilai_uas FROM nilai WHERE semester = '1' AND keterangan = 'UTS' AND nisn LIKE 'SYN%'")->fetchAll();
            $chkKet = $pdo->prepare("SELECT COUNT(*) FROM nilai WHERE nisn = ? AND kelas = ? AND mata_pelajaran = ? AND semester = '1' AND keterangan = ?");
            $insKolNilai = $pdo->prepare("INSERT INTO nilai (nisn, nama_siswa, kelas, mata_pelajaran, semester, nilai_tugas, nilai_uts, nilai_uas, nilai_akhir, keterangan) VALUES (?, ?, ?, ?, '1', ?, ?, ?, ?, ?)");
            foreach ($smt1UtsRows as $nr) {
                $chkKet->execute([$nr['nisn'], $nr['kelas'], $nr['mata_pelajaran'], 'Tugas']);
                if ((int)$chkKet->fetchColumn() === 0) {
                    $nt = (float)$nr['nilai_tugas'];
                    $insKolNilai->execute([$nr['nisn'], $nr['nama_siswa'], $nr['kelas'], $nr['mata_pelajaran'], $nt, $nr['nilai_uts'], $nr['nilai_uas'], $nt, 'Tugas']);
                }
                $chkKet->execute([$nr['nisn'], $nr['kelas'], $nr['mata_pelajaran'], 'UAS']);
                if ((int)$chkKet->fetchColumn() === 0) {
                    $na = (float)$nr['nilai_uas'];
                    $insKolNilai->execute([$nr['nisn'], $nr['nama_siswa'], $nr['kelas'], $nr['mata_pelajaran'], $nr['nilai_tugas'], $nr['nilai_uts'], $na, $na, 'UAS']);
                }
            }

            // 4. Lengkapi Data Perizinan Siswa (15 entri) & Perizinan Guru (6 entri)
            $cntIzSiswa = (int)$pdo->query("SELECT COUNT(*) FROM perizinan_siswa")->fetchColumn();
            if ($cntIzSiswa < 15) {
                $insIzS = $pdo->prepare("INSERT INTO perizinan_siswa (tanggal, nisn, nama_siswa, kelas, mata_pelajaran, jenis, alasan, status_izin, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $izStatusList = ['Menunggu', 'Disetujui', 'Ditolak'];
                $izJenisList = ['Izin', 'Sakit'];
                $izAlasanList = ['Keperluan keluarga', 'Sakit demam', 'Kontrol kesehatan', 'Lomba perwakilan sekolah', 'Izin acara keluarga'];
                for ($iz = $cntIzSiswa; $iz < 15 && $iz < count($activeStudentsAll); $iz++) {
                    $stIz = $activeStudentsAll[$iz];
                    $tglIz = $schoolDates[min($iz, count($schoolDates) - 1)];
                    $mplIz = $mapels[$iz % count($mapels)];
                    $jnsIz = $izJenisList[$iz % 2];
                    $alsIz = $izAlasanList[$iz % count($izAlasanList)];
                    $sttIz = $izStatusList[$iz % 3];
                    $insIzS->execute([$tglIz, $stIz['nisn'], $stIz['nama'], $stIz['kelas'], $mplIz, $jnsIz, $alsIz, $sttIz, $alsIz]);
                }
            }
            $cntIzGuru = (int)$pdo->query("SELECT COUNT(*) FROM perizinan_guru")->fetchColumn();
            if ($cntIzGuru < 6) {
                $guruRowsIz = $pdo->query("SELECT nip, nama_guru, jabatan FROM profil_guru ORDER BY id ASC LIMIT 6")->fetchAll();
                $insIzG = $pdo->prepare("INSERT INTO perizinan_guru (tanggal, nip, nama_guru, jabatan, jenis, keterangan, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                for ($ig = $cntIzGuru; $ig < count($guruRowsIz); $ig++) {
                    $gRow = $guruRowsIz[$ig];
                    $tglIg = $schoolDates[min($ig + 2, count($schoolDates) - 1)];
                    $jnsIg = ($ig % 2 === 0) ? 'Izin' : 'Sakit';
                    $ketIg = ($ig % 2 === 0) ? 'Dinas luar / rapat koordinasi' : 'Istirahat sakit';
                    $sttIg = ($ig % 3 === 0) ? 'Menunggu' : 'Disetujui';
                    $insIzG->execute([$tglIg, $gRow['nip'], $gRow['nama_guru'], $gRow['jabatan'], $jnsIg, $ketIg, $sttIg]);
                }
            }

            // 5. Pastikan seluruh 120 siswa aktif memiliki akun Tabungan Siswa & riwayat transaksi tabungan
            try {
                $insTabAll = $pdo->prepare("INSERT IGNORE INTO tabungan (id, siswa_id, saldo) VALUES (?, ?, ?)");
                $insTabTrxAll = $pdo->prepare("INSERT IGNORE INTO tabungan_transaksi (id, tabungan_id, tipe, nominal, keterangan, tanggal, petugas) VALUES (?, ?, ?, ?, ?, ?, 'Bendahara')");
                foreach ($activeStudentsAll as $tIdx => $ts) {
                    $sidStr = (string)$ts['id'];
                    $chkT = $pdo->prepare("SELECT id FROM tabungan WHERE siswa_id = ? LIMIT 1");
                    $chkT->execute([$sidStr]);
                    if ($chkT->fetchColumn()) continue;
                    $tabId = 'TBN-ALL-' . $sidStr;
                    $setor1 = 50000 + (($tIdx % 10) * 15000);
                    $setor2 = 25000 + (($tIdx % 5) * 10000);
                    $saldoNet = $setor1 + $setor2;
                    $insTabAll->execute([$tabId, $sidStr, $saldoNet]);
                    $tgl1 = $schoolDates[0] . ' 08:15:00';
                    $tgl2 = $schoolDates[min(10, count($schoolDates) - 1)] . ' 09:20:00';
                    $insTabTrxAll->execute(['TBNTRX1-' . $sidStr, $tabId, 'setor', $setor1, 'Setoran awal tabungan siswa', $tgl1]);
                    $insTabTrxAll->execute(['TBNTRX2-' . $sidStr, $tabId, 'setor', $setor2, 'Setoran rutin tabungan', $tgl2]);
                }
            } catch (Exception $e) {}

            $pdo->prepare("INSERT INTO konfigurasi (key_name, value_name, keterangan) VALUES ('eduinsight_seeded_v1', '1', 'Penanda dataset sintetik lomba EduInsight') ON DUPLICATE KEY UPDATE value_name = '1'")->execute();
            $pdo->prepare("INSERT INTO konfigurasi (key_name, value_name, keterangan) VALUES ('eduinsight_seeded_v2', '1', 'Penanda sinkronisasi penuh semua modul SIAKAD') ON DUPLICATE KEY UPDATE value_name = '1'")->execute();
            $pdo->prepare("INSERT INTO konfigurasi (key_name, value_name, keterangan) VALUES ('eduinsight_seeded_v3', '1', 'Penanda perbaikan relasi siswa_id dan pembersihan data yatim') ON DUPLICATE KEY UPDATE value_name = '1'")->execute();
            $pdo->prepare("INSERT INTO konfigurasi (key_name, value_name, keterangan) VALUES ('eduinsight_seeded_v4', '1', 'Penanda sinkronisasi penuh keuangan, tabungan, dan pembersihan data yatim') ON DUPLICATE KEY UPDATE value_name = '1'")->execute();
            $pdo->prepare("INSERT INTO konfigurasi (key_name, value_name, keterangan) VALUES ('eduinsight_seeded_v5', '1', 'Penanda tambahan alumni, >=10 transaksi/siswa, nilai smt 2, izin, dan tabungan semua siswa') ON DUPLICATE KEY UPDATE value_name = '1'")->execute();
            $pdo->prepare("INSERT INTO konfigurasi (key_name, value_name, keterangan) VALUES ('eduinsight_seeded_v6', '1', 'Penanda 1 kartu nilai per mapel+kelas dengan 3 kolom Tugas, UTS, UAS') ON DUPLICATE KEY UPDATE value_name = '1'")->execute();
            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
        }
    }
}

if (!function_exists('computeAnalyticsPayload')) {
    function computeAnalyticsPayload(PDO $pdo, string $filterKelas = '', string $filterPeriode = 'all', string $filterRisiko = ''): array {
        ensureCompetitionSyntheticDataset($pdo);

        // Ambil daftar kelas tersedia
        $kelasRows = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status_siswa = 'aktif' AND kelas IS NOT NULL AND kelas <> '' ORDER BY kelas ASC")->fetchAll(PDO::FETCH_COLUMN);

        // Ambil daftar siswa aktif (dianonimkan menjadi Siswa-001.. dst tanpa PII)
        $sqlSiswa = "SELECT id, nisn, kelas FROM siswa WHERE status_siswa = 'aktif'";
        $paramsSiswa = [];
        if ($filterKelas !== '') {
            $sqlSiswa .= " AND kelas = ?";
            $paramsSiswa[] = $filterKelas;
        }
        $sqlSiswa .= " ORDER BY nisn ASC";
        $stSiswa = $pdo->prepare($sqlSiswa);
        $stSiswa->execute($paramsSiswa);
        $siswaRows = $stSiswa->fetchAll();

        $siswaMap = [];
        $seq = 1;
        foreach ($siswaRows as $r) {
            $nisn = trim((string)$r['nisn']);
            if ($nisn === '') continue;
            $kode = preg_match('/^SYN(\d+)$/', $nisn, $m)
                ? ('Siswa-' . str_pad($m[1], 3, '0', STR_PAD_LEFT))
                : ('Siswa-' . str_pad((string)$seq, 3, '0', STR_PAD_LEFT));
            $siswaMap[$nisn] = [
                'id' => $r['id'],
                'nisn' => $nisn,
                'kode' => $kode,
                'kelas' => trim((string)$r['kelas']) ?: '-',
                'totalAbsen' => 0,
                'hadir' => 0,
                'terlambat' => 0,
                'tidakHadir' => 0,
                'nilaiSum' => 0.0,
                'nilaiCount' => 0,
                'totalTagihan' => 0,
                'lunasTagihan' => 0,
                'belumLunas' => 0,
                'prestasiCount' => 0,
            ];
            $seq++;
        }

        // Filter tanggal absensi
        $dateLimitSql = '';
        $dateParams = [];
        if ($filterPeriode === '7d') {
            $dateLimitSql = " AND tanggal >= ?";
            $dateParams[] = date('Y-m-d', strtotime('-7 days'));
        } elseif ($filterPeriode === '14d') {
            $dateLimitSql = " AND tanggal >= ?";
            $dateParams[] = date('Y-m-d', strtotime('-14 days'));
        } elseif ($filterPeriode === '30d') {
            $dateLimitSql = " AND tanggal >= ?";
            $dateParams[] = date('Y-m-d', strtotime('-30 days'));
        }

        // Query absensi
        $sqlAbs = "SELECT tanggal, TRIM(nisn) AS nisn, kelas, status, keterangan_waktu FROM absensi WHERE 1=1" . $dateLimitSql;
        $absParams = $dateParams;
        if ($filterKelas !== '') {
            $sqlAbs .= " AND kelas = ?";
            $absParams[] = $filterKelas;
        }
        $sqlAbs .= " ORDER BY tanggal ASC";
        $stAbs = $pdo->prepare($sqlAbs);
        $stAbs->execute($absParams);
        $absRows = $stAbs->fetchAll();

        $trendByDate = [];
        $totalAbsenLogs = 0;
        foreach ($absRows as $a) {
            $tgl = $a['tanggal'];
            $nisn = $a['nisn'];
            $st = trim((string)$a['status']);
            $ket = trim((string)($a['keterangan_waktu'] ?? ''));

            if (!isset($trendByDate[$tgl])) {
                $trendByDate[$tgl] = ['hadir' => 0, 'terlambat' => 0, 'tidakHadir' => 0];
            }

            if ($st === 'Hadir') {
                if (stripos($ket, 'Terlambat') !== false) {
                    $trendByDate[$tgl]['terlambat']++;
                    if (isset($siswaMap[$nisn])) {
                        $siswaMap[$nisn]['terlambat']++;
                        $siswaMap[$nisn]['hadir']++;
                    }
                } else {
                    $trendByDate[$tgl]['hadir']++;
                    if (isset($siswaMap[$nisn])) {
                        $siswaMap[$nisn]['hadir']++;
                    }
                }
            } else {
                $trendByDate[$tgl]['tidakHadir']++;
                if (isset($siswaMap[$nisn])) {
                    $siswaMap[$nisn]['tidakHadir']++;
                }
            }

            if (isset($siswaMap[$nisn])) {
                $siswaMap[$nisn]['totalAbsen']++;
            }
            $totalAbsenLogs++;
        }

        // Query nilai
        $sqlNil = "SELECT TRIM(nisn) AS nisn, kelas, mata_pelajaran, nilai_akhir FROM nilai WHERE 1=1";
        $nilParams = [];
        if ($filterKelas !== '') {
            $sqlNil .= " AND kelas = ?";
            $nilParams[] = $filterKelas;
        }
        $stNil = $pdo->prepare($sqlNil);
        $stNil->execute($nilParams);
        $nilRows = $stNil->fetchAll();

        $mapelStats = [];
        $totalNilaiLogs = 0;
        foreach ($nilRows as $n) {
            $nisn = $n['nisn'];
            $mpl = trim((string)$n['mata_pelajaran']) ?: 'Lainnya';
            $val = (float)$n['nilai_akhir'];
            if (isset($siswaMap[$nisn])) {
                $siswaMap[$nisn]['nilaiSum'] += $val;
                $siswaMap[$nisn]['nilaiCount']++;
            }
            if (!isset($mapelStats[$mpl])) {
                $mapelStats[$mpl] = ['sum' => 0.0, 'count' => 0, 'tuntas' => 0];
            }
            $mapelStats[$mpl]['sum'] += $val;
            $mapelStats[$mpl]['count']++;
            if ($val >= 75) {
                $mapelStats[$mpl]['tuntas']++;
            }
            $totalNilaiLogs++;
        }

        // Query tagihan
        $idToNisn = [];
        foreach ($siswaMap as $nisn => $sInfo) {
            $idToNisn[$sInfo['id']] = $nisn;
        }
        $tagRows = $pdo->query("SELECT siswa_id, status FROM tagihan")->fetchAll();
        $totalTagihanFiltered = 0;
        foreach ($tagRows as $t) {
            $sid = $t['siswa_id'];
            if (!isset($idToNisn[$sid])) continue;
            $nisn = $idToNisn[$sid];
            $siswaMap[$nisn]['totalTagihan']++;
            if (strcasecmp(trim((string)$t['status']), 'Lunas') === 0) {
                $siswaMap[$nisn]['lunasTagihan']++;
            } else {
                $siswaMap[$nisn]['belumLunas']++;
            }
            $totalTagihanFiltered++;
        }

        // Query prestasi
        $presRows = $pdo->query("SELECT TRIM(nisn) AS nisn FROM prestasi")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($presRows as $pNisn) {
            if (isset($siswaMap[$pNisn])) {
                $siswaMap[$pNisn]['prestasiCount']++;
            }
        }

        // Hitung skor risiko per siswa & agregasi kelas
        $kelasAgg = [];
        $riskCounts = ['baik' => 0, 'pantauan' => 0, 'tinggi' => 0];
        $highAttNilai = ['sum' => 0.0, 'count' => 0];
        $lowAttNilai  = ['sum' => 0.0, 'count' => 0];

        $totalHadirAll = 0;
        $totalAbsAll = 0;
        $totalNilaiSumAll = 0.0;
        $totalNilaiCntAll = 0;
        $totalLunasAll = 0;
        $totalTagAll = 0;

        $studentList = [];
        foreach ($siswaMap as $s) {
            $attPct = $s['totalAbsen'] > 0 ? round(($s['hadir'] / $s['totalAbsen']) * 100, 1) : 100.0;
            $avgNil = $s['nilaiCount'] > 0 ? round($s['nilaiSum'] / $s['nilaiCount'], 1) : 0.0;

            if ($attPct < 78 || ($s['nilaiCount'] > 0 && $avgNil < 70)) {
                $risiko = 'tinggi';
                $rekomendasi = 'Panggil pembinaan wali kelas, pantau kehadiran harian, & remedial mapel';
            } elseif ($attPct < 90 || $s['terlambat'] >= 3 || ($s['nilaiCount'] > 0 && $avgNil < 78) || $s['belumLunas'] >= 2) {
                $risiko = 'pantauan';
                $rekomendasi = 'Kirim notifikasi pengingat kehadiran & evaluasi belajar berkala';
            } else {
                $risiko = 'baik';
                $rekomendasi = 'Pertahankan performa & dorong ikut kompetisi prestasi';
            }

            if ($filterRisiko !== '' && $risiko !== $filterRisiko) {
                continue;
            }

            $riskCounts[$risiko]++;
            $totalHadirAll += $s['hadir'];
            $totalAbsAll += $s['totalAbsen'];
            $totalNilaiSumAll += $s['nilaiSum'];
            $totalNilaiCntAll += $s['nilaiCount'];
            $totalLunasAll += $s['lunasTagihan'];
            $totalTagAll += $s['totalTagihan'];

            if ($s['nilaiCount'] > 0) {
                if ($attPct >= 85) {
                    $highAttNilai['sum'] += $avgNil;
                    $highAttNilai['count']++;
                } else {
                    $lowAttNilai['sum'] += $avgNil;
                    $lowAttNilai['count']++;
                }
            }

            $kl = $s['kelas'];
            if (!isset($kelasAgg[$kl])) {
                $kelasAgg[$kl] = ['hadir' => 0, 'absTotal' => 0, 'nilSum' => 0.0, 'nilCnt' => 0, 'berisiko' => 0, 'siswa' => 0];
            }
            $kelasAgg[$kl]['hadir'] += $s['hadir'];
            $kelasAgg[$kl]['absTotal'] += $s['totalAbsen'];
            $kelasAgg[$kl]['nilSum'] += $s['nilaiSum'];
            $kelasAgg[$kl]['nilCnt'] += $s['nilaiCount'];
            $kelasAgg[$kl]['siswa']++;
            if ($risiko === 'tinggi') {
                $kelasAgg[$kl]['berisiko']++;
            }

            $studentList[] = [
                'kode' => $s['kode'],
                'kelas' => $s['kelas'],
                'kehadiranPct' => $attPct,
                'terlambat' => $s['terlambat'],
                'rataNilai' => $avgNil,
                'prestasi' => $s['prestasiCount'],
                'belumLunas' => $s['belumLunas'],
                'risiko' => $risiko,
                'rekomendasi' => $rekomendasi,
            ];
        }

        // Urutkan siswa berisiko tinggi ke atas untuk tabel early-warning
        usort($studentList, function($a, $b) {
            $order = ['tinggi' => 0, 'pantauan' => 1, 'baik' => 2];
            $cmp = ($order[$a['risiko']] ?? 9) <=> ($order[$b['risiko']] ?? 9);
            if ($cmp !== 0) return $cmp;
            return $a['kehadiranPct'] <=> $b['kehadiranPct'];
        });

        $totalFiltered = count($studentList);
        $kehadiranRate = $totalAbsAll > 0 ? round(($totalHadirAll / $totalAbsAll) * 100, 1) : 0.0;
        $rataNilaiAll  = $totalNilaiCntAll > 0 ? round($totalNilaiSumAll / $totalNilaiCntAll, 1) : 0.0;
        $kepatuhanSpp  = $totalTagAll > 0 ? round(($totalLunasAll / $totalTagAll) * 100, 1) : 0.0;
        $berisikoCnt   = $riskCounts['tinggi'];
        $berisikoPct   = $totalFiltered > 0 ? round(($berisikoCnt / $totalFiltered) * 100, 1) : 0.0;

        // Siapkan chart 1: Tren Kehadiran
        $trendDates = []; $trendLabels = []; $trendHadir = []; $trendTerlambat = []; $trendTidakHadir = [];
        foreach ($trendByDate as $tgl => $v) {
            $trendDates[] = $tgl;
            $trendLabels[] = date('d M', strtotime($tgl));
            $trendHadir[] = $v['hadir'];
            $trendTerlambat[] = $v['terlambat'];
            $trendTidakHadir[] = $v['tidakHadir'];
        }

        // Siapkan chart 2: Per Kelas
        ksort($kelasAgg);
        $kelasLabels = []; $kelasKehadiran = []; $kelasNilai = []; $kelasBerisiko = [];
        $worstKelas = null; $worstKelasAtt = 101;
        foreach ($kelasAgg as $kl => $agg) {
            $attK = $agg['absTotal'] > 0 ? round(($agg['hadir'] / $agg['absTotal']) * 100, 1) : 0.0;
            $nilK = $agg['nilCnt'] > 0 ? round($agg['nilSum'] / $agg['nilCnt'], 1) : 0.0;
            $kelasLabels[] = $kl;
            $kelasKehadiran[] = $attK;
            $kelasNilai[] = $nilK;
            $kelasBerisiko[] = $agg['berisiko'];
            if ($attK < $worstKelasAtt) {
                $worstKelasAtt = $attK;
                $worstKelas = $kl;
            }
        }

        // Siapkan chart 3: Per Mapel
        $mapelLabels = []; $mapelAvg = []; $mapelTuntas = [];
        $lowestMapel = null; $lowestMapelAvg = 101;
        foreach ($mapelStats as $mpl => $ms) {
            $avgM = $ms['count'] > 0 ? round($ms['sum'] / $ms['count'], 1) : 0.0;
            $tunM = $ms['count'] > 0 ? round(($ms['tuntas'] / $ms['count']) * 100, 1) : 0.0;
            $mapelLabels[] = $mpl;
            $mapelAvg[] = $avgM;
            $mapelTuntas[] = $tunM;
            if ($avgM < $lowestMapelAvg) {
                $lowestMapelAvg = $avgM;
                $lowestMapel = $mpl;
            }
        }

        // Hitung 4 Insight Dinamis dari Data Terfilter
        $avgHighAtt = $highAttNilai['count'] > 0 ? round($highAttNilai['sum'] / $highAttNilai['count'], 1) : 0.0;
        $avgLowAtt  = $lowAttNilai['count'] > 0 ? round($lowAttNilai['sum'] / $lowAttNilai['count'], 1) : 0.0;
        $gapNilai   = round($avgHighAtt - $avgLowAtt, 1);

        $insights = [
            [
                'judul' => 'Korelasi Positif Kehadiran terhadap Nilai Akademik',
                'detail' => ($highAttNilai['count'] > 0 && $lowAttNilai['count'] > 0)
                    ? "Siswa dengan kehadiran >= 85% memiliki rata-rata nilai {$avgHighAtt}, sedangkan siswa dengan kehadiran < 85% rata-rata nilainya {$avgLowAtt} (selisih {$gapNilai} poin)."
                    : "Pada segmen filter ini terdapat {$totalFiltered} siswa dengan rata-rata kehadiran {$kehadiranRate}% dan rata-rata nilai {$rataNilaiAll}."
            ],
            [
                'judul' => 'Titik Konsentrasi Risiko Kehadiran per Kelas',
                'detail' => $worstKelas
                    ? "Kelas {$worstKelas} mencatat tingkat kehadiran terendah sebesar {$worstKelasAtt}% dibanding rata-rata keseluruhan {$kehadiranRate}%."
                    : "Belum ada data kelas pada filter yang dipilih."
            ],
            [
                'judul' => 'Mata Pelajaran yang Memerlukan Penguatan Materi',
                'detail' => $lowestMapel
                    ? "Mata pelajaran {$lowestMapel} memiliki rata-rata nilai terendah ({$lowestMapelAvg}) dan menjadi prioritas pendampingan belajar."
                    : "Data nilai mata pelajaran belum tersedia."
            ],
            [
                'judul' => 'Deteksi Dini Siswa Berisiko & Kepatuhan Administrasi',
                'detail' => "Sebanyak {$berisikoCnt} siswa ({$berisikoPct}% dari {$totalFiltered} siswa terfilter) masuk kategori Risiko Tinggi dengan tingkat kepatuhan pembayaran SPP {$kepatuhanSpp}%."
            ]
        ];

        $warnAttCount = 0;
        $unpaidSppStudents = 0;
        $dualRiskCount = 0;
        foreach ($studentList as $stItem) {
            if ($stItem['kehadiranPct'] < 85 || $stItem['terlambat'] >= 3) {
                $warnAttCount++;
            }
            if ($stItem['belumLunas'] > 0) {
                $unpaidSppStudents++;
                if ($stItem['risiko'] === 'tinggi') {
                    $dualRiskCount++;
                }
            }
        }

        $recommendations = [
            [
                'judul' => $warnAttCount > 0
                    ? "Peringatan Dini Kehadiran ({$warnAttCount} Siswa)"
                    : 'Pemantauan Kehadiran Harian Optimal',
                'aksi' => $warnAttCount > 0
                    ? "Terdeteksi {$warnAttCount} dari {$totalFiltered} siswa memiliki kehadiran < 85% atau terlambat >= 3 kali. Kirim notifikasi pengingat otomatis ke wali kelas dan siswa."
                    : "Seluruh siswa pada filter ini menjaga kehadiran rata-rata {$kehadiranRate}% dengan keterlambatan terkendali."
            ],
            [
                'judul' => $lowestMapel ? "Klinik Remedial Terfokus pada {$lowestMapel}" : 'Klinik Remedial Terfokus',
                'aksi' => $lowestMapel
                    ? "Jadwalkan pendampingan tambahan untuk {$lowestMapel} (rata-rata {$lowestMapelAvg}) khususnya di kelas dengan tingkat risiko tinggi" . ($worstKelas ? " seperti {$worstKelas}." : '.')
                    : 'Jadwalkan pendampingan belajar pada mata pelajaran dengan nilai di bawah KKM 75.'
            ],
            [
                'judul' => $unpaidSppStudents > 0
                    ? "Pengingat SPP & Konseling ({$unpaidSppStudents} Siswa)"
                    : 'Kepatuhan Pembayaran SPP Terjaga',
                'aksi' => $unpaidSppStudents > 0
                    ? "Kepatuhan SPP saat ini {$kepatuhanSpp}% dengan {$unpaidSppStudents} siswa memiliki tagihan belum lunas" . ($dualRiskCount > 0 ? " ({$dualRiskCount} di antaranya berisiko tinggi)" : '') . ". Optimalkan pengingat otomatis H-10 dan kolaborasi guru–bendahara."
                    : "Kepatuhan pembayaran SPP pada filter ini mencapai {$kepatuhanSpp}%; lanjutkan pengingat jatuh tempo H-10 otomatis."
            ]
        ];

        $totalGuru = (int)$pdo->query("SELECT COUNT(*) FROM profil_guru")->fetchColumn();
        $totalSiswaAll = (int)$pdo->query("SELECT COUNT(*) FROM siswa WHERE status_siswa = 'aktif'")->fetchColumn();

        return [
            'success' => true,
            'kelasOptions' => $kelasRows,
            'datasetMeta' => [
                'label' => 'Data Sintetik Edukasi (Teranonimkan)',
                'sumber' => 'Dataset Sintetik EduInsight (Simulasi Sekolah Umum)',
                'periode' => '20 Hari Sekolah Aktif Terakhir & Semester 1',
                'jumlahSiswa' => $totalSiswaAll,
                'jumlahGuru' => $totalGuru,
                'jumlahAbsensi' => $totalAbsenLogs,
                'jumlahNilai' => $totalNilaiLogs,
                'jumlahTagihan' => $totalTagihanFiltered,
                'variabelUtama' => 'kode_siswa, kelas, kehadiran_pct, keterlambatan, rata_nilai, status_spp, kategori_risiko',
                'catatanPrivasi' => 'Seluruh identitas pribadi (nama asli, nomor telepon, alamat, NIK) dianonimkan menjadi kode Siswa-001..N sesuai ketentuan etika & privasi data.'
            ],
            'kpis' => [
                'kehadiranRate' => $kehadiranRate,
                'rataNilai' => $rataNilaiAll,
                'kepatuhanSppRate' => $kepatuhanSpp,
                'siswaBerisikoCount' => $berisikoCnt,
                'siswaBerisikoPct' => $berisikoPct,
                'totalSiswaFiltered' => $totalFiltered,
            ],
            'charts' => [
                'trendKehadiran' => [
                    'dates' => $trendDates,
                    'labels' => $trendLabels,
                    'hadir' => $trendHadir,
                    'terlambat' => $trendTerlambat,
                    'tidakHadir' => $trendTidakHadir,
                ],
                'perKelas' => [
                    'labels' => $kelasLabels,
                    'kehadiran' => $kelasKehadiran,
                    'rataNilai' => $kelasNilai,
                    'berisiko' => $kelasBerisiko,
                ],
                'perMapel' => [
                    'labels' => $mapelLabels,
                    'rataNilai' => $mapelAvg,
                    'tuntasPct' => $mapelTuntas,
                ],
                'distribusiRisiko' => $riskCounts,
            ],
            'insights' => $insights,
            'recommendations' => $recommendations,
            'earlyWarningRows' => $studentList,
        ];
    }
}

if (!function_exists('_resolveWaliKelasForSession')) {
    function _resolveWaliKelasForSession(PDO $pdo, array $sess): string {
        $ident = trim((string)($sess['identifier'] ?? ''));
        if ($ident === '') return '';
        try {
            $stKm = $pdo->prepare("SELECT nama_kelas FROM kelas_master WHERE wali_kelas = ? LIMIT 1");
            $stKm->execute([$ident]);
            $km = trim((string)$stKm->fetchColumn());
            if ($km !== '') return $km;
        } catch (Exception $e) {}
        try {
            $stU = $pdo->prepare("SELECT kelas_wali FROM users WHERE username = ? OR nip = ? LIMIT 1");
            $stU->execute([$ident, $ident]);
            return trim((string)$stU->fetchColumn());
        } catch (Exception $e) {}
        return '';
    }
}

switch ($action) {
    case 'getAdminStatistika':
        $sessStat = $currentSession ?? requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas']);
        $fKelas = trim((string)($input['kelas'] ?? $input['args'][0] ?? $_GET['kelas'] ?? ''));
        $fPeriode = trim((string)($input['periode'] ?? $input['args'][1] ?? $_GET['periode'] ?? 'all'));
        $fRisiko = trim((string)($input['risiko'] ?? $input['args'][2] ?? $_GET['risiko'] ?? ''));
        if (in_array($sessStat['role'] ?? '', ['guru', 'walikelas'], true)) {
            $waliKelas = _resolveWaliKelasForSession($pdo, $sessStat);
            if ($waliKelas === '') {
                sendJson(['success' => false, 'message' => 'Akses ditolak: menu Statistika hanya untuk Admin, Kepala Sekolah, atau Wali Kelas.']);
            }
            $fKelas = $waliKelas;
        }
        sendJson(computeAnalyticsPayload($pdo, $fKelas, $fPeriode, $fRisiko));
        break;

    case 'getStatistikaTrenDetail':
        $sessDet = $currentSession ?? requireAuth($pdo, $input, ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas']);
        $tgl = trim((string)($input['tanggal'] ?? $input['args'][0] ?? ''));
        $kat = trim((string)($input['kategori'] ?? $input['args'][1] ?? 'hadir'));
        $fKelas = trim((string)($input['kelas'] ?? $input['args'][2] ?? ''));
        if (in_array($sessDet['role'] ?? '', ['guru', 'walikelas'], true)) {
            $waliKelas = _resolveWaliKelasForSession($pdo, $sessDet);
            if ($waliKelas === '') {
                sendJson(['success' => false, 'message' => 'Akses ditolak.']);
            }
            $fKelas = $waliKelas;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            sendJson(['success' => false, 'message' => 'Tanggal tidak valid.']);
        }
        $sqlDet = "SELECT TRIM(nisn) AS nisn, nama, kelas, jam_datang, status, keterangan_waktu, mata_pelajaran FROM absensi WHERE tanggal = ?";
        $paramsDet = [$tgl];
        if ($fKelas !== '') {
            $sqlDet .= " AND kelas = ?";
            $paramsDet[] = $fKelas;
        }
        if ($kat === 'hadir') {
            $sqlDet .= " AND status = 'Hadir' AND (keterangan_waktu IS NULL OR keterangan_waktu NOT LIKE '%Terlambat%')";
        } elseif ($kat === 'terlambat') {
            $sqlDet .= " AND status = 'Hadir' AND keterangan_waktu LIKE '%Terlambat%'";
        } else {
            $sqlDet .= " AND status <> 'Hadir'";
        }
        $sqlDet .= " ORDER BY kelas ASC, nama ASC";
        $stDet = $pdo->prepare($sqlDet);
        $stDet->execute($paramsDet);
        sendJson(['success' => true, 'data' => $stDet->fetchAll(PDO::FETCH_ASSOC)]);
        break;

    case 'getAnalyticsShowcase':
        $fKelas = trim((string)($input['kelas'] ?? $input['args'][0] ?? $_GET['kelas'] ?? ''));
        $fPeriode = trim((string)($input['periode'] ?? $input['args'][1] ?? $_GET['periode'] ?? 'all'));
        $fRisiko = trim((string)($input['risiko'] ?? $input['args'][2] ?? $_GET['risiko'] ?? ''));
        sendJson(computeAnalyticsPayload($pdo, $fKelas, $fPeriode, $fRisiko));
        break;

    case 'exportAnalyticsCsv':
        $fKelas = trim((string)($_GET['kelas'] ?? $input['kelas'] ?? ''));
        $fPeriode = trim((string)($_GET['periode'] ?? $input['periode'] ?? 'all'));
        $fRisiko = trim((string)($_GET['risiko'] ?? $input['risiko'] ?? ''));
        $payload = computeAnalyticsPayload($pdo, $fKelas, $fPeriode, $fRisiko);
        $rows = $payload['earlyWarningRows'] ?? [];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="eduinsight_dataset_sintetik_teranonimkan.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['kode_siswa', 'kelas', 'kehadiran_pct', 'terlambat', 'rata_nilai', 'prestasi', 'tagihan_belum_lunas', 'kategori_risiko', 'rekomendasi']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['kode'],
                $r['kelas'],
                $r['kehadiranPct'],
                $r['terlambat'],
                $r['rataNilai'],
                $r['prestasi'],
                $r['belumLunas'],
                $r['risiko'],
                $r['rekomendasi'],
            ]);
        }
        fclose($out);
        exit;

    case 'demoLogin':
        $demoRole = strtolower(trim((string)($input['role'] ?? $input['args'][0] ?? 'admin')));
        $allowedDemoRoles = ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas', 'bendahara', 'siswa'];
        if (!in_array($demoRole, $allowedDemoRoles, true)) {
            sendJson(['success' => false, 'message' => 'Role demo tidak valid.']);
        }

        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

        if ($demoRole === 'siswa') {
            $st = $pdo->query("SELECT * FROM siswa WHERE status_siswa = 'aktif' ORDER BY id ASC LIMIT 1");
            $sRow = $st->fetch();
            if (!$sRow) {
                ensureCompetitionSyntheticDataset($pdo);
                $sRow = $pdo->query("SELECT * FROM siswa WHERE status_siswa = 'aktif' ORDER BY id ASC LIMIT 1")->fetch();
            }
            if (!$sRow) {
                sendJson(['success' => false, 'message' => 'Akun demo siswa belum tersedia.']);
            }
            $pdo->prepare("INSERT INTO sessions (token, identifier, role, expiry) VALUES (?, ?, 'siswa', ?)")->execute([$token, $sRow['nisn'], $expiry]);
            setAuthCookie($token, 86400);
            sendJson([
                'success' => true,
                'role' => 'siswa',
                'username' => $sRow['nisn'],
                'nama' => 'Demo Siswa (' . $sRow['kelas'] . ')',
                'kelas' => $sRow['kelas'],
                'tempatLahir' => '',
                'tanggalLahir' => '',
                'foto' => null,
                'alamat' => '',
                'nip' => null,
                'nisn' => $sRow['nisn'],
            ]);
        }

        if ($demoRole === 'walikelas') {
            $uRow = $pdo->query("SELECT * FROM users WHERE role IN ('guru','walikelas') AND kelas_wali IS NOT NULL AND kelas_wali <> '' ORDER BY id ASC LIMIT 1")->fetch();
        } elseif ($demoRole === 'guru') {
            $uRow = $pdo->query("SELECT * FROM users WHERE role = 'guru' AND (kelas_wali IS NULL OR kelas_wali = '') ORDER BY id ASC LIMIT 1")->fetch();
            if (!$uRow) {
                $uRow = $pdo->query("SELECT * FROM users WHERE role = 'guru' ORDER BY id ASC LIMIT 1")->fetch();
            }
        } else {
            $stU = $pdo->prepare("SELECT * FROM users WHERE role = ? ORDER BY id ASC LIMIT 1");
            $stU->execute([$demoRole]);
            $uRow = $stU->fetch();
            if (!$uRow && $demoRole === 'kepsek') {
                $pdo->prepare("INSERT IGNORE INTO users (username, password, role, nama) VALUES ('kepsek', ?, 'kepsek', 'Kepala Sekolah')")
                    ->execute([password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT)]);
                $stU->execute(['kepsek']);
                $uRow = $stU->fetch();
            }
        }
        if (!$uRow) {
            ensureCompetitionSyntheticDataset($pdo);
            $stU = $pdo->prepare("SELECT * FROM users WHERE role = ? ORDER BY id ASC LIMIT 1");
            $stU->execute([$demoRole === 'walikelas' ? 'guru' : $demoRole]);
            $uRow = $stU->fetch();
        }
        if (!$uRow) {
            sendJson(['success' => false, 'message' => "Akun demo {$demoRole} belum tersedia."]);
        }
        $identifier = $uRow['username'];
        $pdo->prepare("INSERT INTO sessions (token, identifier, role, expiry) VALUES (?, ?, ?, ?)")->execute([$token, $identifier, $uRow['role'], $expiry]);
        setAuthCookie($token, 86400);

        $resolvedWaliDemo = ($uRow['role'] === 'guru' || $uRow['role'] === 'walikelas')
            ? _resolveWaliKelasForSession($pdo, ['identifier' => $uRow['username']])
            : '';
        sendJson([
            'success' => true,
            'role' => $uRow['role'] === 'walikelas' ? 'guru' : $uRow['role'],
            'username' => $uRow['username'],
            'nama' => $uRow['nama'] ?: ('Demo ' . ucfirst($uRow['role'])),
            'kelas' => $uRow['kelas'] ?? '',
            'kelasWali' => $resolvedWaliDemo,
            'mengajar' => $uRow['mengajar'] ?? '',
            'nip' => $uRow['nip'] ?? null,
            'nisn' => null,
        ]);
        break;
}
