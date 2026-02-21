/* School class form validation */
const schoolClassFormTemplate = document.querySelector('#school-class-form-template');

if (schoolClassFormTemplate) {
    const schoolClassForm = schoolClassFormTemplate.querySelector('#school-class-form');
    const nameInput = schoolClassForm.querySelector('input[id="add_new_school_class_form_name"]');

    if (nameInput) {
        // Disable browser's built-in validation
        nameInput.setAttribute('novalidate', true);

        // Add custom validation message
        nameInput.oninvalid = function(event) {
            event.target.setCustomValidity('');

            if (event.target.validity.valueMissing) {
                event.target.setCustomValidity('Molimo unesite naziv razreda');
            }
        };

        // Clear custom validation message on input
        nameInput.oninput = function(event) {
            event.target.setCustomValidity('');
        };
    }
}

/* Student form validation */
const studentFormTemplate = document.querySelector('#student-form-template');

if (studentFormTemplate) {
    const studentForm = studentFormTemplate.querySelector('#student-form');
    const firstNameInput = studentForm.querySelector('input[id="add_new_student_form_firstName"]');
    const lastNameInput = studentForm.querySelector('input[id="add_new_student_form_lastName"]');

    if (firstNameInput) {
        // Disable browser's built-in validation
        firstNameInput.setAttribute('novalidate', true);

        // Add custom validation message
        firstNameInput.oninvalid = function(event) {
            event.target.setCustomValidity('');

            if (event.target.validity.valueMissing) {
                event.target.setCustomValidity('Molimo unesite ime učenika');
            }
        };

        // Clear custom validation message on input
        firstNameInput.oninput = function(event) {
            event.target.setCustomValidity('');
        };
    }

    if (lastNameInput) {
        lastNameInput.setAttribute('novalidate', true);

        lastNameInput.oninvalid = function(event) {
            event.target.setCustomValidity('');

            if (event.target.validity.valueMissing) {
                event.target.setCustomValidity('Molimo unesite prezime učenika');
            }

        };

        lastNameInput.oninput = function(event) {
            event.target.setCustomValidity('');
        };
    }
}