/* AgriSmart Back Office : preloader + sidebar mobile + interactions CSP-safe. */
(function () {
    window.addEventListener('load', function () {
        var p = document.getElementById('preloader');
        if (p) { p.style.opacity = '0'; setTimeout(function () { p.style.display = 'none'; }, 300); }
    });
    var toggle = document.getElementById('menu-toggle');
    var overlay = document.querySelector('.overlay');
    function toggleSidebar() { document.body.classList.toggle('sidebar-open'); }
    if (toggle) toggle.addEventListener('click', toggleSidebar);
    if (overlay) overlay.addEventListener('click', toggleSidebar);
})();

// Modale de confirmation de suppression (utilisateurs, rendez-vous, conseils RDV...)
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('deleteModal');
    if (!modal) { return; }
    modal.addEventListener('show.bs.modal', function (ev) {
        var b = ev.relatedTarget;
        if (!b) return;
        var idInput = document.getElementById('deleteId');
        var nameEl = document.getElementById('deleteName');
        if (idInput) idInput.value = b.getAttribute('data-id') || '';
        if (nameEl) nameEl.textContent = b.getAttribute('data-nom') || '';
    });
});

// <select data-autosubmit> : soumet le formulaire dès que la valeur change.
// Pour le changement de rôle utilisateur, demande confirmation (sauf si data-no-confirm).
document.addEventListener('change', function (e) {
    var el = e.target;
    if (el && el.hasAttribute && el.hasAttribute('data-autosubmit') && el.form) {
        if (el.name === 'role') {
            if (window.confirm('Modifier le rôle de cet utilisateur ?')) { el.form.submit(); } else { el.form.reset(); }
        } else {
            el.form.submit();
        }
    }
});

// Confirmation avant action destructive : <form class="js-confirm" data-confirm="Message ?">
document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.classList && form.classList.contains('js-confirm') && !e.defaultPrevented) {
        if (!window.confirm(form.getAttribute('data-confirm') || 'Confirmer ?')) { e.preventDefault(); }
    }
});

// Édition / réinitialisation des catégories communauté (sans JS inline : CSP)
document.addEventListener('click', function (e) {
    var editBtn = e.target.closest && e.target.closest('.js-edit-cat');
    if (editBtn) {
        var actionEl = document.getElementById('cat-action');
        var idEl = document.getElementById('cat-id');
        var nomEl = document.getElementById('cat-nom');
        var descEl = document.getElementById('cat-desc');
        var titleEl = document.getElementById('form-titre-cat');
        if (actionEl && idEl && nomEl && descEl && titleEl) {
            actionEl.value = 'modifier';
            idEl.value = editBtn.getAttribute('data-id') || '0';
            nomEl.value = editBtn.getAttribute('data-nom') || '';
            descEl.value = editBtn.getAttribute('data-desc') || '';
            titleEl.textContent = 'Modifier la catégorie';
            nomEl.focus();
        }
        return;
    }
    var resetBtn = e.target.closest && e.target.closest('.js-reset-cat');
    if (resetBtn) {
        var form = document.getElementById('form-cat');
        var actionR = document.getElementById('cat-action');
        var idR = document.getElementById('cat-id');
        var titleR = document.getElementById('form-titre-cat');
        if (form) form.reset();
        if (actionR) actionR.value = 'ajouter';
        if (idR) idR.value = '0';
        if (titleR) titleR.textContent = 'Ajouter une catégorie';
    }
});
