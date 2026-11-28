/**
 * updates class skill assignment information.
 * highlights assigned skills and validates required levels.
 */

const rows = document.querySelectorAll('.skill_row');

const skillCount = document.getElementById('skill_count');
const skillWarning = document.getElementById('skill_warning');
const saveButton = document.getElementById('save_button');

function updateClassSkills(){
    let skill_count = 0;
    let valid = true;

    rows.forEach(row => {
        const input = row.querySelector('.required_level');
        const status = row.querySelector('.skill_status');
        const required_level = Number(input.value);

        // validate required level
        if (!input.validity.valid){
            valid = false;
            status.textContent = 'Invalid';
            row.style.backgroundColor = '';
        }
        else if (required_level > 0){
            skill_count++;

            status.textContent = 'Assigned';
            row.style.backgroundColor = '#e8f5e9';
        }
        else {
            status.textContent = 'Not Assigned';
            row.style.backgroundColor = '';
        }
    });

    // update skill summary
    skillCount.textContent = skill_count;

    // prevent saving invalid skill levels
    skillWarning.hidden = valid;
    saveButton.disabled = !valid;
}

rows.forEach(row => {
    const input = row.querySelector('.required_level');

    input.addEventListener('input', updateClassSkills);
});

updateClassSkills();