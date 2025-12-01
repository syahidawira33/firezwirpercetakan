// WINTER PREMIUM AUTH FUNCTIONALITY
class WinterAuth {
  constructor() {
    this.init();
  }

  init() {
    this.initializePasswordStrength();
    this.addFormInteractions();
    this.initializeRippleEffects();
  }

  initializePasswordStrength() {
    const passwordInput = document.querySelector('input[name="password"]');
    const confirmInput = document.querySelector(
      'input[name="confirm_password"]'
    );

    if (passwordInput) {
      passwordInput.addEventListener("input", (e) => {
        this.updatePasswordStrength(e.target.value);
      });
    }

    if (confirmInput && passwordInput) {
      confirmInput.addEventListener("input", (e) => {
        this.checkPasswordMatch(passwordInput.value, e.target.value);
      });
    }
  }

  updatePasswordStrength(password) {
    let strength = 0;
    let feedback = "";

    // Remove existing strength indicator
    let existingIndicator = document.querySelector(".password-strength");
    if (existingIndicator) {
      existingIndicator.remove();
    }

    if (password.length > 0) {
      // Create strength indicator
      const indicator = document.createElement("div");
      indicator.className = "password-strength";

      // Calculate strength
      if (password.length >= 8) strength++;
      if (/[A-Z]/.test(password)) strength++;
      if (/[0-9]/.test(password)) strength++;
      if (/[^A-Za-z0-9]/.test(password)) strength++;

      let strengthClass = "strength-weak";
      let strengthText = "Lemah";

      if (strength >= 3) {
        strengthClass = "strength-medium";
        strengthText = "Sedang";
      }
      if (strength >= 4) {
        strengthClass = "strength-strong";
        strengthText = "Kuat";
      }

      indicator.innerHTML = `
        <small class="text-muted">Kekuatan password: <span class="strength-text">${strengthText}</span></small>
        <div class="strength-bar">
          <div class="strength-fill ${strengthClass}"></div>
        </div>
      `;

      passwordInput.parentNode.appendChild(indicator);
    }
  }

  checkPasswordMatch(password, confirmPassword) {
    const confirmInput = document.querySelector(
      'input[name="confirm_password"]'
    );

    if (confirmPassword.length > 0) {
      if (password !== confirmPassword) {
        confirmInput.classList.add("is-invalid");
        this.showConfirmPasswordError("Password tidak cocok");
      } else {
        confirmInput.classList.remove("is-invalid");
        this.clearConfirmPasswordError();
      }
    }
  }

  showConfirmPasswordError(message) {
    this.clearConfirmPasswordError();

    const errorDiv = document.createElement("div");
    errorDiv.className = "winter-invalid-feedback";
    errorDiv.innerHTML = `<i class="fas fa-exclamation-circle me-1"></i>${message}`;

    const confirmInput = document.querySelector(
      'input[name="confirm_password"]'
    );
    confirmInput.parentNode.appendChild(errorDiv);
  }

  clearConfirmPasswordError() {
    const existingError = document
      .querySelector('input[name="confirm_password"]')
      .parentNode.querySelector(".winter-invalid-feedback");
    if (existingError) {
      existingError.remove();
    }
  }

  addFormInteractions() {
    const form = document.querySelector(".winter-auth-form");
    if (form) {
      form.addEventListener("submit", (e) => {
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
          // Show loading state
          const originalText = submitButton.innerHTML;
          submitButton.innerHTML =
            '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
          submitButton.disabled = true;

          // Re-enable after 3 seconds (in case of error)
          setTimeout(() => {
            submitButton.innerHTML = originalText;
            submitButton.disabled = false;
          }, 3000);
        }
      });
    }
  }

  initializeRippleEffects() {
    document.querySelectorAll(".winter-btn").forEach((button) => {
      button.addEventListener("mouseenter", (e) => {
        this.createRippleEffect(e);
      });
    });
  }

  createRippleEffect(event) {
    const button = event.currentTarget;
    const circle = document.createElement("span");
    const diameter = Math.max(button.clientWidth, button.clientHeight);
    const radius = diameter / 2;

    circle.style.width = circle.style.height = `${diameter}px`;
    circle.style.left = `${event.clientX - button.offsetLeft - radius}px`;
    circle.style.top = `${event.clientY - button.offsetTop - radius}px`;
    circle.classList.add("winter-ripple");

    const ripple = button.querySelector(".winter-ripple");
    if (ripple) {
      ripple.remove();
    }

    button.appendChild(circle);

    setTimeout(() => {
      circle.remove();
    }, 600);
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterAuth();
});

// Add ripple animation style
const winterAuthStyle = document.createElement("style");
winterAuthStyle.textContent = `
    .winter-ripple {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.6);
        transform: scale(0);
        animation: winterRipple 0.6s linear;
        pointer-events: none;
    }
    
    @keyframes winterRipple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(winterAuthStyle);
