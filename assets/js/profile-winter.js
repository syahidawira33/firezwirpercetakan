// WINTER PREMIUM PROFILE FUNCTIONALITY
class WinterPremiumProfile {
  constructor() {
    this.init();
  }

  init() {
    console.log("Winter Premium Profile Initialized");
    this.createSnowFlakes();
    this.setupTabNavigation();
    this.setupPasswordToggle();
    this.setupPasswordStrength();
    this.setupFormValidation();
    this.addInteractiveEffects();
    this.setupAutoSave();
  }

  createSnowFlakes() {
    const snowContainer = document.createElement("div");
    snowContainer.className = "profile-snow-container";
    document.body.appendChild(snowContainer);

    for (let i = 0; i < 15; i++) {
      this.createSnowFlake(snowContainer);
    }
  }

  createSnowFlake(container) {
    const snowFlake = document.createElement("div");
    snowFlake.className = "profile-snow-flake";

    const size = Math.random() * 6 + 4;
    const left = Math.random() * 100;
    const delay = Math.random() * 20;
    const duration = Math.random() * 10 + 10;
    const opacity = 0.3 + Math.random() * 0.4;

    snowFlake.style.cssText = `
            width: ${size}px;
            height: ${size}px;
            left: ${left}%;
            animation-delay: ${delay}s;
            animation-duration: ${duration}s;
            background: rgba(255, 255, 255, ${opacity});
        `;

    container.appendChild(snowFlake);
  }

  setupTabNavigation() {
    const navItems = document.querySelectorAll(".winter-nav-item[data-tab]");
    const tabContents = document.querySelectorAll(".winter-tab-content");

    navItems.forEach((item) => {
      item.addEventListener("click", (e) => {
        e.preventDefault();

        // Remove active class from all items
        navItems.forEach((nav) => nav.classList.remove("active"));
        tabContents.forEach((content) => content.classList.remove("active"));

        // Add active class to clicked item
        item.classList.add("active");

        // Show corresponding tab content
        const tabId = item.getAttribute("data-tab") + "-tab";
        const tabContent = document.getElementById(tabId);
        if (tabContent) {
          tabContent.classList.add("active");
        }

        // Add animation effect
        this.animateTabSwitch(tabContent);
      });
    });
  }

  animateTabSwitch(tabContent) {
    if (tabContent) {
      tabContent.style.opacity = "0";
      tabContent.style.transform = "translateX(20px)";

      setTimeout(() => {
        tabContent.style.opacity = "1";
        tabContent.style.transform = "translateX(0)";
        tabContent.style.transition = "all 0.4s ease";
      }, 50);
    }
  }

  setupPasswordToggle() {
    const toggleButtons = document.querySelectorAll(".winter-password-toggle");

    toggleButtons.forEach((button) => {
      button.addEventListener("click", function () {
        const input = this.parentNode.querySelector("input");
        const type =
          input.getAttribute("type") === "password" ? "text" : "password";
        input.setAttribute("type", type);

        // Update icon
        this.innerHTML =
          type === "password"
            ? '<i class="fas fa-eye"></i>'
            : '<i class="fas fa-eye-slash"></i>';

        // Add animation
        this.style.transform = "translateY(-50%) scale(1.2)";
        setTimeout(() => {
          this.style.transform = "translateY(-50%) scale(1)";
        }, 200);
      });
    });
  }

  setupPasswordStrength() {
    const passwordInput = document.querySelector('input[name="new_password"]');
    const strengthBar = document.querySelector(".winter-strength-fill");
    const strengthText = document.querySelector(".winter-strength-text");

    if (passwordInput && strengthBar && strengthText) {
      passwordInput.addEventListener("input", (e) => {
        const password = e.target.value;
        const strength = this.calculatePasswordStrength(password);

        this.updatePasswordStrength(strength, strengthBar, strengthText);
      });
    }
  }

  calculatePasswordStrength(password) {
    let strength = 0;

    if (password.length >= 6) strength += 1;
    if (password.length >= 8) strength += 1;
    if (/[A-Z]/.test(password)) strength += 1;
    if (/[0-9]/.test(password)) strength += 1;
    if (/[^A-Za-z0-9]/.test(password)) strength += 1;

    return Math.min(strength, 5);
  }

  updatePasswordStrength(strength, strengthBar, strengthText) {
    const percentages = [0, 20, 40, 60, 80, 100];
    const colors = [
      "#dc3545",
      "#dc3545",
      "#fd7e14",
      "#ffc107",
      "#20c997",
      "#28a745",
    ];
    const texts = [
      "Sangat Lemah",
      "Lemah",
      "Cukup",
      "Baik",
      "Kuat",
      "Sangat Kuat",
    ];

    strengthBar.style.width = `${percentages[strength]}%`;
    strengthBar.style.background = colors[strength];
    strengthText.textContent = texts[strength];
  }

  setupFormValidation() {
    const forms = document.querySelectorAll("form");

    forms.forEach((form) => {
      form.addEventListener("submit", (e) => {
        const requiredFields = form.querySelectorAll("[required]");
        let isValid = true;

        requiredFields.forEach((field) => {
          if (!field.value.trim()) {
            isValid = false;
            this.showFieldError(field, "Field ini wajib diisi");
          } else {
            this.removeFieldError(field);
          }
        });

        // Password confirmation validation
        const newPassword = form.querySelector('input[name="new_password"]');
        const confirmPassword = form.querySelector(
          'input[name="confirm_password"]'
        );

        if (
          newPassword &&
          confirmPassword &&
          newPassword.value !== confirmPassword.value
        ) {
          isValid = false;
          this.showFieldError(confirmPassword, "Password tidak cocok");
        }

        if (!isValid) {
          e.preventDefault();
          this.showFormError("Harap perbaiki error di atas");
        } else {
          this.showLoadingState(form);
        }
      });
    });
  }

  showFieldError(field, message) {
    this.removeFieldError(field);

    field.style.borderColor = "#dc3545";

    const errorDiv = document.createElement("div");
    errorDiv.className = "winter-field-error";
    errorDiv.style.cssText = `
            color: #dc3545;
            font-size: 0.8rem;
            margin-top: 0.25rem;
        `;
    errorDiv.innerHTML = `<i class="fas fa-exclamation-circle me-1"></i>${message}`;

    field.parentNode.appendChild(errorDiv);
  }

  removeFieldError(field) {
    field.style.borderColor = "";
    const existingError = field.parentNode.querySelector(".winter-field-error");
    if (existingError) {
      existingError.remove();
    }
  }

  showFormError(message) {
    // Remove existing error alerts
    const existingAlert = document.querySelector(".winter-alert-danger");
    if (existingAlert) {
      existingAlert.remove();
    }

    const alert = document.createElement("div");
    alert.className = "winter-alert winter-alert-danger";
    alert.innerHTML = `<i class="fas fa-exclamation-triangle me-2"></i>${message}`;

    const container = document.querySelector(".winter-profile-container");
    container.insertBefore(alert, container.firstChild);

    // Scroll to alert
    alert.scrollIntoView({ behavior: "smooth", block: "center" });
  }

  showLoadingState(form) {
    const submitButton = form.querySelector('button[type="submit"]');
    if (submitButton) {
      const originalText = submitButton.innerHTML;
      submitButton.innerHTML =
        '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
      submitButton.disabled = true;

      // Re-enable after 5 seconds (in case of error)
      setTimeout(() => {
        submitButton.innerHTML = originalText;
        submitButton.disabled = false;
      }, 5000);
    }
  }

  addInteractiveEffects() {
    // Add hover effects to cards
    const cards = document.querySelectorAll(
      ".winter-profile-card, .winter-stat-card"
    );

    cards.forEach((card) => {
      card.addEventListener("mouseenter", () => {
        this.createRippleEffect(card);
      });
    });

    // Add focus effects to form inputs
    const inputs = document.querySelectorAll(".winter-form-control");
    inputs.forEach((input) => {
      input.addEventListener("focus", () => {
        input.parentElement.classList.add("input-focused");
      });

      input.addEventListener("blur", () => {
        input.parentElement.classList.remove("input-focused");
      });
    });

    // Add avatar animation
    this.setupAvatarAnimation();
  }

  createRippleEffect(element) {
    const ripple = document.createElement("div");
    ripple.style.cssText = `
            position: absolute;
            border-radius: 50%;
            background: rgba(160, 210, 235, 0.1);
            transform: scale(0);
            animation: winterRipple 0.6s linear;
            pointer-events: none;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
        `;

    element.style.position = "relative";
    element.appendChild(ripple);

    setTimeout(() => {
      ripple.remove();
    }, 600);
  }

  setupAvatarAnimation() {
    const avatar = document.querySelector(".winter-avatar-circle");
    if (avatar) {
      avatar.addEventListener("mouseenter", () => {
        avatar.style.transform = "scale(1.1) rotate(5deg)";
        avatar.style.transition = "all 0.3s ease";
      });

      avatar.addEventListener("mouseleave", () => {
        avatar.style.transform = "scale(1) rotate(0deg)";
      });
    }
  }

  setupAutoSave() {
    // Auto-save profile form on input change (with debounce)
    const profileForm = document.querySelector('form[action="update_profile"]');
    if (profileForm) {
      let timeout;
      const inputs = profileForm.querySelectorAll("input, textarea");

      inputs.forEach((input) => {
        input.addEventListener("input", () => {
          clearTimeout(timeout);
          timeout = setTimeout(() => {
            this.showAutoSaveIndicator();
          }, 1000);
        });
      });
    }
  }

  showAutoSaveIndicator() {
    const existingIndicator = document.querySelector(".winter-auto-save");
    if (existingIndicator) {
      existingIndicator.remove();
    }

    const indicator = document.createElement("div");
    indicator.className = "winter-auto-save";
    indicator.innerHTML = '<i class="fas fa-save me-2"></i>Menyimpan...';
    indicator.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: linear-gradient(135deg, var(--ice-blue), var(--frost-cyan));
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            box-shadow: 0 5px 15px rgba(160, 210, 235, 0.4);
            z-index: 1000;
            animation: slideInUp 0.5s ease;
        `;

    document.body.appendChild(indicator);

    setTimeout(() => {
      indicator.style.animation = "slideOutDown 0.5s ease";
      setTimeout(() => {
        indicator.remove();
      }, 500);
    }, 2000);
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterPremiumProfile();
});

// Add animation styles
const profileStyle = document.createElement("style");
profileStyle.textContent = `
    @keyframes winterRipple {
        to {
            transform: scale(1);
            opacity: 0;
        }
    }
    
    @keyframes slideInUp {
        from {
            transform: translateY(100%);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutDown {
        from {
            transform: translateY(0);
            opacity: 1;
        }
        to {
            transform: translateY(100%);
            opacity: 0;
        }
    }
    
    .fa-spinner.fa-spin {
        animation: fa-spin 1s infinite linear;
    }
    
    @keyframes fa-spin {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(360deg);
        }
    }
    
    .input-focused .winter-form-label {
        color: var(--deep-ice) !important;
        transform: translateY(-2px);
    }
    
    .input-focused .winter-form-label i {
        color: var(--deep-ice) !important;
        transform: scale(1.2);
    }
`;
document.head.appendChild(profileStyle);
