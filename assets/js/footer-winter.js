// WINTER PREMIUM FOOTER FUNCTIONALITY
class WinterPremiumFooter {
  constructor() {
    this.init();
  }

  init() {
    this.createFooterSnow();
    this.addBackToTop();
    this.addScrollAnimations();
    this.addHoverEffects();
    this.addNewsletterForm();
    this.addInteractiveElements();
  }

  createFooterSnow() {
    // Create snow container for footer
    const snowContainer = document.createElement("div");
    snowContainer.className = "footer-snow-container";

    const footer = document.querySelector(".winter-footer");
    if (footer) {
      footer.appendChild(snowContainer);

      // Create snow flakes specifically for footer
      for (let i = 0; i < 15; i++) {
        this.createFooterSnowFlake(snowContainer);
      }
    }
  }

  createFooterSnowFlake(container) {
    const snowFlake = document.createElement("div");
    snowFlake.className = "footer-snow-flake";

    const size = Math.random() * 6 + 3;
    const left = Math.random() * 100;
    const delay = Math.random() * 25;
    const duration = Math.random() * 15 + 15;
    const opacity = 0.3 + Math.random() * 0.3;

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

  addBackToTop() {
    // Create back to top button
    const backToTop = document.createElement("button");
    backToTop.className = "winter-back-to-top";
    backToTop.innerHTML = '<i class="fas fa-chevron-up"></i>';
    backToTop.setAttribute("aria-label", "Back to top");

    document.body.appendChild(backToTop);

    // Show/hide based on scroll position
    window.addEventListener("scroll", () => {
      if (window.pageYOffset > 300) {
        backToTop.classList.add("visible");
      } else {
        backToTop.classList.remove("visible");
      }
    });

    // Scroll to top when clicked
    backToTop.addEventListener("click", () => {
      window.scrollTo({
        top: 0,
        behavior: "smooth",
      });
    });
  }

  addScrollAnimations() {
    const footerSections = document.querySelectorAll(
      ".winter-footer .col-md-4, .winter-footer .col-md-2, .winter-footer .col-md-3"
    );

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
      { threshold: 0.1, rootMargin: "0px 0px -50px 0px" }
    );

    footerSections.forEach((section) => {
      section.style.opacity = "0";
      section.style.transform = "translateY(30px)";
      section.style.transition = "all 0.6s ease";
      observer.observe(section);
    });
  }

  addHoverEffects() {
    // Enhanced hover effects for social links
    const socialLinks = document.querySelectorAll(".winter-social-link");

    socialLinks.forEach((link) => {
      link.addEventListener("mouseenter", (e) => {
        this.createRippleEffect(e);
      });

      link.addEventListener("click", (e) => {
        e.preventDefault();
        this.animateSocialClick(link);
      });
    });

    // Add pulse animation to social links
    setInterval(() => {
      socialLinks.forEach((link, index) => {
        setTimeout(() => {
          link.style.animation = "socialPulse 2s ease-in-out";
          setTimeout(() => {
            link.style.animation = "";
          }, 2000);
        }, index * 1000);
      });
    }, 8000);

    // Add CSS for social pulse animation
    const style = document.createElement("style");
    style.textContent = `
      @keyframes socialPulse {
        0%, 100% {
          box-shadow: 0 0 0 0 rgba(160, 210, 235, 0.4);
        }
        50% {
          box-shadow: 0 0 0 10px rgba(160, 210, 235, 0);
        }
      }
    `;
    document.head.appendChild(style);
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

  animateSocialClick(link) {
    link.style.transform = "scale(0.9)";
    setTimeout(() => {
      link.style.transform = "scale(1.1)";
    }, 150);
    setTimeout(() => {
      link.style.transform = "scale(1)";
    }, 300);
  }

  addNewsletterForm() {
    const newsletterForm = document.querySelector(".winter-newsletter form");
    if (newsletterForm) {
      newsletterForm.addEventListener("submit", (e) => {
        e.preventDefault();
        this.handleNewsletterSubmit(newsletterForm);
      });
    }
  }

  handleNewsletterSubmit(form) {
    const emailInput = form.querySelector('input[type="email"]');
    const submitButton = form.querySelector('button[type="submit"]');

    if (emailInput && submitButton) {
      const email = emailInput.value.trim();

      if (this.validateEmail(email)) {
        // Show loading state
        const originalText = submitButton.innerHTML;
        submitButton.innerHTML = '<i class="fas fa-snowflake fa-spin"></i>';
        submitButton.disabled = true;

        // Simulate API call
        setTimeout(() => {
          submitButton.innerHTML = '<i class="fas fa-check"></i>';
          submitButton.style.background =
            "linear-gradient(135deg, #28a745, #20c997)";

          setTimeout(() => {
            submitButton.innerHTML = originalText;
            submitButton.disabled = false;
            submitButton.style.background = "";
            emailInput.value = "";

            // Show success message
            this.showNewsletterMessage(
              "Terima kasih! Anda telah berlangganan newsletter kami.",
              "success"
            );
          }, 2000);
        }, 1500);
      } else {
        this.showNewsletterMessage(
          "Harap masukkan alamat email yang valid.",
          "error"
        );
      }
    }
  }

  validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
  }

  showNewsletterMessage(message, type) {
    // Remove existing messages
    const existingMessage = document.querySelector(
      ".winter-newsletter-message"
    );
    if (existingMessage) {
      existingMessage.remove();
    }

    const messageDiv = document.createElement("div");
    messageDiv.className = `winter-newsletter-message alert alert-${
      type === "success" ? "success" : "danger"
    } mt-2`;
    messageDiv.textContent = message;
    messageDiv.style.cssText = `
      background: ${
        type === "success"
          ? "linear-gradient(135deg, #d4edda, #c3e6cb)"
          : "linear-gradient(135deg, #f8d7da, #f5c6cb)"
      };
      border: none;
      border-radius: 10px;
      padding: 0.75rem 1rem;
      color: ${type === "success" ? "#155724" : "#721c24"};
      font-size: 0.9rem;
    `;

    const newsletter = document.querySelector(".winter-newsletter");
    if (newsletter) {
      newsletter.appendChild(messageDiv);

      // Auto remove after 5 seconds
      setTimeout(() => {
        messageDiv.remove();
      }, 5000);
    }
  }

  addInteractiveElements() {
    // Add current year to copyright
    const copyright = document.querySelector(".winter-footer .text-center p");
    if (copyright) {
      const currentYear = new Date().getFullYear();
      copyright.innerHTML = copyright.innerHTML.replace("2025", currentYear);
    }

    // Add visitor counter (simulated)
    this.addVisitorCounter();

    // Add real-time clock
    this.addRealTimeClock();
  }

  addVisitorCounter() {
    const visitorCount = Math.floor(Math.random() * 1000) + 500;
    const counterHtml = `
      <div class="winter-visitor-counter text-center mt-3">
        <small style="color: rgba(255,255,255,0.6)">
          <i class="fas fa-users me-1"></i>
          ${visitorCount.toLocaleString()} pengunjung bulan ini
        </small>
      </div>
    `;

    const copyrightSection = document.querySelector(
      ".winter-footer .text-center"
    );
    if (copyrightSection) {
      copyrightSection.insertAdjacentHTML("beforeend", counterHtml);
    }
  }

  addRealTimeClock() {
    const clockHtml = `
      <div class="winter-real-time-clock text-center mt-2">
        <small style="color: rgba(255,255,255,0.6)">
          <i class="fas fa-clock me-1"></i>
          <span id="footer-time">${new Date().toLocaleTimeString(
            "id-ID"
          )}</span>
        </small>
      </div>
    `;

    const copyrightSection = document.querySelector(
      ".winter-footer .text-center"
    );
    if (copyrightSection) {
      copyrightSection.insertAdjacentHTML("beforeend", clockHtml);

      // Update time every second
      setInterval(() => {
        const timeElement = document.getElementById("footer-time");
        if (timeElement) {
          timeElement.textContent = new Date().toLocaleTimeString("id-ID");
        }
      }, 1000);
    }
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterPremiumFooter();
});

// Add winter ripple animation style
const winterFooterStyle = document.createElement("style");
winterFooterStyle.textContent = `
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
  
  .fa-snowflake.fa-spin {
    animation: fa-spin 1s infinite linear;
  }
`;
document.head.appendChild(winterFooterStyle);
