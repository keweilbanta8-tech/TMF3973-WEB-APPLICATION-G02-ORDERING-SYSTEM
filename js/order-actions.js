
/**
 * UI-08: Order Management
 * Handles confirmation prompts for staff order actions.
 */

document.addEventListener('DOMContentLoaded', function () {

    /**
     * Confirm an order status update.
     *
     * The form must contain:
     * - order_id
     * - new_status
     */
    const statusForms = document.querySelectorAll(
        '.status-update-form'
    );

    statusForms.forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const statusField = form.querySelector(
                '[name="new_status"]'
            );

            if (!statusField) {
                return;
            }

            const selectedStatus = statusField.value;

            let confirmationMessage =
                'Are you sure you want to update this order status to "' +
                selectedStatus +
                '"?';

            // Provide a more explicit confirmation for cancellations.
            if (selectedStatus === 'Cancelled') {
                confirmationMessage =
                    'Are you sure you want to cancel this order? ' +
                    'This action cannot be reversed.';
            }

            if (!window.confirm(confirmationMessage)) {
                event.preventDefault();
            }

        });

    });


    /**
     * Confirm counter payment received.
     *
     * The form must use the class:
     * payment-received-form
     */
    const paymentForms = document.querySelectorAll(
        '.payment-received-form'
    );

    paymentForms.forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const confirmationMessage =
                'Confirm that the customer has paid at the counter?';

            if (!window.confirm(confirmationMessage)) {
                event.preventDefault();
            }

        });

    });

});
