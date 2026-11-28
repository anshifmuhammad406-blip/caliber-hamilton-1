const clickSound = document.getElementById("clickSound");
const hoverSound = document.getElementById("hoverSound");
const controls = document.querySelectorAll("button, .menu a, .container1 a");

function playSound(sound) {
    if (!sound) return;

    sound.currentTime = 0;
    const playback = sound.play();
    if (playback) playback.catch(() => {});
}

controls.forEach(function (control) {
    control.addEventListener("mouseenter", function () {
        playSound(hoverSound);
    });

    control.addEventListener("click", function () {
        playSound(clickSound);
    });
});
