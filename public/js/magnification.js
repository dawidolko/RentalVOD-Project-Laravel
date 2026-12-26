/**
 * Lightbox for film pictures.
 *
 * A native modal dialog: it holds the focus, closes with Escape and gives the
 * focus back to the button that opened it. A click beside the picture closes
 * it too. The picture element is made on opening, so nothing is requested
 * before somebody asks for it. Buttons inside one [data-gallery] belong
 * together: the arrows on the screen and on the keyboard go through them.
 */
document.addEventListener("DOMContentLoaded", function () {
    const overlay = document.getElementById("imageOverlay");
    if (!overlay || typeof overlay.showModal !== "function") {
        return;
    }

    const figure = overlay.querySelector(".image-overlay__figure");
    const steps = overlay.querySelector(".image-overlay__steps");
    const count = document.getElementById("imageOverlayCount");
    let set = [];
    let at = 0;

    function show(index) {
        at = (index + set.length) % set.length;
        const picture = new Image();
        picture.className = "overlay-image";
        picture.alt = set[at].dataset.alt || "";
        picture.src = set[at].dataset.picture;
        const caption = document.createElement("figcaption");
        caption.textContent = picture.alt;
        figure.replaceChildren(picture, caption);
        steps.hidden = set.length < 2;
        count.textContent = at + 1 + " z " + set.length;
    }

    document.querySelectorAll(".magnification").forEach(function (button) {
        button.addEventListener("click", function () {
            const gallery = button.closest("[data-gallery]");
            set = gallery ? Array.from(gallery.querySelectorAll(".magnification")) : [button];
            show(set.indexOf(button));
            overlay.showModal();
        });
    });

    steps.addEventListener("click", function (event) {
        const button = event.target.closest("[data-step]");
        if (button) {
            show(at + Number(button.dataset.step));
        }
    });

    overlay.addEventListener("keydown", function (event) {
        const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
        if (step && set.length > 1) {
            event.preventDefault();
            show(at + step);
        }
    });

    overlay.addEventListener("click", function (event) {
        if (event.target === overlay || event.target === figure) {
            overlay.close();
        }
    });
});
