/**
 * Modal Helper for replacing native alerts and confirms with SweetAlert2.
 * Allows for a consistent, designed look across the application.
 */

const ModalHelper = {
    /**
     * Shows a confirmation modal
     * @param {string} message - The message to display
     * @param {function} onConfirm - Callback function if user clicks Confirm
     * @param {function} onCancel - Callback function if user clicks Cancel (optional)
     * @param {string} confirmText - Text for confirm button (default: "OK")
     * @param {string} cancelText - Text for cancel button (default: "Cancel")
     */
    showConfirm: function (message, onConfirm, onCancel = null, confirmText = 'OK', cancelText = 'Cancel') {
        Swal.fire({
            title: 'Confirmation',
            text: message,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                if (onConfirm) onConfirm();
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                if (onCancel) onCancel();
            }
        });
    },

    /**
     * Shows an alert modal
     * @param {string} message - The message to display
     * @param {function} onClose - Callback function when closed (optional)
     */
    showAlert: function (message, onClose = null) {
        Swal.fire({
            title: 'Alert',
            text: message,
            icon: 'info',
            confirmButtonColor: '#28a745',
            confirmButtonText: 'OK'
        }).then(() => {
            if (onClose) onClose();
        });
    },

    /**
     * Shows a success modal
     */
    showSuccess: function (message, onClose = null) {
        Swal.fire({
            title: 'Success',
            text: message,
            icon: 'success',
            confirmButtonColor: '#28a745',
            confirmButtonText: 'OK',
            timer: 2000
        }).then(() => {
            if (onClose) onClose();
        });
    },

    /**
     * Shows an error modal
     */
    showError: function (message, onClose = null) {
        Swal.fire({
            title: 'Error',
            text: message,
            icon: 'error',
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Close'
        }).then(() => {
            if (onClose) onClose();
        });
    }
};

window.ModalHelper = ModalHelper;

// Override Dropzone.confirm to use ModalHelper if Dropzone is loaded
if (typeof Dropzone !== 'undefined') {
    Dropzone.confirm = function (question, accepted, rejected) {
        ModalHelper.showConfirm(question, accepted, rejected);
    };
}
