// CART WINTER PREMIUM - SIMPLE VERSION
class WinterCart {
  constructor() {
    this.init();
  }

  init() {
    this.setupSnowEffect();
    this.setupAnimations();
    this.setupInteractiveElements();
  }

  setupSnowEffect() {
    // Create snowflakes
    this.createSnowflakes(10);
  }

  createSnowflakes(count) {
    const container = document.querySelector(".winter-cart-container");
    if (!container) return;

    for (let i = 0; i < count; i++) {
      setTimeout(() => {
        this.createSnowflake(container);
      }, i * 500);
    }
  }

  createSnowflake(container) {
    const snowflake = document.createElement("div");
    snowflake.className = "snowflake";
    snowflake.innerHTML = "❄";

    const size = Math.random() * 10 + 5;
    const left = Math.random() * 100;
    const duration = Math.random() * 10 + 10;
    const delay = Math.random() * 5;

    snowflake.style.cssText = `
            left: ${left}%;
            font-size: ${size}px;
            animation-duration: ${duration}s;
            animation-delay: ${delay}s;
            opacity: ${0.3 + Math.random() * 0.5};
        `;

    container.appendChild(snowflake);

    // Remove snowflake after animation
    setTimeout(() => {
      if (snowflake.parentElement) {
        snowflake.remove();
      }
    }, (duration + delay) * 1000);
  }

  setupAnimations() {
    // Simple fade in animation for cart items
    const cartItems = document.querySelectorAll(".winter-cart-item");

    cartItems.forEach((item, index) => {
      item.style.opacity = "0";
      item.style.transform = "translateY(20px)";
      item.style.transition = "all 0.5s ease";

      setTimeout(() => {
        item.style.opacity = "1";
        item.style.transform = "translateY(0)";
      }, index * 100);
    });
  }

  setupInteractiveElements() {
    // Add simple hover effects
    this.setupHoverEffects();

    // Handle auto-remove confirmation
    this.setupAutoRemove();
  }

  setupHoverEffects() {
    const cartItems = document.querySelectorAll(".winter-cart-item");

    cartItems.forEach((item) => {
      item.addEventListener("mouseenter", () => {
        item.style.background = "rgba(160, 210, 235, 0.08)";
      });

      item.addEventListener("mouseleave", () => {
        item.style.background = "";
      });
    });

    // Button hover effects
    const buttons = document.querySelectorAll(".winter-btn, .qty-btn");
    buttons.forEach((button) => {
      button.addEventListener("mouseenter", () => {
        button.style.transform = "translateY(-2px)";
      });

      button.addEventListener("mouseleave", () => {
        button.style.transform = "translateY(0)";
      });
    });
  }

  setupAutoRemove() {
    // Handle minus buttons for auto-remove
    const minusButtons = document.querySelectorAll(".qty-minus");

    minusButtons.forEach((button) => {
      button.addEventListener("click", (e) => {
        const form = e.target.closest("form");
        const quantityInput = form.querySelector('input[name="quantity"]');
        const currentQuantity = parseInt(quantityInput.value);

        // If quantity becomes 0, auto remove without confirmation
        if (currentQuantity - 1 < 1) {
          // Change to remove action
          const actionInput = form.querySelector('input[name="action"]');
          actionInput.value = "remove";
        }
      });
    });

    // Remove confirmation only for trash button
    const removeButtons = document.querySelectorAll(".remove-btn");
    removeButtons.forEach((button) => {
      button.addEventListener("click", (e) => {
        if (!confirm("Hapus item dari keranjang?")) {
          e.preventDefault();
        }
      });
    });
  }
}

// Snowflake styles
const snowStyle = document.createElement("style");
snowStyle.textContent = `
    .snowflake {
        position: fixed;
        top: -10px;
        color: rgba(255, 255, 255, 0.8);
        font-size: 1rem;
        animation: snowfall linear infinite;
        pointer-events: none;
        z-index: 9999;
        text-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
    }
    
    @keyframes snowfall {
        0% {
            transform: translateY(-10px) rotate(0deg);
            opacity: 0;
        }
        10% {
            opacity: 1;
        }
        90% {
            opacity: 1;
        }
        100% {
            transform: translateY(100vh) rotate(360deg);
            opacity: 0;
        }
    }
`;

document.head.appendChild(snowStyle);

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterCart();
});
