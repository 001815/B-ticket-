/* Slide-in menu for the dashboards on small screens (see mobile-nav.css). */
(function () {
    function init() {
        var sidebar = document.querySelector(".sidebar");
        var main = document.querySelector(".main-content");
        if (!sidebar || !main || document.querySelector(".mn-toggle")) return;

        var btn = document.createElement("button");
        btn.type = "button";
        btn.className = "mn-toggle";
        btn.setAttribute("aria-label", "Open menu");
        btn.setAttribute("aria-expanded", "false");
        btn.innerHTML = '<i class="fa fa-bars" aria-hidden="true"></i>';

        var overlay = document.createElement("div");
        overlay.className = "mn-overlay";

        document.body.appendChild(btn);
        document.body.appendChild(overlay);

        function setOpen(open) {
            document.body.classList.toggle("mn-open", open);
            btn.setAttribute("aria-expanded", open ? "true" : "false");
        }

        btn.addEventListener("click", function () { setOpen(true); });
        overlay.addEventListener("click", function () { setOpen(false); });
        document.addEventListener("keydown", function (e) { if (e.key === "Escape") setOpen(false); });
        sidebar.addEventListener("click", function (e) {
            if (e.target.closest("a")) setOpen(false);
        });
        window.addEventListener("resize", function () {
            if (window.innerWidth >= 992) setOpen(false);
        });

        // Wrap tables so they scroll sideways inside their own box on phones.
        main.querySelectorAll("table").forEach(function (t) {
            if (t.closest(".table-responsive")) return;
            var w = document.createElement("div");
            w.className = "table-responsive";
            t.parentNode.insertBefore(w, t);
            w.appendChild(t);
        });
    }
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
    else init();
})();
