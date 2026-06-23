// Lebih cepat dari window.onload (langsung begitu DOM siap)
  document.addEventListener("DOMContentLoaded", function () {
    const loader = document.getElementById("loading-overlay");
    if (loader) {
      loader.classList.add("hidden");
    }
  });