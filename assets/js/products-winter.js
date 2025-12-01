// WINTER PREMIUM PRODUCTS FUNCTIONALITY
class WinterPremiumProducts {
  constructor() {
    this.init();
  }

  init() {
    this.createSnowFlakes();
    this.addProductCardAnimations();
    this.addFilterAnimations();
    this.addPriceRangeSlider();
    this.addScrollEffects();
    this.addHoverEffects();
  }

  createSnowFlakes() {
    // Create snow container
    const snowContainer = document.createElement("div");
    snowContainer.className = "snow-container";
    document.body.appendChild(snowContainer);

    // Create snow flakes
    for (let i = 0; i < 25; i++) {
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

  addProductCardAnimations() {
    const productCards = document.querySelectorAll(".product-card");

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

    productCards.forEach((card) => {
      card.style.opacity = "0";
      card.style.transform = "translateY(20px)";
      card.style.transition = "all 0.6s ease";
      observer.observe(card);
    });
  }

  addFilterAnimations() {
    const filterCards = document.querySelectorAll(".card");

    filterCards.forEach((card, index) => {
      card.style.opacity = "0";
      card.style.transform = "translateX(-20px)";
      card.style.transition = "all 0.5s ease";

      setTimeout(() => {
        card.style.opacity = "1";
        card.style.transform = "translateX(0)";
      }, index * 100);
    });
  }

  addPriceRangeSlider() {
    // If you want to implement a range slider instead of number inputs
    const minPriceInput = document.querySelector('input[name="min_price"]');
    const maxPriceInput = document.querySelector('input[name="max_price"]');

    if (minPriceInput && maxPriceInput) {
      // Add winter styling to price inputs
      minPriceInput.classList.add("winter-price-input");
      maxPriceInput.classList.add("winter-price-input");

      // You could replace this with an actual range slider implementation
      // For now, we'll just enhance the existing inputs
    }
  }

  addScrollEffects() {
    let lastScrollTop = 0;

    window.addEventListener("scroll", () => {
      const scrollTop =
        window.pageYOffset || document.documentElement.scrollTop;
      const header = document.querySelector(".page-header");

      if (header) {
        if (scrollTop > lastScrollTop && scrollTop > 100) {
          // Scrolling down
          header.style.transform = "translateY(-100%)";
          header.style.transition = "transform 0.3s ease";
        } else {
          // Scrolling up
          header.style.transform = "translateY(0)";
        }
      }

      lastScrollTop = scrollTop;
    });
  }

  addHoverEffects() {
    // Add ripple effect to buttons
    document.querySelectorAll(".winter-btn").forEach((button) => {
      button.addEventListener("mouseenter", (e) => {
        this.createRippleEffect(e);
      });
    });

    // Add glow effect to product cards on hover
    document.querySelectorAll(".product-card").forEach((card) => {
      card.addEventListener("mouseenter", () => {
        card.style.boxShadow =
          "0 25px 50px rgba(160, 210, 235, 0.3), 0 15px 30px rgba(135, 206, 235, 0.2)";
      });

      card.addEventListener("mouseleave", () => {
        card.style.boxShadow =
          "0 20px 40px rgba(160, 210, 235, 0.25), 0 10px 25px rgba(135, 206, 235, 0.15)";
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

  // Filter enhancement - could be expanded for live filtering
  enhanceFilters() {
    const filterForm = document.querySelector('form[method="GET"]');
    if (filterForm) {
      // Add loading state when form is submitted
      filterForm.addEventListener("submit", () => {
        const submitButton = filterForm.querySelector('button[type="submit"]');
        if (submitButton) {
          submitButton.innerHTML =
            '<i class="fas fa-snowflake fa-spin me-1"></i>Menerapkan Filter...';
          submitButton.disabled = true;
        }
      });
    }
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterPremiumProducts();
});

// Add ripple animation style
const winterProductsStyle = document.createElement("style");
winterProductsStyle.textContent = `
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
  
  .winter-price-input {
    background: linear-gradient(135deg, rgba(160, 210, 235, 0.1), rgba(135, 206, 235, 0.05)) !important;
  }
  
  .fa-snowflake.fa-spin {
    animation: fa-spin 1s infinite linear;
  }
`;
document.head.appendChild(winterProductsStyle);
