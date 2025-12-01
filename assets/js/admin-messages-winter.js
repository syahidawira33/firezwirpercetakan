// WINTER PREMIUM ADMIN MESSAGES FUNCTIONALITY
class WinterAdminMessages {
  constructor() {
    this.init();
  }

  init() {
    this.initializeDeleteButtons();
    this.initializeQuickActions();
    this.initializeSearch();
    this.initializeEventListeners();
  }

  initializeDeleteButtons() {
    // Delete button functionality using event delegation
    document.addEventListener("click", (e) => {
      if (e.target.closest(".delete-btn")) {
        e.preventDefault();
        const button = e.target.closest(".delete-btn");
        const messageId = button.getAttribute("data-message-id");
        this.showDeleteConfirmation(messageId);
      }
    });

    // Also initialize existing buttons on page load
    document.querySelectorAll(".delete-btn").forEach((button) => {
      button.addEventListener("click", (e) => {
        e.preventDefault();
        const messageId = button.getAttribute("data-message-id");
        this.showDeleteConfirmation(messageId);
      });
    });
  }

  showDeleteConfirmation(messageId) {
    document.getElementById("deleteMessageId").value = messageId;
    const deleteModal = new bootstrap.Modal(
      document.getElementById("deleteModal")
    );
    deleteModal.show();
  }

  initializeQuickActions() {
    // Quick mark as read with AJAX
    document.addEventListener("click", (e) => {
      if (e.target.closest(".mark-read-btn")) {
        e.preventDefault();
        const button = e.target.closest(".mark-read-btn");
        const messageId = button.getAttribute("data-message-id");
        this.quickMarkAsRead(messageId, button);
      }
    });

    // Mark as unread
    document.addEventListener("click", (e) => {
      if (e.target.closest(".mark-unread-btn")) {
        e.preventDefault();
        const button = e.target.closest(".mark-unread-btn");
        const messageId = button.getAttribute("data-message-id");
        this.quickMarkAsUnread(messageId, button);
      }
    });

    // Auto-expand message content
    document.querySelectorAll(".winter-message-content").forEach((content) => {
      content.addEventListener("click", function () {
        this.classList.toggle("expanded");
      });
    });
  }

  quickMarkAsRead(messageId, button) {
    const messageCard = button.closest(".winter-message-card");

    // Show loading state
    const originalText = button.innerHTML;
    button.innerHTML =
      '<i class="fas fa-spinner fa-spin me-1"></i>Memproses...';
    button.disabled = true;

    fetch("incoming_messages.php?api=true&action=quick_mark_read", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: "message_id=" + messageId,
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          // Update UI
          messageCard.classList.remove("unread");
          messageCard.classList.add("read");

          // Remove unread badge
          const unreadBadge = messageCard.querySelector(".winter-unread-badge");
          if (unreadBadge) {
            unreadBadge.remove();
          }

          // Update button to mark unread
          button.classList.remove("winter-btn-success", "mark-read-btn");
          button.classList.add("winter-btn-outline", "mark-unread-btn");
          button.innerHTML =
            '<i class="fas fa-envelope me-1"></i>Tandai Belum Dibaca';
          button.setAttribute("data-message-id", messageId);

          // Update statistics
          this.updateStatistics(data.stats);

          this.showNotification(
            "Pesan ditandai sebagai sudah dibaca!",
            "success"
          );
        } else {
          this.showNotification(data.message, "error");
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        this.showNotification("Gagal menandai pesan!", "error");
      })
      .finally(() => {
        button.disabled = false;
      });
  }

  quickMarkAsUnread(messageId, button) {
    const messageCard = button.closest(".winter-message-card");

    // Show loading state
    const originalText = button.innerHTML;
    button.innerHTML =
      '<i class="fas fa-spinner fa-spin me-1"></i>Memproses...';
    button.disabled = true;

    // Use form submission for mark unread (no API endpoint)
    const formData = new FormData();
    formData.append("action", "mark_unread");
    formData.append("message_id", messageId);

    fetch("incoming_messages.php", {
      method: "POST",
      body: formData,
    })
      .then((response) => {
        if (response.ok) {
          // Update UI
          messageCard.classList.remove("read");
          messageCard.classList.add("unread");

          // Update button to mark read
          button.classList.remove("winter-btn-outline", "mark-unread-btn");
          button.classList.add("winter-btn-success", "mark-read-btn");
          button.innerHTML =
            '<i class="fas fa-envelope-open me-1"></i>Tandai Sudah Dibaca';
          button.setAttribute("data-message-id", messageId);

          // Add unread badge
          const meta = messageCard.querySelector(".winter-message-meta");
          if (meta && !meta.querySelector(".winter-unread-badge")) {
            const unreadBadge = document.createElement("span");
            unreadBadge.className = "winter-unread-badge";
            unreadBadge.textContent = "BARU";
            meta.appendChild(unreadBadge);
          }

          this.showNotification(
            "Pesan ditandai sebagai belum dibaca!",
            "success"
          );

          // Reload to update statistics
          setTimeout(() => {
            location.reload();
          }, 1000);
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        this.showNotification("Gagal menandai pesan!", "error");
      })
      .finally(() => {
        button.disabled = false;
      });
  }

  updateStatistics(stats) {
    if (!stats) return;

    const elements = {
      total_messages: ".winter-stat-card.primary h3",
      unread_messages: ".winter-stat-card.danger h3",
      read_messages: ".winter-stat-card.success h3",
      recent_messages: ".winter-stat-card.info h3",
      today_messages: ".winter-stat-card.warning h3",
      replied_messages: ".winter-stat-card.secondary h3",
    };

    Object.keys(elements).forEach((stat) => {
      const element = document.querySelector(elements[stat]);
      if (element && stats[stat] !== undefined) {
        element.textContent = stats[stat];
      }
    });

    // Update badge count
    const badge = document.querySelector(".winter-admin-actions .badge");
    if (badge) {
      if (stats.unread_messages > 0) {
        badge.textContent = stats.unread_messages + " Belum Dibaca";
        badge.style.display = "inline-block";
      } else {
        badge.style.display = "none";
      }
    }
  }

  initializeSearch() {
    const searchInput = document.getElementById("searchInput");
    if (searchInput) {
      let searchTimeout;

      searchInput.addEventListener("input", (e) => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
          const query = e.target.value.trim();
          const urlParams = new URLSearchParams(window.location.search);

          if (query === "") {
            urlParams.delete("search");
          } else {
            urlParams.set("search", query);
            urlParams.delete("page");
          }

          window.location.href =
            "incoming_messages.php?" + urlParams.toString();
        }, 500);
      });
    }
  }

  initializeEventListeners() {
    // Handle delete form submission
    const deleteForm = document.getElementById("deleteForm");
    if (deleteForm) {
      deleteForm.addEventListener("submit", (e) => {
        const submitBtn = deleteForm.querySelector('button[type="submit"]');
        submitBtn.innerHTML =
          '<i class="fas fa-spinner fa-spin me-2"></i>Menghapus...';
        submitBtn.disabled = true;
      });
    }

    // Handle reply form submission
    const replyForm = document.getElementById("replyForm");
    if (replyForm) {
      replyForm.addEventListener("submit", (e) => {
        const submitBtn = replyForm.querySelector('button[type="submit"]');
        submitBtn.innerHTML =
          '<i class="fas fa-spinner fa-spin me-2"></i>Mengirim...';
        submitBtn.disabled = true;
      });
    }
  }

  showNotification(message, type = "info") {
    // Create notification element
    const notification = document.createElement("div");
    notification.className = `alert alert-${type} alert-dismissible fade show`;
    notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

    // Add to page
    const container = document.querySelector(
      ".container.winter-admin-messages"
    );
    if (container) {
      container.prepend(notification);
    }

    // Auto remove after 5 seconds
    setTimeout(() => {
      if (notification.parentNode) {
        const bsAlert = new bootstrap.Alert(notification);
        bsAlert.close();
      }
    }, 5000);
  }
}

// Global functions
function setReplyMessage(messageId, email, subject) {
  document.getElementById("replyMessageId").value = messageId;
  document.getElementById("replyToEmail").value = email;
  document.getElementById("replySubject").value = "Re: " + subject;

  // Auto-focus on reply message textarea
  setTimeout(() => {
    const textarea = document.querySelector(
      '#replyModal textarea[name="reply_message"]'
    );
    if (textarea) {
      textarea.focus();
    }
  }, 300);
}

function markAllAsRead() {
  if (confirm("Tandai semua pesan sebagai sudah dibaca?")) {
    const form = document.createElement("form");
    form.method = "POST";
    form.action = "incoming_messages.php";

    const actionInput = document.createElement("input");
    actionInput.type = "hidden";
    actionInput.name = "action";
    actionInput.value = "mark_all_read";

    form.appendChild(actionInput);
    document.body.appendChild(form);
    form.submit();
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", function () {
  new WinterAdminMessages();
});
