document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            form.setAttribute('aria-busy', 'true');
            form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (btn) {
                if (btn.disabled) {
                    return;
                }
                btn.setAttribute('aria-busy', 'true');
                btn.disabled = true;
                btn.textContent = 'Memproses...';
            });
        });
    });
});
