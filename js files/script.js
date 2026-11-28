const themeBtn = document.getElementById("themeBtn");

function showSection(id, tab) {
    const section = document.getElementById(id);
    if (!section) return;

    document.querySelectorAll(".section").forEach((item) => {
        item.classList.toggle("active", item === section);
    });

    document.querySelectorAll(".tab").forEach((button) => {
        button.classList.toggle("active", button === tab);
    });
}

if (themeBtn) {
    themeBtn.addEventListener("click", () => {
        const isDark = document.body.classList.toggle("dark");
        themeBtn.innerHTML = isDark
            ? '<i class="fas fa-sun" aria-hidden="true"></i> Light Mode'
            : '<i class="fas fa-moon" aria-hidden="true"></i> Dark Mode';
    });
}
