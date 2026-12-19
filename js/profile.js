// =====================================================================
//  profile.js - profile page
//   - show / hide the "Edit profile" and "Settings" panels
//   - pick one of the 20 avatars
//   - preview light / dark theme immediately (it is saved when you press Save)
// =====================================================================
document.addEventListener("DOMContentLoaded", function () {
    const editBtn = document.getElementById("toggleEditProfileBtn");
    const editPanel = document.getElementById("editProfilePanel");
    const gearBtn = document.getElementById("toggleSettingsBtn");
    const settingsPanel = document.getElementById("settingsPanel");

    // opening one panel closes the other one
    if (editBtn && editPanel) {
        editBtn.addEventListener("click", function () {
            editPanel.classList.toggle("is-hidden");
            if (settingsPanel) settingsPanel.classList.add("is-hidden");
        });
    }
    if (gearBtn && settingsPanel) {
        gearBtn.addEventListener("click", function () {
            settingsPanel.classList.toggle("is-hidden");
            if (editPanel) editPanel.classList.add("is-hidden");
        });
    }

    // avatar picker: the clicked avatar gets a blue border and its name goes into a hidden input
    const avatarChoices = document.querySelectorAll(".avatar-choice");
    const presetInput = document.getElementById("presetAvatarInput");
    if (avatarChoices.length && presetInput) {
        avatarChoices.forEach(function (button) {
            button.addEventListener("click", function () {
                avatarChoices.forEach(function (b) { b.classList.remove("selected"); });
                button.classList.add("selected");
                presetInput.value = button.getAttribute("data-preset");
            });
        });
    }

    // theme preview
    const themeOptions = document.querySelectorAll("[data-theme-option]");
    themeOptions.forEach(function (option) {
        option.addEventListener("click", function () {
            const dark = option.getAttribute("data-theme-option") === "dark";
            themeOptions.forEach(function (o) { o.classList.remove("active"); });
            option.classList.add("active");
            document.documentElement.classList.toggle("dark-theme", dark);
            document.body.classList.toggle("dark-theme", dark);
        });
    });
});
