// WINTER PREMIUM HOME FUNCTIONALITY
class WinterPremiumHome {
  constructor() {
    this.init();
  }

  init() {
    this.animateStats();
    this.addScrollAnimations();
    this.addSnowEffect();
    this.addHoverEffects();
  }

  animateStats() {
    const statItems = document.querySelectorAll(".winter-stat-item h2");

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            this.startCounter(entry.target);
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.5 }
    );

    statItems.forEach((stat) => observer.observe(stat));
  }

  startCounter(element) {
    const target = parseInt(element.getAttribute("data-count"));
    const duration = 2000;
    const step = target / (duration / 16);
    let current = 0;

    const timer = setInterval(() => {
      current += step;
      if (current >= target) {
        current = target;
        clearInterval(timer);
      }
      element.textContent = Math.floor(current);
    }, 16);
  }

  addScrollAnimations() {
    const elements = document.querySelectorAll(
      ".winter-feature-card, .winter-category-card, .winter-product-card"
    );

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.style.opacity = "1";
            entry.target.style.transform = "translateY(0)";
          }
        });
      },
      { threshold: 0.1 }
    );

    elements.forEach((el) => {
      el.style.opacity = "0";
      el.style.transform = "translateY(20px)";
      el.style.transition = "all 0.6s ease";
      observer.observe(el);
    });
  }

  addSnowEffect() {
    // Create additional snow flakes
    const heroSection = document.querySelector(".hero-section.winter-premium");
    if (heroSection) {
      for (let i = 0; i < 15; i++) {
        this.createSnowFlake(heroSection);
      }
    }
  }

  createSnowFlake(container) {
    const snowFlake = document.createElement("div");
    snowFlake.className = "snow-flake";

    const size = Math.random() * 8 + 4;
    const left = Math.random() * 100;
    const delay = Math.random() * 20;
    const duration = Math.random() * 10 + 10;

    snowFlake.style.cssText = `
            width: ${size}px;
            height: ${size}px;
            left: ${left}%;
            animation-delay: ${delay}s;
            animation-duration: ${duration}s;
            background: rgba(255, 255, 255, ${0.5 + Math.random() * 0.5});
        `;

    container.appendChild(snowFlake);
  }

  addHoverEffects() {
    // Add smooth hover effects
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

    // Remove ripple after animation
    setTimeout(() => {
      circle.remove();
    }, 600);
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterPremiumHome();
});

// Add ripple animation style
const winterStyle = document.createElement("style");
winterStyle.textContent = `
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
document.head.appendChild(winterStyle);
