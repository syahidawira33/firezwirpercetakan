// WINTER PREMIUM ADMIN PRODUCTS FUNCTIONALITY
class WinterAdminProducts {
  constructor() {
    this.init();
  }

  init() {
    this.initializeImagePreview();
    this.initializeTableSearch();
    this.addHoverEffects();
    this.initializeFormValidation();
  }

  initializeImagePreview() {
    // Image preview for edit form
    const editForm = document.getElementById("editProductForm");
    if (editForm) {
      editForm.addEventListener("change", (e) => {
        if (e.target.name === "image") {
          this.handleImagePreview(e);
        }
      });
    }
  }

  handleImagePreview(event) {
    const file = event.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = (e) => {
        const preview = document.getElementById("editImagePreview");
        if (preview) {
          preview.innerHTML = `
            <img src="${e.target.result}" 
                 alt="Preview" 
                 class="img-thumbnail" 
                 style="max-height: 100px;">
            <small class="d-block text-muted mt-1">Preview gambar baru</small>
          `;
        }
      };
      reader.readAsDataURL(file);
    }
  }

  initializeTableSearch() {
    // Add search functionality to products table
    const searchInput = document.createElement("input");
    searchInput.type = "text";
    searchInput.placeholder = "Cari produk...";
    searchInput.className = "winter-form-control winter-search-input";

    const tableActions = document.querySelector(".winter-table-actions");
    if (tableActions) {
      tableActions.prepend(searchInput);

      searchInput.addEventListener("input", (e) => {
        this.filterTable(e.target.value);
      });
    }
  }

  filterTable(searchTerm) {
    const table = document.getElementById("productsTable");
    const rows = table
      .getElementsByTagName("tbody")[0]
      .getElementsByTagName("tr");

    for (let row of rows) {
      const text = row.textContent.toLowerCase();
      if (text.includes(searchTerm.toLowerCase())) {
        row.style.display = "";
      } else {
        row.style.display = "none";
      }
    }
  }

  addHoverEffects() {
    // Add ripple effect to buttons
    document.querySelectorAll(".winter-btn").forEach((button) => {
      button.addEventListener("mouseenter", (e) => {
        this.createRippleEffect(e);
      });
    });

    // Add hover effects to table rows
    document.querySelectorAll(".winter-table tbody tr").forEach((row) => {
      row.addEventListener("mouseenter", () => {
        row.style.transform = "translateX(5px)";
      });

      row.addEventListener("mouseleave", () => {
        row.style.transform = "translateX(0)";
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

  initializeFormValidation() {
    const forms = document.querySelectorAll("form");
    forms.forEach((form) => {
      form.addEventListener("submit", (e) => {
        const requiredFields = form.querySelectorAll("[required]");
        let valid = true;

        requiredFields.forEach((field) => {
          if (!field.value.trim()) {
            valid = false;
            this.showFieldError(field, "Field ini wajib diisi");
          } else {
            this.clearFieldError(field);
          }
        });

        if (!valid) {
          e.preventDefault();
          this.showNotification("Harap isi semua field yang wajib", "warning");
        }
      });
    });
  }

  showFieldError(field, message) {
    this.clearFieldError(field);

    const errorDiv = document.createElement("div");
    errorDiv.className = "winter-field-error";
    errorDiv.textContent = message;
    errorDiv.style.cssText = `
      color: #dc3545;
      font-size: 0.8rem;
      margin-top: 0.3rem;
    `;

    field.parentNode.appendChild(errorDiv);
    field.style.borderColor = "#dc3545";
  }

  clearFieldError(field) {
    const existingError = field.parentNode.querySelector(".winter-field-error");
    if (existingError) {
      existingError.remove();
    }
    field.style.borderColor = "";
  }

  showNotification(message, type = "info") {
    const notification = document.createElement("div");
    notification.className = `winter-notification winter-notification-${type}`;
    notification.innerHTML = `
      <div class="winter-notification-content">
        <i class="fas fa-${this.getNotificationIcon(type)}"></i>
        <span>${message}</span>
        <button class="winter-notification-close">
          <i class="fas fa-times"></i>
        </button>
      </div>
    `;

    notification.style.cssText = `
      position: fixed;
      top: 20px;
      right: 20px;
      background: white;
      border-radius: 10px;
      padding: 1rem;
      box-shadow: 0 5px 20px rgba(0,0,0,0.1);
      border-left: 4px solid ${this.getNotificationColor(type)};
      z-index: 9999;
      animation: slideInRight 0.3s ease;
    `;

    document.body.appendChild(notification);

    setTimeout(() => {
      notification.remove();
    }, 5000);

    notification
      .querySelector(".winter-notification-close")
      .addEventListener("click", () => {
        notification.remove();
      });
  }

  getNotificationIcon(type) {
    const icons = {
      success: "check-circle",
      warning: "exclamation-triangle",
      danger: "exclamation-circle",
      info: "info-circle",
    };
    return icons[type] || "info-circle";
  }

  getNotificationColor(type) {
    const colors = {
      success: "#28a745",
      warning: "#ffc107",
      danger: "#dc3545",
      info: "#17a2b8",
    };
    return colors[type] || "#17a2b8";
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterAdminProducts();
});

// Add notification animation
const winterProductsStyle = document.createElement("style");
winterProductsStyle.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .winter-search-input {
        width: 250px;
        margin-right: 1rem;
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
    
    .winter-table tbody tr {
        transition: all 0.3s ease;
    }
`;
document.head.appendChild(winterProductsStyle);
