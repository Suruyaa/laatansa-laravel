/**
 * Laatansa Monitoring - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Mobile Sidebar Toggle
    const sidebar = document.getElementById('sidebar');
    const sidebarToggler = document.getElementById('sidebarToggler');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    if (sidebarToggler && sidebar) {
        sidebarToggler.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            if (sidebarBackdrop) {
                sidebarBackdrop.classList.toggle('show');
            }
        });
    }

    if (sidebarBackdrop && sidebar) {
        sidebarBackdrop.addEventListener('click', function () {
            sidebar.classList.remove('show');
            sidebarBackdrop.classList.remove('show');
        });
    }

    // 2. Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) {
                bsAlert.close();
            }
        }, 5000);
    });

    // 3. Copy tracking URL helper
    const copyButtons = document.querySelectorAll('.btn-copy-url');
    copyButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const targetUrl = button.getAttribute('data-url');
            if (targetUrl) {
                navigator.clipboard.writeText(targetUrl).then(function () {
                    const originalText = button.innerHTML;
                    button.innerHTML = '<i class="bi bi-check2"></i> Disalin!';
                    button.classList.add('btn-success');
                    setTimeout(function () {
                        button.innerHTML = originalText;
                        button.classList.remove('btn-success');
                    }, 2000);
                }).catch(function (err) {
                    console.error('Gagal menyalin:', err);
                });
            }
        });
    });

    // 3.1. Copy generic message text helper
    const copyTextButtons = document.querySelectorAll('.btn-copy-text');
    copyTextButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            let targetText = '';
            const targetSelector = button.getAttribute('data-target');
            if (targetSelector) {
                const targetElem = document.querySelector(targetSelector);
                if (targetElem) {
                    targetText = targetElem.value || targetElem.innerText || '';
                }
            }
            if (!targetText) {
                targetText = button.getAttribute('data-text') || '';
            }

            if (targetText) {
                navigator.clipboard.writeText(targetText).then(function () {
                    const originalText = button.innerHTML;
                    button.innerHTML = '<i class="bi bi-check2"></i> Pesan Disalin!';
                    button.classList.add('btn-success');
                    setTimeout(function () {
                        button.innerHTML = originalText;
                        button.classList.remove('btn-success');
                    }, 2000);
                }).catch(function (err) {
                    console.error('Gagal menyalin teks pesan:', err);
                });
            }
        });
    });

    // 4. Double submit protection for forms
    const forms = document.querySelectorAll('form:not(.no-disable)');
    forms.forEach(function (form) {
        form.addEventListener('submit', function () {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                setTimeout(function () {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
                }, 10);
            }
        });
    });
});
