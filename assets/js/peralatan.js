/* assets/js/peralatan.js - Pencarian & Filter Kondisi Katalog Peralatan */

let kondisiFilterAktif = 'semua';

function filterKondisiAlat(kondisi, btnEl) {
    kondisiFilterAktif = kondisi;
    document.querySelectorAll('.filter-pill-btn').forEach(b => b.classList.remove('active'));
    if (btnEl) btnEl.classList.add('active');
    terapkanFilterKatalog();
}

function terapkanFilterKatalog() {
    const inputCari = document.getElementById('cariAlat');
    if (!inputCari) return;

    const keyword = inputCari.value.toLowerCase().trim();
    const semuaItem = document.querySelectorAll('.item-alat');
    let jumlahTampil = 0;

    semuaItem.forEach(function(card) {
        const nama    = card.getAttribute('data-nama') || '';
        const kondisi = card.getAttribute('data-kondisi') || '';

        const cocokKeyword = nama.includes(keyword);
        let cocokFilter = true;

        if (kondisiFilterAktif === 'baik') {
            cocokFilter = (kondisi === 'baik');
        } else if (kondisiFilterAktif === 'rusak') {
            cocokFilter = kondisi.includes('rusak');
        }

        if (cocokKeyword && cocokFilter) {
            card.style.display = '';
            jumlahTampil++;
        } else {
            card.style.display = 'none';
        }
    });

    const pesanKosong = document.getElementById('pesanTidakDitemukan');
    if (pesanKosong && semuaItem.length > 0) {
        if (jumlahTampil === 0) {
            pesanKosong.classList.remove('d-none');
        } else {
            pesanKosong.classList.add('d-none');
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const inputCari = document.getElementById('cariAlat');
    if (inputCari) {
        inputCari.addEventListener('keyup', terapkanFilterKatalog);
    }
});