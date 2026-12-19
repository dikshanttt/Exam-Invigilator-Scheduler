/**
 * Examination Invigilator Scheduling System - Client-side Behavior
 *
 * Handles mobile sidebar navigation, dismissible notifications,
 * confirmation prompts for destructive/state-changing actions,
 * and print triggers.
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Mobile sidebar toggle
    var menuToggle = document.getElementById('menuToggle');
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.getElementById('sidebarBackdrop');

    function closeSidebar() {
        if (sidebar) {
            sidebar.classList.remove('open');
        }
        if (backdrop) {
            backdrop.classList.remove('open');
        }
        if (menuToggle) {
            menuToggle.setAttribute('aria-expanded', 'false');
        }
    }

    if (menuToggle && sidebar && backdrop) {
        menuToggle.addEventListener('click', function () {
            var isOpen = sidebar.classList.toggle('open');
            backdrop.classList.toggle('open', isOpen);
            menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        backdrop.addEventListener('click', closeSidebar);
    }

    // 2. Dismissible alert banners
    var closeButtons = document.querySelectorAll('.alert-close');
    closeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alertBox = btn.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });

    // 3. Confirmation prompts on POST forms (deactivation, cancellation, logout)
    var confirmForms = document.querySelectorAll('form[data-confirm]');
    confirmForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // 4. Print buttons for reports
    var printButtons = document.querySelectorAll('[data-print-page]');
    printButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });
});
