// UI-06: PHP now displays the database orders. JavaScript handles the mobile menu.
(() => {
    const menuToggle = document.getElementById("mobile-menu-toggle");
    const mobileNav = document.getElementById("mobile-navigation");

    function setMenuOpen(isOpen) {
        mobileNav.hidden = !isOpen;
        menuToggle.setAttribute("aria-expanded", String(isOpen));
        document.getElementById("menu-icon-bars").hidden = isOpen;
        document.getElementById("menu-icon-close").hidden = !isOpen;
    }

    menuToggle.addEventListener("click", () => setMenuOpen(mobileNav.hidden));
    document.getElementById("site-header").addEventListener("keydown", (event) => {
        if (event.key === "Escape" && !mobileNav.hidden) {
            setMenuOpen(false);
            menuToggle.focus();
        }
    });
})();
