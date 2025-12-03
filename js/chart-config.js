// Initialize charts when page loads
document.addEventListener("DOMContentLoaded", function () {
  // Device Status Pie Chart
  const deviceStatusCtx = document
    .getElementById("deviceStatusChart")
    .getContext("2d");
  const deviceStatusChart = new Chart(deviceStatusCtx, {
    type: "doughnut",
    data: {
      labels: ["Active", "Inactive"],
      datasets: [
        {
          data: [3, 1], // Update with real data from API
          backgroundColor: ["#27ae60", "#e74c3c"],
          borderWidth: 2,
          borderColor: "#fff",
        },
      ],
    },
    options: {
      responsive: true,
      plugins: {
        legend: {
          position: "bottom",
        },
      },
    },
  });

  // Moisture & Temperature Line Chart
  const moistureTempCtx = document
    .getElementById("moistureTempChart")
    .getContext("2d");
  const moistureTempChart = new Chart(moistureTempCtx, {
    type: "line",
    data: {
      labels: ["00:00", "04:00", "08:00", "12:00", "16:00", "20:00"],
      datasets: [
        {
          label: "Moisture (%)",
          data: [45, 48, 52, 50, 47, 44],
          borderColor: "#3498db",
          backgroundColor: "rgba(52, 152, 219, 0.1)",
          tension: 1,
          fill: true,
        },
        {
          label: "Temperature (°C)",
          data: [28.5, 27.8, 29.1, 30.2, 29.8, 28.9],
          borderColor: "#e74c3c",
          backgroundColor: "rgba(231, 76, 60, 0.1)",
          tension: 1,
          fill: true,
        },
      ],
    },
    options: {
      responsive: true,
      plugins: {
        legend: {
          position: "top",
        },
      },
      scales: {
        y: {
          beginAtZero: false,
        },
      },
    },
  });

  // pH Distribution Chart
  const phDistributionCtx = document
    .getElementById("phDistributionChart")
    .getContext("2d");
  const phDistributionChart = new Chart(phDistributionCtx, {
    type: "bar",
    data: {
      labels: ["5.0-5.5", "5.5-6.0", "6.0-6.5", "6.5-7.0", "7.0-7.5"],
      datasets: [
        {
          label: "Number of Readings",
          data: [12, 25, 18, 30, 15],
          backgroundColor: "#9b59b6",
          borderColor: "#8e44ad",
          borderWidth: 1,
        },
      ],
    },
    options: {
      responsive: true,
      plugins: {
        legend: {
          display: false,
        },
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            stepSize: 5,
          },
        },
      },
    },
  });

  // Data Quality Chart
  const qualityCtx = document.getElementById("qualityChart").getContext("2d");
  const qualityChart = new Chart(qualityCtx, {
    type: "pie",
    data: {
      labels: ["Good", "Fair", "Poor"],
      datasets: [
        {
          data: [65, 25, 10],
          backgroundColor: ["#27ae60", "#f39c12", "#e74c3c"],
          borderWidth: 2,
          borderColor: "#fff",
        },
      ],
    },
    options: {
      responsive: true,
      plugins: {
        legend: {
          position: "bottom",
        },
        tooltip: {
          callbacks: {
            label: function (context) {
              return context.label + ": " + context.parsed + "%";
            },
          },
        },
      },
    },
  });

  // Fetch real data from API
  fetchMeasurementData();
});

// Function to fetch real measurement data
function fetchMeasurementData() {
  fetch("api/get-measurements.php?limit=24")
    .then((response) => response.json())
    .then((data) => {
      updateChartsWithRealData(data);
    })
    .catch((error) => console.error("Error fetching data:", error));
}

// Function to update charts with real data
function updateChartsWithRealData(data) {
  // Update your charts here with the real data
  console.log("Real data received:", data);
}
