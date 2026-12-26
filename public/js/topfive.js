/**
 * Buttons of the scrolling rows on the home page (genres and the Top 10).
 *
 * A button names its row in data-scroll and the direction in data-by. They
 * are a convenience; the rows scroll natively and with the keyboard, so they
 * remain usable if this script fails. A button with nowhere to go is marked
 * as disabled but keeps the focus, and both hide when the whole row fits.
 */
document.addEventListener("DOMContentLoaded", function () {
    const calm = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    document.querySelectorAll("[data-scroll]").forEach(function (button) {
        const row = document.querySelector(button.dataset.scroll);
        if (!row) {
            return;
        }
        const by = Number(button.dataset.by);

        function refresh() {
            const room = row.scrollWidth - row.clientWidth;
            button.hidden = room < 2;
            button.setAttribute("aria-disabled", String(by < 0 ? row.scrollLeft < 2 : row.scrollLeft > room - 2));
        }

        button.addEventListener("click", function () {
            row.scrollBy({ left: by * row.clientWidth * 0.8, behavior: calm ? "auto" : "smooth" });
        });
        row.addEventListener("scroll", refresh, { passive: true });
        window.addEventListener("resize", refresh);
        refresh();
    });
});
