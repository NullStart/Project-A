/**
 * automatically updates adventure progress through the battle API.
 * displays character stats, enemies, combat logs, and rewards
 * without reloading the entire page.
 */

const UPDATE_INTERVAL = 1000;

const battleForm = document.getElementById('battle-update-form');

let updateTimer = null;
let updating = false;
let stopped = false;

// update page and dialog text elements
function setText(id, value){
    const element = document.getElementById(id);
    const dialog_element = document.getElementById('dialog-' + id);

    if (element){
        element.textContent = value;
    }

    if (dialog_element){
        dialog_element.textContent = value;
    }
}

/**
 * requests the latest battle state from the server.
 * schedules the next update only after the current request finishes.
 */
async function updateBattle(){
    if (!battleForm || updating || stopped){
        return;
    }

    updating = true;

    try {
        const response = await fetch('actions/battle_update.php', {
            method: 'POST',
            body: new FormData(battleForm)
        });

        const data = await response.json();

        if (!response.ok || !data.success){
            throw new Error(data.message || 'Battle update failed.');
        }

        updatePlayer(data.player);
        updateInventory(data.inventory);
        updatePotionQuantities(data.potions);
        updateSkillQueue(data.skill_queue);
        updateEnemies(data.enemies, data.status);
        updateBattleLogs(data.logs);
        updateSummary(data.last_summary);

        setText('adventure-status', data.status);
        setText('total-kills', data.total_kills);
        setText('total-battles', data.total_battles);
        setText('battle-update-status', 'Auto refresh active.');

        if (data.status !== 'active'){
            stopped = true;
            setText('battle-update-status', 'Adventure ended.');

            window.location.reload();
        }

    } catch (error){
        stopped = true;

        setText('battle-update-status', error.message);

        console.error(error);

    } finally {
        updating = false;

        if (!stopped){
            updateTimer = setTimeout(updateBattle, UPDATE_INTERVAL);
        }
    }
}

// update character information
function updatePlayer(player){
    setText('player-level', player.level);
    setText('player-exp', player.exp);
    setText('player-gold', player.gold);
    setText('inventory-player-gold', player.gold);
    setText('player-sp', player.sp);
    setText('skills-player-sp', player.sp);

    setText('player-hp', player.current_hp);
    setText('player-max-hp', player.max_hp);

    setText('player-mp', player.current_mp);
    setText('player-max-mp', player.max_mp);

    setText('player-attack', player.attack);
    setText('player-defense', player.defense);
    setText('player-speed', player.speed);
    updateBar('player-hp-bar', player.current_hp, player.max_hp);
    updateBar('player-mp-bar', player.current_mp, player.max_mp);
}

// update current encounter
// update current encounter
function updateEnemies(enemies, status){
    const container = document.getElementById('battle-enemies');

    container.replaceChildren();

    if (enemies.length === 0){
        const message = document.createElement('p');

        message.textContent = status === 'active'
            ? 'Waiting for next encounter.'
            : 'No active battle.';

        container.appendChild(message);
        return;
    }

    for (const enemy of enemies){
        const element = document.createElement('div');
        element.className = 'battle-enemy';

        if (enemy.current_hp <= 0){
            element.classList.add('defeated');
        }

        const image = document.createElement('img');

        image.src = enemy.sprite;
        image.alt = enemy.name;
        image.width = 40;

        const name = document.createElement('p');
        name.className = 'enemy-name';
        name.textContent = `${enemy.name} #${enemy.id}`;

        const info = document.createElement('p');
        info.className = 'enemy-hp';
        info.textContent = `HP: ${enemy.current_hp} / ${enemy.max_hp}`;

        const hpBar = document.createElement('progress');

        hpBar.className = 'hp-bar';
        hpBar.max = Math.max(1, enemy.max_hp);
        hpBar.value = enemy.current_hp;

        const mana = document.createElement('p');
        mana.textContent = `MP: ${enemy.current_mp} / ${enemy.max_mp}`;

        element.appendChild(image);
        element.appendChild(name);
        element.appendChild(info);
        element.appendChild(hpBar);
        element.appendChild(mana);

        if (enemy.casting){
            const casting = document.createElement('p');

            casting.textContent = `Casting: ${enemy.casting}`;

            element.appendChild(casting);
        }

        container.appendChild(element);
    }
}

// display recent combat events
function updateBattleLogs(logs){
    const container = document.getElementById('battle-log');

    const atBottom =
        container.scrollHeight -
        container.scrollTop -
        container.clientHeight < 30;

    container.replaceChildren();

    if (logs.length === 0){
        const message = document.createElement('p');
        message.textContent = 'No combat events yet.';

        container.appendChild(message);

        return;
    }

    for (const log of logs){
        const element = document.createElement('p');

        element.className = 'log-' + log.type;

        const time = Number(log.time).toFixed(2);

        element.textContent = `[${time}s] ${log.message}`;

        container.appendChild(element);
    }

    if (atBottom){
        container.scrollTop = container.scrollHeight;
    }
}

// display extended adventure settlement
function updateSummary(summary){
    const container = document.getElementById('settlement-summary');

    if (!summary){
        container.hidden = true;
        return;
    }

    container.hidden = false;

    setText('summary-time', Math.round(summary.elapsed_time));
    setText('summary-kills', summary.kills);
    setText('summary-battles', summary.battles);
    setText('summary-exp', summary.exp);
    setText('summary-gold', summary.gold);

    const items = document.getElementById('summary-items');

    items.replaceChildren();

    for (const item of summary.items){
        const element = document.createElement('li');

        element.textContent = `${item.name} x${item.quantity}`;

        items.appendChild(element);
    }
}

// start automatic updates during active adventures
if (battleForm){
    updateTimer = setTimeout(updateBattle, UPDATE_INTERVAL);

    battleForm.addEventListener('submit', function(){
        stopped = true;
        clearTimeout(updateTimer);
    });
}

// stop updates when leaving the page
window.addEventListener('pagehide', function(){
    stopped = true;
    clearTimeout(updateTimer);
});

// update a status bar
function updateBar(id, value, max){
    const bar = document.getElementById(id);

    if (bar){
        bar.max = Math.max(1, max);
        bar.value = value;
    }
}
// render the saved queue and the current casting state
function updateSkillQueue(queue){
    const container = document.getElementById('combat-skill-queue');
    if (!container || !queue){
        return;
    }
    container.replaceChildren();
    for (const slot of queue.slots){
        const box = document.createElement('div');
        box.className = 'combat-skill-slot' + (slot.next ? ' next-skill' : '');
        const title = document.createElement('p');
        title.textContent = `Slot ${slot.slot}${slot.next ? ' (Next)' : ''}`;
        box.appendChild(title);
        if (slot.icon){
            const image = document.createElement('img');
            image.src = slot.icon;
            image.alt = '';
            box.appendChild(image);
        }
        const name = document.createElement('p');
        name.textContent = slot.name + (slot.level ? ` Lv. ${slot.level}` : '');
        box.appendChild(name);
        if (slot.cooldown > 0){
            const cooldown = document.createElement('p');
            cooldown.textContent = `Cooldown: ${slot.cooldown}s`;
            box.appendChild(cooldown);
        }
        container.appendChild(box);
    }
    setText('player-casting', queue.casting ? `Casting: ${queue.casting}` : '');
}
/**
 * refreshes stackable inventory items after combat settlement.
 * updates existing quantities and displays newly acquired items
 * without reloading the adventure page.
 */

let previousInventory = null;

function updateInventory(items){
    const container = document.getElementById('inventory-items');

    if (!container || !Array.isArray(items)){
        return;
    }

    const currentInventory = JSON.stringify(items);

    if (currentInventory === previousInventory){
        return;
    }

    previousInventory = currentInventory;

    container.replaceChildren();

    if (items.length === 0){
        const message = document.createElement('p');

        message.className = 'inventory-empty';
        message.textContent = 'No items available.';

        container.appendChild(message);
        return;
    }

    for (const item of items){
        const element = document.createElement('div');

        element.className = 'inventory-item';
        element.title = item.description || '';

        const image = document.createElement('img');

        image.src = item.image;
        image.alt = item.name;

        const name = document.createElement('span');

        name.className = 'inventory-item-name';
        name.textContent = item.name;

        const quantity = document.createElement('span');

        quantity.className = 'inventory-quantity';
        quantity.textContent = 'x' + item.quantity;

        element.appendChild(image);
        element.appendChild(name);
        element.appendChild(quantity);

        container.appendChild(element);
    }
}

// update available potion quantities
function updatePotionQuantities(potions){
    if (!potions){
        return;
    }

    setText('player-hp-potions', potions.hp);
    setText('player-mp-potions', potions.mp);
}