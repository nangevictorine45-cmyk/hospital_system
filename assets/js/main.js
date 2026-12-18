/**
 * CityCare Hospital Management System - Core Client Interactions
 */
(function() {
    'use strict';

    // Global password visibility toggler
    window.togglePasswordVisibility = function(fieldId, btn) {
        var field = document.getElementById(fieldId);
        if (!field) return;
        var icon = btn ? btn.querySelector('i') : null;
        if (field.type === 'password') {
            field.type = 'text';
            if (icon) {
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        } else {
            field.type = 'password';
            if (icon) {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    };

    // Auto-dismiss flash alerts with subtle fade
    document.addEventListener('DOMContentLoaded', function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            // Give 6 seconds before gentle auto-dismiss if not an error alert
            if (!alert.classList.contains('alert-danger')) {
                setTimeout(function() {
                    alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-6px)';
                    setTimeout(function() {
                        if (alert.parentNode) {
                            alert.parentNode.removeChild(alert);
                        }
                    }, 400);
                }, 6000);
            }
        });
    });
})();
