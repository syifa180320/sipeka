/* assets/js/profil.js - Notifikasi Toast, Preview Foto, Show/Hide Password & FAQ */

function toggleVisibilityPassword(inputId, btnEl) {
    const input = document.getElementById(inputId);
    if (!input) return;

    const icon = btnEl.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    } else {
        input.type = 'password';
        if (icon) {
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
}

function toggleFaqItem(btnEl) {
    const parentBox = btnEl.closest('.faq-item-box');
    if (!parentBox) return;

    const sedangTerbuka = parentBox.classList.contains('open');
    document.querySelectorAll('.faq-item-box').forEach(item => {
        item.classList.remove('open');
    });

    if (!sedangTerbuka) {
        parentBox.classList.add('open');
    }
}

function tutupToastProfil() {
    const toast = document.getElementById('profileToastNotif');
    if (toast) {
        toast.style.transition = 'opacity 0.25s ease';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 260);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Otomatis sembunyikan Toast Notification setelah 5 detik
    const toastNotif = document.getElementById('profileToastNotif');
    if (toastNotif) {
        setTimeout(tutupToastProfil, 5000);
    }

    // Preview logo organisasi & tampilkan badge indikator siap simpan
    const inputFoto = document.getElementById('inputFotoProfil');
    if (inputFoto) {
        inputFoto.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(ev) {
                const imgPreview = document.getElementById('previewAvatarImg');
                const inisialBox = document.getElementById('previewAvatarInisial');
                const badgeInfo  = document.getElementById('badgeFotoDipilih');

                if (imgPreview) {
                    imgPreview.src = ev.target.result;
                    imgPreview.classList.remove('d-none');
                }
                if (inisialBox) {
                    inisialBox.classList.add('d-none');
                }
                if (badgeInfo) {
                    badgeInfo.classList.remove('d-none');
                }
            };
            reader.readAsDataURL(file);
        });
    }

    // Validasi form ubah password
    const formPassword = document.getElementById('formUbahPassword');
    if (formPassword) {
        formPassword.addEventListener('submit', function(e) {
            const passBaru = document.getElementById('password_baru').value;
            const passKonf = document.getElementById('konfirmasi_password').value;

            if (passBaru.length < 6) {
                e.preventDefault();
                alert('Kata sandi baru minimal harus terdiri dari 6 karakter.');
                return;
            }

            if (passBaru !== passKonf) {
                e.preventDefault();
                alert('Konfirmasi kata sandi baru tidak cocok.');
            }
        });
    }
});