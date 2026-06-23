document.addEventListener("DOMContentLoaded", function () {

    /* ==========================================================
       ISI DATA RUANGAN KE MODAL SAAT TOMBOL BOOKING DIKLIK
       + CEK STATUS + RESET FORM (TERMASUK INVITE)
    ========================================================== */
    document.querySelectorAll("[data-bs-target='#modalBooking']").forEach(btn => {
        btn.addEventListener("click", function () {

            const status = this.dataset.status; // "Tersedia" / "Tidak Tersedia"

            if (status === "Tidak Tersedia") {
                alert("Ruangan sedang dipakai dan tidak dapat dibooking!");
                return;
            }

            // isi data ruangan
            document.getElementById("modal_ruangan_id").value   = this.dataset.id;
            document.getElementById("modal_nama_ruangan").value = this.dataset.nama;

            // reset alert
            const alertBox = document.getElementById("bookingAlert");
            alertBox.classList.add("d-none");
            alertBox.textContent = "";

            // reset input lain
            document.getElementById("modal_title").value   = "";
            document.getElementById("modal_peserta").value = "";
            document.getElementById("modal_tanggal").value = "";
            document.getElementById("modal_jam").value     = "";

            // reset select lama (kalau masih ada)
            const invitedSelect = document.getElementById("modal_invited_all");
            if (invitedSelect) {
                Array.from(invitedSelect.options).forEach(opt => opt.selected = false);
            }

            // reset checkbox invite (UI baru)
            const inviteCheckboxes = document.querySelectorAll(".invite-checkbox");
            inviteCheckboxes.forEach(cb => cb.checked = false);

            // reset search & "pilih semua"
            const inviteSearch = document.getElementById("inviteSearch");
            if (inviteSearch) inviteSearch.value = "";

            const inviteSelectAll = document.getElementById("inviteSelectAll");
            if (inviteSelectAll) inviteSelectAll.checked = false;

            // pastikan semua item invite muncul lagi
            document.querySelectorAll(".invite-item").forEach(item => {
                item.style.display = "";
            });
        });
    });

    /* ==========================================================
       FLATPICKR TANGGAL & JAM
    ========================================================== */
    if (typeof flatpickr !== "undefined") {
        flatpickr("#modal_tanggal", {
            dateFormat: "Y-m-d",
            minDate: "today",
            altInput: true,
            altFormat: "l, d F Y",
            disableMobile: false,
            animate: true
        });

        flatpickr("#modal_jam", {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            time_24hr: true,
            minuteIncrement: 1,
            disableMobile: false,
            static: true,
            defaultHour: 8,
            defaultMinute: 0
        });
    }

    /* ==========================================================
       FITUR SEARCH & PILIH SEMUA UNTUK INVITE (CHECKBOX)
    ========================================================== */
    const inviteSearch   = document.getElementById("inviteSearch");
    const inviteItems    = document.querySelectorAll(".invite-item");
    const inviteSelectAll = document.getElementById("inviteSelectAll");

    // cari nama
    if (inviteSearch) {
        inviteSearch.addEventListener("keyup", function () {
            const q = this.value.toLowerCase();
            inviteItems.forEach(item => {
                const name = item.textContent.toLowerCase();
                item.style.display = name.includes(q) ? "" : "none";
            });
        });
    }

    // centang / uncentang semua
    if (inviteSelectAll) {
        inviteSelectAll.addEventListener("change", function () {
            const checked = this.checked;
            document.querySelectorAll(".invite-checkbox").forEach(cb => {
                cb.checked = checked;
            });
        });
    }

    /* ==========================================================
       SUBMIT BOOKING + KIRIM INVITED_IDS
       (PAKAI CHECKBOX, FALLBACK KE <SELECT> LAMA)
    ========================================================== */
    const form = document.getElementById("bookingForm");
    if (!form) return;

    form.addEventListener("submit", async function (e) {
        e.preventDefault();

        const userId   = document.getElementById("modal_user_id").value;
        const roomId   = document.getElementById("modal_ruangan_id").value;
        const title    = document.getElementById("modal_title").value;
        const peserta  = document.getElementById("modal_peserta").value;
        const tanggal  = document.getElementById("modal_tanggal").value;
        const jam      = document.getElementById("modal_jam").value;

        // ambil invited_ids dari checkbox dulu
        let invitedIds = [];
        const checkedCheckboxes = document.querySelectorAll(".invite-checkbox:checked");
        if (checkedCheckboxes.length > 0) {
            invitedIds = Array.from(checkedCheckboxes).map(cb => cb.value);
        } else {
            // fallback: kalau UI checkbox belum dipakai / error,
            // masih bisa baca dari <select multiple> lama
            const invitedSelect = document.getElementById("modal_invited_all");
            if (invitedSelect) {
                invitedIds = Array.from(invitedSelect.selectedOptions).map(opt => opt.value);
            }
        }

        // validasi basic
        if (!tanggal || !jam) {
            showAlert("Tanggal dan jam harus diisi!", false);
            return;
        }
        if (!title) {
            showAlert("Nama kegiatan harus diisi!", false);
            return;
        }
        if (!roomId) {
            showAlert("Ruangan belum terpilih!", false);
            return;
        }

        const payload = {
            user_id:      userId,
            ruangan_id:   roomId,
            title:        title,
            peserta:      peserta,
            tanggal:      tanggal,
            jam:          jam,
            invited_ids:  invitedIds
        };

        try {
            const response = await fetch("booking.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();
            console.log("RESPON BOOKING:", result);

            if (response.ok && result.status === "success") {
                showAlert(result.message || "Booking berhasil!", true);
                setTimeout(() => window.location.reload(), 1200);
            } else {
                showAlert(result.message || "Booking gagal!", false);
            }
        } catch (err) {
            console.error(err);
            showAlert("Gagal terhubung ke server!", false);
        }
    });

    function showAlert(message, success) {
        const alertBox = document.getElementById("bookingAlert");
        alertBox.className = `alert ${success ? "alert-success" : "alert-danger"} mb-3`;
        alertBox.textContent = message;
        alertBox.classList.remove("d-none");
    }

});
