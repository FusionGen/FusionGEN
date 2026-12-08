'use strict';

window.FusionGenAlerts = window.FusionGenAlerts || {};
window.FusionGenAlerts.show = async (type, message, title = '') => {
    if (typeof window.Swal?.fire !== 'function') {
        window.alert(message);

        return;
    }

    await window.Swal.fire({
        title,
        text: message,
        icon: type,
        buttonsStyling: false,
        customClass: {
            popup: 'fusiongen-swal',
            confirmButton: 'swal2-confirm fusiongen-swal__confirm',
        },
    });
};
