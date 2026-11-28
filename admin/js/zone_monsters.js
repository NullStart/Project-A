/**
 * calculates monster spawn probabilities from the current form values.
 * updates the spawn summary whenever a monster weight changes.
 */

const weights = document.querySelectorAll('.spawn_weight');
const probabilities = document.querySelectorAll('.spawn_probability');

const totalWeight = document.getElementById('total_weight');
const monsterCount = document.getElementById('monster_count');
const spawnWarning = document.getElementById('spawn_warning');
const saveButton = document.getElementById('save_button');

function updateSpawnProbabilities(){
    let total_weight = 0;
    let monster_count = 0;
    let valid = true;

    // calculate total weight
    weights.forEach(input => {
        const weight = Number(input.value);

        if (!input.validity.valid){
            valid = false;
        }

        if (weight > 0){
            total_weight += weight;
            monster_count++;
        }
    });

    // update individual probabilities
    weights.forEach((input, index) => {
        const weight = Math.max(0, Number(input.value) || 0);

        const probability = total_weight > 0
            ? weight / total_weight * 100
            : 0;

        probabilities[index].textContent = probability.toFixed(2) + '%';
    });

    // update spawn summary
    totalWeight.textContent = total_weight;
    monsterCount.textContent = monster_count;

    // prevent saving invalid spawn settings
    spawnWarning.hidden = total_weight > 0;
    saveButton.disabled = total_weight <= 0 || !valid;
}

weights.forEach(input => {
    input.addEventListener('input', updateSpawnProbabilities);
});

updateSpawnProbabilities();