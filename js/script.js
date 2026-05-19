const heroVideos = Array.from(document.querySelectorAll(".hero__video"));

if (heroVideos.length === 2) {
    const playlist = [
        "video/video-pleo-mujer.mp4",
        "video/playa.mp4"
    ];

    const crossfadeSeconds = 0.8;
    let activeVideoSlot = 0;
    let activePlaylistIndex = 0;
    let isTransitioning = false;

    const playVideo = (video) => {
        const playPromise = video.play();

        if (playPromise !== undefined) {
            playPromise.catch(() => {});
        }
    };

    const resetVideo = (video) => {
        video.pause();

        if (video.readyState > 0) {
            video.currentTime = 0;
        }
    };

    const setVideoSource = (video, src) => {
        if (video.dataset.src === src) {
            return;
        }

        video.dataset.src = src;
        video.src = src;
        video.load();
    };

    const getNextPlaylistIndex = () => {
        return (activePlaylistIndex + 1) % playlist.length;
    };

    const prepareStandbyVideo = () => {
        const standbyVideo = heroVideos[1 - activeVideoSlot];
        const nextVideoSrc = playlist[getNextPlaylistIndex()];

        setVideoSource(standbyVideo, nextVideoSrc);
        resetVideo(standbyVideo);
    };

    const swapVideos = () => {
        if (isTransitioning) {
            return;
        }

        isTransitioning = true;

        const currentVideo = heroVideos[activeVideoSlot];
        const nextVideo = heroVideos[1 - activeVideoSlot];

        const activateNextVideo = () => {
            if (nextVideo.readyState > 0) {
                nextVideo.currentTime = 0;
            }

            playVideo(nextVideo);
            nextVideo.classList.add("is-active");
            currentVideo.classList.remove("is-active");
                        
            window.setTimeout(() => {
                resetVideo(currentVideo);
                activeVideoSlot = 1 - activeVideoSlot;
                activePlaylistIndex = getNextPlaylistIndex();
                prepareStandbyVideo();
                isTransitioning = false;
            }, 900);
        };

        if (nextVideo.readyState >= 3) {
            activateNextVideo();
            return;
        }

        nextVideo.addEventListener("canplay", activateNextVideo, { once: true });
        nextVideo.load();
    };

    heroVideos.forEach((video, index) => {
        video.addEventListener("timeupdate", () => {
            if (index !== activeVideoSlot || isTransitioning || !video.duration) {
                return;
            }

            const remainingTime = video.duration - video.currentTime;

            if (remainingTime <= crossfadeSeconds) {
                swapVideos();
            }
        });

        video.addEventListener("ended", () => {
            if (index === activeVideoSlot) {
                swapVideos();
            }
        });
    });

    setVideoSource(heroVideos[0], playlist[0]);
    heroVideos[0].classList.add("is-active");
    playVideo(heroVideos[0]);
    prepareStandbyVideo();
}

const modalOpenButtons = document.querySelectorAll("[data-modal-open]");
const modalCloseButtons = document.querySelectorAll("[data-modal-close]");
const pageModals = document.querySelectorAll(".login-modal");
let lastModalTrigger = null;

if (pageModals.length > 0) {
    const getOpenModal = () => {
        return document.querySelector(".login-modal.is-open");
    };

    const closeModal = (modal, shouldRestoreFocus = true) => {
        if (!modal) {
            return;
        }

        modal.classList.remove("is-open");
        modal.setAttribute("aria-hidden", "true");

        if (!getOpenModal()) {
            document.body.classList.remove("login-modal-open");
        }

        if (shouldRestoreFocus && lastModalTrigger) {
            lastModalTrigger.focus();
        }
    };

    const closeAllModals = (shouldRestoreFocus = true) => {
        pageModals.forEach((modal) => {
            closeModal(modal, shouldRestoreFocus);
        });
    };

    const openModal = (modalId, trigger) => {
        const modal = document.getElementById(modalId);

        if (!modal) {
            return;
        }

        lastModalTrigger = trigger || lastModalTrigger;
        closeAllModals(false);
        modal.classList.add("is-open");
        modal.setAttribute("aria-hidden", "false");
        document.body.classList.add("login-modal-open");

        const firstInput = modal.querySelector("input");

        if (firstInput) {
            firstInput.focus();
        }
    };

    window.openAuthModal = openModal;
    window.closeAuthModals = closeAllModals;

    modalOpenButtons.forEach((button) => {
        button.addEventListener("click", (event) => {
            event.preventDefault();
            openModal(button.dataset.modalOpen, button);
        });
    });

    modalCloseButtons.forEach((button) => {
        button.addEventListener("click", () => {
            closeAllModals();
        });
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && getOpenModal()) {
            closeAllModals();
        }
    });
}

const guestAccount = document.querySelector("[data-guest-account]");
const userAccount = document.querySelector("[data-user-account]");
const userName = document.querySelector("[data-user-name]");
const userDropdown = document.querySelector("[data-user-dropdown]");
const adminLink = document.querySelector("[data-admin-link]");
const logoutButton = document.querySelector("[data-logout-button]");
const reservasLink = document.querySelector("[data-reservas-link]");
const mainMenu = document.querySelector("[data-main-menu]");
const mainMenuLoading = document.querySelector("[data-main-menu-loading]");
const fixedReservationLinks = Array.from(document.querySelectorAll(".home-header__nav-link"))
    .filter((link) => link.textContent.trim().toLowerCase() === "reservas");

const escapeHtml = (value) => {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
};

const setAuthenticatedUser = (usuario) => {
    if (!guestAccount || !userAccount || !userName || !userDropdown) {
        return;
    }

    if (!usuario) {
        guestAccount.hidden = false;
        userAccount.hidden = true;
        userDropdown.hidden = true;
        userName.textContent = "";

        if (adminLink) {
            adminLink.hidden = true;
        }

        return;
    }

    guestAccount.hidden = true;
    userAccount.hidden = false;
    userDropdown.hidden = false;
    userName.textContent = `${usuario.nombre} ${usuario.apellido}`;

    if (adminLink) {
        adminLink.hidden = usuario.rol !== "admin";
    }
};

const loadSession = async () => {
    try {
        const response = await fetch("php/sesion.php");
        const result = await response.json();
        setAuthenticatedUser(result.autenticado ? result.usuario : null);
    } catch (error) {
        setAuthenticatedUser(null);
    }
};

if (logoutButton) {
    logoutButton.addEventListener("click", async () => {
        try {
            await fetch("php/cerrar_sesion.php", { method: "POST" });
        } finally {
            setAuthenticatedUser(null);
        }
    });
}

if (reservasLink) {
    reservasLink.href = "reservar.html#mis-reservas";
}

fixedReservationLinks.forEach((link) => {
    link.href = "reservar.html";

    if ((document.body.dataset.activeMenu || "") === "reservas") {
        link.classList.add("is-active");
    }
});

window.setAuthenticatedUser = setAuthenticatedUser;
loadSession();

const renderMainMenu = (items) => {
    if (!mainMenu) {
        return;
    }

    const activeMenu = document.body.dataset.activeMenu || "";

    mainMenu.innerHTML = items.map((item) => {
        const activeClass = item.slug === activeMenu ? " is-active" : "";

        return `<a class="home-header__nav-link${activeClass}" href="${escapeHtml(item.href)}" data-menu-slug="${escapeHtml(item.slug)}">${escapeHtml(item.label)}</a>`;
    }).join("");
};

const loadMainMenu = async () => {
    if (!mainMenu) {
        return;
    }

    try {
        const response = await fetch("php/obtener_menu_principal.php");
        const items = await response.json();

        renderMainMenu(items);
    } catch (error) {
        mainMenu.innerHTML = "";
    } finally {
        if (mainMenuLoading) {
            mainMenuLoading.hidden = true;
        }
    }
};

loadMainMenu();


