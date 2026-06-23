document.addEventListener("DOMContentLoaded", function () {
    const zoomableImages = document.querySelectorAll(".zoomable");
    const zoomedImage = document.getElementById("zoomedImage");

    zoomableImages.forEach(img => {
      img.addEventListener("click", function () {
        zoomedImage.src = this.src; // ambil src dari gambar yang diklik
        const zoomModal = new bootstrap.Modal(document.getElementById("imageZoomModal"));
        zoomModal.show();
      });
    });
  });

  let debounceTimer;
const searchInput = document.getElementById("searchInput");

searchInput.addEventListener("input", function () {
    clearTimeout(debounceTimer);

    debounceTimer = setTimeout(() => {
        this.form.submit();
    }, 500); // 500 ms = 0.5 detik
});