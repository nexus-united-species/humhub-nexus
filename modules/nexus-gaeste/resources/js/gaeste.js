/* Gastzugang: Link kopieren/teilen und Rueckfragen im Portal-Fenster (kein Code im HTML, siehe CSP). */
(function () {
    'use strict';
    if (window.nxGaesteGeladen) { return; }
    window.nxGaesteGeladen = true;

    document.addEventListener('click', function (e) {
        var kopieren = e.target.closest('[data-nx-gs-kopieren]');
        if (kopieren) {
            e.preventDefault();
            var feld = document.getElementById(kopieren.getAttribute('data-nx-gs-kopieren'));
            if (!feld) { return; }
            var fertig = function () {
                var alt = kopieren.textContent;
                kopieren.textContent = kopieren.getAttribute('data-nx-gs-kopiert') || alt;
                setTimeout(function () { kopieren.textContent = alt; }, 2000);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(feld.value).then(fertig, function () { feld.select(); });
            } else {
                feld.select();
                try { document.execCommand('copy'); fertig(); } catch (x) { /* Feld ist markiert, selbst kopieren */ }
            }
            return;
        }
        var teilen = e.target.closest('[data-nx-gs-teilen]');
        if (teilen) {
            e.preventDefault();
            var f = document.getElementById(teilen.getAttribute('data-nx-gs-teilen'));
            if (f && navigator.share) { navigator.share({ url: f.value }).catch(function () {}); }
        }
    });

    // Rueckfrage vor Ausladen / neuem Link
    document.addEventListener('submit', function (e) {
        var form = e.target;
        var frage = form.getAttribute && form.getAttribute('data-nx-gs-frage');
        if (!frage || form.getAttribute('data-nx-gs-ok') === '1') { return; }
        e.preventDefault();
        var weiter = function () { form.setAttribute('data-nx-gs-ok', '1'); form.requestSubmit ? form.requestSubmit() : form.submit(); };
        try {
            humhub.require('ui.modal').confirm({ body: frage }).then(function (ja) { if (ja) { weiter(); } });
        } catch (x) {
            if (window.confirm(frage)) { weiter(); }
        }
    }, true);

    // Teilen-Knopf nur zeigen, wo das Geraet es kann
    var zeigen = function () {
        if (!navigator.share) { return; }
        document.querySelectorAll('[data-nx-gs-teilen]').forEach(function (k) { k.hidden = false; });
    };
    document.addEventListener('DOMContentLoaded', zeigen);
    document.addEventListener('humhub:ready', zeigen);
    zeigen();
})();
