/**
 * manages popup windows on the world map.
 * opens the selected npc interaction window
 * and handles returning to the current town.
 */

const npc_dialog = document.getElementById('npc-dialog');

if (npc_dialog){
    npc_dialog.showModal();

    // return to the selected town when pressing escape
    npc_dialog.addEventListener('cancel', function(event){
        event.preventDefault();

        const close_link = npc_dialog.querySelector('.dialog-header a');

        if (close_link){
            window.location.href = close_link.href;
        }
    });
}