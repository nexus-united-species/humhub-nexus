/* Agora: Rueckfrage im Portal-Fenster vor Schritten, die sich nicht zuruecknehmen lassen (nie window.confirm allein,
   Firefox kann Browser-Dialoge still abschalten). Delegation am Dokument, weil das Portal Seiten per PJAX wechselt. */
(function () {
    if (window.nexusAgoraGeladen) { return; }
    window.nexusAgoraGeladen = true;
    // Hilfe-Symbole: Antippen klappt die Erklaerung auf bzw. zu, ein Klick daneben oder Esc schliesst sie
    function hilfeZu(ausser) {
        document.querySelectorAll('.nx-ag-info.offen').forEach(function (h) {
            if (h !== ausser) {
                h.classList.remove('offen');
                var k = h.querySelector('.nx-ag-info-knopf');
                if (k) { k.setAttribute('aria-expanded', 'false'); }
            }
        });
    }
    document.addEventListener('click', function (e) {
        var hk = e.target.closest ? e.target.closest('.nx-ag-info-knopf') : null;
        var h = hk ? hk.parentNode : null;
        hilfeZu(h);
        if (h) {
            e.preventDefault();
            var offen = h.classList.toggle('offen');
            hk.setAttribute('aria-expanded', offen ? 'true' : 'false');
        }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { hilfeZu(null); } });
    function rueckfrage(frage) {
        try {
            var modal = window.humhub && humhub.require('ui.modal');
            if (modal && modal.confirm) { return Promise.resolve(modal.confirm({ body: frage })); }
        } catch (x) { /* weiter mit dem Browser-Fenster */ }
        return Promise.resolve(window.confirm(frage));
    }
    document.addEventListener('submit', function (e) {
        var form = e.target;
        var frage = form.getAttribute && form.getAttribute('data-agora-frage');
        if (!frage || form.getAttribute('data-agora-bestaetigt') === '1') { return; }
        e.preventDefault();
        e.stopImmediatePropagation();
        rueckfrage(frage).then(function (ja) {
            if (!ja) { return; }
            form.setAttribute('data-agora-bestaetigt', '1');
            if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
        });
    }, true);
    // Formular: Optionen nur bei "Auswahl aus Optionen" zeigen, weitere Option hinzufuegen
    document.addEventListener('change', function (e) {
        var r = e.target;
        if (!r.matches || !r.matches('[data-agora-art]')) { return; }
        var box = r.form && r.form.querySelector('.nx-ag-optionen');
        if (box) { box.hidden = r.value !== 'SINGLE_CHOICE'; }
    });
    document.addEventListener('click', function (e) {
        var k = e.target.closest && e.target.closest('[data-agora-option-dazu]');
        if (!k) { return; }
        var liste = k.parentNode.querySelector('.nx-ag-optionsliste');
        var felder = liste.querySelectorAll('input');
        if (felder.length >= 20) { return; }
        var neu = felder[0].cloneNode(false);
        neu.value = '';
        var text = (k.getAttribute('data-agora-platzhalter') || '').replace('{n}', felder.length + 1);
        neu.setAttribute('placeholder', text);
        neu.setAttribute('aria-label', text);
        liste.appendChild(neu);
        neu.focus();
    });
})();
