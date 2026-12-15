/*
 * Shows a clear message when a request to the server fails and the page has
 * no handler of its own (before this, buttons just seemed to do nothing).
 * Safe to include on any page that uses jQuery.
 */
(function () {
    function banner(text) {
        var el = document.getElementById("bt-error-banner");
        if (!el) {
            el = document.createElement("div");
            el.id = "bt-error-banner";
            el.setAttribute("role", "alert");
            el.style.cssText = "position:fixed;top:12px;left:50%;transform:translateX(-50%);z-index:99999;" +
                "max-width:92vw;background:#dc3545;color:#fff;padding:12px 18px;border-radius:10px;" +
                "box-shadow:0 6px 20px rgba(0,0,0,.25);font:500 15px/1.4 system-ui,sans-serif;cursor:pointer";
            el.onclick = function () { el.style.display = "none"; };
            document.body.appendChild(el);
        }
        el.textContent = text;
        el.style.display = "block";
        clearTimeout(el._t);
        el._t = setTimeout(function () { el.style.display = "none"; }, 7000);
    }

    function init() {
        if (!window.jQuery) { return setTimeout(init, 100); }
        window.jQuery(document).ajaxError(function (e, xhr, settings) {
            if (settings && typeof settings.error === "function") return;   // page handles it itself
            if (xhr.statusText === "abort") return;
            var data = xhr.responseJSON || {};
            if (xhr.status === 200 && !xhr.responseJSON) {   // server answered, but not with data we can read
                var said = String(xhr.responseText || "").replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim().slice(0, 120);
                banner("The server sent an unreadable reply" + (said ? ": " + said : " (empty)") + " [" + String(settings.url || "").split("?")[0].split("/").pop() + "]");
                return;
            }
            if (xhr.status === 401) {
                banner("Your session has expired. Please log in again.");
                setTimeout(function () { location.href = "login.php"; }, 1800);
                return;
            }
            if (xhr.status === 0) { banner("No connection to the server. Check your internet and try again."); return; }
            banner(data.error || data.message ||
                (xhr.status >= 500 ? "The server had a problem. Please try again in a moment." : "That did not work (code " + xhr.status + ")."));
        });
    }
    if (document.body) init(); else document.addEventListener("DOMContentLoaded", init);
})();
