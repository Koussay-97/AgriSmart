/* AgriSmart Front Office : comportements propres au projet (sans JS inline, compatible CSP). */

// Confirmation avant action destructive : <form class="js-confirm" data-confirm="Message ?">
document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.classList && form.classList.contains('js-confirm') && !e.defaultPrevented) {
        if (!window.confirm(form.getAttribute('data-confirm') || 'Confirmer ?')) {
            e.preventDefault();
        }
    }
});

// Soumission automatique sur changement de <select data-autosubmit>
document.addEventListener('change', function (e) {
    var el = e.target;
    if (el && el.hasAttribute && el.hasAttribute('data-autosubmit') && el.form) {
        el.form.submit();
    }
});

// Compteur de caractères : <textarea data-counter="#id" maxlength="5000">
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('textarea[data-counter]').forEach(function (ta) {
        var counter = document.querySelector(ta.getAttribute('data-counter'));
        if (!counter) return;
        var max = parseInt(ta.getAttribute('maxlength') || '5000', 10);
        function update() {
            var n = ta.value.length;
            counter.textContent = n + ' / ' + max + ' caractères';
            counter.className = n > (max - 200) ? 'form-text text-end text-danger' : 'form-text text-end text-muted';
        }
        ta.addEventListener('input', update);
        update();
    });
});
