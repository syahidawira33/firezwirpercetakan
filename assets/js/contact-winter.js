// ENHANCED WINTER PREMIUM CONTACT WITH LOGIN SYSTEM
class WinterPremiumContact {
  constructor() {
    this.isLoggedIn = false;
    this.init();
  }

  init() {
    this.checkLoginStatus();
    this.createSnowFlakes();
    this.addFormAnimations();
    this.addCardAnimations();
    this.addFormValidation();
    this.addInteractiveEffects();
    this.addScrollAnimations();
    this.addLoginHandlers();
    this.addIcicles();
    this.addFloatingActionButton();
  }

  checkLoginStatus() {
    // Check if user is logged in
    const userWelcome = document.querySelector(".user-welcome");
    this.isLoggedIn = !!userWelcome;

    if (this.isLoggedIn) {
      this.enableFormFeatures();
    } else {
      this.showLoginPrompt();
    }
  }

  enableFormFeatures() {
    // Add special features for logged in users
    const formInputs = document.querySelectorAll(".form-control");
    formInputs.forEach((input) => {
      if (input.value) {
        input.classList.add("form-prefilled");
      }
    });

    // Add auto-save functionality
    this.addAutoSave();
  }

  showLoginPrompt() {
    // Add single login required badge
    const formCard = document.querySelector(".card");
    if (formCard) {
      const badge = document.createElement("div");
      badge.className = "login-required-badge";
      badge.innerHTML = '<i class="fas fa-lock me-1"></i>Login Diperlukan';
      formCard.style.position = "relative";
      formCard.appendChild(badge);
    }
  }

  addLoginHandlers() {
    // Handle login button clicks
    const loginButtons = document.querySelectorAll('a[href*="auth/login"]');
    loginButtons.forEach((button) => {
      button.addEventListener("click", (e) => {
        if (!this.isLoggedIn) {
          this.showLoginLoading(e.target);
        }
      });
    });
  }

  showLoginLoading(button) {
    const originalHTML = button.innerHTML;
    button.classList.add("auth-loading");
    button.innerHTML =
      '<i class="fas fa-spinner fa-spin me-2"></i>Mengarahkan...';

    setTimeout(() => {
      button.classList.remove("auth-loading");
      button.innerHTML = originalHTML;
    }, 2000);
  }

  addAutoSave() {
    const form = document.getElementById("contactForm");
    if (!form) return;

    const inputs = form.querySelectorAll("input, textarea");
    const autoSaveKey = "contact_form_autosave";

    // Load saved data
    const savedData = localStorage.getItem(autoSaveKey);
    if (savedData) {
      try {
        const data = JSON.parse(savedData);
        Object.keys(data).forEach((key) => {
          const input = form.querySelector(`[name="${key}"]`);
          if (input && !input.value) {
            input.value = data[key];
            input.classList.add("form-prefilled");
          }
        });
      } catch (e) {
        console.log("No valid autosave data found");
      }
    }

    // Save on input
    inputs.forEach((input) => {
      input.addEventListener("input", () => {
        this.debounce(this.saveFormState.bind(this), 1000)();
      });
    });

    // Clear on successful submit
    form.addEventListener("submit", () => {
      localStorage.removeItem(autoSaveKey);
    });
  }

  saveFormState() {
    const form = document.getElementById("contactForm");
    if (!form) return;

    const formData = new FormData(form);
    const data = {};

    for (let [key, value] of formData.entries()) {
      data[key] = value;
    }

    localStorage.setItem("contact_form_autosave", JSON.stringify(data));

    // Show save indicator
    this.showSaveIndicator();
  }

  showSaveIndicator() {
    let indicator = document.querySelector(".auto-save-indicator");
    if (!indicator) {
      indicator = document.createElement("div");
      indicator.className = "auto-save-indicator";
      indicator.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: var(--ice-blue);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.875rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        z-index: 1000;
        opacity: 0;
        transition: opacity 0.3s ease;
      `;
      document.body.appendChild(indicator);
    }

    indicator.innerHTML =
      '<i class="fas fa-save me-2"></i>Pesan tersimpan sementara';
    indicator.style.opacity = "1";

    setTimeout(() => {
      indicator.style.opacity = "0";
    }, 2000);
  }

  debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
      const later = () => {
        clearTimeout(timeout);
        func(...args);
      };
      clearTimeout(timeout);
      timeout = setTimeout(later, wait);
    };
  }

  createSnowFlakes() {
    // Enhanced snow flakes with login theme
    const snowContainer = document.createElement("div");
    snowContainer.className = "snow-container";
    document.body.appendChild(snowContainer);

    for (let i = 0; i < 50; i++) {
      this.createSnowFlake(snowContainer);
    }
  }

  createSnowFlake(container) {
    const snowFlake = document.createElement("div");
    snowFlake.className = "snow-flake";

    const size = Math.random() * 8 + 4;
    const left = Math.random() * 100;
    const delay = Math.random() * 20;
    const duration = Math.random() * 10 + 15;
    const opacity = 0.3 + Math.random() * 0.4;

    snowFlake.style.cssText = `
      width: ${size}px;
      height: ${size}px;
      left: ${left}%;
      animation-delay: ${delay}s;
      animation-duration: ${duration}s;
      background: rgba(255, 255, 255, ${opacity});
      box-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
    `;

    container.appendChild(snowFlake);
  }

  addFormAnimations() {
    const formInputs = document.querySelectorAll(".form-control, .form-select");

    formInputs.forEach((input, index) => {
      input.style.opacity = "0";
      input.style.transform = "translateY(20px)";
      input.style.transition = `all 0.5s ease ${index * 0.1}s`;

      setTimeout(() => {
        input.style.opacity = "1";
        input.style.transform = "translateY(0)";
      }, 100);
    });

    // Add focus effects
    formInputs.forEach((input) => {
      input.addEventListener("focus", () => {
        input.parentElement.classList.add("input-focused");
      });

      input.addEventListener("blur", () => {
        input.parentElement.classList.remove("input-focused");
      });
    });
  }

  addCardAnimations() {
    const cards = document.querySelectorAll(".card");

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry, index) => {
          if (entry.isIntersecting) {
            setTimeout(() => {
              entry.target.style.opacity = "1";
              entry.target.style.transform = "translateY(0)";
            }, index * 200);
          }
        });
      },
      { threshold: 0.1 }
    );

    cards.forEach((card) => {
      card.style.opacity = "0";
      card.style.transform = "translateY(30px)";
      card.style.transition = "all 0.6s ease";
      observer.observe(card);
    });
  }

  addFormValidation() {
    const form = document.querySelector("form");
    if (!form) return;

    const inputs = form.querySelectorAll("input[required], textarea[required]");

    inputs.forEach((input) => {
      input.addEventListener("blur", () => {
        this.validateField(input);
      });

      input.addEventListener("input", () => {
        if (input.classList.contains("is-invalid")) {
          this.validateField(input);
        }
      });
    });

    // Form submission handling
    form.addEventListener("submit", (e) => {
      if (!this.validateForm(form)) {
        e.preventDefault();
        this.showFormError(
          "Harap perbaiki kesalahan di atas sebelum mengirim pesan."
        );
      } else {
        this.showLoadingState(form);
      }
    });
  }

  validateField(field) {
    const value = field.value.trim();
    const isValid = value !== "";

    if (isValid) {
      field.classList.remove("is-invalid");
      field.classList.add("is-valid");
    } else {
      field.classList.remove("is-valid");
      field.classList.add("is-invalid");
    }

    return isValid;
  }

  validateForm(form) {
    const inputs = form.querySelectorAll("input[required], textarea[required]");
    let isValid = true;

    inputs.forEach((input) => {
      if (!this.validateField(input)) {
        isValid = false;
      }
    });

    return isValid;
  }

  showFormError(message) {
    // Remove existing error alerts
    const existingAlert = document.querySelector(".alert.alert-danger");
    if (existingAlert) {
      existingAlert.remove();
    }

    const alert = document.createElement("div");
    alert.className = "alert alert-danger";
    alert.innerHTML = `
      <i class="fas fa-exclamation-triangle me-2"></i>
      ${message}
    `;

    const form = document.querySelector("form");
    form.parentNode.insertBefore(alert, form);

    // Scroll to alert
    alert.scrollIntoView({ behavior: "smooth", block: "center" });
  }

  showLoadingState(form) {
    const submitButton = form.querySelector('button[type="submit"]');
    if (submitButton) {
      submitButton.classList.add("btn-loading");
      submitButton.disabled = true;

      // Add winter-themed loading text
      const originalText = submitButton.innerHTML;
      submitButton.innerHTML =
        '<i class="fas fa-snowflake fa-spin me-2"></i>Mengirim Pesan...';

      // Revert after 5 seconds (in case of error)
      setTimeout(() => {
        submitButton.classList.remove("btn-loading");
        submitButton.disabled = false;
        submitButton.innerHTML = originalText;
      }, 5000);
    }
  }

  addInteractiveEffects() {
    // Add ripple effect to buttons
    document.querySelectorAll(".winter-btn").forEach((button) => {
      button.addEventListener("click", (e) => {
        this.createRippleEffect(e);
      });
    });

    // Add hover effects to contact links
    const contactLinks = document.querySelectorAll(
      ".card-body .list-unstyled a"
    );
    contactLinks.forEach((link) => {
      link.addEventListener("mouseenter", () => {
        const icon = link.querySelector("i");
        if (icon) {
          icon.style.transform = "scale(1.3)";
        }
      });

      link.addEventListener("mouseleave", () => {
        const icon = link.querySelector("i");
        if (icon) {
          icon.style.transform = "scale(1)";
        }
      });
    });
  }

  createRippleEffect(event) {
    const button = event.currentTarget;
    const ripple = document.createElement("span");
    const diameter = Math.max(button.clientWidth, button.clientHeight);
    const radius = diameter / 2;

    ripple.style.cssText = `
      position: absolute;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.6);
      transform: scale(0);
      animation: winterRipple 0.6s linear;
      pointer-events: none;
      width: ${diameter}px;
      height: ${diameter}px;
      left: ${event.clientX - button.offsetLeft - radius}px;
      top: ${event.clientY - button.offsetTop - radius}px;
    `;

    const existingRipple = button.querySelector(".winter-ripple");
    if (existingRipple) {
      existingRipple.remove();
    }

    ripple.classList.add("winter-ripple");
    button.appendChild(ripple);

    setTimeout(() => {
      ripple.remove();
    }, 600);
  }

  addScrollAnimations() {
    // Add subtle parallax effect to cards on scroll
    window.addEventListener("scroll", () => {
      const cards = document.querySelectorAll(".card");
      const scrolled = window.pageYOffset;

      cards.forEach((card, index) => {
        const rate = scrolled * -0.05 * (index % 2 === 0 ? 1 : -1);
        card.style.transform = `translateY(${rate}px) translateY(-8px)`;
      });
    });
  }

  addFloatingActionButton() {
    const fab = document.createElement("div");
    fab.className = "winter-fab";
    fab.innerHTML = "❄";
    fab.title = "Kembali ke Atas";

    fab.addEventListener("click", () => {
      window.scrollTo({
        top: 0,
        behavior: "smooth",
      });
    });

    document.body.appendChild(fab);

    // Show/hide FAB based on scroll position
    window.addEventListener("scroll", () => {
      if (window.pageYOffset > 300) {
        fab.style.display = "flex";
      } else {
        fab.style.display = "none";
      }
    });
  }

  addIcicles() {
    const header = document.querySelector(".page-header");
    if (!header) return;

    for (let i = 0; i < 5; i++) {
      const icicle = document.createElement("div");
      icicle.className = "icicle";

      const left = Math.random() * 100;
      const delay = Math.random() * 3;

      icicle.style.cssText = `
        left: ${left}%;
        top: 100%;
        animation-delay: ${delay}s;
      `;

      header.appendChild(icicle);
    }
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterPremiumContact();
});
