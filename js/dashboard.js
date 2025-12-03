// Dashboard functionality - Sidebar enhancement
class EnhancedDashboard extends SoilMonitoringDashboard {
  constructor() {
    super();
    this.initSidebar();
  }

  initSidebar() {
    // Auto-collapse sidebar on mobile
    this.setupMobileSidebar();

    // Active menu highlighting
    this.highlightActiveMenu();

    // Sidebar hover effects
    this.setupSidebarHover();
  }

  setupMobileSidebar() {
    const sidebar = document.getElementById("sidebarMenu");
    const mainContent = document.querySelector(".main-content");

    // Close sidebar when clicking outside on mobile
    document.addEventListener("click", (e) => {
      if (window.innerWidth < 768 && sidebar.classList.contains("show")) {
        if (
          !sidebar.contains(e.target) &&
          !e.target.closest('[data-bs-target="#sidebarMenu"]')
        ) {
          const collapse = bootstrap.Collapse.getInstance(sidebar);
          collapse?.hide();
        }
      }
    });

    // Auto-expand on larger screens
    window.addEventListener("resize", () => {
      if (window.innerWidth >= 768) {
        sidebar.classList.add("show");
      }
    });
  }

  highlightActiveMenu() {
    const currentPage = window.location.pathname.split("/").pop();
    const menuItems = document.querySelectorAll(".sidebar-menu .nav-link");

    menuItems.forEach((item) => {
      const href = item.getAttribute("href");
      if (
        href === currentPage ||
        (currentPage === "" && href === "index.php")
      ) {
        item.classList.add("active");
      } else {
        item.classList.remove("active");
      }
    });
  }

  setupSidebarHover() {
    const menuItems = document.querySelectorAll(
      ".sidebar-menu .nav-link:not(.active)"
    );

    menuItems.forEach((item) => {
      item.addEventListener("mouseenter", () => {
        if (!item.classList.contains("active")) {
          item.style.transform = "translateX(8px)";
        }
      });

      item.addEventListener("mouseleave", () => {
        item.style.transform = "";
      });
    });
  }
}

// Initialize enhanced dashboard
document.addEventListener("DOMContentLoaded", () => {
  window.dashboard = new EnhancedDashboard();

  // Update sidebar stats periodically
  setInterval(() => this.updateSidebarStats(), 30000);
});

// Function to update sidebar stats
function updateSidebarStats() {
  fetch("api/get-sidebar-stats.php")
    .then((response) => response.json())
    .then((data) => {
      // Update active devices count
      const activeDevicesBadge = document.querySelector(
        ".sidebar .badge.bg-success"
      );
      if (activeDevicesBadge && data.active_devices !== undefined) {
        activeDevicesBadge.textContent = data.active_devices;
      }

      // Update today's measurements count
      const todayMeasurementsBadge = document.querySelector(
        ".sidebar .badge.bg-info"
      );
      if (todayMeasurementsBadge && data.today_measurements !== undefined) {
        todayMeasurementsBadge.textContent = data.today_measurements;
      }

      // Update system status numbers
      document
        .querySelectorAll(".quick-stats-card span.fw-bold")
        .forEach((span, index) => {
          if (index === 0 && data.total_devices !== undefined) {
            span.textContent = data.total_devices;
          } else if (index === 1 && data.active_devices !== undefined) {
            span.textContent = data.active_devices;
          } else if (index === 2 && data.total_locations !== undefined) {
            span.textContent = data.total_locations;
          } else if (index === 3 && data.today_measurements !== undefined) {
            span.textContent = data.today_measurements;
          }
        });
    })
    .catch((error) => console.error("Error updating sidebar stats:", error));
}

// Error handling for charts
function handleChartError(chartId, error) {
  console.error(`Error in ${chartId}:`, error);
  const canvas = document.getElementById(chartId);
  if (canvas) {
    const ctx = canvas.getContext("2d");
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = "#f8f9fa";
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = "#6c757d";
    ctx.textAlign = "center";
    ctx.font = "14px Arial";
    ctx.fillText(
      "Error loading chart data",
      canvas.width / 2,
      canvas.height / 2
    );
  }
}

// Check if data is valid before updating charts
function validateChartData(data) {
  if (!data || typeof data !== "object") return false;

  // Check if data has required structure
  if (data.charts) {
    const requiredCharts = [
      "device_status",
      "hourly",
      "ph_distribution",
      "quality",
    ];
    for (const chart of requiredCharts) {
      if (!data.charts[chart] || !Array.isArray(data.charts[chart].data)) {
        console.warn(`Missing or invalid data for chart: ${chart}`);
        return false;
      }
    }
  }

  return true;
}
