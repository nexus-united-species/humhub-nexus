/*
 * Assistenz (nexus-assistenz):
 * 1. Im Fenster "Neue Nachricht" einen Hinweis zeigen, sobald die Person als EINZIGER Empfaenger gewaehlt ist
 *    (auch wenn sie schon vorausgewaehlt ist, z.B. ueber "Nachricht senden" im Profil). Nur zu zweit liest die
 *    Assistenz mit -- bei mehreren Empfaengern bleibt der Hinweis weg.
 * 2. "Nur fuer mich": vor dem Absenden im Portal-Fenster nachfragen (kein window.confirm, siehe CLAUDE.md).
 */
(function () {
    if (window.nexusAssistenzSkript) { return; }
    window.nexusAssistenzSkript = true;

    function daten() { return window.nexusAssistenz || {}; }
    // Empfaengerfeld des Nachrichten-Moduls (Auswahlliste mit den guids, select2)
    var FELD = 'select[name="CreateMessage[recipient][]"]';

    function pruefen() {
        var d = daten();
        var formular = document.getElementById('mail-create');
        if (!formular || !d.guid) { return; }
        var feld = formular.querySelector(FELD);
        var werte = feld ? Array.prototype.slice.call(feld.options || []).filter(function (o) { return o.selected; }).map(function (o) { return o.value; }) : [];
        var passt = werte.length === 1 && werte[0] === d.guid;
        var box = formular.querySelector('.nx-as-hinweis');
        if (passt && !box) {
            box = document.createElement('div');
            box.className = 'nx-as-hinweis';
            box.setAttribute('role', 'note');
            box.textContent = d.hinweis;
            var ziel = (feld && feld.closest('.form-group, [class*="field-"]')) || feld;
            if (ziel && ziel.parentNode) { ziel.parentNode.insertBefore(box, ziel.nextSibling); }
        } else if (!passt && box) {
            box.parentNode.removeChild(box);
        }
    }

    document.addEventListener('change', function (e) {
        if (e.target && e.target.matches && e.target.matches(FELD)) { pruefen(); }
    }, true);
    if (window.jQuery) {
        jQuery(document).on('change', FELD, pruefen);
    }
    new MutationObserver(function () { pruefen(); }).observe(document.documentElement, { childList: true, subtree: true });

    // Rueckfrage vor "Nur fuer mich"
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f.classList || !f.classList.contains('nx-as-formular') || !f.getAttribute('data-nx-as-frage') || f.getAttribute('data-nx-as-ok') === '1') {
            return;
        }
        e.preventDefault();
        var frage = f.getAttribute('data-nx-as-frage');
        var weiter = function () { f.setAttribute('data-nx-as-ok', '1'); if (f.requestSubmit) { f.requestSubmit(); } else { f.submit(); } };
        try {
            humhub.require('ui.modal').confirm({ body: frage }).then(function (ja) { if (ja) { weiter(); } });
        } catch (err) {
            if (window.confirm(frage)) { weiter(); }
        }
    }, true);
})();
