/* Agora: Rueckfrage im Portal-Fenster vor Schritten, die sich nicht zuruecknehmen lassen (nie window.confirm allein,
   Firefox kann Browser-Dialoge still abschalten). Delegation am Dokument, weil das Portal Seiten per PJAX wechselt. */
(function () {
    if (window.nexusAgoraGeladen) { return; }
    window.nexusAgoraGeladen = true;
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
})();
