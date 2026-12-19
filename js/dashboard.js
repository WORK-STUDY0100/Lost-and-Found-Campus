// =====================================================================
//  dashboard.js - draws the two charts and animates the numbers.
//  No chart library is needed: bars are <span>s with a width, the donut is a CSS conic-gradient.
// =====================================================================
document.addEventListener("DOMContentLoaded", function () {
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    // ---- numbers count up from 0 ----
    document.querySelectorAll("[data-count]").forEach(function (el) {
        const target = parseInt(el.dataset.count, 10) || 0;
        const suffix = el.dataset.suffix || "";
        if (reduceMotion || target === 0) return;
        const start = performance.now();
        const duration = 900;
        function tick(now) {
            const progress = Math.min((now - start) / duration, 1);
            el.textContent = Math.round(target * progress) + suffix;
            if (progress < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    });

    // ---- bar chart: the longest bar = 100 % ----
    const rows = Array.from(document.querySelectorAll("#categoryChart li"));
    const max = Math.max.apply(null, rows.map(function (li) { return parseInt(li.dataset.value, 10) || 0; }).concat([1]));
    // wait one frame so the CSS transition (grow from 0) is visible
    requestAnimationFrame(function () {
        rows.forEach(function (li) {
            const value = parseInt(li.dataset.value, 10) || 0;
            li.querySelector(".bar-fill").style.width = Math.round((value / max) * 100) + "%";
        });
    });

    // ---- donut chart ----
    const donut = document.getElementById("statusDonut");
    if (donut) {
        const values = donut.dataset.values.split(",").map(Number);
        const colors = donut.dataset.colors.split(",");
        const total = values.reduce(function (a, b) { return a + b; }, 0);
        if (total > 0) {
            const draw = function (progress) {
                // progress 0..1 = how much of the circle is already painted
                let startDeg = 0;
                const parts = [];
                values.forEach(function (value, i) {
                    const sliceDeg = (value / total) * 360 * progress;
                    parts.push(colors[i] + " " + startDeg + "deg " + (startDeg + sliceDeg) + "deg");
                    startDeg += sliceDeg;
                });
                parts.push("transparent " + startDeg + "deg 360deg");
                donut.style.backgroundImage = "conic-gradient(" + parts.join(", ") + ")";
            };
            if (reduceMotion) {
                draw(1);
            } else {
                const start = performance.now();
                (function frame(now) {
                    const progress = Math.min((now - start) / 900, 1);
                    draw(1 - Math.pow(1 - progress, 3));     // starts fast, ends slowly
                    if (progress < 1) requestAnimationFrame(frame);
                })(start);
            }
        }
    }
});
