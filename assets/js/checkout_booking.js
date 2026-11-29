// ==========================================================================
// assets/js/checkout_booking.js
// Kalender Interaktif, Cek Ketersediaan Real-time, Keranjang & Konfirmasi
// ==========================================================================

let tanggalSekarang = new Date();
let bulanAktif = tanggalSekarang.getMonth();
let tahunAktif = tanggalSekarang.getFullYear();

const namaBulan = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember"
];

let keranjangAlat = {};
let cacheDaftarAlat = {};
let dataAlatTerakhir = [];
let kataKunciCari = "";

function getTodayLocalStr() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

// 1. Render Kalender & Status Ketersediaan Bulanan
function renderKalender() {
    const grid = document.getElementById("calendar-grid");
    const judul = document.getElementById("month-year");
    if (!grid || !judul) return;

    judul.innerText = `${namaBulan[bulanAktif]} ${tahunAktif}`;
    grid.innerHTML = "";

    const namaHari = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];
    namaHari.forEach(hari => {
        grid.innerHTML += `<div class="calendar-day-name">${hari}</div>`;
    });

    const hariPertama = new Date(tahunAktif, bulanAktif, 1).getDay();
    const jumlahHari = new Date(tahunAktif, bulanAktif + 1, 0).getDate();
    const todayStr = getTodayLocalStr();

    for (let i = 0; i < hariPertama; i++) {
        grid.innerHTML += `<div></div>`;
    }

    for (let tgl = 1; tgl <= jumlahHari; tgl++) {
        const blnPad = String(bulanAktif + 1).padStart(2, '0');
        const tglPad = String(tgl).padStart(2, '0');
        const fullDate = `${tahunAktif}-${blnPad}-${tglPad}`;
        const kelasHariIni = (fullDate === todayStr) ? "hari-ini" : "";

        grid.innerHTML += `
            <div id="tgl_${fullDate}" class="calendar-date ${kelasHariIni}" onclick="bukaCheckoutTanggal('${fullDate}')" title="Klik untuk booking tanggal ${fullDate}">
                ${tgl}
            </div>
        `;
    }

    fetch(`cek_ketersediaan.php?mode=kalender&bulan=${bulanAktif + 1}&tahun=${tahunAktif}`)
        .then(async res => {
            const raw = await res.text();
            try {
                return JSON.parse(raw);
            } catch (e) {
                return {};
            }
        })
        .then(statusBooking => {
            if (!statusBooking || typeof statusBooking !== 'object') return;
            Object.keys(statusBooking).forEach(tglKey => {
                const el = document.getElementById(`tgl_${tglKey}`);
                if (el) {
                    if (statusBooking[tglKey] === "sebagian") el.classList.add("sebagian");
                    if (statusBooking[tglKey] === "full") el.classList.add("full");
                }
            });
        })
        .catch(err => console.error("Gagal memuat status kalender:", err));
}

function prevMonth() {
    bulanAktif--;
    if (bulanAktif < 0) {
        bulanAktif = 11;
        tahunAktif--;
    }
    renderKalender();
}

function nextMonth() {
    bulanAktif++;
    if (bulanAktif > 11) {
        bulanAktif = 0;
        tahunAktif++;
    }
    renderKalender();
}

// 2. Buka Modal Checkout saat Tanggal Diklik
function bukaCheckoutTanggal(tanggal) {
    const todayStr = getTodayLocalStr();
    if (tanggal < todayStr) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: "info",
                title: "Tanggal Sudah Berlalu",
                text: "Silakan pilih tanggal hari ini atau tanggal yang akan datang.",
                confirmButtonColor: "#2b6cb0"
            });
        } else {
            alert("Tanggal sudah berlalu. Silakan pilih tanggal hari ini atau yang akan datang.");
        }
        return;
    }

    keranjangAlat = {};
    kataKunciCari = "";
    updateRingkasanKeranjang();

    const labelEl = document.getElementById("labelTanggalPilih");
    const tglPinjamEl = document.getElementById("tgl_pinjam");
    const tglKembaliEl = document.getElementById("tgl_kembali");

    if (labelEl) labelEl.innerText = tanggal;
    if (tglPinjamEl) tglPinjamEl.value = tanggal;
    if (tglKembaliEl) {
        tglKembaliEl.value = tanggal;
        tglKembaliEl.min = tanggal;
    }

    $('#modalCheckout').modal('show');
    muatAlatTanggal();
}

// 3. Muat Daftar Peralatan & Sisa Stok dari Backend
function muatAlatTanggal() {
    const tglPinjamEl = document.getElementById("tgl_pinjam");
    const tglKembaliEl = document.getElementById("tgl_kembali");
    const container = document.getElementById("daftarPeralatanCheckout");

    if (!tglPinjamEl || !container) return;

    const tglPinjam = tglPinjamEl.value;
    let tglKembali = tglKembaliEl ? tglKembaliEl.value : tglPinjam;

    if (!tglKembali || tglKembali < tglPinjam) {
        tglKembali = tglPinjam;
        if (tglKembaliEl) tglKembaliEl.value = tglPinjam;
    }

    container.innerHTML = `
        <div class="col-12 text-center py-5 small text-muted">
            <i class="fas fa-spinner fa-spin mr-1 text-primary"></i> Memeriksa ketersediaan peralatan...
        </div>`;

    fetch(`cek_ketersediaan.php?mode=alat&tgl_pinjam=${encodeURIComponent(tglPinjam)}&tgl_kembali=${encodeURIComponent(tglKembali)}`)
        .then(async res => {
            const rawText = await res.text();
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}: File cek_ketersediaan.php tidak ditemukan.`);
            }
            try {
                return JSON.parse(rawText);
            } catch (e) {
                throw new Error("Respons server tidak valid: " + rawText.substring(0, 150));
            }
        })
        .then(dataAlat => {
            if (dataAlat && dataAlat.error) {
                throw new Error(dataAlat.error);
            }

            dataAlatTerakhir = Array.isArray(dataAlat) ? dataAlat : [];
            cacheDaftarAlat = {};

            dataAlatTerakhir.forEach(alat => {
                const idAlat = String(alat.peralatan_id);
                const stokTotal = parseInt(alat.stok_total) || 0;
                const sisaStok = parseInt(alat.sisa_stok) || 0;

                cacheDaftarAlat[idAlat] = {
                    nama: alat.nama_alat,
                    sisa: sisaStok,
                    total: stokTotal
                };

                if (keranjangAlat[idAlat]) {
                    if (sisaStok <= 0) {
                        delete keranjangAlat[idAlat];
                    } else if (keranjangAlat[idAlat].jumlah > sisaStok) {
                        keranjangAlat[idAlat].jumlah = sisaStok;
                        keranjangAlat[idAlat].max = sisaStok;
                    }
                }
            });

            updateRingkasanKeranjang();
            renderKartuPeralatan();
        })
        .catch(err => {
            console.error("Error muatAlatTanggal:", err);
            container.innerHTML = `
                <div class="col-12 p-3">
                    <div class="alert alert-danger mb-0 small" style="border-radius: 10px;">
                        <div class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Gagal Memuat Daftar Peralatan</div>
                        <div>${escapeHtml(err.message)}</div>
                        <button type="button" class="btn btn-sm btn-outline-danger mt-2" onclick="muatAlatTanggal()">
                            <i class="fas fa-redo mr-1"></i> Coba Muat Ulang
                        </button>
                    </div>
                </div>`;
        });
}

// 4. Render Kartu Peralatan dengan Pencarian & Kontrol Jumlah
function renderKartuPeralatan() {
    const container = document.getElementById("daftarPeralatanCheckout");
    if (!container) return;

    if (dataAlatTerakhir.length === 0) {
        container.innerHTML = `
            <div class="col-12 text-center py-5 text-muted small">
                <i class="fas fa-box-open fa-2x mb-2 d-block text-secondary"></i>
                Belum ada data peralatan yang tersedia di sistem.
            </div>`;
        return;
    }

    const filterLower = kataKunciCari.trim().toLowerCase();
    const listTampil = filterLower
        ? dataAlatTerakhir.filter(a => (a.nama_alat || '').toLowerCase().includes(filterLower))
        : dataAlatTerakhir;

    let html = `
        <div class="col-12">
            <div class="checkout-toolbar">
                <div class="checkout-search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text"
                           id="inputCariAlatCheckout"
                           class="checkout-search-input"
                           placeholder="Cari nama peralatan..."
                           value="${escapeHtml(kataKunciCari)}"
                           oninput="filterPeralatanCheckout(this.value)">
                </div>
                <div class="checkout-legend-pill">
                    <i class="fas fa-boxes text-primary mr-1"></i> ${listTampil.length} peralatan
                </div>
            </div>
        </div>
    `;

    if (listTampil.length === 0) {
        html += `
            <div class="col-12 text-center py-4 text-muted small">
                Tidak ditemukan peralatan dengan kata kunci "<b>${escapeHtml(kataKunciCari)}</b>".
            </div>`;
        container.innerHTML = html;
        fokusInputCari();
        return;
    }

    listTampil.forEach(alat => {
        const idAlat = String(alat.peralatan_id);
        const stokTotal = parseInt(alat.stok_total) || 0;
        const sisaStok = parseInt(alat.sisa_stok) || 0;
        const habis = sisaStok <= 0;
        const jmlSekarang = keranjangAlat[idAlat] ? keranjangAlat[idAlat].jumlah : 0;

        const namaSafe = escapeHtml(alat.nama_alat);
        const gambarSrc = alat.gambar ? `../gambar/${encodeURIComponent(alat.gambar)}` : `../gambar/logoBTH.png`;

        let kelasStok = 'tersedia';
        let labelStok = `Tersedia ${sisaStok} / ${stokTotal} unit`;
        if (habis) {
            kelasStok = 'habis';
            labelStok = `Stok habis (0/${stokTotal})`;
        } else if (sisaStok <= 2) {
            kelasStok = 'menipis';
            labelStok = `Sisa ${sisaStok} / ${stokTotal} unit`;
        }

        html += `
            <div class="col-md-6 mb-2">
                <div class="alat-item-card ${habis ? 'is-habis' : (jmlSekarang > 0 ? 'is-selected' : '')}">
                    <img src="${gambarSrc}" onerror="this.src='../gambar/logoBTH.png'" class="alat-thumb" alt="${namaSafe}">
                    <div class="alat-info">
                        <div class="alat-title" title="${namaSafe}">${namaSafe}</div>
                        <div class="alat-stok-tag ${kelasStok}">
                            <i class="fas ${habis ? 'fa-ban' : 'fa-check-circle'}"></i> ${labelStok}
                        </div>

                        <div>
                            ${habis ? `
                                <button type="button" class="btn-habis-alat" disabled>Tidak Tersedia</button>
                            ` : (jmlSekarang === 0 ? `
                                <button type="button" onclick="ubahKeranjang('${idAlat}', 1)" class="btn-pilih-alat">
                                    <i class="fas fa-plus"></i> Pilih Alat
                                </button>
                            ` : `
                                <div class="qty-stepper-box">
                                    <button type="button" class="qty-btn minus" onclick="ubahKeranjang('${idAlat}', -1)" title="Kurangi">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <span class="qty-value-label">${jmlSekarang} unit</span>
                                    <button type="button" class="qty-btn plus" onclick="ubahKeranjang('${idAlat}', 1)" ${jmlSekarang >= sisaStok ? 'disabled' : ''} title="Tambah">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            `)}
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
    fokusInputCari();
}

function fokusInputCari() {
    if (!kataKunciCari) return;
    const input = document.getElementById("inputCariAlatCheckout");
    if (input) {
        input.focus();
        const len = input.value.length;
        input.setSelectionRange(len, len);
    }
}

function filterPeralatanCheckout(keyword) {
    kataKunciCari = keyword;
    renderKartuPeralatan();
}

function ubahKeranjang(idAlat, delta) {
    idAlat = String(idAlat);
    const infoAlat = cacheDaftarAlat[idAlat];
    if (!infoAlat) return;

    if (!keranjangAlat[idAlat]) {
        keranjangAlat[idAlat] = {
            nama: infoAlat.nama,
            jumlah: 0,
            max: infoAlat.sisa
        };
    }

    keranjangAlat[idAlat].jumlah += delta;
    keranjangAlat[idAlat].max = infoAlat.sisa;

    if (keranjangAlat[idAlat].jumlah <= 0) {
        delete keranjangAlat[idAlat];
    } else if (keranjangAlat[idAlat].jumlah > infoAlat.sisa) {
        keranjangAlat[idAlat].jumlah = infoAlat.sisa;
    }

    updateRingkasanKeranjang();
    renderKartuPeralatan();
}

function hapusDariKeranjang(idAlat) {
    delete keranjangAlat[String(idAlat)];
    updateRingkasanKeranjang();
    renderKartuPeralatan();
}

function updateRingkasanKeranjang() {
    const box = document.getElementById("ringkasanKeranjang");
    if (!box) return;

    const keys = Object.keys(keranjangAlat);
    if (keys.length === 0) {
        box.innerHTML = `<span class="text-muted" style="font-size: 0.76rem;">Belum ada alat yang dipilih. Klik tombol <b>+ Pilih Alat</b> di sebelah kiri.</span>`;
        return;
    }

    let html = `<ul class="cart-summary-list">`;
    keys.forEach(id => {
        const item = keranjangAlat[id];
        html += `
            <li class="cart-summary-item">
                <span class="text-dark font-weight-bold text-truncate pr-2">${escapeHtml(item.nama)}</span>
                <div class="d-flex align-items-center flex-shrink-0">
                    <span class="cart-qty-pill">${item.jumlah} unit</span>
                    <button type="button" class="cart-remove-btn" onclick="hapusDariKeranjang('${escapeHtml(id)}')" title="Hapus dari keranjang">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <input type="hidden" name="peralatan_id[]" value="${escapeHtml(id)}">
                <input type="hidden" name="jumlah[${escapeHtml(id)}]" value="${item.jumlah}">
            </li>
        `;
    });
    html += `</ul>`;
    box.innerHTML = html;
}

// 5. Event Listener saat DOM Siap & Dialog Konfirmasi Checkout
document.addEventListener("DOMContentLoaded", function () {
    renderKalender();

    const tglKembali = document.getElementById("tgl_kembali");
    if (tglKembali) {
        tglKembali.addEventListener("change", muatAlatTanggal);
    }

    const formCheckout = document.getElementById("formCheckout");
    if (formCheckout) {
        formCheckout.addEventListener("submit", function (e) {
            e.preventDefault();

            const keys = Object.keys(keranjangAlat);
            if (keys.length === 0) {
                Swal.fire({
                    icon: "warning",
                    title: "Keranjang Kosong",
                    text: "Silakan pilih minimal 1 peralatan sebelum melakukan checkout!",
                    confirmButtonColor: "#2b6cb0"
                });
                return;
            }

            let totalUnit = 0;
            let listHtml = "";
            keys.forEach((id, idx) => {
                const qty = parseInt(keranjangAlat[id].jumlah) || 0;
                totalUnit += qty;
                listHtml += `
                    <div class="swal-item-row">
                        <div class="d-flex align-items-center text-left">
                            <span class="swal-item-num">${idx + 1}</span>
                            <span class="swal-item-name">${escapeHtml(keranjangAlat[id].nama)}</span>
                        </div>
                        <span class="swal-item-qty">${qty} unit</span>
                    </div>
                `;
            });

            const namaEvent = document.getElementById("nama_event")?.value || "-";
            const tempatEvent = document.getElementById("tempat_event")?.value || "";
            const tglP = document.getElementById("tgl_pinjam")?.value || "-";
            const tglK = document.getElementById("tgl_kembali")?.value || "-";
            const teksTanggal = (tglP === tglK) ? tglP : `${tglP} s/d ${tglK}`;

            Swal.fire({
                width: 'min(92vw, 450px)',
                padding: '1.25rem',
                customClass: {
                    popup: 'swal-checkout-popup',
                    actions: 'swal-actions-calm',
                    confirmButton: 'swal-btn-confirm-calm',
                    cancelButton: 'swal-btn-cancel-calm'
                },
                html: `
                    <div class="swal-checkout-header">
                        <div class="swal-header-icon">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <h4 class="swal-header-title">Konfirmasi Peminjaman Alat</h4>
                        <p class="swal-header-sub">Pastikan rincian kegiatan dan peralatan sudah sesuai sebelum diajukan.</p>
                    </div>

                    <div class="swal-event-card text-left">
                        <div class="swal-event-row">
                            <span class="swal-event-lbl"><i class="fas fa-bookmark mr-1 text-primary"></i> Kegiatan</span>
                            <span class="swal-event-val font-weight-bold">${escapeHtml(namaEvent)}</span>
                        </div>
                        ${tempatEvent ? `
                        <div class="swal-event-row">
                            <span class="swal-event-lbl"><i class="fas fa-map-marker-alt mr-1 text-primary"></i> Lokasi</span>
                            <span class="swal-event-val">${escapeHtml(tempatEvent)}</span>
                        </div>` : ''}
                        <div class="swal-event-row mb-0">
                            <span class="swal-event-lbl"><i class="far fa-calendar-alt mr-1 text-primary"></i> Jadwal</span>
                            <span class="swal-event-val badge-jadwal">${escapeHtml(teksTanggal)}</span>
                        </div>
                    </div>

                    <div class="swal-list-wrap">
                        <div class="swal-list-header">
                            <span>Daftar Peralatan (${keys.length} jenis)</span>
                            <span class="swal-total-pill">Total: ${totalUnit} unit</span>
                        </div>
                        <div class="swal-list-body">
                            ${listHtml}
                        </div>
                    </div>
                `,
                showCancelButton: true,
                buttonsStyling: false,
                reverseButtons: true,
                confirmButtonText: '<i class="fas fa-paper-plane mr-1"></i> Ya, Ajukan Sekarang',
                cancelButtonText: 'Periksa Lagi'
            }).then((result) => {
                if (result.isConfirmed) {
                    formCheckout.submit();
                }
            });
        });
    }
});