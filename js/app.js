/* global jQuery */
(function ($) {
  "use strict";

  if (typeof $ === "undefined") {
    console.error("jQuery failed to load.");
    return;
  }

  $(function () {
    const $form = $("#registrationForm");
    const $progressContainer = $("#progressContainer");
    const $progressFill = $("#progressFill");
    const $progressText = $("#progressText");
    const $progressBar = $("#progressBar");
    const $formAlert = $("#formAlert");
    const $submitBtn = $("#submitBtn");
    const $btnLabel = $submitBtn.find(".btn-label");
    const $btnSpinner = $submitBtn.find(".btn-spinner");
    const $confirmationView = $("#confirmationView");
    const $statement = $("#statement");
    const $charCount = $("#charCount");

    const REQUIRED_FIELDS = [
      "full_name",
      "email",
      "phone",
      "dob",
      "gender",
      "street_address",
      "city",
      "state",
      "postal_code",
      "country",
      "program",
      "study_mode",
      "qualification",
      "graduation_year",
      "institution",
      "statement",
      "terms"
    ];

    // Escape HTML entities before inserting user values into DOM
    function escapeHtml(value) {
      return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
    }

    function calculateAge(dobString) {
      const dob = new Date(dobString + "T00:00:00");
      if (Number.isNaN(dob.getTime())) {
        return null;
      }
      const today = new Date();
      let age = today.getFullYear() - dob.getFullYear();
      const monthDiff = today.getMonth() - dob.getMonth();
      if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
        age--;
      }
      return age;
    }

    function getFieldValue(name) {
      if (name === "gender" || name === "study_mode") {
        return $(`input[name="${name}"]:checked`).val() || "";
      }
      if (name === "terms") {
        return $("#terms").is(":checked") ? "1" : "";
      }
      return $.trim($(`[name="${name}"]`).val() || "");
    }

    function validateField(name) {
      const val = getFieldValue(name);
      let error = "";

      switch (name) {
        case "full_name":
          if (!val) {
            error = "Please enter your full name.";
          } else if (val.length < 2) {
            error = "Full name must be at least 2 characters.";
          }
          break;

        case "email":
          if (!val) {
            error = "Email address is required.";
          } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val)) {
            error = "Please enter a valid email address.";
          }
          break;

        case "phone":
          if (!val) {
            error = "Phone number is required.";
          } else {
            const digitsOnly = val.replace(/\D/g, "");
            if (!/^[+\d\s().-]+$/.test(val) || digitsOnly.length < 7 || digitsOnly.length > 15) {
              error = "Enter a valid phone number (7 to 15 digits).";
            }
          }
          break;

        case "dob":
          if (!val) {
            error = "Date of birth is required.";
          } else {
            const age = calculateAge(val);
            if (age === null || age < 15 || age > 100) {
              error = "Applicant age must be between 15 and 100 years.";
            }
          }
          break;

        case "gender":
          if (!val) {
            error = "Please select a gender option.";
          }
          break;

        case "street_address":
          if (!val || val.length < 5) {
            error = "Please enter your street address (at least 5 characters).";
          }
          break;

        case "city":
          if (!val) {
            error = "City is required.";
          }
          break;

        case "state":
          if (!val) {
            error = "State / Province is required.";
          }
          break;

        case "postal_code":
          if (!val || !/^[A-Za-z0-9\s-]{3,12}$/.test(val)) {
            error = "Enter a valid postal / ZIP code.";
          }
          break;

        case "country":
          if (!val) {
            error = "Please select your country.";
          }
          break;

        case "program":
          if (!val) {
            error = "Please choose a program or track.";
          }
          break;

        case "study_mode":
          if (!val) {
            error = "Please select a study mode.";
          }
          break;

        case "qualification":
          if (!val) {
            error = "Please select your highest qualification.";
          }
          break;

        case "graduation_year": {
          const year = Number(val);
          if (!val || !Number.isInteger(year) || year < 1970 || year > 2032) {
            error = "Enter a valid year between 1970 and 2032.";
          }
          break;
        }

        case "institution":
          if (!val || val.length < 2) {
            error = "Please enter your university, school, or organization.";
          }
          break;

        case "statement":
          if (!val) {
            error = "Please write a brief statement of purpose.";
          } else if (val.length < 20) {
            error = `Minimum 20 characters required (${20 - val.length} more needed).`;
          }
          break;

        case "terms":
          if (!val) {
            error = "You must confirm the declaration before submitting.";
          }
          break;
      }

      return error;
    }

    function setFieldState(name, errorMessage) {
      const $errorSpan = $(`.error-msg[data-for="${name}"]`);
      const $group = $errorSpan.closest(".form-group");

      $errorSpan.text(errorMessage || "");

      if (errorMessage) {
        $group.addClass("has-error").removeClass("is-valid");
      } else {
        $group.removeClass("has-error");
        if (getFieldValue(name)) {
          $group.addClass("is-valid");
        } else {
          $group.removeClass("is-valid");
        }
      }
    }

    function updateProgress() {
      let validCount = 0;
      REQUIRED_FIELDS.forEach(function (field) {
        if (!validateField(field)) {
          validCount++;
        }
      });

      const pct = Math.round((validCount / REQUIRED_FIELDS.length) * 100);
      $progressFill.css("width", pct + "%");
      $progressText.text(pct + "%");
      $progressBar.attr("aria-valuenow", pct);
    }

    function updateCharCounter() {
      const len = ($statement.val() || "").length;
      $charCount.text(`${len} / 600`);
    }

    function showAlert(message) {
      $formAlert.text(message).removeClass("hidden");
    }

    function hideAlert() {
      $formAlert.addClass("hidden").text("");
    }

    function setSubmitting(isSubmitting) {
      $submitBtn.prop("disabled", isSubmitting);
      if (isSubmitting) {
        $btnLabel.text("Submitting...");
        $btnSpinner.removeClass("hidden");
      } else {
        $btnLabel.text("Submit Application");
        $btnSpinner.addClass("hidden");
      }
    }

    function renderField(label, value, isFull) {
      return `
        <div class="summary-field${isFull ? " full" : ""}">
          <span class="summary-key">${escapeHtml(label)}</span>
          <div class="summary-val">${escapeHtml(value)}</div>
        </div>
      `;
    }

    function renderConfirmation(response) {
      const data = response.data || {};
      const skills = Array.isArray(data.skills) ? data.skills : [];
      const skillsHtml = skills.length
        ? `<div class="skill-tags">${skills
            .map((s) => `<span class="skill-tag">${escapeHtml(s)}</span>`)
            .join("")}</div>`
        : `<span class="optional-tag">None specified</span>`;

      const fullAddress = [
        data.street_address,
        data.city,
        data.state,
        data.postal_code,
        data.country
      ]
        .filter(Boolean)
        .join(", ");

      const dobDisplay = data.dob_formatted
        ? `${data.dob_formatted}${data.age !== null && data.age !== undefined ? ` (Age ${data.age})` : ""}`
        : data.dob;

      const html = `
        <article class="summary-card">
          <div class="summary-card-header">01. Applicant Identity</div>
          <div class="summary-grid">
            ${renderField("Full Name", data.full_name, false)}
            ${renderField("Gender", data.gender, false)}
            ${renderField("Email Address", data.email, false)}
            ${renderField("Phone Number", data.phone, false)}
            ${renderField("Date of Birth", dobDisplay, true)}
          </div>
        </article>

        <article class="summary-card">
          <div class="summary-card-header">02. Address &amp; Location</div>
          <div class="summary-grid">
            ${renderField("Full Mailing Address", fullAddress, true)}
            ${renderField("City / State", `${data.city}, ${data.state}`, false)}
            ${renderField("Postal Code / Country", `${data.postal_code} · ${data.country}`, false)}
          </div>
        </article>

        <article class="summary-card">
          <div class="summary-card-header">03. Program &amp; Academic Background</div>
          <div class="summary-grid">
            ${renderField("Selected Program", data.program, false)}
            ${renderField("Preferred Study Mode", data.study_mode, false)}
            ${renderField("Highest Qualification", data.qualification, false)}
            ${renderField("Year of Completion", data.graduation_year, false)}
            ${renderField("Institution / Organization", data.institution, true)}
            <div class="summary-field full">
              <span class="summary-key">Technical Skills &amp; Interests</span>
              <div class="summary-val">${skillsHtml}</div>
            </div>
          </div>
        </article>

        <article class="summary-card">
          <div class="summary-card-header">04. Statement of Purpose</div>
          <div class="summary-grid">
            <div class="summary-field full">
              <div class="statement-box">${escapeHtml(data.statement)}</div>
            </div>
          </div>
        </article>
      `;

      $("#outReferenceId").text(response.referenceId || "—");
      $("#outSubmittedAt").text(response.submittedAt || "—");
      $("#renderedDetails").html(html);

      $form.addClass("hidden");
      $progressContainer.addClass("hidden");
      hideAlert();
      $confirmationView.removeClass("hidden");

      $("html, body").animate({ scrollTop: 0 }, 250);
    }

    // Bind live validation & progress events
    $form.on("blur change", "input, select, textarea", function () {
      const rawName = $(this).attr("name");
      if (!rawName || rawName === "skills[]") {
        return;
      }
      const err = validateField(rawName);
      setFieldState(rawName, err);
      updateProgress();
    });

    $form.on("input", "input, textarea", function () {
      const rawName = $(this).attr("name");
      if (rawName === "statement") {
        updateCharCounter();
      }
      if (rawName && rawName !== "skills[]") {
        const $group = $(`.error-msg[data-for="${rawName}"]`).closest(".form-group");
        if ($group.hasClass("has-error")) {
          const err = validateField(rawName);
          setFieldState(rawName, err);
        }
        updateProgress();
      }
    });

    // Submit form via jQuery AJAX to PHP
    $form.on("submit", function (e) {
      e.preventDefault();
      hideAlert();

      let firstInvalidName = null;
      REQUIRED_FIELDS.forEach(function (name) {
        const err = validateField(name);
        setFieldState(name, err);
        if (err && !firstInvalidName) {
          firstInvalidName = name;
        }
      });

      updateProgress();

      if (firstInvalidName) {
        showAlert("Please fix the highlighted fields before submitting your application.");
        const $target = $(`.error-msg[data-for="${firstInvalidName}"]`).closest(".form-group");
        if ($target.length) {
          $("html, body").animate({ scrollTop: $target.offset().top - 24 }, 260);
        }
        return;
      }

      setSubmitting(true);

      $.ajax({
        url: $form.attr("action") || "submit.php",
        type: "POST",
        data: $form.serialize() + "&ajax=1",
        dataType: "json",
        headers: {
          "X-Requested-With": "XMLHttpRequest"
        }
      })
        .done(function (response) {
          if (response && response.success) {
            renderConfirmation(response);
          } else {
            const msg = (response && response.message) || "Submission could not be processed.";
            showAlert(msg);
          }
        })
        .fail(function (xhr) {
          const res = xhr.responseJSON;
          if (res && res.errors && typeof res.errors === "object") {
            let firstErrKey = null;
            Object.keys(res.errors).forEach(function (field) {
              setFieldState(field, res.errors[field]);
              if (!firstErrKey) {
                firstErrKey = field;
              }
            });
            showAlert(res.message || "Please review the highlighted validation errors.");
            if (firstErrKey) {
              const $target = $(`.error-msg[data-for="${firstErrKey}"]`).closest(".form-group");
              if ($target.length) {
                $("html, body").animate({ scrollTop: $target.offset().top - 24 }, 260);
              }
            }
          } else {
            showAlert(
              "Unable to reach the PHP server (submit.php). Make sure the application is served through a PHP-enabled web server."
            );
          }
        })
        .always(function () {
          setSubmitting(false);
        });
    });

    // Clear / Reset button
    $("#resetBtn").on("click", function () {
      $form[0].reset();
      $form.find(".form-group").removeClass("has-error is-valid");
      $form.find(".error-msg").text("");
      hideAlert();
      updateCharCounter();
      updateProgress();
    });

    // Confirmation actions
    $("#printBtn").on("click", function () {
      window.print();
    });

    $("#editBtn").on("click", function () {
      $confirmationView.addClass("hidden");
      $form.removeClass("hidden");
      $progressContainer.removeClass("hidden");
      $("html, body").animate({ scrollTop: 0 }, 220);
    });

    $("#newAppBtn").on("click", function () {
      $("#resetBtn").trigger("click");
      $confirmationView.addClass("hidden");
      $form.removeClass("hidden");
      $progressContainer.removeClass("hidden");
      $("html, body").animate({ scrollTop: 0 }, 220);
    });

    // Initial state
    updateCharCounter();
    updateProgress();
  });
})(window.jQuery);
