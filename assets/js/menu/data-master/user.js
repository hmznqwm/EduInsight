// data-master/guru.js
// Sub-modul Data Master: Akun Guru (kelola akses login guru & wali kelas).
// Dipecah dari assets/js/menu/data-master.js -- butuh core.js dimuat lebih dulu.

function loadDataGuru() {
        stopAndBack(false);
        setActiveMenu('User');
        showView('view-data-guru');
        // Jangan reset pilihan saat render/menu dipanggil ulang; pilihan harus stabil selama sesi.
        updateBulkDeleteUI('guru');
        const checkAllGuruEl = document.getElementById('checkAllGuru');
        if (checkAllGuruEl) checkAllGuruEl.checked = false;
        // Reset role filter UI ke "Semua Role" saat menu dibuka ulang
        const roleDropdown = document.getElementById('filterRoleGuru');
        if (roleDropdown && !tableState.guru.roleFilter) {
            roleDropdown.value = '';
        }
        if (tableState.guru.fullData.length > 0) {
            processTableData('guru');
        } else {
            document.getElementById('tbody-guru').innerHTML = '<tr><td colspan="5" class="p-8 text-center text-gray-500"><i class="fas fa-circle-notch fa-spin mr-2"></i>Memuat akun staf...</td></tr>';
            const token = currentUser.token;
            siakadRun.withSuccessHandler(result => {
                if (result.success) {
                    tableState.guru.fullData = result.data;
                    processTableData('guru');
                } else {
                    document.getElementById('tbody-guru').innerHTML = `<tr><td colspan="5" class="p-8 text-center text-red-500 font-bold"><i class="fas fa-exclamation-triangle mr-2"></i>${escapeHtml(result.message)}</td></tr>`;
                    showAlert('error', result.message);
                }
            })
            .withFailureHandler(error => {
                document.getElementById('tbody-guru').innerHTML = `<tr><td colspan="5" class="p-8 text-center text-red-500">Gagal koneksi: ${escapeHtml(error)}</td></tr>`;
            })
            .getManagedUsers(token);
        }
    }
function renderGuruRows(data, startIdx) {
    const tbody = document.getElementById('tbody-guru');
    if (data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-gray-400">Data tidak ditemukan.</td></tr>';
        return;
    }
    tbody.innerHTML = data.map((guru, i) => {
        const roleInfo = getRoleBadgeInfo(guru.role);
        const isSelected = selectedGuruIds.has(String(guru.username));
        return `
    <tr class="hover:bg-gray-50 transition border-b border-gray-50 group select-row-target ${isSelected ? 'bg-blue-50/60 selected-row' : ''}" tabindex="0" data-id="${escapeHtml(guru.username)}" data-type="guru">
        <td class="guru-col-checkbox p-1.5 md:p-3 text-center hidden md:table-cell">
            <input type="checkbox" hidden tabindex="-1" class="chk-guru w-3.5 h-3.5 rounded border-gray-300 cursor-pointer accent-[#14532d]" value="${escapeHtml(guru.username)}" ${isSelected ? 'checked' : ''} onchange="toggleGuruRow(this.value, this.checked)">
        </td>
        <td class="p-1.5 md:p-3 text-center text-gray-500 text-[10px] md:text-sm">${startIdx + i + 1}</td>
        <td class="p-1.5 md:p-3 font-bold text-xs md:text-sm text-gray-800">
            <div class="flex items-center">
                <div class="relative mr-2 shrink-0 avatar-badge-slot">
                    <div class="w-7 h-7 md:w-8 md:h-8 rounded-full flex items-center justify-center text-xs font-bold transition-colors duration-150 ${isSelected ? 'bg-[#14532d] text-white' : 'bg-[#d4e4d7] text-[#434343]'}" data-initial="${escapeHtml((guru.username || '?').charAt(0).toUpperCase())}">
                        ${isSelected ? '<i class="fas fa-check text-[10px]"></i>' : escapeHtml((guru.username || '?').charAt(0).toUpperCase())}
                    </div>
                </div>
                <div class="min-w-0">
                    <span class="truncate block text-xs">${escapeHtml(guru.username)}</span>
                </div>
            </div>
        </td>
        <td class="guru-col-role p-1.5 md:p-3 text-xs md:text-sm">
            <span class="px-2 py-1 rounded text-xs font-bold ${roleInfo.color}">${roleInfo.label}</span>
        </td>
        <td class="p-1.5 md:p-3 text-center">
            <div class="flex justify-center space-x-2 opacity-80 group-hover:opacity-100">
                ${(currentUser.role === 'admin') ? `<button onclick='editGuru(${safeJsonAttr(guru)})' class="btn-aksi-tabel aksi-edit text-[10px] md:text-xs" title="Edit Akun"><i class="fas fa-edit"></i></button>` : ''}
            </div>
        </td>
    </tr>`}).join('');
    updateSelectAllHeaderState('guru');
}
function showAddGuruModal() { showModal(createGuruModal(), 'max-w-md'); }
function editGuru(account) { showModal(createGuruModal(account), 'max-w-md'); }

function createGuruModal(account = null) {
    const editing = account !== null;
    const roles = [
        ['admin', 'Admin'],
        ['kepsek', 'Kepala Sekolah'],
        ['sekretaris', 'Sekretaris'],
        ['bendahara', 'Bendahara'],
        ['inventaris', 'Inventaris & Prestasi']
    ];
    const currentRoleVal = account?.role === 'pencatat' ? 'inventaris' : (account?.role || 'inventaris');
    const options = roles.map(([value, label]) =>
        `<option value="${value}" ${currentRoleVal === value ? 'selected' : ''}>${label}</option>`
    ).join('');
    const field = 'w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-lg p-2.5';
    return `
        <form onsubmit="saveGuru(event, ${editing})">
            <div class="px-5 py-4 border-b border-gray-100">
                <h3 class="font-bold text-base text-gray-800">${editing ? 'Edit akun staf' : 'Tambah akun staf'}</h3>
            </div>
            <div class="px-5 py-4 space-y-3">
                <label class="block text-xs font-semibold text-gray-700">Role
                    <select class="${field} mt-1" name="role" required>${options}</select>
                </label>
                <label class="block text-xs font-semibold text-gray-700">Username
                    <input class="${field} mt-1" name="username" value="${escapeHtml(account?.username || '')}" required autocomplete="off">
                </label>
                <label class="block text-xs font-semibold text-gray-700">Password
                    <input class="${field} mt-1" type="password" name="password" autocomplete="new-password"
                        ${editing ? 'placeholder="Kosongkan jika tidak diubah"' : 'required'}>
                </label>
                ${editing ? `<input type="hidden" name="oldUsername" value="${escapeHtml(account.username)}">` : ''}
            </div>
            <div class="flex flex-wrap justify-end gap-2 px-5 py-3 border-t border-gray-100">
                <button type="button" onclick="closeModal()" class="record-action-button rounded-lg px-4 py-2 text-sm font-semibold">Batal</button>
                <button type="submit" class="bg-[#14532d] text-white rounded-lg px-4 py-2 text-sm font-semibold">Simpan</button>
            </div>
        </form>`;
}

    // ==========================================
    // KELOLA KELAS & MATA PELAJARAN GURU (multi kelas, multi mapel)
    // ==========================================
    function openMengajarModal(nip, namaGuru) {
        showModal(`
        <div>
            <div class="flex items-center justify-between px-6 pt-5 pb-4 border-b border-gray-100">
                <div>
                    <h3 class="font-bold text-base text-gray-800">Kelas & Mata Pelajaran</h3>
                    <p class="text-xs text-gray-500">${escapeHtml(namaGuru || nip)}</p>
                </div>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 w-7 h-7 flex items-center justify-center rounded-lg hover:bg-gray-100 transition"><i class="fas fa-times text-sm"></i></button>
            </div>
            <div class="px-6 py-4">
                <div id="mengajarRows" class="space-y-2 mb-3" style="max-height:320px; overflow-y:auto;">
                    <p class="text-xs text-gray-400 text-center py-4"><i class="fas fa-circle-notch fa-spin mr-1"></i> Memuat data...</p>
                </div>
                <button type="button" onclick="addMengajarRow()" class="w-full border border-dashed border-gray-300 text-gray-500 py-2 rounded-lg text-xs font-bold hover:bg-gray-50 transition mb-4">
                    <i class="fas fa-plus mr-1"></i> Tambah Baris Kelas + Mapel
                </button>
                <div class="flex gap-2">
                    <button type="button" onclick="closeModal()" class="flex-1 bg-gray-100 text-gray-600 py-2.5 rounded-xl text-sm font-bold hover:bg-gray-200 transition">Batal</button>
                    <button type="button" id="btnSaveMengajar" onclick="saveMengajarRows('${nip}')" class="flex-1 bg-[#14532d] hover:bg-[#123c25] text-white py-2.5 rounded-xl text-sm font-bold shadow transition active:scale-95">Simpan</button>
                </div>
            </div>
        </div>`, 'max-w-md');

        // Ambil daftar kelas & mapel master, lalu data assignment yang sudah ada
        Promise.all([
            new Promise(resolve => siakadRun.withSuccessHandler(resolve).withFailureHandler(() => resolve([])).getDaftarKelas()),
            new Promise(resolve => siakadRun.withSuccessHandler(resolve).withFailureHandler(() => resolve([])).getDaftarMapel()),
            new Promise(resolve => siakadRun.withSuccessHandler(resolve).withFailureHandler(() => resolve({ data: [] })).getGuruMengajarList(currentUser ? currentUser.token : null, nip))
        ]).then(([kelasList, mapelList, mengajarRes]) => {
            window._mengajarKelasOptions = kelasList || [];
            window._mengajarMapelOptions = mapelList || [];
            const rows = (mengajarRes && mengajarRes.data) ? mengajarRes.data : [];
            const container = document.getElementById('mengajarRows');
            if (!container) return;
            container.innerHTML = '';
            if (rows.length === 0) {
                addMengajarRow();
            } else {
                rows.forEach(r => addMengajarRow(r.kelas, r.mata_pelajaran));
            }
        });
    }

    function addMengajarRow(selectedKelas = '', selectedMapel = '', containerId = 'mengajarRows') {
        const container = document.getElementById(containerId);
        if (!container) return;
        const kelasOpts = (window._mengajarKelasOptions || []).map(k =>
            `<option value="${k}" ${k === selectedKelas ? 'selected' : ''}>${k}</option>`).join('');
        const rowId = 'mrow_' + Math.random().toString(36).slice(2, 9);
        const row = document.createElement('div');
        row.id = rowId;
        row.className = 'flex gap-2 items-center';
        row.innerHTML = `
            <select class="mengajar-kelas flex-1 bg-gray-50 border border-gray-200 text-gray-900 text-xs rounded-lg p-2">
                <option value="">- Pilih Kelas -</option>
                ${kelasOpts}
            </select>
            <div class="flex-1 relative min-w-0">
                <input type="text" class="mengajar-mapel w-full bg-gray-50 border border-gray-200 text-gray-900 text-xs rounded-lg p-2 pr-6"
                    placeholder="Ketik atau pilih mapel..." autocomplete="off" value="${selectedMapel}">
                <i class="fas fa-chevron-down text-[9px] text-gray-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            </div>
            <button type="button" onclick="document.getElementById('${rowId}').remove()" class="text-red-400 hover:text-red-600 w-8 h-8 flex items-center justify-center rounded-lg hover:bg-red-50 transition">
                <i class="fas fa-trash-alt text-xs"></i>
            </button>`;
        container.appendChild(row);
        // Dropdown mapel dibuat mengambang (position:fixed, appended ke <body>)
        // lewat setupMapelCombobox di core.js, supaya tidak ikut kepotong oleh
        // overflow-y:auto di container baris / body modal.
        setupMapelCombobox(row.querySelector('.mengajar-mapel'), () => window._mengajarMapelOptions || []);
    }

    // Sinkron mapel yang diketik manual (belum ada di daftar) ke mapel_master
    // lewat endpoint addMapel, supaya mapel baru langsung tersimpan sebagai
    // data master (bukan cuma tersimpan di penugasan guru ini saja).
    // mengajarList: array of { kelas, mata_pelajaran }
    function syncMapelBaruKeMaster(mengajarList) {
        const known = (window._mengajarMapelOptions || []).map(m => m.toLowerCase());
        const baru = [];
        (mengajarList || []).forEach(item => {
            const nama = (item.mata_pelajaran || '').trim();
            if (nama && !known.includes(nama.toLowerCase()) && !baru.some(b => b.toLowerCase() === nama.toLowerCase())) {
                baru.push(nama);
            }
        });
        if (baru.length === 0) return Promise.resolve();
        return Promise.all(baru.map(nama => new Promise(resolve => {
            siakadRun.withSuccessHandler(() => resolve()).withFailureHandler(() => resolve()).addMapel(nama);
        }))).then(() => {
            window._mengajarMapelOptions = [...(window._mengajarMapelOptions || []), ...baru].sort();
            if (typeof invalidateNilaiMapelCache === 'function') invalidateNilaiMapelCache();
        });
    }

    function saveMengajarRows(nip) {
        const container = document.getElementById('mengajarRows');
        const btn = document.getElementById('btnSaveMengajar');
        if (!container) return;
        const assignments = [];
        container.querySelectorAll('.mengajar-kelas').forEach(sel => {
            const row = sel.closest('div');
            const kelas = sel.value;
            const mapel = row.querySelector('.mengajar-mapel')?.value || '';
            if (kelas && mapel) assignments.push({ kelas: kelas, mata_pelajaran: mapel });
        });
        if (assignments.length === 0) {
            showAlert('error', 'Isi minimal satu baris kelas + mata pelajaran, atau hapus semua baris kosong.');
            return;
        }
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-2"></i> Menyimpan...'; }
        syncMapelBaruKeMaster(assignments).then(() => {
            siakadRun
                .withSuccessHandler(r => {
                    if (r && r.success) {
                        closeModal();
                        tableState.guru.fullData = [];
                        if (typeof loadDataGuru === 'function') loadDataGuru();
                        showAlert('success', 'Kelas & mata pelajaran guru berhasil disimpan');
                    } else {
                        if (btn) { btn.disabled = false; btn.innerHTML = 'Simpan'; }
                        showAlert('error', r ? r.message : 'Gagal menyimpan');
                    }
                })
                .withFailureHandler(err => {
                    if (btn) { btn.disabled = false; btn.innerHTML = 'Simpan'; }
                    showAlert('error', 'Gagal koneksi server: ' + err);
                })
                .setGuruMengajarList(currentUser ? currentUser.token : null, nip, assignments);
        });
    }

function saveGuru(e, isEdit) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML; 
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-2"></i> Menyimpan...';
    btn.classList.add('opacity-75', 'cursor-not-allowed');
    const fd = new FormData(form);
    const username = fd.get('username'); 
    const password = fd.get('password');
    const role = fd.get('role');
    const token = currentUser.token;
    const onComplete = (r) => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        btn.classList.remove('opacity-75', 'cursor-not-allowed');
        if (r && r.success) {
            closeModal();
            tableState.guru.fullData = [];
            loadDataGuru();
            showAlert('success', isEdit ? 'Data user berhasil diperbarui' : 'Akun user berhasil dibuat');
        } else {
            showAlert('error', r ? r.message : 'Terjadi kesalahan tidak diketahui');
        }
    };
    const onFailure = (error) => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        btn.classList.remove('opacity-75', 'cursor-not-allowed');
        showAlert('error', String(error && error.message ? error.message : error).replace(/^Error:\s*/, ''));
    };
    const request = siakadRun.withSuccessHandler(onComplete).withFailureHandler(onFailure);
    if (isEdit) request.updateGuru(token, fd.get('oldUsername'), username, password, '', null, role);
    else request.addGuru(token, username, password, '', null, role);
}
    function triggerImportGuru() {
        document.getElementById('fileInputGuru').click();
    }
    async function handleFileImportGuru(input) {
        await readSpreadsheetImport(input, jsonData => {
            if (jsonData.length === 0) {
                hideLoading();
                showAlert('error', 'File Excel kosong atau format salah.');
                input.value = ''; 
                return;
            }
            const firstRow = jsonData[0];
            const hasUser = firstRow.hasOwnProperty('Username');
            const hasPass = firstRow.hasOwnProperty('Password');
            if (!hasUser || !hasPass || !firstRow.hasOwnProperty('Role')) {
                hideLoading();
                showAlert('error', 'Format Excel salah! Pastikan ada kolom Username, Password, dan Role.');
                input.value = '';
                return;
            }
            processImportGuru(jsonData, input);
        });
    }
    function processImportGuru(data, inputElement) {
        const formattedData = data.map(row => {
            const clean = importField;
            return {
                username: clean(row, ['Username'], false),
                password: clean(row, ['Password'], false),
                role: clean(row, ['Role', 'role'], false)
            };
        });
        siakadRun
            .withSuccessHandler(res => {
                hideLoading();
                inputElement.value = ''; 
                if (res.success) {
                    tableState.guru.fullData = []; 
                    loadDataGuru(); 
                    let msg = `Berhasil: ${res.added}, Gagal/Duplikat: ${res.skipped}`;
                    showAlert('success', 'Import akun staf selesai. ' + msg);
                } else {
                    showAlert('error', res.message);
                }
            })
            .withFailureHandler(err => {
                hideLoading();
                inputElement.value = '';
                showAlert('error', 'Error Server: ' + err);
            })
            .importGuruBulk(formattedData);
    }
    function syncGuruRoles() {
        Swal.fire({
            title: 'Sinkronisasi Role Guru?',
            html: `Role akun guru akan disesuaikan otomatis:<br><br>
                   <ul class="text-left text-sm text-gray-700 space-y-1 mx-4">
                     <li><i class="fas fa-chalkboard-teacher text-blue-500 mr-1"></i> <b>Wali Kelas</b> — dari data Manajemen Kelas</li>
                     <li><i class="fas fa-book-open text-green-500 mr-1"></i> <b>Guru Pengajar</b> — dari data Jadwal Pelajaran</li>
                   </ul>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sinkron Sekarang',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#14532d',
            cancelButtonColor: '#6f7c73',
            reverseButtons: true
        }).then(res => {
            if (!res.isConfirmed) return;
            showLoading();
            const token = currentUser ? currentUser.token : null;
            siakadRun
                .withSuccessHandler(r => {
                    hideLoading();
                    if (r && r.success) {
                        tableState.guru.fullData = [];
                        loadDataGuru();
                        showAlert('success', 'Sinkronisasi role selesai. Role guru telah diperbarui.');
                    } else {
                        showAlert('error', r ? r.message : 'Sinkronisasi gagal.');
                    }
                })
                .withFailureHandler(err => {
                    hideLoading();
                    showAlert('error', 'Gagal koneksi: ' + err);
                })
                .syncGuruRoles(token);
        });
    }
    function deleteGuruConfirm(username) {
        if (confirm(`Hapus akses untuk guru: ${username}?`)) {
            showLoading(); 
            const token = currentUser ? currentUser.token : null;
            siakadRun.withSuccessHandler(r => {
                hideLoading();
                if (r.success) {
                    tableState.guru.fullData = []; 
                    loadDataGuru();
                    showAlert('success', 'Akun guru berhasil dihapus');
                } else {
                    showAlert('error', r.message);
                }
            })
            .withFailureHandler(error => {
                hideLoading();
                showAlert('error', 'Gagal menghapus: ' + error);
            })
            .deleteGuru(token, username); 
        }
    }