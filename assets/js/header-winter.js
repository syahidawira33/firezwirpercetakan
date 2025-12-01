// WINTER PREMIUM HEADER FUNCTIONALITY
class WinterPremiumHeader {
  constructor() {
    this.navbar = document.querySelector(".navbar.winter-premium");
    this.init();
  }

  init() {
    this.addScrollEffects();
    this.addSnowEffect();
    this.addHoverEffects();
    this.addLogoAnimation();
  }

  addScrollEffects() {
    let lastScrollY = window.scrollY;
    const scrollThreshold = 100;

    window.addEventListener("scroll", () => {
      const currentScrollY = window.scrollY;

      // Navbar background effect
      if (currentScrollY > 50) {
        this.navbar.classList.add("scrolled");
      } else {
        this.navbar.classList.remove("scrolled");
      }

      // Hide/show navbar on scroll
      if (currentScrollY > lastScrollY && currentScrollY > scrollThreshold) {
        this.navbar.style.transform = "translateY(-100%)";
      } else {
        this.navbar.style.transform = "translateY(0)";
      }

      lastScrollY = currentScrollY;
    });
  }

  addSnowEffect() {
    // Create additional snow flakes in header
    const headerSnowContainer = document.createElement("div");
    headerSnowContainer.className = "header-snow-container";
    headerSnowContainer.style.cssText = `
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
            overflow: hidden;
        `;

    this.navbar.appendChild(headerSnowContainer);

    // Create snow flakes
    for (let i = 0; i < 8; i++) {
      this.createHeaderSnowFlake(headerSnowContainer, i);
    }
  }

  createHeaderSnowFlake(container, index) {
    const snowFlake = document.createElement("div");
    snowFlake.className = "snow-flake";

    const size = Math.random() * 6 + 3;
    const left = Math.random() * 100;
    const delay = Math.random() * 20;
    const duration = Math.random() * 15 + 10;

    snowFlake.style.cssText = `
            width: ${size}px;
            height: ${size}px;
            left: ${left}%;
            animation-delay: ${delay}s;
            animation-duration: ${duration}s;
            background: rgba(255, 255, 255, ${0.4 + Math.random() * 0.4});
        `;

    container.appendChild(snowFlake);
  }

  addHoverEffects() {
    // Add winter ripple effects to nav items
    const navItems = document.querySelectorAll(
      ".navbar.winter-premium .nav-link"
    );

    navItems.forEach((item) => {
      item.addEventListener("mouseenter", (e) => {
        this.createWinterRipple(e);
      });
    });

    // Enhanced dropdown behavior
    const dropdowns = document.querySelectorAll(
      ".navbar.winter-premium .dropdown"
    );
    dropdowns.forEach((dropdown) => {
      let hideTimeout;

      dropdown.addEventListener("mouseenter", () => {
        clearTimeout(hideTimeout);
        if (window.innerWidth > 992) {
          dropdown.querySelector(".dropdown-toggle").click();
        }
      });

      dropdown.addEventListener("mouseleave", () => {
        hideTimeout = setTimeout(() => {
          if (window.innerWidth > 992) {
            dropdown.querySelector(".dropdown-toggle").click();
          }
        }, 300);
      });
    });
  }

  createWinterRipple(event) {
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
  }

  addLogoAnimation() {
    const logo = document.querySelector(".navbar.winter-premium .navbar-brand");
    if (logo) {
      logo.addEventListener("mouseenter", () => {
        logo.style.animation = "logoWinterPulse 0.6s ease";
      });

      logo.addEventListener("animationend", () => {
        logo.style.animation = "";
      });
    }
  }
}

// Additional CSS animations for winter header
const winterHeaderStyle = document.createElement("style");
winterHeaderStyle.textContent = `
    @keyframes logoWinterPulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
`;

document.head.appendChild(winterHeaderStyle);

// Initialize winter premium header
document.addEventListener("DOMContentLoaded", () => {
  new WinterPremiumHeader();
});
