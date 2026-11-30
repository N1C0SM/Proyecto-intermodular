// ======================================================
// DASHBOARD CHARTS (VulnFollowUp)
// ======================================================

document.addEventListener("DOMContentLoaded", () => {
    const dataElement = document.getElementById("dashboard-data");
    let data = {};

    if (dataElement) {
        try {
            data = JSON.parse(dataElement.textContent || "{}");
        } catch (e) {
            console.error("Error al parsear datos del dashboard:", e);
        }
    }

    const severityLabels = data.severityLabels || [];
    const severityValues = data.severityValues || [];
    const severityColors = data.severityColors || [];

    const assetLabels = data.assetLabels || [];
    const assetValues = data.assetValues || [];

    // GRÁFICO DE SEVERIDAD
    const severityCanvas = document.getElementById("severityChart");
    if (severityCanvas && severityValues.length > 0 && typeof Chart !== "undefined") {
        new Chart(severityCanvas, {
            type: "doughnut",
            data: {
                labels: severityLabels,
                datasets: [{
                    data: severityValues,
                    backgroundColor: severityColors,
                    borderWidth: 0,
                    spacing: 3,
                    hoverOffset: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "67%",
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }

    // GRÁFICO DE ACTIVOS
    const assetCanvas = document.getElementById("assetChart");
    if (assetCanvas && assetValues.length > 0 && typeof Chart !== "undefined") {
        new Chart(assetCanvas, {
            type: "doughnut",
            data: {
                labels: assetLabels,
                datasets: [{
                    data: assetValues,
                    backgroundColor: [
                        "#5015e8",
                        "#4788ed",
                        "#55cf7b",
                        "#fb923c",
                        "#facc15",
                        "#c084fc"
                    ],
                    borderWidth: 0,
                    spacing: 3,
                    hoverOffset: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "67%",
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
});
