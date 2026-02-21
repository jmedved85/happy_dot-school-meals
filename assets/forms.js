/* Report forms & results */
const dailyReportForm = document.querySelector('#daily-report-form');
const monthlyReportForm = document.querySelector('#monthly-report-form');

if (dailyReportForm && monthlyReportForm) {
    const dateInput = dailyReportForm.querySelector('#date');
    const monthInput = monthlyReportForm.querySelector('#month');
    const pdfButtonDaily = dailyReportForm.querySelector('#pdf-daily');
    const pdfButtonMonthly = monthlyReportForm.querySelector('#pdf-monthly');
    const originalActionDailyReportForm = dailyReportForm.action;
    const originalActionMonthlyReportForm = monthlyReportForm.action;

    dateInput.addEventListener('change', function () {
        if (dateInput.value) {
            monthInput.disabled = true;
            pdfButtonMonthly.disabled = true;
        } else {
            monthInput.disabled = false;
            pdfButtonMonthly.disabled = false;
        }
    });

    monthInput.addEventListener('change', function () {
        if (monthInput.value) {
            dateInput.disabled = true;
            pdfButtonDaily.disabled = true;
        } else {
            dateInput.disabled = false;
            pdfButtonDaily.disabled = false;
        }
    });

    // Initialize the state based on current values
    if (dateInput.value) {
        monthInput.disabled = true;
    }

    if (monthInput.value) {
        dateInput.disabled = true;
    }

    pdfButtonDaily.addEventListener('click', function() {
        dailyReportForm.action = pdfButtonDaily.dataset.action;
        dailyReportForm.submit();
        dailyReportForm.action = originalActionDailyReportForm;
    });

    pdfButtonMonthly.addEventListener('click', function() {
        monthlyReportForm.action = pdfButtonMonthly.dataset.action;
        monthlyReportForm.submit();
        monthlyReportForm.action = originalActionMonthlyReportForm;
    });
}