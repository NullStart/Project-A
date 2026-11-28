/**
 * updates monster skill weights and their relative shares.
 * highlights assigned skills and validates submitted weights.
 */

const rows = document.querySelectorAll('.skill_row');

const skillCount = document.getElementById('skill_count');
const totalWeight = document.getElementById('total_weight');
const skillWarning = document.getElementById('skill_warning');
const saveButton = document.getElementById('save_button');

function updateMonsterSkills(){
    let skill_count = 0;
    let total_weight = 0;
    let valid = true;

    // calculate total skill weight
    rows.forEach(row => {
        const input = row.querySelector('.use_weight');
        const weight = Number(input.value);

        if (!input.validity.valid){
            valid = false;
        }
        else if (weight > 0){
            skill_count++;
            total_weight += weight;
        }
    });

    // update skill weight shares
    rows.forEach(row => {
        const input = row.querySelector('.use_weight');
        const probability_cell = row.querySelector('.skill_probability');

        const weight = input.validity.valid ? Number(input.value) : 0;

        const probability = total_weight > 0
            ? weight / total_weight * 100
            : 0;

        probability_cell.textContent = probability.toFixed(2) + '%';

        // highlight assigned skills
        if (weight > 0){
            row.style.backgroundColor = '#e8f5e9';
        }
        else {
            row.style.backgroundColor = '';
        }
    });

    // update skill summary
    skillCount.textContent = skill_count;
    totalWeight.textContent = total_weight;

    // prevent saving invalid weights
    skillWarning.hidden = valid;
    saveButton.disabled = !valid;
}

rows.forEach(row => {
    const input = row.querySelector('.use_weight');

    input.addEventListener('input', updateMonsterSkills);
});

updateMonsterSkills();