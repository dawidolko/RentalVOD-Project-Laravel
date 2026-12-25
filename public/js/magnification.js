/**
 * Lightbox for uploaded film pictures.
 *
 * A native modal dialog: it holds the focus, closes with Escape and gives the
 * focus back to the button that opened it. A click beside the picture closes
 * it too. The picture element is made on opening, so nothing is requested
 * before somebody asks for it.
 */
document.addEventListener("DOMContentLoaded", function () {
    const overlay = document.getElementById("imageOverlay");
    if (!overlay || typeof overlay.showModal !== "function") {
        return;
    }

    document.querySelectorAll(".magnification").forEach(function (button) {
        button.addEventListener("click", function () {
            const picture = new Image();
            picture.className = "overlay-image";
            picture.alt = "Kadr z filmu " + button.dataset.title;
            picture.src = button.dataset.picture;
            overlay.querySelectorAll("img").forEach(function (old) {
                old.remove();
            });
            overlay.append(picture);
            overlay.showModal();
        });
    });

    overlay.addEventListener("click", function (event) {
        if (event.target === overlay) {
            overlay.close();
        }
    });
});
