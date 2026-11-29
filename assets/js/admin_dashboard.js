// 1. FILTER KARTU STATISTIK & PAGINATION MAKSIMAL 5 DATA PER HALAMAN
let halamanAdminAktif = 1;
let filterAdminAktif  = 'semua';
const batasAdminPerHalaman = 5;

function filterStatusAdmin(status) {
    if (filterAdminAktif === status && status !== 'semua') {
        filterAdminAktif = 'semua';
    } else {
        filterAdminAktif = status;
    }
    halamanAdminAktif = 1;

    ['menunggu', 'diterima', 'dikembalikan'].forEach(st => {
        const card = document.getElementById('cardStat-' + st);
        if (card) {
            card.classList.toggle('stat-active', filterAdminAktif === st);
        }
    });

    const btnReset = document.getElementById('btnResetFilterAdmin');
    if (btnReset) {
        btnReset.classList.toggle('d-none', filterAdminAktif === 'semua');
    }

    renderPaginationAdmin();
}

function renderPaginationAdmin() {
    const semuaBaris = Array.from(document.querySelectorAll('.baris-peminjaman-admin'));
    const barisCocok = semuaBaris.filter(tr => {
        if (filterAdminAktif === 'semua') return true;
        return tr.getAttribute('data-status') === filterAdminAktif;
    });

    const totalData    = barisCocok.length;
    const totalHalaman = Math.max(1, Math.ceil(totalData / batasAdminPerHalaman));

    if (halamanAdminAktif > totalHalaman) halamanAdminAktif = totalHalaman;
    if (halamanAdminAktif < 1) halamanAdminAktif = 1;

    const mulai   = (halamanAdminAktif - 1) * batasAdminPerHalaman;
    const selesai = mulai + batasAdminPerHalaman;

    semuaBaris.forEach(tr => tr.style.display = 'none');

    barisCocok.forEach((tr, index) => {
        if (index >= mulai && index < selesai) {
            tr.style.display = '';
            const kolomNo = tr.querySelector('.nomor-urut-admin');
            if (kolomNo) kolomNo.innerText = index + 1;
        }
    });

    const barisKosong = document.getElementById('barisKosongFilterAdmin');
    if (barisKosong && semuaBaris.length > 0) {
        barisKosong.style.display = (totalData === 0) ? '' : 'none';
    }

    const infoEl = document.getElementById('infoHalamanAdmin');
    const ketEl  = document.getElementById('keteranganDataAdmin');
    if (infoEl) infoEl.innerText = `Hal. ${halamanAdminAktif} dari ${totalHalaman}`;
    if (ketEl) {
        const tampilMulai   = totalData === 0 ? 0 : mulai + 1;
        const tampilSelesai = Math.min(selesai, totalData);
        ketEl.innerText = `Menampilkan ${tampilMulai}–${tampilSelesai} dari ${totalData} pengajuan`;
    }

    ['btnPrevAdmin', 'btnPrevAdminBawah'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.disabled = (halamanAdminAktif <= 1);
    });
    ['btnNextAdmin', 'btnNextAdminBawah'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.disabled = (halamanAdminAktif >= totalHalaman);
    });
}

function gantiHalamanAdmin(arah) {
    halamanAdminAktif += arah;
    renderPaginationAdmin();
}

// 2. KALENDER AGENDA SARPRAS (READ-ONLY INSPEKSI JADWAL)
let dataJadwalAdmin  = [];
let tglKalenderAdmin = new Date();

function renderKalenderAdmin() {
    const grid = document.getElementById('calendar-grid-admin');
    const labelBulan = document.getElementById('month-year-admin');
    if (!grid || !labelBulan) return;

    const tahun = tglKalenderAdmin.getFullYear();
    const bulan = tglKalenderAdmin.getMonth();
    const namaBulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    labelBulan.innerText = `${namaBulan[bulan]} ${tahun}`;

    const hariIniObj = new Date();
    const hariIniStr = `${hariIniObj.getFullYear()}-${String(hariIniObj.getMonth() + 1).padStart(2, '0')}-${String(hariIniObj.getDate()).padStart(2, '0')}`;

    grid.innerHTML = '';
    ['Min','Sen','Sel','Rab','Kam','Jum','Sab'].forEach(h => {
        const dh = document.createElement('div');
        dh.className = 'day-name';
        dh.innerText = h;
        grid.appendChild(dh);
    });

    const hariPertama = new Date(tahun, bulan, 1).getDay();
    const jumlahHari  = new Date(tahun, bulan + 1, 0).getDate();

    for (let i = 0; i < hariPertama; i++) {
        const kosong = document.createElement('div');
        kosong.className = 'day empty';
        grid.appendChild(kosong);
    }

    for (let d = 1; d <= jumlahHari; d++) {
        const tglStr = `${tahun}-${String(bulan + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        const cell = document.createElement('div');
        cell.className = 'day';
        cell.innerText = d;

        if (tglStr === hariIniStr) {
            cell.classList.add('cal-admin-today');
        }

        const agendaHariIni = dataJadwalAdmin.filter(j => tglStr >= j.mulai && tglStr <= j.selesai);
        if (agendaHariIni.length > 0) {
            const adaDiterima = agendaHariIni.some(j => ['diterima','disetujui','dipinjam','aktif'].includes(j.status));
            cell.classList.add(adaDiterima ? 'cal-admin-aktif' : 'cal-admin-menunggu');
        }

        cell.addEventListener('click', () => {
            document.querySelectorAll('#calendar-grid-admin .day').forEach(el => el.classList.remove('cal-admin-selected'));
            cell.classList.add('cal-admin-selected');
            tampilkanAgendaTanggal(tglStr, agendaHariIni);
        });

        grid.appendChild(cell);
    }
}

function tampilkanAgendaTanggal(tglStr, list) {
    const box = document.getElementById('infoTanggalKalenderAdmin');
    if (!box) return;

    if (list.length === 0) {
        box.innerHTML = `<div class="font-weight-bold text-dark mb-1">${tglStr}</div><span class="text-muted">Tidak ada agenda peminjaman sarpras pada tanggal ini.</span>`;
        return;
    }

    let html = `<div class="font-weight-bold text-primary mb-1">Agenda ${tglStr} (${list.length} Kegiatan):</div>`;
    list.forEach(item => {
        html += `
            <div class="d-flex justify-content-between align-items-center py-1 border-top">
                <div>
                    <div class="font-weight-bold text-dark">${item.org}</div>
                    <div class="text-muted">${item.event}</div>
                </div>
                <a href="peminjaman.php?detail=${item.id}" class="badge badge-primary px-2 py-1">Detail</a>
            </div>
        `;
    });
    box.innerHTML = html;
}

function prevMonthAdmin() {
    tglKalenderAdmin.setMonth(tglKalenderAdmin.getMonth() - 1);
    renderKalenderAdmin();
}

function nextMonthAdmin() {
    tglKalenderAdmin.setMonth(tglKalenderAdmin.getMonth() + 1);
    renderKalenderAdmin();
}

document.addEventListener('DOMContentLoaded', () => {
    const gridEl = document.getElementById('calendar-grid-admin');
    if (gridEl && gridEl.dataset.jadwal) {
        try {
            dataJadwalAdmin = JSON.parse(gridEl.dataset.jadwal);
        } catch (e) {
            dataJadwalAdmin = [];
        }
    }
    renderPaginationAdmin();
    renderKalenderAdmin();
});