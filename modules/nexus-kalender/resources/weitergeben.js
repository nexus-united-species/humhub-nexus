/*
 * Knopf "Link weitergeben": am Handy das Teilen-Menue des Geraets, am PC in die Zwischenablage; klappt beides nicht,
 * erscheint der Link zum Selbstkopieren. Gilt fuer die Portalseite und die oeffentliche Seite. Wirkt nur einmal,
 * auch wenn das Portal die Seite ohne Neuladen erneut aufbaut.
 */
(function () {
    if (window.nxKalenderWeitergeben) { return; }
    window.nxKalenderWeitergeben = true;

    document.addEventListener('click', function (e) {
        var knopf = e.target.closest ? e.target.closest('[data-nx-kal-teilen]') : null;
        if (!knopf) { return; }
        e.preventDefault();
        var adresse = knopf.getAttribute('data-nx-kal-teilen');
        var titel = knopf.getAttribute('data-nx-kal-titel') || document.title;
        var feld = document.getElementById(knopf.getAttribute('data-nx-kal-feld') || '');
        var beschriftung = knopf.querySelector('.nx-kal-beschriftung') || knopf;

        function feldZeigen() {
            if (!feld) { return; }
            feld.hidden = false;
            var eingabe = feld.querySelector('input');
            if (eingabe) { eingabe.focus(); eingabe.select(); }
        }

        function bestaetigen() {
            var alt = beschriftung.textContent;
            beschriftung.textContent = knopf.getAttribute('data-nx-kal-kopiert') || alt;
            setTimeout(function () { beschriftung.textContent = alt; }, 2500);
        }

        var handy = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
        if (handy && navigator.share) {
            navigator.share({ title: titel, url: adresse }).catch(function () { /* abgebrochen */ });
            return;
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(adresse).then(bestaetigen, feldZeigen);
            return;
        }
        feldZeigen();
    });
})();
