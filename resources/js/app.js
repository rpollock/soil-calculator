import './bootstrap';

const form = document.getElementById('soilForm');
const resultsPanel = document.getElementById('resultsPanel');
const errorBox = document.getElementById('errorBox');

const unitSelect = form.querySelector('select[name="unit"]');
const unitBadges = document.querySelectorAll('.unit-badge');

function setUnitBadges(unit) {
    unitBadges.forEach(b => b.textContent = unit);
}

unitSelect.addEventListener('change', (e) => {
    setUnitBadges(e.target.value);
});

setUnitBadges(unitSelect.value || 'meters');

// volumne conversion
function convertVolume(volumeM3, unit) {
    switch (unit) {
        case "feet":
            return volumeM3 * 35.3147; // m³ → ft³
        case "inches":
            return volumeM3 * 61023.7441; // m³ → in³
        default:
            return volumeM3; // meters
    }
}

function getVolumeUnitLabel(unit) {
    switch (unit) {
        case "feet":
            return "ft³";
        case "inches":
            return "in³";
        default:
            return "m³";
    }
}

// form submit handler
form.addEventListener('submit', async function (e) {
    e.preventDefault();
    errorBox.classList.add('d-none');
    resultsPanel.classList.add('d-none');

    const fd = new FormData(form);

    const calcBtn = document.getElementById('calculateBtn');
    const spinner = document.getElementById('calcSpinner');
    spinner.classList.remove('d-none');
    calcBtn.disabled = true;

    try {
        const res = await fetch(window.calculatorRoute, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: fd
        });

        const json = await res.json();
        spinner.classList.add('d-none');
        calcBtn.disabled = false;

        //erro handling
        if (!res.ok) {
            let errMsg = 'Please correct the errors:<br>';
            if (json.errors) {
                for (let k in json.errors) {
                    errMsg += '- ' + json.errors[k].join(', ') + '<br>';
                }
            } else if (json.error) {
                errMsg = json.error;
            }
            errorBox.innerHTML = errMsg;
            errorBox.classList.remove('d-none');
            return;
        }

        const volume = json.volumeM3 ?? 0;
        const liters = Math.round((volume * 1000) * 100) / 100;
        const cost = json.solution.totalCost?.toFixed(2) ?? '0.00';
        const wastage = json.solution.wastagePct ?? 0;
        const breakdown = json.solution.breakdown ?? [];

        //convert volume based on unit
        const selectedUnit = unitSelect.value;
        const convertedVolume = convertVolume(volume, selectedUnit);
        const unitLabel = getVolumeUnitLabel(selectedUnit);
        const niceVolume = Math.round(convertedVolume * 1000) / 1000;

        document.getElementById('displayVolume')
            .textContent = `${niceVolume} ${unitLabel}`;

        document.getElementById('displayLiters')
            .textContent = `${liters} L`;

        document.getElementById('displayCost')
            .textContent = `£${cost}`;

       // the bag breakdown
        const bagList = document.getElementById('displayBags');
        bagList.innerHTML = "";

        if (breakdown.length === 0) {
            bagList.textContent = '—';
        } else {
            breakdown.forEach(b => {
                const line = document.createElement('div');
                line.textContent = `${b.count} × ${b.weight}kg`;
                bagList.appendChild(line);
            });
        }

        document.getElementById('displayNote')
            .textContent = `${json.solution.note} · Wastage: ${wastage}%`;

        resultsPanel.classList.remove('d-none');

    } catch (err) {
        spinner.classList.add('d-none');
        calcBtn.disabled = false;

        errorBox.textContent = 'Unexpected error — please try again.';
        errorBox.classList.remove('d-none');
    }
});
