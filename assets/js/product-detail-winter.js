// WINTER PREMIUM PRODUCT DETAIL FUNCTIONALITY
class WinterProductDetail {
  constructor() {
    this.init();
  }

  init() {
    this.initializeImageZoom();
    this.initializeQuantitySelector();
    this.initializeTabs();
    this.addScrollAnimations();
    this.addHoverEffects();
  }

  initializeImageZoom() {
    const mainImage = document.querySelector(".winter-main-image");
    if (mainImage) {
      mainImage.addEventListener("mousemove", (e) => {
        this.handleImageZoom(e);
      });

      mainImage.addEventListener("mouseleave", () => {
        this.resetImageZoom();
      });
    }
  }

  handleImageZoom(e) {
    const image = e.currentTarget.querySelector("img");
    const rect = e.currentTarget.getBoundingClientRect();
    const x = ((e.clientX - rect.left) / rect.width) * 100;
    const y = ((e.clientY - rect.top) / rect.height) * 100;

    image.style.transformOrigin = `${x}% ${y}%`;
    image.style.transform = "scale(1.5)";
  }

  resetImageZoom() {
    const image = document.querySelector(".winter-product-img");
    if (image) {
      image.style.transform = "scale(1)";
      image.style.transformOrigin = "center center";
    }
  }

  initializeQuantitySelector() {
    const quantityInput = document.getElementById("quantityInput");
    if (quantityInput) {
      quantityInput.addEventListener("input", (e) => {
        this.validateQuantity(e.target);
        this.updateSubtotal();
      });
    }
  }

  validateQuantity(input) {
    const max = parseInt(input.getAttribute("max"));
    const min = parseInt(input.getAttribute("min"));
    let value = parseInt(input.value) || min;

    if (value < min) value = min;
    if (value > max) value = max;

    input.value = value;
  }

  updateSubtotal() {
    const quantityInput = document.getElementById("quantityInput");
    const subtotalElement = document.getElementById("subtotalAmount");

    if (quantityInput && subtotalElement) {
      const quantity = parseInt(quantityInput.value);
      const price = parseFloat(
        quantityInput.getAttribute("data-price") ||
          document
            .querySelector(".winter-product-price")
            .textContent.replace("Rp", "")
            .replace(".", "")
            .replace(",", "")
      );

      const subtotal = price * quantity;
      subtotalElement.textContent = this.formatCurrency(subtotal);
    }
  }

  formatCurrency(amount) {
    return "Rp " + amount.toLocaleString("id-ID");
  }

  initializeTabs() {
    const tabs = document.querySelectorAll(".winter-tabs .nav-link");
    tabs.forEach((tab) => {
      tab.addEventListener("click", (e) => {
        this.activateTab(e.target);
      });
    });
  }

  activateTab(tab) {
    // Remove active class from all tabs
    document.querySelectorAll(".winter-tabs .nav-link").forEach((t) => {
      t.classList.remove("active");
    });

    // Add active class to clicked tab
    tab.classList.add("active");

    // Add smooth transition effect
    const tabContent = document.querySelector(".winter-tab-content");
    tabContent.style.opacity = "0";

    setTimeout(() => {
      tabContent.style.opacity = "1";
    }, 150);
  }

  addScrollAnimations() {
    const elements = document.querySelectorAll(
      ".winter-product-info, .winter-product-tabs, .winter-related-products"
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

  addHoverEffects() {
    // Add ripple effect to buttons
    document.querySelectorAll(".winter-btn").forEach((button) => {
      button.addEventListener("mouseenter", (e) => {
        this.createRippleEffect(e);
      });
    });

    // Add hover effects to product cards
    document.querySelectorAll(".winter-product-card").forEach((card) => {
      card.addEventListener("mouseenter", () => {
        card.style.transform = "translateY(-8px)";
      });

      card.addEventListener("mouseleave", () => {
        card.style.transform = "translateY(0)";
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

  // Utility function for buying now
  buyNow(productId, quantity) {
    // Show loading state
    const button = event.target;
    const originalText = button.innerHTML;
    button.innerHTML =
      '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
    button.disabled = true;

    // Simulate API call
    setTimeout(() => {
      // Redirect to checkout page
      window.location.href = `/firezwirpercetakan/checkout.php?product_id=${productId}&quantity=${quantity}`;
    }, 1000);
  }

  // Utility function for adding to cart
  addToCart(productId, quantity) {
    // Show loading state
    const button = event.target;
    const originalText = button.innerHTML;
    button.innerHTML =
      '<i class="fas fa-spinner fa-spin me-2"></i>Menambahkan...';
    button.disabled = true;

    // Simulate API call
    setTimeout(() => {
      button.innerHTML = '<i class="fas fa-check me-2"></i>Ditambahkan!';
      button.style.background = "linear-gradient(135deg, #28a745, #20c997)";

      // Reset button after 2 seconds
      setTimeout(() => {
        button.innerHTML = originalText;
        button.disabled = false;
        button.style.background = "";
      }, 2000);
    }, 1000);
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterProductDetail();
});

// Add ripple animation style
const winterProductStyle = document.createElement("style");
winterProductStyle.textContent = `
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
    
    .winter-product-card {
        transition: all 0.4s ease;
    }
    
    .winter-tab-content {
        transition: opacity 0.3s ease;
    }
`;
document.head.appendChild(winterProductStyle);

// Global functions for quantity control
function increaseQuantity() {
  const input = document.getElementById("quantityInput");
  const max = parseInt(input.getAttribute("max"));
  let value = parseInt(input.value);
  if (value < max) {
    input.value = value + 1;
    input.dispatchEvent(new Event("input"));
  }
}

function decreaseQuantity() {
  const input = document.getElementById("quantityInput");
  let value = parseInt(input.value);
  if (value > 1) {
    input.value = value - 1;
    input.dispatchEvent(new Event("input"));
  }
}

function buyNow() {
  const productId = document.querySelector('input[name="product_id"]').value;
  const quantity = document.getElementById("quantityInput").value;
  const winterProduct = new WinterProductDetail();
  winterProduct.buyNow(productId, quantity);
}
