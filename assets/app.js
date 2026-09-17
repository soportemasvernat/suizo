(function () {
'use strict';
var toggle = document.querySelector('.menu-toggle');
var menu = document.querySelector('.sidebar');
var overlay = document.querySelector('.menu-overlay');
function setMenu(open) {
    document.body.classList.toggle('menu-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    overlay.hidden = !open;
    if (open) menu.querySelector('a').focus();
}
toggle.addEventListener('click', function () { setMenu(!document.body.classList.contains('menu-open')); });
overlay.addEventListener('click', function () { setMenu(false); toggle.focus(); });
document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && document.body.classList.contains('menu-open')) { setMenu(false); toggle.focus(); }
    if (event.key === 'Tab' && document.body.classList.contains('menu-open')) {
        var links = menu.querySelectorAll('a');
        if (event.shiftKey && document.activeElement === links[0]) { event.preventDefault(); links[links.length - 1].focus(); }
        else if (!event.shiftKey && document.activeElement === links[links.length - 1]) { event.preventDefault(); links[0].focus(); }
    }
});
window.addEventListener('resize', function () { if (window.innerWidth > 900) setMenu(false); });
var date = document.getElementById('fecha-actual');
if (date) date.textContent = new Intl.DateTimeFormat('es-AR', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());
document.querySelectorAll('.preview-form').forEach(function (form) {
    form.addEventListener('submit', function (event) { event.preventDefault(); });
});
})();