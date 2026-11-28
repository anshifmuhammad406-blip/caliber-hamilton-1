const csrfField = document.getElementById("csrf-token");
const loginSubmit = document.getElementById("login-submit");
const loginError = document.getElementById("login-error");

fetch("../logins/csrf.php", { credentials: "same-origin" })
  .then((response) => {
    if (!response.ok) {
      throw new Error("Could not start the PHP session.");
    }

    return response.json();
  })
  .then((data) => {
    if (typeof data.token !== "string" || data.token.length === 0) {
      throw new Error("The PHP server did not return a security token.");
    }

    csrfField.value = data.token;
    loginSubmit.disabled = false;
  })
  .catch(() => {
    loginError.hidden = false;
    loginError.textContent =
      "The local PHP server is not available. Start it from the website folder, then reload this page.";
    loginSubmit.disabled = true;
  });
