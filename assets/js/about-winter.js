// WINTER PREMIUM ABOUT FUNCTIONALITY
class WinterPremiumAbout {
  constructor() {
    this.init();
  }

  init() {
    this.createSnowFlakes();
    this.addScrollAnimations();
    this.addTeamCardEffects();
    this.addFeatureAnimations();
    this.addImageParallax();
    this.addWinterEffects();
  }

  createSnowFlakes() {
    // Create snow container
    const snowContainer = document.createElement("div");
    snowContainer.className = "snow-container";
    document.body.appendChild(snowContainer);

    // Create snow flakes
    for (let i = 0; i < 20; i++) {
      this.createSnowFlake(snowContainer);
    }
  }

  createSnowFlake(container) {
    const snowFlake = document.createElement("div");
    snowFlake.className = "snow-flake";

    const size = Math.random() * 8 + 4;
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
      box-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
    `;

    container.appendChild(snowFlake);
  }

  addScrollAnimations() {
    const animatedElements = document.querySelectorAll(
      ".about-content .row > div, .team-section .card, .about-content .text-center.p-4"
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

    animatedElements.forEach((el, index) => {
      el.style.opacity = "0";
      el.style.transform = "translateY(30px)";
      el.style.transition = `all 0.6s ease ${index * 0.1}s`;
      observer.observe(el);
    });
  }

  addTeamCardEffects() {
    const teamCards = document.querySelectorAll(".team-section .card");

    teamCards.forEach((card) => {
      card.addEventListener("mouseenter", () => {
        const img = card.querySelector(".rounded-circle");
        if (img) {
          img.style.transform = "scale(1.15)";
          img.style.borderColor = "var(--ice-blue)";
        }
      });

      card.addEventListener("mouseleave", () => {
        const img = card.querySelector(".rounded-circle");
        if (img) {
          img.style.transform = "scale(1.1)";
        }
      });
    });
  }

  addFeatureAnimations() {
    const featureIcons = document.querySelectorAll(
      ".about-content .rounded-circle"
    );

    featureIcons.forEach((icon) => {
      icon.addEventListener("mouseenter", () => {
        icon.style.animation = "iconPulse 0.6s ease";
      });

      icon.addEventListener("animationend", () => {
        icon.style.animation = "";
      });
    });

    // Add CSS for icon pulse animation
    const style = document.createElement("style");
    style.textContent = `
      @keyframes iconPulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.2); }
        100% { transform: scale(1.1); }
      }
    `;
    document.head.appendChild(style);
  }

  addImageParallax() {
    const aboutImage = document.querySelector(".about-content img");

    if (aboutImage) {
      window.addEventListener("scroll", () => {
        const scrolled = window.pageYOffset;
        const rate = scrolled * -0.3;
        aboutImage.style.transform = `translateY(${rate}px) scale(1.02)`;
      });
    }
  }

  addWinterEffects() {
    // Add frost effect to hero section
    const heroSection = document.querySelector(".hero-section");
    if (heroSection) {
      this.addFrostEffect(heroSection);
    }

    // Add shimmer effect to team section
    const teamSection = document.querySelector(".team-section");
    if (teamSection) {
      this.addShimmerEffect(teamSection);
    }

    // Add click effects to feature cards
    const featureCards = document.querySelectorAll(
      ".about-content .text-center.p-4"
    );
    featureCards.forEach((card) => {
      card.addEventListener("click", (e) => {
        this.createWinterRipple(e);
      });
    });
  }

  addFrostEffect(section) {
    const frostOverlay = document.createElement("div");
    frostOverlay.style.cssText = `
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05));
      pointer-events: none;
      z-index: 1;
    `;
    section.style.position = "relative";
    section.appendChild(frostOverlay);
  }

  addShimmerEffect(section) {
    const shimmer = document.createElement("div");
    shimmer.style.cssText = `
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      animation: shimmer 3s infinite;
      pointer-events: none;
      z-index: 1;
    `;

    const style = document.createElement("style");
    style.textContent = `
      @keyframes shimmer {
        0% { left: -100%; }
        100% { left: 100%; }
      }
    `;

    document.head.appendChild(style);
    section.style.position = "relative";
    section.appendChild(shimmer);
  }

  createWinterRipple(event) {
    const card = event.currentTarget;
    const ripple = document.createElement("span");
    const diameter = Math.max(card.clientWidth, card.clientHeight);
    const radius = diameter / 2;

    ripple.style.cssText = `
      position: absolute;
      border-radius: 50%;
      background: rgba(160, 210, 235, 0.3);
      transform: scale(0);
      animation: winterRipple 0.6s linear;
      pointer-events: none;
      width: ${diameter}px;
      height: ${diameter}px;
      left: ${event.clientX - card.offsetLeft - radius}px;
      top: ${event.clientY - card.offsetTop - radius}px;
    `;

    const existingRipple = card.querySelector(".winter-ripple");
    if (existingRipple) {
      existingRipple.remove();
    }

    ripple.classList.add("winter-ripple");
    card.appendChild(ripple);

    setTimeout(() => {
      ripple.remove();
    }, 600);
  }

  // Add statistics counter for company stats (if needed)
  addStatsCounter() {
    const stats = document.querySelectorAll(".stat-number");
    if (stats.length > 0) {
      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              this.animateCounter(entry.target);
              observer.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.5 }
      );

      stats.forEach((stat) => observer.observe(stat));
    }
  }

  animateCounter(element) {
    const target = parseInt(element.textContent);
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
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterPremiumAbout();
});

// Add winter ripple animation style
const winterAboutStyle = document.createElement("style");
winterAboutStyle.textContent = `
  .winter-ripple {
    position: absolute;
    border-radius: 50%;
    background: rgba(160, 210, 235, 0.3);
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
document.head.appendChild(winterAboutStyle);
