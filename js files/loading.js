const loader = document.getElementById("loader-container");
const content = document.getElementById("content");

if (loader && content) {
    window.setTimeout(() => {
        loader.hidden = true;
        content.style.display = "block";
    }, 5000);
}
