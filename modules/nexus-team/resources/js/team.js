/* Community-Team: "Text kopieren" -- ohne Inline-Code (CSP), per Delegation. */
(function () {
    'use strict';
    if (window.nexusTeamGeladen) { return; }
    window.nexusTeamGeladen = true;

    function kopiere(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (ok, fehler) {
            var feld = document.createElement('textarea');
            feld.value = text;
            feld.setAttribute('readonly', '');
            feld.style.position = 'fixed';
            feld.style.opacity = '0';
            document.body.appendChild(feld);
            feld.select();
            try { document.execCommand('copy') ? ok() : fehler(); } catch (e) { fehler(e); }
            document.body.removeChild(feld);
        });
    }

    document.addEventListener('click', function (ev) {
        var knopf = ev.target.closest('[data-nx-team-kopieren]');
        if (!knopf) { return; }
        ev.preventDefault();
        var text = knopf.getAttribute('data-nx-team-kopieren');
        var alt = knopf.textContent;
        kopiere(text).then(function () {
            knopf.textContent = knopf.getAttribute('data-nx-team-kopiert') || '✓';
            setTimeout(function () { knopf.textContent = alt; }, 2500);
        }, function () {
            window.prompt('Strg+C', text);
        });
    });
})();

/* Rueckfrage im Portal-Fenster statt window.confirm (Firefox kann Browser-Dialoge abschalten -- dann kaeme "Abbrechen"). */
(function () {
    'use strict';
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        var knopf = ev.submitter || form.querySelector('[data-nx-team-frage]');
        var frage = knopf && knopf.getAttribute ? knopf.getAttribute('data-nx-team-frage') : null;
        if (!frage || form.getAttribute('data-nx-team-bestaetigt')) { return; }
        ev.preventDefault();
        var weiter = function () {
            form.setAttribute('data-nx-team-bestaetigt', '1');
            if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
        };
        try {
            var modal = window.humhub && window.humhub.require('ui.modal');
            if (modal && modal.confirm) {
                modal.confirm({ body: frage }).then(function (ok) { if (ok) { weiter(); } });
                return;
            }
        } catch (e) { /* Rueckfall unten */ }
        if (window.confirm(frage)) { weiter(); }
    }, true);
})();

/*
 * Nova-Vorschlag fuer eine Begruessung (nur wenn das Teammitglied ihn anfordert): Vorschlag holen, im Textfeld
 * bearbeiten, unter eigenem Namen senden. Die anderen Wege (Vorlage kopieren, selbst schreiben) bleiben daneben.
 */
(function () {
    'use strict';
    if (window.nexusTeamNova) { return; }
    window.nexusTeamNova = true;

    function csrf() {
        var p = document.querySelector('meta[name="csrf-param"]');
        var t = document.querySelector('meta[name="csrf-token"]');
        return p && t ? [p.getAttribute('content'), t.getAttribute('content')] : null;
    }

    function senden(url, daten) {
        var form = new FormData();
        Object.keys(daten).forEach(function (k) { form.append(k, daten[k]); });
        var c = csrf();
        if (c) { form.append(c[0], c[1]); }
        return fetch(url, { method: 'POST', body: form, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); });
    }

    function meldung(box, text, fehler) {
        var m = box.querySelector('.nx-tm-nova-meldung');
        m.textContent = text || '';
        m.classList.toggle('nx-tm-nova-fehler', !!fehler);
    }

    function sperren(box, an) {
        box.querySelectorAll('button, textarea').forEach(function (el) { el.disabled = an; });
    }

    function vorschlag(box) {
        meldung(box, box.getAttribute('data-laedt'), false);
        sperren(box, true);
        return senden(box.getAttribute('data-url-vorschlag'), { id: box.getAttribute('data-id') }).then(function (d) {
            if (d.ok) {
                box.querySelector('.nx-tm-nova-text').value = d.text;
                meldung(box, '', false);
            } else {
                meldung(box, d.fehler || box.getAttribute('data-fehler'), true);
            }
        }, function () {
            meldung(box, box.getAttribute('data-fehler'), true);
        }).then(function () {
            sperren(box, false);
            box.querySelector('.nx-tm-nova-text').focus();
        });
    }

    document.addEventListener('click', function (ev) {
        var knopf = ev.target.closest('[data-nx-team-nova]');
        if (knopf) {
            var zeile = document.getElementById('nx-tm-nova-' + knopf.getAttribute('data-nx-team-nova'));
            if (!zeile) { return; }
            var oeffnen = zeile.hidden;
            zeile.hidden = !oeffnen;
            knopf.setAttribute('aria-expanded', oeffnen ? 'true' : 'false');
            var box = zeile.querySelector('.nx-tm-nova');
            if (oeffnen && box.querySelector('.nx-tm-nova-text').value.trim() === '') { vorschlag(box); }
            return;
        }
        var b = ev.target.closest('.nx-tm-nova');
        if (!b) { return; }
        if (ev.target.closest('[data-nx-team-nova-neu]')) {
            vorschlag(b);
        } else if (ev.target.closest('[data-nx-team-nova-zu]')) {
            var z = b.closest('.nx-tm-nova-zeile');
            z.hidden = true;
            var k = document.querySelector('[data-nx-team-nova="' + b.getAttribute('data-id') + '"]');
            if (k) { k.setAttribute('aria-expanded', 'false'); k.focus(); }
        } else if (ev.target.closest('[data-nx-team-nova-senden]')) {
            var text = b.querySelector('.nx-tm-nova-text').value;
            sperren(b, true);
            senden(b.getAttribute('data-url-senden'), { id: b.getAttribute('data-id'), text: text }).then(function (d) {
                if (d.ok) {
                    window.location.reload();
                } else {
                    meldung(b, d.fehler || b.getAttribute('data-fehler'), true);
                    sperren(b, false);
                }
            }, function () {
                meldung(b, b.getAttribute('data-fehler'), true);
                sperren(b, false);
            });
        }
    });
})();
