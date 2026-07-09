<?php
/**
 * Student 30-minute session timer
 * Include this after auth_middleware; set $studentTimerEnd before including header (or it uses login_time + 30 min).
 */
require_once __DIR__ . '/../config/app_path.php';
$defaultDuration = defined('STUDENT_SESSION_DURATION_DEFAULT') ? STUDENT_SESSION_DURATION_DEFAULT : (30 * 60);
if (!isset($studentTimerEnd) && isset($_SESSION['login_time'])) {
    $studentTimerEnd = (int)$_SESSION['login_time'] + $defaultDuration;
} elseif (!isset($studentTimerEnd)) {
    $studentTimerEnd = time() + $defaultDuration;
}
$studentTimerEnd = (int)$studentTimerEnd;
?>
<div id="student-session-timer" class="no-print shrink-0 z-30 bg-amber-50 border-b border-amber-200 px-4 py-2 flex items-center justify-center gap-4 text-sm">
    <span class="font-medium text-amber-800">Session time remaining:</span>
    <span id="student-timer-display" class="font-mono font-bold text-amber-900">30:00</span>
</div>
<script>
(function() {
    try {
    var endAt = <?php echo $studentTimerEnd; ?> * 1000;
    var display = document.getElementById('student-timer-display');
    var container = document.getElementById('student-session-timer');
    if (!display || !container) return;

    function pad2(n) { return (n < 10 ? '0' : '') + n; }
    function update() {
        var now = Date.now();
        var left = Math.max(0, Math.floor((endAt - now) / 1000));
        if (left <= 0) {
            clearInterval(tid);
            container.classList.add('bg-red-100', 'border-red-300');
            display.textContent = '0:00';
            // When time is up: auto-fill ONLY contact details (name, email, phone, country). Do not fill passengers, guests, driver age, or any other form fields.
            var contactData = window.BC_RESERVA_STUDENT_CONTACT;
            var driverData = window.BC_RESERVA_STUDENT_DRIVER;
            if (contactData) {
                var cf = document.getElementById('contact_first_name');
                var cl = document.getElementById('contact_last_name');
                var ce = document.getElementById('contact_email');
                var ce2 = document.getElementById('contact_email_confirm');
                var cp = document.getElementById('contact_phone') || document.querySelector('input[name="contact_phone"]');
                var cc = document.getElementById('contact_country');
                if (cf) cf.value = contactData.first_name || '';
                if (cl) cl.value = contactData.last_name || '';
                if (ce) { ce.value = contactData.email || ''; if (ce2) ce2.value = contactData.email || ''; }
                if (cp) cp.value = contactData.phone || '';
                if (cc && contactData.country) cc.value = contactData.country;
            }
            if (driverData) {
                var df = document.getElementById('driver_first_name');
                var dl = document.getElementById('driver_last_name');
                var de = document.getElementById('driver_email');
                var de2 = document.getElementById('driver_email_confirm');
                var dp = document.getElementById('driver_phone') || document.querySelector('input[name="driver_phone"]');
                if (df) df.value = driverData.first_name || '';
                if (dl) dl.value = driverData.last_name || '';
                if (de) { de.value = driverData.email || ''; if (de2) de2.value = driverData.email || ''; }
                if (dp) dp.value = driverData.phone || '';
            }
            // Helper: check if form has contact details complete
            function contactComplete(frm) {
                var first = frm && (frm.querySelector('[name="contact_first_name"]') || frm.querySelector('[name="driver_first_name"]'));
                var last = frm && (frm.querySelector('[name="contact_last_name"]') || frm.querySelector('[name="driver_last_name"]'));
                var email = frm && (frm.querySelector('[name="contact_email"]') || frm.querySelector('[name="driver_email"]'));
                var phone = frm && (frm.querySelector('[name="contact_phone"]') || frm.querySelector('[name="driver_phone"]'));
                if (!first || !last || !email || !phone) return false;
                return (first.value || '').trim() && (last.value || '').trim() && (email.value || '').trim() && (phone.value || '').trim();
            }
            // 1) Confirm form (trip summary page) – submit to confirm and send email/PDF
            var confirmForm = document.querySelector('form[action*="confirm_booking"]');
            if (confirmForm && contactComplete(confirmForm)) {
                confirmForm.submit();
                return;
            }
            // 2) Checkout form (time is UP): submit directly to confirm_booking so booking is confirmed and email/PDF sent without going to trip summary
            var checkoutForm = document.querySelector('form[action*="trip_summary"]');
            if (checkoutForm && contactComplete(checkoutForm)) {
                var act = (checkoutForm.getAttribute('action') || '');
                if (act.indexOf('flight_hotel_trip_summary') !== -1) checkoutForm.setAttribute('action', 'flight_hotel_confirm_booking.php');
                else if (act.indexOf('flight_trip_summary') !== -1) checkoutForm.setAttribute('action', 'flight_confirm_booking.php');
                else if (act.indexOf('hotel_trip_summary') !== -1) checkoutForm.setAttribute('action', 'hotel_confirm_booking.php');
                else if (act.indexOf('car_trip_summary') !== -1) checkoutForm.setAttribute('action', 'car_confirm_booking.php');
                else if (act.indexOf('package_trip_summary') !== -1) checkoutForm.setAttribute('action', 'package_confirm_booking.php');
                checkoutForm.submit();
                return;
            }
            window.location = <?php echo json_encode(app_url('student/time_up.php')); ?>;
            return;
        }
        var m = Math.floor(left / 60);
        var s = left % 60;
        display.textContent = pad2(m) + ':' + pad2(s);
        if (left <= 300) container.classList.add('bg-red-50', 'border-red-200');
    }
    var tid = setInterval(update, 1000);
    update();
    } catch (ignoreTimerErr) {}
})();
</script>
