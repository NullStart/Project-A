/**
 * updates monster drop information and validates quantity ranges.
 * highlights items that are currently included in the drop table.
 */

const rows = document.querySelectorAll('.drop_row');

const dropCount = document.getElementById('drop_count');
const dropWarning = document.getElementById('drop_warning');
const saveButton = document.getElementById('save_button');

function updateDropSettings(){
    let drop_count = 0;
    let valid = true;

    rows.forEach(row => {
        const chance = row.querySelector('.drop_chance');
        const min = row.querySelector('.min_quantity');
        const max = row.querySelector('.max_quantity');

        const chance_value = Number(chance.value);
        const min_value = Number(min.value);
        const max_value = Number(max.value);

        // reset quantity validation
        max.setCustomValidity('');

        // validate quantity range
        if (max_value < min_value){
            max.setCustomValidity(
                'Maximum quantity cannot be less than minimum quantity.'
            );
        }

        // count active drop items
        if (chance_value > 0){
            drop_count++;
            row.style.backgroundColor = '#e8f5e9';
        }
        else {
            row.style.backgroundColor = '';
        }

        // validate form values
        if (!chance.validity.valid ||
            !min.validity.valid ||
            !max.validity.valid){

            valid = false;
        }
    });

    // update drop summary
    dropCount.textContent = drop_count;

    // prevent saving invalid drop settings
    dropWarning.hidden = valid;
    saveButton.disabled = !valid;
}

rows.forEach(row => {
    const inputs = row.querySelectorAll('input');

    inputs.forEach(input => {
        input.addEventListener('input', updateDropSettings);
    });
});

updateDropSettings();