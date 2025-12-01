// Additional functionality for incoming messages

// Auto-refresh messages every 30 seconds
setInterval(() => {
  if (document.visibilityState === "visible") {
    loadMessages();
  }
}, 30000);

// Keyboard shortcuts
document.addEventListener("keydown", function (e) {
  // Ctrl + R to refresh
  if (e.ctrlKey && e.key === "r") {
    e.preventDefault();
    refreshMessages();
  }

  // Escape to close modals
  if (e.key === "Escape") {
    const modals = document.querySelectorAll(".modal.show");
    modals.forEach((modal) => {
      bootstrap.Modal.getInstance(modal).hide();
    });
  }
});

// Search functionality
function searchMessages(query) {
  const filteredMessages = messages.filter(
    (message) =>
      message.name.toLowerCase().includes(query.toLowerCase()) ||
      message.email.toLowerCase().includes(query.toLowerCase()) ||
      message.subject.toLowerCase().includes(query.toLowerCase()) ||
      message.message.toLowerCase().includes(query.toLowerCase())
  );

  displayFilteredMessages(filteredMessages);
}

function displayFilteredMessages(filteredMessages) {
  const tbody = document.getElementById("messagesBody");
  tbody.innerHTML = "";

  if (filteredMessages.length === 0) {
    tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-4 text-muted">
                    <i class="fas fa-search fa-3x mb-3"></i>
                    <p>Tidak ada pesan yang sesuai dengan pencarian</p>
                </td>
            </tr>
        `;
    return;
  }

  filteredMessages.forEach((message) => {
    const messagePreview =
      message.message.length > 100
        ? message.message.substring(0, 100) + "..."
        : message.message;

    const row = document.createElement("tr");
    row.className = message.is_read ? "" : "table-active";
    row.innerHTML = `
            <td>
                <input type="checkbox" class="form-check-input message-checkbox" 
                       value="${message.id}" onchange="toggleMessageSelection(${
      message.id
    })">
            </td>
            <td>
                ${
                  message.is_read
                    ? '<span class="badge bg-success"><i class="fas fa-check"></i></span>'
                    : '<span class="badge badge-unread"><i class="fas fa-envelope"></i></span>'
                }
            </td>
            <td><strong>${escapeHtml(message.name)}</strong></td>
            <td>${escapeHtml(message.email)}</td>
            <td>${escapeHtml(message.subject)}</td>
            <td>${escapeHtml(messagePreview)}</td>
            <td>${formatDate(message.created_at)}</td>
            <td>
                <button class="btn btn-sm btn-outline-primary" onclick="viewMessage(${
                  message.id
                })">
                    <i class="fas fa-eye"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteMessage(${
                  message.id
                })">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
    tbody.appendChild(row);
  });
}

// Export messages to CSV
function exportToCSV() {
  const headers = ["Nama", "Email", "Subjek", "Pesan", "Status", "Tanggal"];
  const csvData = [headers.join(",")];

  messages.forEach((message) => {
    const row = [
      `"${message.name.replace(/"/g, '""')}"`,
      `"${message.email}"`,
      `"${message.subject.replace(/"/g, '""')}"`,
      `"${message.message.replace(/"/g, '""')}"`,
      `"${message.is_read ? "Sudah Dibaca" : "Belum Dibaca"}"`,
      `"${formatDate(message.created_at)}"`,
    ];
    csvData.push(row.join(","));
  });

  const csvContent = csvData.join("\n");
  const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
  const link = document.createElement("a");
  const url = URL.createObjectURL(blob);

  link.setAttribute("href", url);
  link.setAttribute(
    "download",
    `pesan-masuk-${new Date().toISOString().split("T")[0]}.csv`
  );
  link.style.visibility = "hidden";

  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

// Add search box to the page
function addSearchBox() {
  const searchBox = `
        <div class="row mb-3">
            <div class="col-md-6">
                <div class="input-group">
                    <input type="text" id="searchInput" class="form-control" placeholder="Cari pesan..." onkeyup="searchMessages(this.value)">
                    <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-outline-success" onclick="exportToCSV()">
                    <i class="fas fa-download me-2"></i>Export CSV
                </button>
            </div>
        </div>
    `;

  document
    .querySelector(".card-body")
    .insertAdjacentHTML("afterbegin", searchBox);
}

function clearSearch() {
  document.getElementById("searchInput").value = "";
  displayMessages();
}

// Initialize additional features when page loads
document.addEventListener("DOMContentLoaded", function () {
  addSearchBox();
});
