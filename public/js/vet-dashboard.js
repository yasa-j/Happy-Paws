document.addEventListener("DOMContentLoaded", function () {

    console.log("Happy Paws Vet Dashboard loaded.");

    // --------------------------------------------------
    // Dashboard Search
    // --------------------------------------------------

    const searchInput = document.querySelector(".vet-search input");

    if (searchInput) {

        searchInput.addEventListener("input", function () {

            const searchText = this.value.toLowerCase().trim();

            const scheduleRows = document.querySelectorAll(".schedule-row");

            scheduleRows.forEach(function (row) {

                const text = row.textContent.toLowerCase();

                row.style.display = text.includes(searchText) ? "" : "none";

            });

        });

    }


    // --------------------------------------------------
    // Weekly Schedule Bar Chart
    // --------------------------------------------------

    const weeklyCanvas = document.getElementById("weeklyScheduleChart");

    if (!weeklyCanvas) {
        console.error("Weekly Schedule canvas not found.");
        return;
    }

    // Check whether Chart.js is loaded

    if (typeof Chart === "undefined") {
        console.error("Chart.js is not loaded. Check the script inclusion in dashboard.php.");
        return;
    }

    // Get weekly appointment counts from PHP

    const weeklyCounts = window.weeklyScheduleData || [0, 0, 0, 0, 0, 0, 0];

    console.log("Weekly appointment data:", weeklyCounts);

    // Get Monday of the current week

    const today = new Date();

    const monday = new Date(
        today.getFullYear(),
        today.getMonth(),
        today.getDate()
    );

    const dayOfWeek = monday.getDay();

    const difference = dayOfWeek === 0 ? -6 : 1 - dayOfWeek;

    monday.setDate(monday.getDate() + difference);

    const dayNames = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

    const weeklyLabels = [];

    // Generate Monday to Sunday labels

    for (let i = 0; i < 7; i++) {

        const currentDate = new Date(monday);

        currentDate.setDate(monday.getDate() + i);

        const dateLabel = currentDate.toLocaleDateString("en-US", {
            month: "short",
            day: "2-digit"
        });

        weeklyLabels.push([
            dayNames[i],
            dateLabel
        ]);

    }


    // Create Weekly Schedule Chart

    new Chart(weeklyCanvas, {

        type: "bar",

        data: {

            labels: weeklyLabels,

            datasets: [{

                label: "Appointments",

                data: weeklyCounts,

                backgroundColor: [
                    "#08796F",
                    "#48B99E",
                    "#08796F",
                    "#08796F",
                    "#08796F",
                    "#48B99E",
                    "#B9EAD8"
                ],

                borderRadius: 5,

                borderSkipped: false,

                barThickness: 23

            }]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            plugins: {

                legend: {
                    display: false
                },

                tooltip: {

                    callbacks: {

                        label: function (context) {
                            return context.raw + " appointments";
                        }

                    }

                }

            },

            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0,
                        stepSize: 1
                    },

                    grid: {
                        color: "#edf1f0"
                    }

                },

                x: {

                    grid: {
                        display: false
                    },

                    ticks: {
                        color: "#34464a",
                        font: {
                            size: 10
                        }

                    }

                }

            }

        }

    });

    console.log("Weekly Schedule chart initialized.");

});