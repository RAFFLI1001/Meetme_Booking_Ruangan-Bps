AOS.init();
    const btnScrollTop = document.getElementById("btnScrollTop");
    window.onscroll = () => {
      btnScrollTop.style.display = window.scrollY > 200 ? "block" : "none";
    };
    btnScrollTop.onclick = () => window.scrollTo({ top: 0, behavior: "smooth" });