// WINTER PREMIUM ORDERS FUNCTIONALITY
class WinterPremiumOrders {
  constructor() {
    this.init();
  }

  init() {
    console.log("Winter Premium Orders Initialized");
    this.createSnowFlakes();
    this.addFilterFunctionality();
    this.addOrderAnimations();
    this.addInteractiveEffects();
    this.addSearchFunctionality();
    this.addRealTimeUpdates();
  }

  createSnowFlakes() {
    const snowContainer = document.createElement("div");
    snowContainer.className = "orders-snow-container";
    document.body.appendChild(snowContainer);

    for (let i = 0; i < 20; i++) {
      this.createSnowFlake(snowContainer);
    }
  }

  createSnowFlake(container) {
    const snowFlake = document.createElement("div");
    snowFlake.className = "orders-snow-flake";

    const size = Math.random() * 6 + 4;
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
        `;

    container.appendChild(snowFlake);
  }

  addFilterFunctionality() {
    const statusFilter = document.getElementById("statusFilter");
    const dateFilter = document.getElementById("dateFilter");

    if (statusFilter) {
      statusFilter.addEventListener("change", () => {
        this.filterOrders();
      });
    }

    if (dateFilter) {
      dateFilter.addEventListener("change", () => {
        this.filterOrders();
      });
    }
  }

  addSearchFunctionality() {
    const searchInput = document.querySelector(".winter-search-input");
    if (searchInput) {
      // Add debounce to search
      let timeout;
      searchInput.addEventListener("input", (e) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => {
          this.searchOrders(e.target.value);
        }, 300);
      });
    }
  }

  filterOrders() {
    const statusFilter = document.getElementById("statusFilter").value;
    const dateFilter = document.getElementById("dateFilter").value;
    const orderCards = document.querySelectorAll(".winter-order-card");

    orderCards.forEach((card) => {
      let showCard = true;
      const cardStatus = card.getAttribute("data-status");
      const orderDateElement = card.querySelector(".winter-order-date");
      const orderDate = orderDateElement ? orderDateElement.textContent : "";

      // Filter by status
      if (statusFilter && cardStatus !== statusFilter) {
        showCard = false;
      }

      // Filter by date
      if (dateFilter && orderDate && !this.matchesDate(orderDate, dateFilter)) {
        showCard = false;
      }

      if (showCard) {
        card.style.display = "block";
        this.animateCardAppearance(card);
      } else {
        card.style.display = "none";
      }
    });

    this.checkEmptyState();
    this.updateStatsAfterFilter();
  }

  searchOrders(query) {
    const orderCards = document.querySelectorAll(".winter-order-card");
    const searchTerm = query.toLowerCase().trim();

    if (!searchTerm) {
      // Show all cards if search is empty
      orderCards.forEach((card) => {
        card.style.display = "block";
        this.animateCardAppearance(card);
      });
      this.checkEmptyState();
      return;
    }

    orderCards.forEach((card) => {
      const orderNumberElement = card.querySelector(".winter-order-number");
      const orderDateElement = card.querySelector(".winter-order-date");

      const orderNumber = orderNumberElement
        ? orderNumberElement.textContent.toLowerCase()
        : "";
      const orderDate = orderDateElement
        ? orderDateElement.textContent.toLowerCase()
        : "";

      if (orderNumber.includes(searchTerm) || orderDate.includes(searchTerm)) {
        card.style.display = "block";
        this.animateCardAppearance(card);
      } else {
        card.style.display = "none";
      }
    });

    this.checkEmptyState();
    this.updateStatsAfterFilter();
  }

  matchesDate(orderDateText, filterDate) {
    try {
      // Parse Indonesian date format "01 Des 2025"
      const months = {
        jan: "01",
        feb: "02",
        mar: "03",
        apr: "04",
        mei: "05",
        jun: "06",
        jul: "07",
        agu: "08",
        sep: "09",
        okt: "10",
        nov: "11",
        des: "12",
      };

      const parts = orderDateText.toLowerCase().split(" ");
      if (parts.length === 3) {
        const day = parts[0].padStart(2, "0");
        const month = months[parts[1].substring(0, 3)];
        const year = parts[2];

        const orderDate = `${year}-${month}-${day}`;
        const filterDateObj = new Date(filterDate).toISOString().split("T")[0];

        return orderDate === filterDateObj;
      }
    } catch (error) {
      console.error("Date parsing error:", error);
    }
    return false;
  }

  checkEmptyState() {
    const visibleCards = document.querySelectorAll(
      '.winter-order-card[style="display: block"]'
    );
    const emptyState = document.querySelector(".winter-empty-state");
    const ordersList = document.querySelector(".winter-orders-list");

    if (visibleCards.length === 0 && ordersList) {
      if (!emptyState) {
        this.createFilterEmptyState();
      }
    } else if (emptyState && emptyState.parentNode === ordersList.parentNode) {
      emptyState.remove();
    }
  }

  createFilterEmptyState() {
    const emptyState = document.createElement("div");
    emptyState.className = "winter-empty-state";
    emptyState.innerHTML = `
            <div class="winter-empty-icon">
                <i class="fas fa-search"></i>
            </div>
            <h3>Tidak Ada Hasil</h3>
            <p>Tidak ada pesanan yang sesuai dengan filter yang dipilih.</p>
            <button class="winter-btn winter-btn-primary" onclick="window.resetFilters()">
                <i class="fas fa-times me-2"></i>Reset Filter
            </button>
        `;

    const ordersList = document.querySelector(".winter-orders-list");
    if (ordersList) {
      ordersList.parentNode.insertBefore(emptyState, ordersList);
    }
  }

  updateStatsAfterFilter() {
    const visibleCards = document.querySelectorAll(
      '.winter-order-card[style="display: block"]'
    );
    const stats = {
      pending: 0,
      confirmed: 0,
      processing: 0,
      completed: 0,
      cancelled: 0,
    };

    visibleCards.forEach((card) => {
      const status = card.getAttribute("data-status");
      if (stats.hasOwnProperty(status)) {
        stats[status]++;
      }
    });

    // Update counter displays
    this.animateCounter("pendingCount", stats.pending);
    this.animateCounter("processingCount", stats.processing);
    this.animateCounter("completedCount", stats.completed);
  }

  animateCounter(elementId, target) {
    const element = document.getElementById(elementId);
    if (!element) return;

    const current = parseInt(element.textContent) || 0;
    const difference = target - current;
    const steps = 20;
    const increment = difference / steps;
    let currentStep = 0;

    const timer = setInterval(() => {
      currentStep++;
      const newValue = Math.round(current + increment * currentStep);
      element.textContent = newValue;

      if (currentStep >= steps) {
        element.textContent = target;
        clearInterval(timer);
      }
    }, 30);
  }

  addOrderAnimations() {
    const orderCards = document.querySelectorAll(".winter-order-card");

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry, index) => {
          if (entry.isIntersecting) {
            setTimeout(() => {
              entry.target.style.opacity = "1";
              entry.target.style.transform = "translateY(0)";
            }, index * 100);
          }
        });
      },
      { threshold: 0.1 }
    );

    orderCards.forEach((card, index) => {
      card.style.opacity = "0";
      card.style.transform = "translateY(30px)";
      card.style.transition = `all 0.6s ease ${index * 0.1}s`;
      observer.observe(card);
    });
  }

  animateCardAppearance(card) {
    card.style.opacity = "0";
    card.style.transform = "translateY(20px)";

    setTimeout(() => {
      card.style.opacity = "1";
      card.style.transform = "translateY(0)";
      card.style.transition = "all 0.4s ease";
    }, 50);
  }

  addInteractiveEffects() {
    // Add hover effects to order cards
    const orderCards = document.querySelectorAll(".winter-order-card");

    orderCards.forEach((card) => {
      card.addEventListener("mouseenter", () => {
        this.createRippleEffect(card);
      });

      // Add click effects to buttons
      const buttons = card.querySelectorAll(".winter-btn");
      buttons.forEach((button) => {
        button.addEventListener("click", (e) => {
          this.animateButtonClick(e.target);
        });
      });
    });

    // Add auto-refresh for order status
    this.setupAutoRefresh();
  }

  createRippleEffect(element) {
    const ripple = document.createElement("div");
    ripple.style.cssText = `
            position: absolute;
            border-radius: 50%;
            background: rgba(160, 210, 235, 0.1);
            transform: scale(0);
            animation: winterRipple 0.6s linear;
            pointer-events: none;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
        `;

    element.style.position = "relative";
    element.appendChild(ripple);

    setTimeout(() => {
      ripple.remove();
    }, 600);
  }

  animateButtonClick(button) {
    button.style.transform = "scale(0.95)";
    setTimeout(() => {
      button.style.transform = "";
    }, 150);
  }

  addRealTimeUpdates() {
    // Simulate real-time order status updates
    setInterval(() => {
      this.simulateStatusUpdates();
    }, 30000); // Check every 30 seconds
  }

  simulateStatusUpdates() {
    // In real implementation, this would fetch from API
    console.log("Checking for order status updates...");

    // Randomly update one order status for demo
    const orderCards = document.querySelectorAll(".winter-order-card");
    if (orderCards.length > 0) {
      const randomIndex = Math.floor(Math.random() * orderCards.length);
      const randomCard = orderCards[randomIndex];
      const currentStatus = randomCard.getAttribute("data-status");

      // Only update if not completed or cancelled
      if (currentStatus !== "completed" && currentStatus !== "cancelled") {
        this.animateStatusUpdate(randomCard, currentStatus);
      }
    }
  }

  animateStatusUpdate(card, currentStatus) {
    const statusBadge = card.querySelector(".winter-status-badge");
    const progressSteps = card.querySelectorAll(".winter-progress-step");

    if (statusBadge && progressSteps.length === 4) {
      // Add updating animation
      statusBadge.style.animation = "pulse 1s infinite";

      setTimeout(() => {
        statusBadge.style.animation = "";

        // Simulate status progression
        const statusFlow = ["pending", "confirmed", "processing", "completed"];
        const currentIndex = statusFlow.indexOf(currentStatus);

        if (currentIndex < statusFlow.length - 1) {
          const newStatus = statusFlow[currentIndex + 1];
          card.setAttribute("data-status", newStatus);
          statusBadge.className = `winter-status-badge winter-status-${newStatus}`;
          statusBadge.textContent = this.getStatusLabel(newStatus);

          // Update progress steps
          progressSteps[currentIndex + 1].classList.add("active");

          // Show update notification
          this.showStatusUpdateNotification(card, newStatus);
        }
      }, 2000);
    }
  }

  getStatusLabel(status) {
    const labels = {
      pending: "Menunggu",
      confirmed: "Dikonfirmasi",
      processing: "Diproses",
      completed: "Selesai",
      cancelled: "Dibatalkan",
    };
    return labels[status] || status;
  }

  showStatusUpdateNotification(card, newStatus) {
    const orderNumber = card.querySelector(".winter-order-number").textContent;
    const notification = document.createElement("div");
    notification.className = "winter-update-notification";
    notification.innerHTML = `
            <i class="fas fa-bell me-2"></i>
            Status ${orderNumber} diperbarui menjadi: ${this.getStatusLabel(
      newStatus
    )}
        `;

    notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, var(--ice-blue), var(--frost-cyan));
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(160, 210, 235, 0.4);
            z-index: 1000;
            animation: slideInRight 0.5s ease;
        `;

    document.body.appendChild(notification);

    setTimeout(() => {
      notification.style.animation = "slideOutRight 0.5s ease";
      setTimeout(() => {
        notification.remove();
      }, 500);
    }, 5000);
  }

  setupAutoRefresh() {
    // Refresh page every 2 minutes to get latest orders
    setInterval(() => {
      const visibleCards = document.querySelectorAll(
        '.winter-order-card[style="display: block"]'
      );
      if (visibleCards.length > 0) {
        console.log("Auto-refreshing orders...");
        // In real implementation, this would be an AJAX call
        // For now, we'll just log it
      }
    }, 120000);
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new WinterPremiumOrders();
});

// Global functions
window.resetFilters = function () {
  document.getElementById("statusFilter").value = "";
  document.getElementById("dateFilter").value = "";
  const searchInput = document.querySelector(".winter-search-input");
  if (searchInput) searchInput.value = "";

  const orders = new WinterPremiumOrders();
  orders.filterOrders();
};

// Add animation styles
const ordersStyle = document.createElement("style");
ordersStyle.textContent = `
    @keyframes winterRipple {
        to {
            transform: scale(1);
            opacity: 0;
        }
    }
    
    @keyframes pulse {
        0%, 100% {
            transform: scale(1);
            opacity: 1;
        }
        50% {
            transform: scale(1.05);
            opacity: 0.8;
        }
    }
    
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
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .fa-spinner.fa-spin {
        animation: fa-spin 1s infinite linear;
    }
    
    @keyframes fa-spin {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(360deg);
        }
    }
`;
document.head.appendChild(ordersStyle);
