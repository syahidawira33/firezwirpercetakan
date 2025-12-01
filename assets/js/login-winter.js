// WINTER PREMIUM LOGIN FUNCTIONALITY
class WinterPremiumLogin {
  constructor() {
    this.init();
  }

  init() {
    console.log("Winter Premium Login Initialized");
    this.createSnowFlakes();
    this.addFormAnimations();
    this.addPasswordToggle();
    this.addInteractiveEffects();
    this.addFormValidation();
    this.addDecorationElements();
    this.addFocusEffects();
    this.addCardFloatingEffect();
  }

  createSnowFlakes() {
    // Create snow container
    const snowContainer = document.createElement("div");
    snowContainer.className = "login-snow-container";
    document.body.appendChild(snowContainer);

    // Create snow flakes
    for (let i = 0; i < 20; i++) {
      this.createSnowFlake(snowContainer);
    }
  }

  createSnowFlake(container) {
    const snowFlake = document.createElement("div");
    snowFlake.className = "login-snow-flake";

    const size = Math.random() * 6 + 4;
    const left = Math.random() * 100;
    const delay = Math.random() * 20;
    const duration = Math.random() * 10 + 10;
    const opacity = 0.4 + Math.random() * 0.3;

    snowFlake.style.cssText = `
            width: ${size}px;
            height: ${size}px;
            left: ${left}%;
            animation-delay: ${delay}s;
            animation-duration: ${duration}s;
            background: rgba(255, 255, 255, ${opacity});
            border-radius: 50%;
            position: absolute;
            pointer-events: none;
            z-index: 1;
        `;

    container.appendChild(snowFlake);
  }

  addFormAnimations() {
    const formElements = document.querySelectorAll(
      ".winter-form-group, .winter-login-btn, .text-center"
    );

    formElements.forEach((element, index) => {
      element.style.opacity = "0";
      element.style.transform = "translateY(30px)";
      element.style.transition = `all 0.6s ease ${index * 0.2}s`;

      setTimeout(() => {
        element.style.opacity = "1";
        element.style.transform = "translateY(0)";
      }, 100);
    });

    // Card entrance animation
    const loginCard = document.querySelector(".winter-login-card");
    if (loginCard) {
      loginCard.style.opacity = "0";
      loginCard.style.transform = "scale(0.8) translateY(50px)";
      loginCard.style.transition =
        "all 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275)";

      setTimeout(() => {
        loginCard.style.opacity = "1";
        loginCard.style.transform = "scale(1) translateY(0)";
      }, 300);
    }
  }

  addPasswordToggle() {
    const passwordInput = document.getElementById("password");
    if (passwordInput) {
      // Create toggle button
      const toggleBtn = document.createElement("button");
      toggleBtn.type = "button";
      toggleBtn.className = "password-toggle";
      toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
      toggleBtn.setAttribute("aria-label", "Toggle password visibility");

      // Add styles for toggle button
      toggleBtn.style.cssText = `
                position: absolute;
                right: 15px;
                top: 50%;
                transform: translateY(-50%);
                background: none;
                border: none;
                color: #a0d2eb;
                cursor: pointer;
                transition: all 0.3s ease;
                z-index: 3;
                padding: 5px;
            `;

      // Insert after password input
      passwordInput.parentNode.style.position = "relative";
      passwordInput.parentNode.appendChild(toggleBtn);

      // Toggle functionality
      toggleBtn.addEventListener("click", () => {
        const type =
          passwordInput.getAttribute("type") === "password"
            ? "text"
            : "password";
        passwordInput.setAttribute("type", type);

        // Update icon
        toggleBtn.innerHTML =
          type === "password"
            ? '<i class="fas fa-eye"></i>'
            : '<i class="fas fa-eye-slash"></i>';

        // Add animation
        toggleBtn.style.transform = "translateY(-50%) scale(1.2)";
        setTimeout(() => {
          toggleBtn.style.transform = "translateY(-50%) scale(1)";
        }, 200);
      });
    }
  }

  addInteractiveEffects() {
    // Add ripple effect to login button
    const loginBtn = document.querySelector(".winter-login-btn");
    if (loginBtn) {
      loginBtn.addEventListener("mouseenter", (e) => {
        this.createRippleEffect(e);
      });

      loginBtn.addEventListener("click", (e) => {
        this.animateButtonClick(e.currentTarget);
      });
    }

    // Add focus effects to form inputs
    const formInputs = document.querySelectorAll(".winter-form-control");
    formInputs.forEach((input) => {
      input.addEventListener("focus", () => {
        input.parentElement.classList.add("input-focused");
        this.createFocusParticles(input);
      });

      input.addEventListener("blur", () => {
        input.parentElement.classList.remove("input-focused");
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

  animateButtonClick(button) {
    button.style.transform = "translateY(-1px) scale(0.98)";
    setTimeout(() => {
      button.style.transform = "translateY(-3px) scale(1)";
    }, 150);
  }

  addCardFloatingEffect() {
    const card = document.querySelector(".winter-login-card");
    if (card) {
      let isHovering = false;

      card.addEventListener("mouseenter", () => {
        isHovering = true;
      });

      card.addEventListener("mouseleave", () => {
        isHovering = false;
        card.style.transform = "translateY(-10px) rotateY(0deg) rotateX(0deg)";
      });

      document.addEventListener("mousemove", (e) => {
        if (!isHovering) return;

        const cardRect = card.getBoundingClientRect();
        const cardCenterX = cardRect.left + cardRect.width / 2;
        const cardCenterY = cardRect.top + cardRect.height / 2;

        const xAxis = (cardCenterX - e.pageX) / 25;
        const yAxis = (cardCenterY - e.pageY) / 25;

        card.style.transform = `
                    translateY(-10px) 
                    rotateY(${xAxis}deg) 
                    rotateX(${yAxis}deg)
                `;
      });
    }
  }

  addFormValidation() {
    const form = document.querySelector("form");
    if (!form) return;

    const inputs = form.querySelectorAll("input[required]");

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

    // Form submission enhancement
    form.addEventListener("submit", (e) => {
      if (this.validateForm(form)) {
        this.showLoadingState(form);
      } else {
        e.preventDefault();
        this.showFormError("Please fill in all fields correctly.");
      }
    });
  }

  validateField(field) {
    const value = field.value.trim();
    let isValid = true;

    if (field.type === "email") {
      isValid = this.validateEmail(value);
    } else {
      isValid = value !== "";
    }

    if (isValid) {
      field.classList.remove("is-invalid");
      field.classList.add("is-valid");
    } else {
      field.classList.remove("is-valid");
      field.classList.add("is-invalid");
    }

    return isValid;
  }

  validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
  }

  validateForm(form) {
    const inputs = form.querySelectorAll("input[required]");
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
    const existingAlert = document.querySelector(".winter-alert");
    if (existingAlert) {
      existingAlert.remove();
    }

    const alert = document.createElement("div");
    alert.className = "winter-alert";
    alert.textContent = message;

    const form = document.querySelector("form");
    form.parentNode.insertBefore(alert, form);

    // Auto remove after 5 seconds
    setTimeout(() => {
      alert.remove();
    }, 5000);
  }

  showLoadingState(form) {
    const submitButton = form.querySelector(".winter-login-btn");
    if (submitButton) {
      const originalText = submitButton.innerHTML;
      submitButton.innerHTML =
        '<i class="fas fa-snowflake fa-spin me-2"></i>Logging in...';
      submitButton.disabled = true;

      // Add loading class for styling
      submitButton.classList.add("winter-btn-loading");

      // Revert after 5 seconds (in case of error)
      setTimeout(() => {
        submitButton.classList.remove("winter-btn-loading");
        submitButton.disabled = false;
        submitButton.innerHTML = originalText;
      }, 5000);
    }
  }

  addDecorationElements() {
    const decorations = [
      { top: "10%", left: "10%", delay: "0s" },
      { top: "20%", right: "15%", delay: "2s" },
      { bottom: "30%", left: "5%", delay: "4s" },
      { bottom: "15%", right: "10%", delay: "6s" },
      { top: "40%", left: "20%", delay: "1s" },
      { top: "60%", right: "5%", delay: "3s" },
    ];

    decorations.forEach((decoration, index) => {
      const snowflake = document.createElement("div");
      snowflake.className = "winter-login-decoration decoration-snowflake";
      snowflake.innerHTML = "❄";
      snowflake.style.cssText = `
                position: absolute;
                font-size: 1.5rem;
                color: rgba(160, 210, 235, 0.6);
                animation: decorationFloat 8s ease-in-out infinite;
                animation-delay: ${decoration.delay};
                z-index: 1;
                pointer-events: none;
                top: ${decoration.top};
                left: ${decoration.left};
                right: ${decoration.right};
            `;

      document.querySelector(".login-container").appendChild(snowflake);
    });
  }

  addFocusEffects() {
    // Add custom styles for focus states
    const style = document.createElement("style");
    style.textContent = `
            .input-focused .winter-form-label {
                color: #1e90ff !important;
                transform: translateY(-2px);
            }
            
            .input-focused .winter-form-label i {
                color: #1e90ff !important;
                transform: scale(1.2);
            }
            
            .is-valid {
                border-color: #28a745 !important;
                box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25) !important;
            }
            
            .is-invalid {
                border-color: #dc3545 !important;
                box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
            }
            
            .winter-btn-loading {
                position: relative;
                color: transparent !important;
            }
            
            .winter-btn-loading::after {
                content: "";
                position: absolute;
                width: 20px;
                height: 20px;
                top: 50%;
                left: 50%;
                margin-left: -10px;
                margin-top: -10px;
                border: 2px solid rgba(255, 255, 255, 0.8);
                border-radius: 50%;
                border-right-color: transparent;
                animation: winter-spinner 0.75s linear infinite;
            }
            
            @keyframes winter-spinner {
                to {
                    transform: rotate(360deg);
                }
            }
            
            @keyframes decorationFloat {
                0%, 100% {
                    transform: translateY(0px) rotate(0deg);
                    opacity: 0.6;
                }
                50% {
                    transform: translateY(-20px) rotate(180deg);
                    opacity: 1;
                }
            }
            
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
    document.head.appendChild(style);
  }

  createFocusParticles(input) {
    const rect = input.getBoundingClientRect();

    for (let i = 0; i < 6; i++) {
      const particle = document.createElement("div");
      particle.style.cssText = `
                position: fixed;
                width: 4px;
                height: 4px;
                background: #a0d2eb;
                border-radius: 50%;
                pointer-events: none;
                z-index: 1000;
                left: ${rect.left + rect.width / 2}px;
                top: ${rect.top + rect.height / 2}px;
            `;

      const angle = (i / 6) * Math.PI * 2;
      const distance = 20 + Math.random() * 30;

      document.body.appendChild(particle);

      // Animate particle
      const animation = particle.animate(
        [
          {
            transform: `translate(0, 0) scale(1)`,
            opacity: 1,
          },
          {
            transform: `translate(${Math.cos(angle) * distance}px, ${
              Math.sin(angle) * distance
            }px) scale(0)`,
            opacity: 0,
          },
        ],
        {
          duration: 1000,
          easing: "ease-out",
        }
      );

      // Remove particle after animation
      animation.onfinish = () => {
        particle.remove();
      };
    }
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterPremiumLogin();
});

// Add snow animation styles
const snowStyle = document.createElement("style");
snowStyle.textContent = `
    .login-snow-container {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 1;
    }
    
    .login-snow-flake {
        animation: loginSnowFall 20s linear infinite;
    }
    
    @keyframes loginSnowFall {
        0% {
            transform: translateY(-100px) rotate(0deg);
            opacity: 0;
        }
        10% {
            opacity: 0.7;
        }
        90% {
            opacity: 0.7;
        }
        100% {
            transform: translateY(100vh) rotate(360deg);
            opacity: 0;
        }
    }
    
    .fa-snowflake.fa-spin {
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
`;
document.head.appendChild(snowStyle);

// Fallback if class doesn't initialize
if (typeof WinterPremiumLogin === "undefined") {
  console.log("WinterPremiumLogin class not found, using fallback");
  document.addEventListener("DOMContentLoaded", function () {
    // Basic snow fallback
    const snowContainer = document.createElement("div");
    snowContainer.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        `;
    document.body.appendChild(snowContainer);

    for (let i = 0; i < 15; i++) {
      const snowFlake = document.createElement("div");
      snowFlake.style.cssText = `
                position: absolute;
                background: white;
                border-radius: 50%;
                width: ${Math.random() * 6 + 4}px;
                height: ${Math.random() * 6 + 4}px;
                left: ${Math.random() * 100}%;
                animation: snowFall 15s linear infinite;
                animation-delay: ${Math.random() * 20}s;
                opacity: ${0.3 + Math.random() * 0.4};
            `;
      snowContainer.appendChild(snowFlake);
    }

    const style = document.createElement("style");
    style.textContent = `
            @keyframes snowFall {
                0% {
                    transform: translateY(-100px) rotate(0deg);
                    opacity: 0;
                }
                10% {
                    opacity: 0.7;
                }
                90% {
                    opacity: 0.7;
                }
                100% {
                    transform: translateY(100vh) rotate(360deg);
                    opacity: 0;
                }
            }
        `;
    document.head.appendChild(style);
  });
}
