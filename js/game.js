/**
 * manages shared game dialog interactions.
 * opens and closes native html dialog windows
 * using data attributes on interface controls.
 */

// open game dialogs
document.querySelectorAll('[data-open-dialog]').forEach(function(button){
    button.addEventListener('click', function(event){
        event.preventDefault();

        const dialog_id = button.dataset.openDialog;
        const dialog=document.getElementById(dialog_id);

        if (dialog  && !dialog.open){
            dialog.showModal();
        }
    });
});

// close game dialogs
document.querySelectorAll('[data-close-dialog]').forEach(function(button){
    button.addEventListener('click',function(){
        const dialog = button.closest('dialog');

        if (dialog){
            dialog.close();
        }
    });
});

// reopen a dialog after a successful form submission
const params = new URLSearchParams(window.location.search);
const selected_dialog = params.get('dialog');

const allowed_dialogs = [
    'character',
    'inventory',
    'skills',
    'settings'
];

if (allowed_dialogs.includes(selected_dialog)){
    const dialog = document.getElementById(selected_dialog + '-dialog');

    if (dialog && !dialog.open){
        dialog.showModal();
    }
}