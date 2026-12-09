document.addEventListener("DOMContentLoaded", function () {
    // 1. Confirm dialogs (Delete / Returned)
    const forms = document.querySelectorAll("form[data-confirm]");
    forms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            const message = form.getAttribute("data-confirm");
            if (!confirm(message)) event.preventDefault();
        });
    });

    // 2. Image size validation on Report / Edit forms
    const reportForm = document.getElementById("reportForm");
    if (reportForm) {
        reportForm.addEventListener("submit", function (event) {
            const image = reportForm.querySelector('input[type="file"]');
            if (image && image.files.length > 0 && image.files[0].size > 2 * 1024 * 1024) {
                event.preventDefault();
                alert("The image must be no larger than 2 MB.");
            }
        });
    }

    // 3. Live Password Hints & Gmail validation on Register
    const regPassword = document.getElementById("regPassword");
    const hintLength = document.getElementById("hint-length");
    const hintMix = document.getElementById("hint-mix");
    const registerForm = document.getElementById("registerForm");

    if (regPassword && hintLength && hintMix) {
        regPassword.addEventListener("input", function () {
            const val = regPassword.value;
            const hasLength = val.length >= 6;
            const hasLetter = /[A-Za-z]/.test(val);
            const hasNumber = /[0-9]/.test(val);

            hintLength.className = hasLength ? "valid" : (val.length > 0 ? "invalid" : "");
            hintMix.className = (hasLetter && hasNumber) ? "valid" : (val.length > 0 ? "invalid" : "");
        });
    }

    if (registerForm) {
        registerForm.addEventListener("submit", function (event) {
            const email = document.getElementById("regEmail").value.trim().toLowerCase();
            const pass = regPassword.value;
            const confirmPass = document.getElementById("regConfirm").value;

            if (!email.endsWith("@gmail.com")) {
                event.preventDefault();
                alert("Please use a valid @gmail.com address.");
                return;
            }
            if (pass.length < 6 || !/[A-Za-z]/.test(pass) || !/[0-9]/.test(pass)) {
                event.preventDefault();
                alert("Password must be at least 6 characters and contain both letters and numbers.");
                return;
            }
            if (pass !== confirmPass) {
                event.preventDefault();
                alert("Passwords do not match.");
            }
        });
    }

    // 4. Profile Edit & Settings Gear Toggle + Avatar Picker
    const editBtn = document.getElementById("toggleEditProfileBtn");
    const editPanel = document.getElementById("editProfilePanel");
    const gearBtn = document.getElementById("toggleSettingsBtn");
    const settingsPanel = document.getElementById("settingsPanel");

    if (editBtn && editPanel) {
        editBtn.addEventListener("click", function () {
            editPanel.style.display = editPanel.style.display === "none" ? "block" : "none";
            if (settingsPanel) settingsPanel.style.display = "none";
        });
    }
    if (gearBtn && settingsPanel) {
        gearBtn.addEventListener("click", function () {
            settingsPanel.style.display = settingsPanel.style.display === "none" ? "block" : "none";
            if (editPanel) editPanel.style.display = "none";
        });
    }

    const avatarChoices = document.querySelectorAll(".avatar-choice");
    const presetInput = document.getElementById("presetAvatarInput");
    if (avatarChoices.length && presetInput) {
        avatarChoices.forEach(function (btn) {
            btn.addEventListener("click", function () {
                avatarChoices.forEach(b => b.classList.remove("selected"));
                btn.classList.add("selected");
                presetInput.value = btn.getAttribute("data-preset");
            });
        });
    }
});