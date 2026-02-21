/* Delete student confirmation modal */
const schoolClassTemplate = document.getElementById('school-class-template');

if (schoolClassTemplate) {
    const deleteStudentModal = document.getElementById('deleteStudentModal');

    deleteStudentModal.addEventListener('show.bs.modal', function (event) {
        const confirmDeleteButton = document.getElementById('confirmDeleteStudentButton');
        let button = event.relatedTarget;
        let studentId = button.getAttribute('data-student-id');

        confirmDeleteButton.href = confirmDeleteButton.dataset.url.replace('STUDENT_ID', studentId);
    });
}

/* Delete user confirmation modal */
const userManagementTemplate = document.getElementById('user-management-template');

if (userManagementTemplate) {
    const deleteUserModal = document.getElementById('deleteUserModal');

    deleteUserModal.addEventListener('show.bs.modal', function (event) {
        const confirmDeleteButton = document.getElementById('confirmDeleteUserButton');
        let button = event.relatedTarget;
        let userId = button.getAttribute('data-user-id');

        confirmDeleteButton.href = confirmDeleteButton.dataset.url.replace('USER_ID', userId);
    });
}

/* Attendance confirmation modal */
const attendanceTemplate = document.getElementById('attendance-template');

if (attendanceTemplate) {
    const form = document.getElementById('attendance-form');
    const studentNames = JSON.parse(document.getElementById('student-names').value);
    const snackCountInput = attendanceTemplate.querySelector('input[id="attendance_form_snackCount"]');

    if (snackCountInput) {
        const studentCount = snackCountInput.getAttribute('student-count');
        let reportValidity = false;

        // Disable browser's built-in validation
        snackCountInput.setAttribute('novalidate', true);

        // Add custom validation message
        snackCountInput.oninvalid = function(event) {
            event.target.setCustomValidity('');
    
            if (reportValidity) {
                event.target.setCustomValidity('Razred nema učenika');
            } else if (!event.target.validity.valid) {
                if (event.target.validity.valueMissing) {
                    event.target.setCustomValidity('Molimo unesite broj učenika');
                } else if (event.target.validity.rangeOverflow) {
                    const max = event.target.getAttribute('max');
                    event.target.setCustomValidity(`Broj učenika smije biti jednak ili manji od ${max}`);
                }
            }
        };

        // Clear custom validation message on input
        snackCountInput.oninput = function(event) {
            event.target.setCustomValidity('');
        };

        form.addEventListener('submit', function(event) {
            event.preventDefault();

            if (studentCount == 0) {
                reportValidity = true;
                snackCountInput.setCustomValidity('Razred nema učenika');
                snackCountInput.reportValidity();
            } else {
                // Gather form data
                const formData = new FormData(this);
                const snackCount = formData.get('attendance_form[snackCount]');
                let lunchStudents = [];

                formData.forEach((value, key) => {
                    if (key.startsWith('attendance_form[lunch_') && value === '1') {
                        const studentId = key.match(/\d+/)[0];
                        const studentName = studentNames[studentId];
                        lunchStudents.push(studentName);
                    }
                });

                document.getElementById('confirmationMessage').innerHTML = `
                    <p>Broj obroka za užinu: <b>${snackCount}</b></p>
                    <p>Učenici koji idu na ručak:</p>
                    <ul>
                        ${lunchStudents.map(student => `<li>${student}</li>`).join('')}
                    </ul>
                `;

                // Show the modal
                const confirmationModal = new bootstrap.Modal(document.getElementById('confirmationModal'));
                confirmationModal.show();

                // Handle the confirm button click
                document.getElementById('confirmSubmit').addEventListener('click', function() {
                    document.getElementById('attendance-form').submit();
                });
            }
        });
    }
}