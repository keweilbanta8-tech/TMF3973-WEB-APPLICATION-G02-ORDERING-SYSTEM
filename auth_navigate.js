const loginSection = document.getElementById("loginSection");
const signupSection = document.getElementById("signupSection");

function clearErrosInSection(section) {
    if (!section) return;

    section.querySelectorAll(".error-message").forEach((error) => {
        error.textContent = "";
    });

    section.querySelectorAll("input").forEach((input) => {
        input.classList.remove("field-error");
    })
}


function showView(mode) {
    const isSignup = mode === "signup";

    clearErrosInSection(loginSection);
    clearErrosInSection(signupSection);
    loginSection.classList.toggle("is-hidden", isSignup);
    signupSection.classList.toggle("is-hidden", !isSignup);
    document.title = isSignup ? "Sign Up" : "Login";
}

document.querySelectorAll("[data-switch]").forEach(link => {
    link.addEventListener("click", (e) => {
        e.preventDefault();
        showView(link.dataset.switch);
    });
});

const params = new URLSearchParams(window.location.search);
if (params.get("mode") === "signup") {
    showView("signup");
}