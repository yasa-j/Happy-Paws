document.addEventListener("DOMContentLoaded", function () {

    console.log("Happy Paws Medical Record Details loaded.");


    /* =====================================================
       MAIN TAB SWITCHING
       ===================================================== */

    const mainTabs = document.querySelectorAll(".records-tab");

    const mainPanels = document.querySelectorAll(
        ".records-tab-content"
    );

    mainTabs.forEach(function (tab) {

        tab.addEventListener("click", function () {

            const selectedTab = this.dataset.tab;

            mainTabs.forEach(function (item) {

                item.classList.remove("active");

                item.setAttribute("aria-selected", "false");

            });

            mainPanels.forEach(function (panel) {

                panel.classList.remove("active");

                panel.hidden = true;

            });

            this.classList.add("active");

            this.setAttribute("aria-selected", "true");

            const selectedPanel = document.querySelector(
                `[data-tab-content="${selectedTab}"]`
            );

            if (selectedPanel) {

                selectedPanel.hidden = false;

                selectedPanel.classList.add("active");

            }

        });

    });


    /* =====================================================
       VACCINATION SUB-TAB SWITCHING
       ===================================================== */

    const vaccineTabs = document.querySelectorAll(
        ".vaccination-subtab"
    );

    const vaccinePanels = document.querySelectorAll(
        ".vaccination-subtab-panel"
    );

    vaccineTabs.forEach(function (tab) {

        tab.addEventListener("click", function () {

            const selectedTab = this.dataset.vaccineTab;

            vaccineTabs.forEach(function (item) {

                item.classList.remove("active");

                item.setAttribute("aria-selected", "false");

            });

            vaccinePanels.forEach(function (panel) {

                panel.classList.remove("active");

                panel.hidden = true;

            });

            this.classList.add("active");

            this.setAttribute("aria-selected", "true");

            const selectedPanel = document.querySelector(
                `[data-vaccine-panel="${selectedTab}"]`
            );

            if (selectedPanel) {

                selectedPanel.hidden = false;

                selectedPanel.classList.add("active");

            }

        });

    });


    /* =====================================================
       EDIT PET
       ===================================================== */

    const editButton = document.getElementById(
        "edit-pet-button"
    );

    if (editButton) {

        editButton.addEventListener("click", function () {

            alert(
                "Pet information editing will be available here."
            );

        });

    }


    /* =====================================================
       ADD VACCINATION RECORD
       ===================================================== */

    const addVaccineButton = document.getElementById(
        "add-vaccine-button"
    );

    if (addVaccineButton) {

        addVaccineButton.addEventListener("click", function () {

            alert(
                "Add vaccination record form will open here."
            );

        });

    }


    /* =====================================================
       ADD MEDICATION
       ===================================================== */

    const addMedicationButton = document.getElementById(
        "add-medication-button"
    );

    if (addMedicationButton) {

        addMedicationButton.addEventListener("click", function () {

            alert(
                "Add medication form will open here."
            );

        });

    }


    /* =====================================================
       VIEW ALL TREATMENTS
       ===================================================== */

    const viewAllTreatments = document.getElementById(
        "view-all-treatments"
    );

    if (viewAllTreatments) {

        viewAllTreatments.addEventListener("click", function () {

            const treatmentItems = document.querySelectorAll(
                ".treatment-item"
            );

            treatmentItems.forEach(function (item) {

                item.classList.add("treatment-highlight");

            });

            setTimeout(function () {

                treatmentItems.forEach(function (item) {

                    item.classList.remove("treatment-highlight");

                });

            }, 1200);

        });

    }


    /* =====================================================
       SEARCH
       ===================================================== */

    const searchInput = document.querySelector(
        ".vet-search input"
    );

    if (searchInput) {

        searchInput.addEventListener("input", function () {

            const searchText = this.value
                .toLowerCase()
                .trim();

            const medicalContent = document.querySelector(
                ".medical-detail-content"
            );

            if (!medicalContent) {
                return;
            }

            const pageText = medicalContent.textContent.toLowerCase();

            if (
                searchText !== "" &&
                !pageText.includes(searchText)
            ) {

                console.log(
                    "No matching information found."
                );

            }

        });

    }

});