/*
* Welcome to your app's main JavaScript file!
*
* This file will be included onto the page via the importmap() Twig function,
* which should already be in your base.html.twig.
*/

import './styles/app.css';
// import './bootstrap.js';
import './confirmation-modal.js';
import './login.js';
import './register.js';
import './validation.js';
import './forms.js';

// Tooltip initialization
const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))

// Flatpick initialization
document.addEventListener('DOMContentLoaded', function() {
    flatpickr("#date", {
        dateFormat: "d. m. Y.",
        locale: "hr",
        altInput: true,
        altFormat: "d. m. Y.",
        disableMobile: true,
        onReady: function(selectedDates, dateStr, instance) {
            if (instance.altInput) {
                instance.altInput.id = 'date-display';
                instance.altInput.name = 'date-display';
                instance.altInput.classList.add('date-picker-display');
                instance.altInput.style.cursor = 'pointer';
            }
        }
    });
});

console.log('JS loaded!');