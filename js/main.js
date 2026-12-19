// =====================================================================
//  main.js - small features used on every page
//   1) mobile menu (hamburger button)
//   2) "Are you sure?" dialog on forms that have data-confirm="..."
//   3) flash messages: close button + fade out after a few seconds
// =====================================================================
document.addEventListener("DOMContentLoaded", function () {

    // ---- 1) mobile menu ----
    const navToggle = document.getElementById("navToggle");
    const mainNav = document.getElementById("mainNav");
    if (navToggle && mainNav) {
        navToggle.addEventListener("click", function () {
            const isOpen = mainNav.classList.toggle("open");          // show / hide the menu
            navToggle.setAttribute("aria-expanded", String(isOpen));   // for screen readers
        });
    }

    // ---- 2) confirm before delete / mark as returned ----
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.getAttribute("data-confirm"))) {
                event.preventDefault();                                // user pressed Cancel
            }
        });
    });

    // ---- 3) flash messages ----
    document.querySelectorAll(".flash-wrap").forEach(function (wrap) {
        const closeBtn = wrap.querySelector(".flash-close");
        const hide = function () {
            wrap.classList.add("is-hidden");
        };
        if (closeBtn) closeBtn.addEventListener("click", hide);

        // success messages disappear by themselves after 6 seconds
        if (wrap.querySelector(".alert-success")) {
            setTimeout(function () {
                wrap.style.transition = "opacity .5s";
                wrap.style.opacity = "0";
                setTimeout(hide, 500);
            }, 6000);
        }
    });
});
