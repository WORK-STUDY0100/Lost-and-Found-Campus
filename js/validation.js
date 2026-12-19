// =====================================================================
//  validation.js - browser-side form validation with messages written
//  right under each wrong field (no alert() boxes).
//
//  How to use it in a page:  <form novalidate data-validate> ... </form>
//  Rules are read from the attributes of each field:
//     required, minlength, maxlength, type="email"
//     data-gmail            -> must end with @gmail.com
//     data-password         -> 8-72 characters, letters AND numbers
//     data-otp              -> exactly 6 digits
//     data-match="#id"      -> must be equal to another field
//     data-max-size="bytes" -> maximum size of a chosen file
//     data-label="Name"     -> the name used inside the message
//  The server checks everything again (PHP) - this file only makes it friendlier.
// =====================================================================
document.addEventListener("DOMContentLoaded", function () {
    const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const GMAIL_RE = /^[^\s@]+@gmail\.com$/i;

    // ---------- 1) find the error text of ONE field (returns "" when the field is fine) ----------
    function getError(field) {
        const label = field.dataset.label || "This field";

        // files are checked by size and type
        if (field.type === "file") {
            const file = field.files && field.files[0];
            if (!file) return field.required ? label + " is required." : "";
            const maxSize = parseInt(field.dataset.maxSize || "0", 10);
            if (maxSize && file.size > maxSize) {
                return "The image must be no larger than " + (maxSize / 1048576).toFixed(maxSize % 1048576 ? 1 : 0).replace(".0", "") + " MB.";
            }
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return "Choose a JPG, PNG or WEBP image.";
            return "";
        }

        if (field.type === "checkbox") {
            return field.required && !field.checked ? "Please tick this box." : "";
        }

        // passwords are NOT trimmed (spaces can be part of a password); other fields are
        const value = field.type === "password" ? field.value : field.value.trim();

        if (value === "") {
            return field.required ? label + " is required." : "";
        }
        const minLength = parseInt(field.getAttribute("minlength") || "0", 10);
        const maxLength = parseInt(field.getAttribute("maxlength") || "0", 10);
        if (minLength && value.length < minLength) return label + " must be at least " + minLength + " characters.";
        if (maxLength && value.length > maxLength) return label + " must be at most " + maxLength + " characters.";

        if (field.type === "email" && !EMAIL_RE.test(value)) return "Enter a valid email address.";
        if (field.hasAttribute("data-gmail") && !GMAIL_RE.test(value)) return "Only @gmail.com addresses are allowed.";

        if (field.hasAttribute("data-password")) {
            if (value.length < 8 || !/[A-Za-z]/.test(value) || !/[0-9]/.test(value)) {
                return "Password must be at least 8 characters and include letters and numbers.";
            }
        }
        if (field.hasAttribute("data-otp") && !/^\d{6}$/.test(value)) return "The code must be exactly 6 digits.";

        if (field.dataset.match) {
            const other = document.querySelector(field.dataset.match);
            if (other && other.value !== field.value) return "Passwords do not match.";
        }
        return "";
    }

    // ---------- 2) show / remove the message under a field ----------
    function showError(field, message) {
        const id = (field.id || field.name) + "-error";
        let box = document.getElementById(id);
        if (message) {
            if (!box) {
                box = document.createElement("small");          // new element added to the page (DOM)
                box.id = id;
                box.className = "field-error";
                box.setAttribute("role", "alert");
                field.insertAdjacentElement("afterend", box);   // right after the field
            }
            box.textContent = message;
            field.classList.add("invalid");
            field.classList.remove("valid");
            field.setAttribute("aria-invalid", "true");
            field.setAttribute("aria-describedby", id);
        } else {
            if (box) box.remove();
            field.classList.remove("invalid");
            field.classList.toggle("valid", field.type !== "file" && field.value.trim() !== "");
            field.removeAttribute("aria-invalid");
            field.removeAttribute("aria-describedby");
        }
    }

    function checkField(field) {
        const message = getError(field);
        showError(field, message);
        return message === "";
    }

    // ---------- 3) connect every form that has data-validate ----------
    document.querySelectorAll("form[data-validate]").forEach(function (form) {
        const fields = Array.from(form.querySelectorAll("input, select, textarea")).filter(function (f) {
            return f.type !== "hidden" && f.type !== "submit";
        });

        fields.forEach(function (field) {
            // check when the user leaves the field ...
            field.addEventListener("blur", function () {
                if (field.type !== "file") checkField(field);
            });
            // ... and keep re-checking while typing, once the field has been marked wrong
            field.addEventListener(field.tagName === "SELECT" || field.type === "file" || field.type === "checkbox" ? "change" : "input", function () {
                if (field.classList.contains("invalid") || field.type === "file" || field.tagName === "SELECT") checkField(field);
                // when the password changes, the "confirm" field must be checked again
                fields.forEach(function (other) {
                    if (other.dataset.match === "#" + field.id && other.value !== "") checkField(other);
                });
            });
        });

        form.addEventListener("submit", function (event) {
            let firstBad = null;
            fields.forEach(function (field) {
                if (!checkField(field) && !firstBad) firstBad = field;
            });
            if (firstBad) {
                event.preventDefault();       // do not send the form
                firstBad.focus();
            }
        });
    });

    // ---------- 4) digits only in code boxes ----------
    document.querySelectorAll("input[data-otp]").forEach(function (box) {
        box.addEventListener("input", function () {
            box.value = box.value.replace(/\D/g, "").slice(0, 6);
        });
    });

    // ---------- 5) live character counter under textareas ----------
    document.querySelectorAll("textarea[data-counter]").forEach(function (area) {
        const max = parseInt(area.getAttribute("maxlength") || "0", 10);
        const counter = document.createElement("span");
        counter.className = "char-counter";
        area.insertAdjacentElement("afterend", counter);
        const update = function () {
            counter.textContent = area.value.length + (max ? " / " + max : "") + " characters";
            counter.classList.toggle("near-limit", max > 0 && area.value.length > max * 0.9);
        };
        area.addEventListener("input", update);
        update();
    });

    // ---------- 6) picture preview before uploading ----------
    document.querySelectorAll("input[type=file][data-preview]").forEach(function (input) {
        const img = document.querySelector(input.dataset.preview);
        if (!img) return;
        const original = img.getAttribute("src") || "";           // the photo that is already saved (edit page)
        input.addEventListener("change", function () {
            const file = input.files && input.files[0];
            if (file && getError(input) === "") {
                img.src = URL.createObjectURL(file);               // temporary local address of the chosen file
                img.classList.remove("is-hidden");
            } else if (original) {
                img.src = original;
            } else {
                img.removeAttribute("src");
                img.classList.add("is-hidden");
            }
        });
    });

    // ---------- 7) live password hints on the register page ----------
    const regPassword = document.getElementById("regPassword");
    const hintLength = document.getElementById("hint-length");
    const hintMix = document.getElementById("hint-mix");
    if (regPassword && hintLength && hintMix) {
        regPassword.addEventListener("input", function () {
            const value = regPassword.value;
            const typed = value.length > 0;
            hintLength.className = value.length >= 8 ? "valid" : (typed ? "invalid" : "");
            hintMix.className = (/[A-Za-z]/.test(value) && /[0-9]/.test(value)) ? "valid" : (typed ? "invalid" : "");
        });
    }
});
