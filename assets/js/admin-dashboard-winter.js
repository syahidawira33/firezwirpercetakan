// WINTER PREMIUM ADMIN DASHBOARD FUNCTIONALITY
class WinterAdminDashboard {
  constructor() {
    this.init();
  }

  init() {
    this.initializeCharts();
    this.initializeRealTimeUpdates();
    this.addHoverEffects();
    this.initializeNotifications();
  }

  initializeCharts() {
    // Revenue Chart
    const revenueCtx = document.getElementById("revenueChart");
    if (revenueCtx) {
      this.revenueChart = new Chart(revenueCtx, {
        type: "line",
        data: revenueData,
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: false,
            },
            tooltip: {
              callbacks: {
                label: function (context) {
                  return "Rp " + context.parsed.y.toLocaleString("id-ID");
                },
              },
            },
          },
          scales: {
            y: {
              beginAtZero: true,
              grid: {
                color: "rgba(160, 210, 235, 0.2)",
              },
              ticks: {
                callback: function (value) {
                  return "Rp " + value.toLocaleString("id-ID");
                },
              },
            },
            x: {
              grid: {
                color: "rgba(160, 210, 235, 0.2)",
              },
            },
          },
        },
      });
    }

    // Order Status Chart
    const statusCtx = document.getElementById("orderStatusChart");
    if (statusCtx) {
      this.statusChart = new Chart(statusCtx, {
        type: "doughnut",
        data: statusData,
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              position: "bottom",
              labels: {
                padding: 20,
                usePointStyle: true,
              },
            },
          },
          cutout: "70%",
        },
      });
    }
  }

  initializeRealTimeUpdates() {
    // Simulate real-time updates
    setInterval(() => {
      this.updateDashboardStats();
    }, 30000); // Update every 30 seconds
  }

  updateDashboardStats() {
    // In a real application, this would fetch new data from the server
    console.log("Updating dashboard statistics...");

    // Simulate stat updates
    const statCards = document.querySelectorAll(".winter-stat-card h3");
    statCards.forEach((card) => {
      const currentValue = parseInt(card.textContent);
      const randomChange = Math.floor(Math.random() * 3) - 1; // -1, 0, or 1
      const newValue = Math.max(0, currentValue + randomChange);

      if (newValue !== currentValue) {
        this.animateCounter(card, currentValue, newValue);
      }
    });
  }

  animateCounter(element, start, end) {
    const duration = 1000;
    const step = (end - start) / (duration / 16);
    let current = start;

    const timer = setInterval(() => {
      current += step;
      if ((step > 0 && current >= end) || (step < 0 && current <= end)) {
        current = end;
        clearInterval(timer);
      }
      element.textContent = Math.floor(current);
    }, 16);
  }

  addHoverEffects() {
    // Add ripple effect to buttons
    document.querySelectorAll(".winter-btn").forEach((button) => {
      button.addEventListener("mouseenter", (e) => {
        this.createRippleEffect(e);
      });
    });

    // Add hover effects to stat cards
    document.querySelectorAll(".winter-stat-card").forEach((card) => {
      card.addEventListener("mouseenter", () => {
        card.style.transform = "translateY(-5px)";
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

    setTimeout(() => {
      circle.remove();
    }, 600);
  }

  initializeNotifications() {
    // Check for new notifications
    this.checkNotifications();

    // Check every minute
    setInterval(() => {
      this.checkNotifications();
    }, 60000);
  }

  checkNotifications() {
    // Simulate notification check
    const hasNewNotifications = Math.random() > 0.7;

    if (hasNewNotifications) {
      this.showNotification("Pesanan baru masuk!");
    }
  }

  showNotification(message) {
    // Create notification element
    const notification = document.createElement("div");
    notification.className = "winter-notification";
    notification.innerHTML = `
      <div class="winter-notification-content">
        <i class="fas fa-bell"></i>
        <span>${message}</span>
        <button class="winter-notification-close">
          <i class="fas fa-times"></i>
        </button>
      </div>
    `;

    // Add styles
    notification.style.cssText = `
      position: fixed;
      top: 20px;
      right: 20px;
      background: white;
      border-radius: 10px;
      padding: 1rem;
      box-shadow: 0 5px 20px rgba(0,0,0,0.1);
      border-left: 4px solid var(--ice-blue);
      z-index: 9999;
      animation: slideInRight 0.3s ease;
    `;

    document.body.appendChild(notification);

    // Auto remove after 5 seconds
    setTimeout(() => {
      notification.remove();
    }, 5000);

    // Close button
    notification
      .querySelector(".winter-notification-close")
      .addEventListener("click", () => {
        notification.remove();
      });
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterAdminDashboard();
});

// Add notification animation
const winterNotificationStyle = document.createElement("style");
winterNotificationStyle.textContent = `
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
    
    .winter-notification-content {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .winter-notification-close {
        background: none;
        border: none;
        color: #666;
        cursor: pointer;
        padding: 0.2rem;
        border-radius: 4px;
        transition: background 0.3s ease;
    }
    
    .winter-notification-close:hover {
        background: rgba(0,0,0,0.1);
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
document.head.appendChild(winterNotificationStyle);
