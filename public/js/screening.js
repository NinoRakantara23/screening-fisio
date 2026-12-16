/**
 * public/js/screening.js
 * FootScreen Pro — Global JavaScript
 */

/* ============================================
   TOAST NOTIFICATION
   ============================================ */
function showToast(message, icon = "✅", duration = 3000) {
    const toast = document.getElementById("toast");
    const msgEl = document.getElementById("toast-msg");
    const iconEl = document.getElementById("toast-icon");
    if (!toast) return;
    msgEl.textContent = message;
    iconEl.textContent = icon;
    toast.classList.remove("translate-y-20", "opacity-0");
    toast.classList.add("translate-y-0", "opacity-100");
    setTimeout(() => {
        toast.classList.add("translate-y-20", "opacity-0");
        toast.classList.remove("translate-y-0", "opacity-100");
    }, duration);
}

/* ============================================
   SIDEBAR TOGGLE (mobile)
   ============================================ */
function toggleSidebar() {
    const sidebar = document.getElementById("sidebar");
    if (sidebar) sidebar.classList.toggle("open");
}

/* ============================================
   FILL ATHLETE DATA from dropdown
   ============================================ */
function fillAthleteData(select) {
    // Identitas hanya ditampilkan (read-only) dari Data Atlet; server mengambil ulang dari database.
    const opt = select.options[select.selectedIndex];
    const d = opt.value ? opt.dataset : {};
    const panel = document.getElementById("identitasAtlet");
    if (!panel) return;
    panel.classList.toggle("hidden", !opt.value);

    ["nama", "posisi", "tanggalLahir", "usia", "jenisKelamin", "tinggi", "berat", "hp"].forEach((key) => {
        const el = document.getElementById("identitas-" + key.replace(/[A-Z]/g, (c) => "-" + c.toLowerCase()));
        if (el) el.value = d[key] || "";
    });

    const foto = document.getElementById("identitas-foto");
    foto.src = d.foto || "";
    foto.classList.toggle("hidden", !d.foto);
    document.getElementById("identitas-edit").href = d.edit || "#";
    document.getElementById("identitas-peringatan").classList.toggle("hidden", !opt.value || !!d.norma);

    // Kategori norma untuk pratinjau penilaian di form (putra/putri).
    const norma = document.getElementById("identitas-norma");
    norma.value = d.norma || "";
    norma.dispatchEvent(new Event("change", { bubbles: true }));

    if (opt.value) showToast(`Data ${d.nama} berhasil dimuat`, "👤");
}

/* ============================================
   PENILAIAN OTOMATIS dari tabel standar (config/norma_tes.php)
   Logika sama dengan TestRatingCalculator::row() di server.
   ============================================ */
function nilaiNorma(norma, nilai, jenisKelamin) {
    if (nilai === "" || nilai === null || nilai === undefined || !Number.isFinite(Number(nilai))) return null;
    const v = Number(nilai);
    for (const baris of norma.baris) {
        if (!baris.batas) return baris;
        const batas = baris.batas[jenisKelamin] || baris.batas.semua;
        if (!batas) return null; // jenis kelamin atlet belum diketahui
        const [op, b] = batas;
        if ((op === ">" && v > b) || (op === ">=" && v >= b) || (op === "<" && v < b) || (op === "<=" && v <= b)) {
            return baris;
        }
    }
    return null;
}

/* ============================================
   AUTO-SAVE DRAFT to sessionStorage
   ============================================ */
function saveDraft(formId) {
    const form = document.getElementById(formId);
    if (!form) return;
    const data = {};
    new FormData(form).forEach((v, k) => {
        if (k !== "_token") data[k] = v;
    });
    sessionStorage.setItem("draft_" + formId, JSON.stringify(data));
}

function loadDraft(formId) {
    const raw = sessionStorage.getItem("draft_" + formId);
    if (!raw) return;
    const data = JSON.parse(raw);
    Object.entries(data).forEach(([name, value]) => {
        const el = document.querySelector(`[name="${name}"]`);
        if (!el) return;
        if (el.tagName === "SELECT") {
            Array.from(el.options).forEach(
                (o) => (o.selected = o.value === value),
            );
        } else {
            el.value = value;
        }
    });
}

/* ============================================
   FORM VALIDATION HELPERS
   ============================================ */
function validateRequired(formEl) {
    let valid = true;
    formEl.querySelectorAll("[required]").forEach((el) => {
        if (!el.value.trim()) {
            el.classList.add("error");
            valid = false;
        } else {
            el.classList.remove("error");
        }
    });
    if (!valid) showToast("Harap isi semua field wajib", "⚠️");
    return valid;
}

/* ============================================
   CSRF TOKEN for AJAX
   ============================================ */
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

/* ============================================
   ON DOM READY
   ============================================ */
// Pesan validasi browser dalam bahasa Indonesia untuk kolom bertanda *.
document.addEventListener(
    "invalid",
    (e) => {
        const el = e.target;
        if (el.validity.valueMissing) {
            el.setCustomValidity(
                el.type === "radio"
                    ? "Wajib diisi: pilih salah satu nilai sebelum menyimpan."
                    : "Wajib diisi: kolom bertanda * harus diisi sebelum menyimpan.",
            );
        } else if (el.validity.rangeUnderflow) {
            el.setCustomValidity(
                Number(el.min) > 0
                    ? "Nilai 0 bukan hasil pengukuran. Isi hasil tes yang sebenarnya."
                    : "Nilai tidak boleh negatif.",
            );
        }
        el.style.borderColor = "#FF4444";
    },
    true,
);
// Pesan kustom bersifat lengket; hapus sebelum browser memeriksa ulang saat tombol simpan diklik,
// agar kolom yang terisi lewat autofill/skrip (tanpa event input) tidak ikut tertahan.
document.addEventListener(
    "click",
    (e) => {
        const form = e.target.closest?.('button[type="submit"], input[type="submit"]')?.form;
        form?.querySelectorAll("input, select, textarea").forEach((el) => {
            el.setCustomValidity("");
            if (el.value !== "") el.style.borderColor = "";
        });
    },
    true,
);
["input", "change"].forEach((type) =>
    document.addEventListener(type, (e) => {
        const el = e.target;
        if (!el.setCustomValidity) return;
        // Radio: pesan tersimpan di tiap tombol satu grup, jadi bersihkan semuanya.
        const group = el.type === "radio" && el.form
            ? el.form.querySelectorAll(`[name="${el.name}"]`)
            : [el];
        group.forEach((item) => {
            item.setCustomValidity("");
            item.style.borderColor = "";
        });
    }),
);

document.addEventListener("DOMContentLoaded", () => {
    // Flash success auto-dismiss
    const flash = document.querySelector(".flash-success");
    if (flash) setTimeout(() => (flash.style.display = "none"), 4000);

    // Show toast if session success message exists
    const successMsg = document.querySelector("[data-toast]");
    if (successMsg) showToast(successMsg.dataset.toast);

    // Close sidebar on outside click (mobile)
    document.addEventListener("click", (e) => {
        const sidebar = document.getElementById("sidebar");
        const btn = document.querySelector(".mobile-menu-btn");
        if (
            sidebar &&
            sidebar.classList.contains("open") &&
            !sidebar.contains(e.target) &&
            !btn?.contains(e.target)
        ) {
            sidebar.classList.remove("open");
        }
    });
});
