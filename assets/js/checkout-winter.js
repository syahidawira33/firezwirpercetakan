// CHECKOUT WINTER PREMIUM FUNCTIONALITY
class WinterCheckout {
  constructor() {
    this.initialize();
  }

  initialize() {
    this.setupEventListeners();
    this.setupAnimations();
    this.setupValidation();
    this.setupFileUploads();
    this.setupPaymentSelection();
    this.setupDragAndDrop();
    this.setupPhoneFormatting();
  }

  setupEventListeners() {
    // Form submission
    const form = document.getElementById("checkoutForm");
    if (form) {
      form.addEventListener("submit", (e) => this.handleSubmit(e));
    }

    // Input validation on blur
    const inputs = document.querySelectorAll(
      ".winter-input, .winter-input-group input, .winter-input-group textarea"
    );
    inputs.forEach((input) => {
      input.addEventListener("blur", () => this.validateField(input));
    });

    // Real-time validation for required fields
    const requiredFields = document.querySelectorAll("[required]");
    requiredFields.forEach((field) => {
      field.addEventListener("input", () => this.validateField(field));
    });
  }

  setupAnimations() {
    // Animate cards on load
    const cards = document.querySelectorAll(".winter-card-frost");
    cards.forEach((card, index) => {
      card.style.opacity = "0";
      card.style.transform = "translateY(30px)";

      setTimeout(() => {
        card.style.transition = "all 0.8s cubic-bezier(0.4, 0, 0.2, 1)";
        card.style.opacity = "1";
        card.style.transform = "translateY(0)";
      }, index * 150);
    });

    // Snowflake animations
    this.animateSnowflakes();
  }

  animateSnowflakes() {
    const snowflakes = document.querySelectorAll(".snowflake");
    snowflakes.forEach((flake, index) => {
      flake.style.animationDelay = `${index * 0.5}s`;
      flake.style.animationDuration = `${10 + Math.random() * 5}s`;
    });
  }

  setupValidation() {
    // Bootstrap validation
    const forms = document.querySelectorAll(".needs-validation");
    forms.forEach((form) => {
      form.addEventListener(
        "submit",
        (event) => {
          if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
          }
          form.classList.add("was-validated");
        },
        false
      );
    });
  }

  setupFileUploads() {
    // Design files
    const designInput = document.getElementById("designFiles");
    const designArea = document.getElementById("designUploadArea");
    const designList = document.getElementById("designFileList");

    if (designInput && designArea) {
      designInput.addEventListener("change", (e) => {
        this.handleDesignFiles(e.target.files);
      });

      designArea.addEventListener("click", () => {
        designInput.click();
      });
    }

    // Payment proof
    const paymentInput = document.getElementById("paymentProof");
    const paymentArea = document.getElementById("paymentUploadArea");
    const paymentPreview = document.getElementById("paymentFilePreview");

    if (paymentInput && paymentArea) {
      paymentInput.addEventListener("change", (e) => {
        this.handlePaymentProof(e.target.files[0]);
      });

      paymentArea.addEventListener("click", () => {
        paymentInput.click();
      });
    }
  }

  setupPaymentSelection() {
    const paymentOptions = document.querySelectorAll(".winter-payment-option");

    paymentOptions.forEach((option) => {
      option.addEventListener("click", () => {
        // Remove active class from all options
        paymentOptions.forEach((opt) => {
          opt.classList.remove("active");
        });

        // Add active class to clicked option
        option.classList.add("active");

        // Check the radio input
        const radio = option.querySelector('input[type="radio"]');
        if (radio) {
          radio.checked = true;
        }
      });
    });
  }

  setupDragAndDrop() {
    const designArea = document.getElementById("designUploadArea");
    const paymentArea = document.getElementById("paymentUploadArea");

    [designArea, paymentArea].forEach((area) => {
      if (!area) return;

      area.addEventListener("dragover", (e) => {
        e.preventDefault();
        area.classList.add("dragover");
      });

      area.addEventListener("dragleave", (e) => {
        e.preventDefault();
        area.classList.remove("dragover");
      });

      area.addEventListener("drop", (e) => {
        e.preventDefault();
        area.classList.remove("dragover");

        const files = e.dataTransfer.files;

        if (area.id === "designUploadArea") {
          document.getElementById("designFiles").files = files;
          this.handleDesignFiles(files);
        } else {
          if (files.length > 0) {
            document.getElementById("paymentProof").files = files;
            this.handlePaymentProof(files[0]);
          }
        }
      });
    });
  }

  setupPhoneFormatting() {
    const phoneInput = document.querySelector('input[name="customer_phone"]');

    if (phoneInput) {
      phoneInput.addEventListener("input", (e) => {
        let value = e.target.value.replace(/\D/g, "");

        // Format: 0812-3456-7890
        if (value.length > 4 && value.length <= 8) {
          value = value.replace(/(\d{4})(\d{1,4})/, "$1-$2");
        } else if (value.length > 8) {
          value = value.replace(/(\d{4})(\d{4})(\d{1,5})/, "$1-$2-$3");
        }

        e.target.value = value;
      });
    }
  }

  handleDesignFiles(files) {
    const fileList = document.getElementById("designFileList");
    if (!fileList) return;

    fileList.innerHTML = "";

    if (files.length === 0) {
      fileList.innerHTML =
        '<p class="text-muted text-center">No files selected</p>';
      return;
    }

    const container = document.createElement("div");
    container.className = "winter-file-list";

    Array.from(files).forEach((file, index) => {
      if (
        this.validateFile(
          file,
          ["jpg", "jpeg", "png", "pdf", "ai", "psd", "doc", "docx"],
          10
        )
      ) {
        const fileItem = this.createFileItem(file, index);
        container.appendChild(fileItem);
      } else {
        this.showError(
          `File ${file.name} tidak valid (maks 10MB, format: JPG, PNG, PDF, AI, PSD, DOC, DOCX)`
        );
      }
    });

    fileList.appendChild(container);
  }

  handlePaymentProof(file) {
    const preview = document.getElementById("paymentFilePreview");
    if (!preview) return;

    if (!this.validateFile(file, ["jpg", "jpeg", "png", "pdf"], 5)) {
      this.showError(
        "File bukti pembayaran tidak valid (maks 5MB, format: JPG, PNG, PDF)"
      );
      document.getElementById("paymentProof").value = "";
      return;
    }

    const reader = new FileReader();

    reader.onload = (e) => {
      preview.innerHTML = `
                <div class="winter-file-preview winter-card-frost">
                    <div class="preview-content">
                        ${
                          file.type.startsWith("image/")
                            ? `<img src="${e.target.result}" alt="Preview" class="preview-image winter-image">`
                            : `<div class="preview-icon">
                                <i class="fas fa-file-pdf fa-3x text-danger"></i>
                            </div>`
                        }
                        <div class="preview-info">
                            <h6 class="mb-1">${file.name}</h6>
                            <small class="text-muted">${this.formatFileSize(
                              file.size
                            )}</small>
                            <button type="button" class="winter-btn winter-btn-danger btn-sm mt-2" onclick="this.removePaymentProof()">
                                <i class="fas fa-times me-1"></i>Hapus
                            </button>
                        </div>
                    </div>
                </div>
            `;
    };

    reader.readAsDataURL(file);
  }

  createFileItem(file, index) {
    const div = document.createElement("div");
    div.className = "winter-file-item";
    div.innerHTML = `
            <div class="file-icon">
                <i class="fas ${this.getFileIcon(file.name)}"></i>
            </div>
            <div class="file-details">
                <div class="file-name">${file.name}</div>
                <div class="file-size">${this.formatFileSize(file.size)}</div>
            </div>
            <button type="button" class="file-remove" onclick="window.winterCheckout.removeFile(${index})">
                <i class="fas fa-times"></i>
            </button>
        `;
    return div;
  }

  getFileIcon(filename) {
    const ext = filename.split(".").pop().toLowerCase();
    const icons = {
      pdf: "fa-file-pdf text-danger",
      jpg: "fa-file-image text-warning",
      jpeg: "fa-file-image text-warning",
      png: "fa-file-image text-warning",
      ai: "fa-file-alt text-primary",
      psd: "fa-file-image text-info",
      doc: "fa-file-word text-primary",
      docx: "fa-file-word text-primary",
    };
    return icons[ext] || "fa-file text-muted";
  }

  formatFileSize(bytes) {
    if (bytes === 0) return "0 Bytes";
    const k = 1024;
    const sizes = ["Bytes", "KB", "MB", "GB"];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + " " + sizes[i];
  }

  validateFile(file, allowedExtensions, maxSizeMB) {
    const extension = file.name.split(".").pop().toLowerCase();
    const sizeValid = file.size <= maxSizeMB * 1024 * 1024;
    const typeValid = allowedExtensions.includes(extension);

    return sizeValid && typeValid;
  }

  validateField(field) {
    if (field.hasAttribute("required") && !field.value.trim()) {
      this.markInvalid(field, "Field ini wajib diisi");
      return false;
    }

    // Special validations
    if (field.name === "customer_phone") {
      const phone = field.value.replace(/\D/g, "");
      if (phone.length < 10 || phone.length > 13) {
        this.markInvalid(field, "Nomor telepon harus 10-13 digit");
        return false;
      }
    }

    if (field.type === "email" && field.value.trim()) {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(field.value)) {
        this.markInvalid(field, "Format email tidak valid");
        return false;
      }
    }

    this.markValid(field);
    return true;
  }

  markInvalid(field, message) {
    field.classList.add("is-invalid");
    field.classList.remove("is-valid");

    // Remove existing feedback
    const existingFeedback =
      field.parentNode.querySelector(".invalid-feedback");
    if (existingFeedback) existingFeedback.remove();

    // Add feedback
    const feedback = document.createElement("div");
    feedback.className = "invalid-feedback winter-invalid-feedback";
    feedback.textContent = message;
    field.parentNode.appendChild(feedback);
  }

  markValid(field) {
    field.classList.remove("is-invalid");
    field.classList.add("is-valid");

    // Remove feedback
    const feedback = field.parentNode.querySelector(".invalid-feedback");
    if (feedback) feedback.remove();
  }

  async handleSubmit(e) {
    e.preventDefault();

    const form = document.getElementById("checkoutForm");
    if (!form) return;

    // Validate all fields
    let isValid = true;
    const requiredFields = form.querySelectorAll("[required]");

    requiredFields.forEach((field) => {
      if (!this.validateField(field)) {
        isValid = false;
      }
    });

    // Validate files
    const designFiles = document.getElementById("designFiles").files;
    const paymentProof = document.getElementById("paymentProof").files;

    if (designFiles.length === 0) {
      isValid = false;
      this.showError("Upload file desain");
    }

    if (paymentProof.length === 0) {
      isValid = false;
      this.showError("Upload bukti pembayaran");
    }

    // Validate payment method
    const paymentMethod = form.querySelector(
      'input[name="payment_method"]:checked'
    );
    if (!paymentMethod) {
      isValid = false;
      this.showError("Pilih metode pembayaran");
    }

    if (!isValid) {
      this.scrollToFirstError();
      return;
    }

    // Show loading animation
    this.showLoading();

    // Submit form after delay for animation
    setTimeout(() => {
      form.submit();
    }, 1500);
  }

  showError(message) {
    // Remove existing alerts
    const existingAlerts = document.querySelectorAll(
      ".winter-alert:not(.alert-dismissible)"
    );
    existingAlerts.forEach((alert) => alert.remove());

    // Create alert
    const alertDiv = document.createElement("div");
    alertDiv.className = "alert winter-alert winter-alert-danger mb-4";
    alertDiv.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle me-3"></i>
                <div>${message}</div>
            </div>
        `;

    // Insert at top
    const container = document.querySelector(".winter-checkout-container");
    if (container) {
      container.insertBefore(alertDiv, container.firstChild);

      // Auto remove
      setTimeout(() => {
        if (alertDiv.parentElement) {
          alertDiv.remove();
        }
      }, 5000);
    }
  }

  showLoading() {
    const loading = document.getElementById("winterLoading");
    if (loading) {
      loading.style.display = "flex";
    }
  }

  scrollToFirstError() {
    const firstError = document.querySelector(".is-invalid");
    if (firstError) {
      firstError.scrollIntoView({
        behavior: "smooth",
        block: "center",
      });

      // Add focus for accessibility
      firstError.focus();
    }
  }

  // Public methods for file removal
  removeFile(index) {
    const input = document.getElementById("designFiles");
    const dt = new DataTransfer();
    const files = input.files;

    for (let i = 0; i < files.length; i++) {
      if (i !== index) {
        dt.items.add(files[i]);
      }
    }

    input.files = dt.files;
    this.handleDesignFiles(input.files);
  }

  removePaymentProof() {
    const input = document.getElementById("paymentProof");
    input.value = "";
    const preview = document.getElementById("paymentFilePreview");
    if (preview) {
      preview.innerHTML = "";
    }
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  window.winterCheckout = new WinterCheckout();
});

// Prevent leaving page with unsaved data
window.addEventListener("beforeunload", function (e) {
  const form = document.getElementById("checkoutForm");
  if (!form) return;

  const formData = new FormData(form);
  let hasData = false;

  for (let value of formData.values()) {
    if (value && (typeof value === "string" ? value.trim() : true)) {
      hasData = true;
      break;
    }
  }

  if (hasData) {
    e.preventDefault();
    e.returnValue =
      "Anda memiliki data yang belum tersimpan. Yakin ingin meninggalkan halaman?";
  }
});

// Utility function for currency formatting
function formatCurrency(amount) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
  }).format(amount);
}

// Add keyboard shortcuts
document.addEventListener("keydown", (e) => {
  // Ctrl + Enter to submit form
  if (e.ctrlKey && e.key === "Enter") {
    const submitBtn = document.querySelector('button[type="submit"]');
    if (submitBtn) {
      submitBtn.click();
    }
  }

  // Escape to close modals/alerts
  if (e.key === "Escape") {
    const alerts = document.querySelectorAll(".alert-dismissible");
    alerts.forEach((alert) => {
      const closeBtn = alert.querySelector(".btn-close");
      if (closeBtn) closeBtn.click();
    });
  }
});
