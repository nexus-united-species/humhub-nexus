/* Ideenwand (nexus-ideen). Kein Code im HTML (CSP), alles per Delegation -- einmal je Seite, auch nach pjax. */
(function () {
    if (window.nxIdeenBereit) {
        return;
    }
    window.nxIdeenBereit = true;

    /** Rueckfrage im Portal-Fenster (Firefox kann window.confirm still abschalten) */
    function fragen(text) {
        try {
            var modal = window.humhub && window.humhub.require && window.humhub.require('ui.modal');
            if (modal && modal.confirm) {
                return modal.confirm({body: text});
            }
        } catch (e) { /* Rueckfall unten */ }
        return Promise.resolve(window.confirm(text));
    }

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!form.matches || !form.matches('form[data-nx-id-frage]') || form.hasAttribute('data-nx-id-bestaetigt')) {
            return;
        }
        ev.preventDefault();
        fragen(form.getAttribute('data-nx-id-frage')).then(function (ja) {
            if (ja) {
                form.setAttribute('data-nx-id-bestaetigt', '1');
                if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
            }
        });
    }, true);

    // Auswahl, die sofort speichert (Gruppe eines Zettels)
    document.addEventListener('change', function (ev) {
        var el = ev.target;
        if (el.matches && el.matches('[data-nx-id-sofort]') && el.form) {
            el.form.submit();
        }
    });

    // Uebersetzen: einmal holen, dann zwischen Original und Uebersetzung umschalten
    document.addEventListener('click', function (ev) {
        var knopf = ev.target.closest ? ev.target.closest('[data-nx-id-tr]') : null;
        if (!knopf) {
            return;
        }
        ev.preventDefault();
        var seite = knopf.closest('.nx-id-gross');
        var titel = seite && seite.querySelector('[data-nx-id-titel]');
        var text = seite && seite.querySelector('[data-nx-id-text]');
        if (!titel) {
            return;
        }
        if (knopf._original) {
            var zeigeOriginal = knopf.getAttribute('data-zustand') === 'uebersetzt';
            var quelle = zeigeOriginal ? knopf._original : knopf._uebersetzt;
            titel.textContent = quelle.titel;
            if (text) { text.innerHTML = quelle.text; }
            knopf.setAttribute('data-zustand', zeigeOriginal ? 'original' : 'uebersetzt');
            knopf.textContent = '🌐 ' + knopf.getAttribute(zeigeOriginal ? 'data-t-an' : 'data-t-aus');
            return;
        }
        knopf.disabled = true;
        knopf.textContent = '⏳ ' + knopf.getAttribute('data-t-laeuft');
        fetch(knopf.getAttribute('data-nx-id-tr'), {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}})
            .then(function (r) { return r.json(); })
            .then(function (d) {
                knopf.disabled = false;
                if (!d || !d.ok) {
                    knopf.textContent = '🌐 ' + knopf.getAttribute('data-t-an');
                    alert((d && d.fehler) || '?');
                    return;
                }
                knopf._original = {titel: titel.textContent, text: text ? text.innerHTML : ''};
                knopf._uebersetzt = {titel: d.titel, text: d.text};
                titel.textContent = d.titel;
                if (text) { text.innerHTML = d.text; }
                knopf.setAttribute('data-zustand', 'uebersetzt');
                knopf.textContent = '🌐 ' + knopf.getAttribute('data-t-aus');
            })
            .catch(function () {
                knopf.disabled = false;
                knopf.textContent = '🌐 ' + knopf.getAttribute('data-t-an');
            });
    });
})();
