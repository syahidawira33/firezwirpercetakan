// WINTER PREMIUM ADMIN ORDERS FUNCTIONALITY
class WinterAdminOrders {
  constructor() {
    this.init();
  }

  init() {
    this.initializeTableSorting();
    this.initializeRealTimeUpdates();
    this.addHoverEffects();
    this.initializeQuickActions();
  }

  initializeTableSorting() {
    const table = document.getElementById("ordersTable");
    if (table) {
      const headers = table.querySelectorAll("th[data-sort]");
      headers.forEach((header) => {
        header.style.cursor = "pointer";
        header.addEventListener("click", () => {
          this.sortTable(header.getAttribute("data-sort"));
        });
      });
    }
  }

  sortTable(column) {
    // Implementation for table sorting
    console.log(`Sorting by ${column}`);
  }

  initializeRealTimeUpdates() {
    // Check for new orders periodically
    setInterval(() => {
      this.checkNewOrders();
    }, 30000); // Every 30 seconds
  }

  async checkNewOrders() {
    try {
      const response = await fetch("../api/check_new_orders.php");
      const data = await response.json();

      if (data.new_orders > 0) {
        this.showNewOrderNotification(data.new_orders);
      }
    } catch (error) {
      console.error("Error checking new orders:", error);
    }
  }

  showNewOrderNotification(count) {
    // Remove existing notification
    const existingNotification = document.querySelector(
      ".winter-new-order-notification"
    );
    if (existingNotification) {
      existingNotification.remove();
    }

    const notification = document.createElement("div");
    notification.className =
      "winter-notification winter-notification-info winter-new-order-notification";
    notification.innerHTML = `
      <div class="winter-notification-content">
        <i class="fas fa-bell"></i>
        <span>${count} pesanan baru!</span>
        <button class="winter-notification-close" onclick="this.parentElement.parentElement.remove()">
          <i class="fas fa-times"></i>
        </button>
      </div>
    `;

    document.body.appendChild(notification);

    // Auto remove after 5 seconds
    setTimeout(() => {
      if (notification.parentNode) {
        notification.remove();
      }
    }, 5000);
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

  initializeQuickActions() {
    // Add quick action buttons for common tasks
    this.addQuickStatusButtons();
  }

  addQuickStatusButtons() {
    // This would add quick action buttons for common status changes
    // Implementation depends on specific requirements
  }

  // Quick status update function
  async quickUpdateStatus(orderId, newStatus) {
    try {
      const formData = new FormData();
      formData.append("action", "update_status");
      formData.append("order_id", orderId);
      formData.append("status", newStatus);

      const response = await fetch("orders.php", {
        method: "POST",
        body: formData,
      });

      if (response.ok) {
        this.showSuccessMessage("Status berhasil diupdate!");
        // Reload after a short delay to show the success message
        setTimeout(() => {
          location.reload();
        }, 1000);
      }
    } catch (error) {
      console.error("Error updating status:", error);
      this.showErrorMessage("Gagal mengupdate status");
    }
  }

  showSuccessMessage(message) {
    this.showNotification(message, "success");
  }

  showErrorMessage(message) {
    this.showNotification(message, "danger");
  }

  showNotification(message, type = "info") {
    const notification = document.createElement("div");
    notification.className = `winter-notification winter-notification-${type}`;
    notification.innerHTML = `
      <div class="winter-notification-content">
        <i class="fas fa-${this.getNotificationIcon(type)}"></i>
        <span>${message}</span>
        <button class="winter-notification-close" onclick="this.parentElement.parentElement.remove()">
          <i class="fas fa-times"></i>
        </button>
      </div>
    `;

    document.body.appendChild(notification);

    setTimeout(() => {
      if (notification.parentNode) {
        notification.remove();
      }
    }, 5000);
  }

  getNotificationIcon(type) {
    const icons = {
      success: "check-circle",
      danger: "exclamation-circle",
      warning: "exclamation-triangle",
      info: "info-circle",
    };
    return icons[type] || "info-circle";
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterAdminOrders();
});

// Global functions
function printInvoice(orderId) {
  window.open(`order-invoice.php?id=${orderId}`, "_blank");
}

function exportData(format) {
  const params = new URLSearchParams(window.location.search);
  params.set("export", format);
  window.location.href = `export-orders.php?${params.toString()}`;
}

function quickUpdateStatus(orderId, newStatus) {
  const winterOrders = new WinterAdminOrders();
  winterOrders.quickUpdateStatus(orderId, newStatus);
}

// Add ripple animation style
const winterOrdersStyle = document.createElement("style");
winterOrdersStyle.textContent = `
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
document.head.appendChild(winterOrdersStyle);
