// =====================================================================
//  items.js - browse page
//   - live search: cards are hidden/shown while typing (no page reload)
//   - changing a filter list sends the form automatically
//  (the normal GET form + PHP search still works without JavaScript)
// =====================================================================
document.addEventListener("DOMContentLoaded", function () {
    const searchBox = document.getElementById("liveSearch");
    const grid = document.getElementById("itemsGrid");
    const info = document.getElementById("resultsInfo");
    const noResults = document.getElementById("noLiveResults");
    const form = document.getElementById("filterForm");

    if (searchBox && grid) {
        const cards = Array.from(grid.querySelectorAll(".item-card"));

        searchBox.addEventListener("input", function () {
            const words = searchBox.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
            let shown = 0;

            cards.forEach(function (card) {
                const text = card.dataset.search || "";
                // a card matches when it contains every typed word
                const matches = words.every(function (word) { return text.includes(word); });
                card.classList.toggle("is-filtered-out", !matches);
                if (matches) shown++;
            });

            if (info) info.textContent = shown + (shown === 1 ? " item" : " items") + " found";
            grid.classList.toggle("is-hidden", shown === 0);
            if (noResults) noResults.classList.toggle("is-hidden", shown !== 0);
        });
    }

    if (form) {
        form.querySelectorAll("select").forEach(function (select) {
            select.addEventListener("change", function () { form.submit(); });
        });
    }
});
