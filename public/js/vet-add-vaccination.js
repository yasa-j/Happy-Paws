document.addEventListener("DOMContentLoaded", function () {

    const form = document.getElementById("vaccination-form");

    const vaccineSelect = document.getElementById("vaccine_id");

    const otherGroup = document.getElementById("other-vaccine-group");

    const otherInput = document.getElementById("other_vaccine_name");

    const catalogTypeGroup = document.getElementById("catalog-type-group");

    const manualTypeGroup = document.getElementById("manual-type-group");

    const vaccineType = document.getElementById("vaccination_type");

    const vaccineTypeDisplay = document.getElementById("vaccination_type_display");

    const manualType = document.getElementById("manual_vaccination_type");

    const doseNumber = document.getElementById("dose_number");

    const dateGiven = document.getElementById("date_given");

    const nextDueDate = document.getElementById("next_due_date");

    const notes = document.getElementById("notes");

    const notesCounter = document.getElementById("notes-counter");


    // =========================================
    // VACCINE SELECTION
    // =========================================

    function updateVaccineSelection() {

        const isManual = vaccineSelect.value === "other";

        if (isManual) {

            otherGroup.hidden = false;

            otherInput.disabled = false;

            otherInput.required = true;

            catalogTypeGroup.hidden = true;

            manualTypeGroup.hidden = false;

            manualType.disabled = false;

            manualType.required = true;

            vaccineType.value = "";

            vaccineTypeDisplay.value = "";

            nextDueDate.readOnly = false;

            doseNumber.readOnly = false;

        } else {

            otherGroup.hidden = true;

            otherInput.disabled = true;

            otherInput.required = false;

            otherInput.value = "";

            catalogTypeGroup.hidden = false;

            manualTypeGroup.hidden = true;

            manualType.disabled = true;

            manualType.required = false;

            const option =
                vaccineSelect.options[vaccineSelect.selectedIndex];

            const category = option.dataset.category || "";

            vaccineType.value = category;

            vaccineTypeDisplay.value = category;

            nextDueDate.readOnly = false;

            doseNumber.readOnly = true;

        }

    }


    vaccineSelect.addEventListener(
        "change",
        updateVaccineSelection
    );


    updateVaccineSelection();


    // =========================================
    // MANUAL VACCINE TYPE
    // =========================================

    manualType.addEventListener("change", function () {

        vaccineType.value = this.value;

    });


    // =========================================
    // DATE DEFAULT
    // =========================================

    if (!dateGiven.value) {

        const today = new Date();

        const year = today.getFullYear();

        const month =
            String(today.getMonth() + 1).padStart(2, "0");

        const day =
            String(today.getDate()).padStart(2, "0");

        dateGiven.value = `${year}-${month}-${day}`;

    }


    // =========================================
    // NOTES COUNTER
    // =========================================

    if (notes && notesCounter) {

        notes.addEventListener("input", function () {

            notesCounter.textContent =
                `${this.value.length}/500`;

        });

    }


    // =========================================
    // FORM VALIDATION
    // =========================================

    form.addEventListener("submit", function (event) {

        if (!vaccineSelect.value) {

            event.preventDefault();

            alert("Please select a vaccine.");

            return;

        }

        if (
            vaccineSelect.value === "other" &&
            !otherInput.value.trim()
        ) {

            event.preventDefault();

            alert("Please enter the vaccine name.");

            otherInput.focus();

            return;

        }

        if (
            vaccineSelect.value === "other" &&
            !manualType.value
        ) {

            event.preventDefault();

            alert("Please select a vaccine type.");

            manualType.focus();

            return;

        }

        if (!doseNumber.value || Number(doseNumber.value) < 1) {

            event.preventDefault();

            alert("Please enter a valid dose number.");

            return;

        }

        if (!dateGiven.value) {

            event.preventDefault();

            alert("Please select the vaccination date.");

            return;

        }

        console.log("Submitting vaccination record.");

    });

});