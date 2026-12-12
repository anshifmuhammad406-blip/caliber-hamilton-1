(() => {
    const storageKey = "caliber-hamilton-theme";
    let theme = "light";
    try {
        theme = localStorage.getItem(storageKey) || "light";
    } catch (_) {}
    if (theme !== "dark") theme = "light";
    document.documentElement.dataset.theme = theme;

    function addToggle() {
        const headerActions = document.querySelector(".header-actions");
        const button = document.createElement("button");
        button.type = "button";
        button.className = headerActions ? "theme-toggle icon-button" : "theme-toggle theme-toggle-floating";
        button.setAttribute("aria-label", "Switch to dark theme");
        button.setAttribute("title", "Switch to dark theme");
        button.innerHTML = '<i class="fa-solid fa-moon" aria-hidden="true"></i>';
        const update = () => {
            const dark = document.documentElement.dataset.theme === "dark";
            button.setAttribute("aria-label", dark ? "Switch to light theme" : "Switch to dark theme");
            button.setAttribute("title", dark ? "Switch to light theme" : "Switch to dark theme");
            button.setAttribute("aria-pressed", String(dark));
            const themeColor = document.querySelector('meta[name="theme-color"]');
            if (themeColor) themeColor.content = dark ? "#141512" : "#f8f7f3";
            button.innerHTML = dark
                ? '<i class="fa-solid fa-sun" aria-hidden="true"></i>'
                : '<i class="fa-solid fa-moon" aria-hidden="true"></i>';
        };
        button.addEventListener("click", () => {
            theme = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
            document.documentElement.dataset.theme = theme;
            try { localStorage.setItem(storageKey, theme); } catch (_) {}
            update();
        });
        update();
        if (headerActions) headerActions.prepend(button);
        else document.body.append(button);
    }

    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", addToggle, { once: true });
    else addToggle();
})();
