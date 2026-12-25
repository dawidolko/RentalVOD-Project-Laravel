/**
 * Cart: date limits and live cost calculation.
 *
 * The server keeps the dates of a film only after "Zapisz daty", so the
 * payment opens when every changed row has been saved. Messages go into a
 * live region next to the button and do not steal the focus from it.
 */
document.addEventListener("DOMContentLoaded", function () {
    const MAX_DAYS = 14;
    const DAY = 24 * 60 * 60 * 1000;
    const totalDisplay = document.getElementById("total-display");
    const rows = Array.from(document.querySelectorAll("tr[data-price]"));

    function price(amount) {
        return (
            new Intl.NumberFormat("pl-PL", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }).format(amount) + " zł"
        );
    }

    function cost(row) {
        const start = row.querySelector('[name="start"]').value;
        const end = row.querySelector('[name="end"]').value;
        if (!start || !end || end < start) {
            return 0;
        }
        const days = Math.round((Date.parse(end) - Date.parse(start)) / DAY) + 1;
        return Number(row.dataset.price) * days;
    }

    rows.forEach(function (row) {
        const start = row.querySelector('[name="start"]');
        const end = row.querySelector('[name="end"]');

        row.addEventListener("change", function () {
            if (start.value) {
                const last = new Date(Date.parse(start.value) + (MAX_DAYS - 1) * DAY);
                end.min = start.value;
                end.max = last.toISOString().split("T")[0];
            }
            row.dataset.changed = "";
            row.querySelector(".total-cost").textContent = price(cost(row));
            if (totalDisplay) {
                totalDisplay.textContent = price(
                    rows.reduce(function (sum, each) {
                        return sum + cost(each);
                    }, 0)
                );
            }
        });
    });

    const checkoutButton = document.getElementById("checkout-button");
    const paymentSection = document.getElementById("payment-section");

    if (checkoutButton && paymentSection) {
        const notice = document.createElement("p");
        notice.className = "rv-field-error";
        notice.setAttribute("role", "alert");
        checkoutButton.parentElement.after(notice);

        checkoutButton.addEventListener("click", function () {
            const unsaved = rows.find(function (row) {
                return "changed" in row.dataset;
            });
            notice.textContent = unsaved
                ? "Zapisz zmienione daty, zanim przejdziesz do płatności."
                : "";
            if (unsaved) {
                unsaved.querySelector('button[type="submit"]').focus();
                return;
            }

            paymentSection.hidden = false;
            checkoutButton.hidden = true;
            const first = paymentSection.querySelector("input:not([type=hidden]), button");
            if (first) {
                first.focus();
            }
        });
    }

    const expiryDateInput = document.getElementById("expiryDate");
    if (expiryDateInput) {
        expiryDateInput.min = new Date().toISOString().slice(0, 7);
    }
});
