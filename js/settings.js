/**
 * updates automatic potion threshold displays.
 * shows the selected percentage or disabled status.
 */

function updatePotionPercent(slider, output){
    const value = Number(slider.value);
    output.textContent = value === 0 ? 'OFF' : value + '%';
}

const hp_slider = document.getElementById('auto-hp-percent');
const mp_slider = document.getElementById('auto-mp-percent');

const hp_output = document.getElementById('hp-percent-value');
const mp_output = document.getElementById('mp-percent-value');

if (hp_slider && hp_output){
    updatePotionPercent(hp_slider, hp_output);

    hp_slider.addEventListener('input', function(){
        updatePotionPercent(hp_slider, hp_output);
    });
}

if (mp_slider && mp_output){
    updatePotionPercent(mp_slider, mp_output);

    mp_slider.addEventListener('input', function(){
        updatePotionPercent(mp_slider, mp_output);
    });
}