/**
 * Online Student Registration Portal - Form Validation & UI Script
 * Uses JavaScript & jQuery to validate all required fields, email format,
 * mobile number, date of birth, and optional profile photo uploads.
 */

$(document).ready(function () {
    const $form = $("#registrationForm");
    const $alertBox = $("#form-alert");

    // Enable custom inline validation instead of browser default tooltips when jQuery is active
    $form.attr("novalidate", "novalidate");

    // Set max selectable date of birth to today's local date
    const now = new Date();
    const maxDob =
        now.getFullYear() +
        "-" +
        String(now.getMonth() + 1).padStart(2, "0") +
        "-" +
        String(now.getDate()).padStart(2, "0");
    $("#dob").attr("max", maxDob);

    // Maximum allowed image size: 2 MB
    const MAX_PHOTO_SIZE = 2 * 1024 * 1024;
    const ALLOWED_IMAGE_TYPES = ["image/jpeg", "image/png", "image/gif", "image/webp"];

    /**
     * Display an inline validation error near a specific field.
     * @param {string} fieldId - Input element ID or field key
     * @param {string} message - Error text to display
     */
    function showError(fieldId, message) {
        if (fieldId === "gender") {
            $(".radio-group").addClass("input-error");
        } else {
            $("#" + fieldId).addClass("input-error").attr("aria-invalid", "true");
        }
        $("#" + fieldId + "-error").text(message);
    }

    /**
     * Clear the inline validation error for a specific field.
     * @param {string} fieldId - Input element ID or field key
     */
    function clearError(fieldId) {
        if (fieldId === "gender") {
            $(".radio-group").removeClass("input-error");
        } else {
            $("#" + fieldId).removeClass("input-error").removeAttr("aria-invalid");
        }
        $("#" + fieldId + "-error").text("");
    }

    /**
     * Validate Full Name: required, minimum 2 characters, valid name characters.
     */
    function validateFullName() {
        const value = $.trim($("#full_name").val());
        const nameRegex = /^\p{L}[\p{L}\s.'-]{1,99}$/u;

        if (value === "") {
            showError("full_name", "Full name is required.");
            return false;
        }
        if (!nameRegex.test(value)) {
            showError("full_name", "Enter a valid full name using letters only (min 2 characters).");
            return false;
        }
        clearError("full_name");
        return true;
    }

    /**
     * Validate Date of Birth: required, must be a past date and realistic age.
     */
    function validateDOB() {
        const value = $.trim($("#dob").val());
        if (value === "") {
            showError("dob", "Date of birth is required.");
            return false;
        }

        const dobDate = new Date(value + "T00:00:00");
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        if (isNaN(dobDate.getTime())) {
            showError("dob", "Please enter a valid date of birth.");
            return false;
        }
        if (dobDate >= today) {
            showError("dob", "Date of birth must be in the past.");
            return false;
        }

        // Check realistic student age range (between 12 and 100 years)
        let age = today.getFullYear() - dobDate.getFullYear();
        const monthDiff = today.getMonth() - dobDate.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dobDate.getDate())) {
            age--;
        }

        if (age < 12 || age > 100) {
            showError("dob", "Please enter a valid student date of birth (age 12 to 100).");
            return false;
        }

        clearError("dob");
        return true;
    }

    /**
     * Validate Gender radio selection.
     */
    function validateGender() {
        if ($("input[name='gender']:checked").length === 0) {
            showError("gender", "Please select your gender.");
            return false;
        }
        clearError("gender");
        return true;
    }

    /**
     * Validate Email Address format.
     */
    function validateEmail() {
        const value = $.trim($("#email").val());
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

        if (value === "") {
            showError("email", "Email address is required.");
            return false;
        }
        if (!emailRegex.test(value)) {
            showError("email", "Please enter a valid email address (e.g., name@domain.com).");
            return false;
        }
        clearError("email");
        return true;
    }

    /**
     * Validate Mobile Number: 10 to 15 digits (allowing spaces, dashes, optional +).
     */
    function validateMobile() {
        const rawValue = $.trim($("#mobile").val());
        const allowedCharsRegex = /^[+]?[\d\s()-]+$/;
        const digitsOnly = rawValue.replace(/[\s()-]/g, "");

        if (rawValue === "") {
            showError("mobile", "Mobile number is required.");
            return false;
        }
        if (!allowedCharsRegex.test(rawValue) || !/^\+?\d{10,15}$/.test(digitsOnly)) {
            showError("mobile", "Please enter a valid mobile number (10 to 15 digits, e.g., 9876543210).");
            return false;
        }
        clearError("mobile");
        return true;
    }

    /**
     * Validate Address: required, at least 5 characters.
     */
    function validateAddress() {
        const value = $.trim($("#address").val());
        if (value === "") {
            showError("address", "Residential address is required.");
            return false;
        }
        if (value.length < 5) {
            showError("address", "Please enter a complete address (at least 5 characters).");
            return false;
        }
        clearError("address");
        return true;
    }

    /**
     * Validate USN / Registration Number: required, alphanumeric with optional - or /.
     */
    function validateUSN() {
        const value = $.trim($("#usn").val());
        const usnRegex = /^[A-Za-z0-9\-\/]{4,25}$/;

        if (value === "") {
            showError("usn", "USN / Registration number is required.");
            return false;
        }
        if (!usnRegex.test(value)) {
            showError("usn", "USN must be 4-25 characters using letters, numbers, '-' or '/'.");
            return false;
        }
        clearError("usn");
        return true;
    }

    /**
     * Validate a generic required text or select field.
     */
    function validateRequiredField(fieldId, errorMessage, minLength) {
        const value = $.trim($("#" + fieldId).val());
        if (value === "") {
            showError(fieldId, errorMessage);
            return false;
        }
        if (minLength && value.length < minLength) {
            showError(fieldId, "Must be at least " + minLength + " characters.");
            return false;
        }
        clearError(fieldId);
        return true;
    }

    /**
     * Validate Optional Profile Photo if a file is selected.
     */
    function validateProfilePhoto() {
        const fileInput = $("#profile_photo")[0];
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            clearError("profile_photo");
            return true; // Optional field
        }

        const file = fileInput.files[0];
        if ($.inArray(file.type, ALLOWED_IMAGE_TYPES) === -1) {
            showError("profile_photo", "Only JPG, PNG, GIF, or WEBP image files are allowed.");
            return false;
        }
        if (file.size > MAX_PHOTO_SIZE) {
            showError("profile_photo", "Profile photo must be smaller than 2 MB.");
            return false;
        }

        clearError("profile_photo");
        return true;
    }

    /**
     * Show image preview when a valid profile photo is selected.
     */
    $("#profile_photo").on("change", function () {
        const file = this.files && this.files[0];
        if (!file) {
            resetPhotoPreview();
            clearError("profile_photo");
            return;
        }

        $("#upload-filename").text(file.name);
        $("#clear-photo-btn").show();

        if (validateProfilePhoto()) {
            const reader = new FileReader();
            reader.onload = function (event) {
                $("#photo-preview").attr("src", event.target.result);
                $("#photo-preview-wrap").show();
            };
            reader.readAsDataURL(file);
        } else {
            $("#photo-preview-wrap").hide();
            $("#photo-preview").attr("src", "#");
        }
    });

    /**
     * Helper to reset the profile photo input and preview UI.
     */
    function resetPhotoPreview() {
        $("#profile_photo").val("");
        $("#photo-preview-wrap").hide();
        $("#photo-preview").attr("src", "#");
        $("#upload-filename").text("Choose a profile photo (JPG, PNG, GIF, or WEBP)");
        $("#clear-photo-btn").hide();
    }

    $("#clear-photo-btn").on("click", function () {
        resetPhotoPreview();
        clearError("profile_photo");
    });

    // Real-time field validation on blur / input / change
    $("#full_name").on("blur input", validateFullName);
    $("#dob").on("blur change", validateDOB);
    $("input[name='gender']").on("change", function () {
        $(".radio-card").removeClass("selected");
        $(this).closest(".radio-card").addClass("selected");
        validateGender();
    });
    $("#email").on("blur input", validateEmail);
    $("#mobile").on("blur input", validateMobile);
    $("#address").on("blur input", validateAddress);
    $("#usn").on("blur input", validateUSN);
    $("#college_name").on("blur input", function () {
        validateRequiredField("college_name", "College name is required.", 2);
    });
    $("#course").on("blur change", function () {
        validateRequiredField("course", "Please select your course.");
    });
    $("#department").on("blur change", function () {
        validateRequiredField("department", "Please select your department.");
    });
    $("#semester").on("blur change", function () {
        validateRequiredField("semester", "Please select your current semester.");
    });
    $("#academic_year").on("blur change", function () {
        validateRequiredField("academic_year", "Please select your academic year.");
    });

    /**
     * Validate all registration form fields.
     * @returns {boolean}
     */
    function validateAllFormFields() {
        const checks = [
            validateFullName(),
            validateDOB(),
            validateGender(),
            validateEmail(),
            validateMobile(),
            validateAddress(),
            validateUSN(),
            validateRequiredField("college_name", "College name is required.", 2),
            validateRequiredField("course", "Please select your course."),
            validateRequiredField("department", "Please select your department."),
            validateRequiredField("semester", "Please select your current semester."),
            validateRequiredField("academic_year", "Please select your academic year."),
            validateProfilePhoto()
        ];

        return checks.every(Boolean);
    }

    /**
     * Validate API key field when using JSON API submission mode.
     */
    function validateApiKeyField() {
        const apiKey = $.trim($("#api_key").val());
        if (apiKey === "") {
            showError("api_key", "Please enter your API key to submit via api.php.");
            return false;
        }
        clearError("api_key");
        return true;
    }

    /**
     * Show/Hide API key toggle button.
     */
    $("#toggleApiKeyBtn").on("click", function () {
        const $apiInput = $("#api_key");
        const isPassword = $apiInput.attr("type") === "password";
        $apiInput.attr("type", isPassword ? "text" : "password");
        $(this).text(isPassword ? "Hide" : "Show");
    });

    $("#api_key").on("blur input", function () {
        if ($.trim($(this).val()) !== "") {
            clearError("api_key");
        }
    });

    /**
     * Scroll smoothly to the first visible invalid field and show banner alert.
     */
    function showValidationBanner() {
        $alertBox
            .text("Please correct the highlighted errors below before submitting your registration.")
            .stop(true, true)
            .fadeIn(200);

        const $firstError = $(".input-error").first();
        if ($firstError.length) {
            $("html, body").animate(
                { scrollTop: $firstError.offset().top - 110 },
                350
            );
        }
    }

    /**
     * Form submission validation:
     * Runs all checks and blocks submission if any required or formatted field is invalid.
     */
    $form.on("submit", function (e) {
        clearError("api_key");

        if (!validateAllFormFields()) {
            e.preventDefault();
            showValidationBanner();
            return false;
        }

        // Hide alert and allow native POST submission to process.php
        $alertBox.hide();
        return true;
    });

    /**
     * Submit via API Key protected endpoint (api.php) using jQuery AJAX.
     */
    $("#apiSubmitBtn").on("click", function () {
        const formValid = validateAllFormFields();
        const keyValid = validateApiKeyField();

        if (!formValid || !keyValid) {
            showValidationBanner();
            return;
        }

        $alertBox.hide();
        const $panel = $("#api-response-panel");
        const $statusBadge = $("#api-response-status");
        const $tokenBanner = $("#api-token-banner");
        const $jsonPre = $("#api-response-json");
        const $btn = $(this);

        const formData = new FormData($form[0]);
        const enteredKey = $.trim($("#api_key").val());

        $btn.prop("disabled", true).text("Sending...");

        $.ajax({
            url: "api.php",
            method: "POST",
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                "X-API-Key": enteredKey
            },
            success: function (response, _status, xhr) {
                $panel.removeClass("is-error").show();
                $("#api-response-title").text("API Registration Succeeded");
                $statusBadge.text("HTTP " + xhr.status);

                if (response && response.registration_token) {
                    $tokenBanner
                        .text("Generated Registration Token: " + response.registration_token)
                        .show();
                } else {
                    $tokenBanner.hide();
                }

                $jsonPre.text(JSON.stringify(response, null, 2));
                $("html, body").animate({ scrollTop: $panel.offset().top - 40 }, 350);
            },
            error: function (xhr) {
                $panel.addClass("is-error").show();
                $("#api-response-title").text("API Request Rejected");
                $statusBadge.text("HTTP " + (xhr.status || "Error"));
                $tokenBanner.hide();

                let payload = xhr.responseJSON;
                if (!payload && xhr.responseText) {
                    try {
                        payload = JSON.parse(xhr.responseText);
                    } catch (_err) {
                        payload = { status: "error", message: xhr.responseText };
                    }
                }
                $jsonPre.text(JSON.stringify(payload || { status: "error", message: "Request failed." }, null, 2));
                $("html, body").animate({ scrollTop: $panel.offset().top - 40 }, 350);
            },
            complete: function () {
                $btn.prop("disabled", false).html("<span>Submit via API (JSON)</span>");
            }
        });
    });

    /**
     * Reset button clears all errors, alert banners, API panel, and photo preview.
     */
    $("#resetBtn").on("click", function () {
        $(".input-error").removeClass("input-error").removeAttr("aria-invalid");
        $(".radio-card").removeClass("selected");
        $(".error-message").text("");
        $alertBox.hide().text("");
        $("#api-response-panel").hide();
        $("#api-token-banner").hide().text("");
        $("#api-response-json").text("");
        setTimeout(resetPhotoPreview, 0);
    });
});
