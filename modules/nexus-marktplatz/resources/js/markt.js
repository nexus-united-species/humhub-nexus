/*
 * Marktplatz -- alles ueber Ereignis-Delegation, kein Code im HTML (die Sicherheitsregel des Portals verwirft ihn still).
 */
(function () {
    'use strict';
    if (window.nxMarktGeladen) { return; }
    window.nxMarktGeladen = true;

    function alle(sel, wurzel) { return Array.prototype.slice.call((wurzel || document).querySelectorAll(sel)); }
    function absenden(form) { if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); } }

    // Rueckfrage im Portal-Fenster (window.confirm kann der Browser still abschalten)
    function fragen(text) {
        try {
            var modal = window.humhub && humhub.require('ui.modal');
            if (modal && modal.confirm) {
                return modal.confirm({ body: text });
            }
        } catch (e) { /* weiter unten */ }
        return Promise.resolve(window.confirm(text));
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement)) { return; }
        if (form.hasAttribute('data-nx-mk-frage') && !form.hasAttribute('data-nx-mk-bestaetigt')) {
            e.preventDefault();
            fragen(form.getAttribute('data-nx-mk-frage')).then(function (ja) {
                if (ja) { form.setAttribute('data-nx-mk-bestaetigt', '1'); absenden(form); }
            });
            return;
        }
        if (form.hasAttribute('data-nx-mk-merken')) {
            e.preventDefault();
            merken(form);
            return;
        }
        var ort = form.querySelector('[data-nx-mk-ort][data-absenden]');
        if (ort) {
            var feld = ort.querySelector('[data-nx-mk-ort-feld]');
            var lat = ort.querySelector('[data-nx-mk-ort-lat]');
            if (feld.value.trim() === '') {
                lat.value = '';
                ort.querySelector('[data-nx-mk-ort-lng]').value = '';
            } else if (lat.value === '' && !form.hasAttribute('data-nx-mk-ort-ok')) {
                e.preventDefault();
                ortSuchen(ort);
                return;
            }
        }
        var senden = form.querySelector('[data-nx-mk-senden]');
        if (senden) {
            if (!bilderPruefen(form)) { e.preventDefault(); return; }
            senden.disabled = true;
            senden.textContent = senden.getAttribute('data-t-laeuft');
        }
    });

    document.addEventListener('change', function (e) {
        var el = e.target;
        if (el.hasAttribute && el.hasAttribute('data-nx-mk-sofort') && el.form) {
            if (el.form.querySelector('[data-nx-mk-ort][data-absenden]')) { el.form.setAttribute('data-nx-mk-ort-ok', '1'); }
            absenden(el.form);
            return;
        }
        if (el.type === 'radio' && el.closest('.nx-mk-art-wahl, .nx-mk-sicht-wahl')) {
            alle('label', el.closest('.nx-mk-art-wahl, .nx-mk-sicht-wahl')).forEach(function (l) {
                l.classList.toggle('nx-mk-gewaehlt', l.contains(el) && el.checked);
            });
        }
        if (el.hasAttribute('data-nx-mk-annahme')) {
            var preis = el.closest('.nx-mk-waehrung-zeile').querySelector('input[type=text]');
            if (preis) { preis.hidden = !el.checked; if (el.checked) { preis.focus(); } }
        }
        if (el.hasAttribute('data-nx-mk-gewerblich')) {
            var felder = document.querySelector('[data-nx-mk-gewerblich-felder]');
            felder.hidden = !el.checked;
            alle('input, textarea', felder).forEach(function (f) { f.required = el.checked; });
        }
        if (el.hasAttribute('data-nx-mk-kategorie')) { lebensmittelHinweis(el); }
        if (el.hasAttribute('data-nx-mk-laufzeit-schalter')) {
            var sel = document.querySelector('[data-nx-mk-laufzeit-neu]');
            if (sel) { sel.disabled = !el.checked; }
        }
        if (el.hasAttribute('data-nx-mk-bilder')) { bilderVorschau(el); }
    });

    document.addEventListener('input', function (e) {
        var el = e.target;
        if (el.hasAttribute && el.hasAttribute('data-nx-mk-ort-feld')) {
            var ort = el.closest('[data-nx-mk-ort]');
            ort.querySelector('[data-nx-mk-ort-lat]').value = '';
            ort.querySelector('[data-nx-mk-ort-lng]').value = '';
            ort.querySelector('[data-nx-mk-ort-liste]').hidden = true;
        }
    });

    document.addEventListener('keydown', function (e) {
        var el = e.target;
        if (e.key === 'Enter' && el.hasAttribute && el.hasAttribute('data-nx-mk-ort-feld') && !el.closest('[data-absenden]')) {
            e.preventDefault();
            ortSuchen(el.closest('[data-nx-mk-ort]'));
        }
    });

    document.addEventListener('click', function (e) {
        var el = e.target.closest ? e.target.closest('[data-nx-mk-ort-suchen], [data-nx-mk-ort-wahl], [data-nx-mk-daumen], [data-nx-mk-tr-knopf]') : null;
        if (!el) { return; }
        if (el.hasAttribute('data-nx-mk-ort-suchen')) { ortSuchen(el.closest('[data-nx-mk-ort]')); }
        if (el.hasAttribute('data-nx-mk-ort-wahl')) { e.preventDefault(); ortWaehlen(el); }
        if (el.hasAttribute('data-nx-mk-daumen')) { daumen(el); }
        if (el.hasAttribute('data-nx-mk-tr-knopf')) { uebersetzen(el); }
    });

    // --- Ort suchen (ueber unseren Server, nur Orte, nie Adressen) ---
    function ortSuchen(ort) {
        var feld = ort.querySelector('[data-nx-mk-ort-feld]');
        var liste = ort.querySelector('[data-nx-mk-ort-liste]');
        var frage = feld.value.trim();
        if (frage.length < 2) { feld.focus(); return; }
        liste.hidden = false;
        liste.textContent = '…';
        var url = ort.getAttribute('data-url') + (ort.getAttribute('data-url').indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(frage);
        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                liste.textContent = '';
                if (!d.ok) { zeile(liste, ort.getAttribute('data-t-fehler')); return; }
                if (!d.treffer.length) { zeile(liste, ort.getAttribute('data-t-keine')); return; }
                d.treffer.forEach(function (t) {
                    var li = document.createElement('li');
                    var a = document.createElement('a');
                    a.href = '#';
                    a.setAttribute('data-nx-mk-ort-wahl', '1');
                    a.setAttribute('data-kurz', t.kurz);
                    a.setAttribute('data-lat', t.lat);
                    a.setAttribute('data-lng', t.lng);
                    a.textContent = t.name;
                    li.appendChild(a);
                    liste.appendChild(li);
                });
            })
            .catch(function () { liste.textContent = ''; zeile(liste, ort.getAttribute('data-t-fehler')); });
    }

    function zeile(liste, text) {
        var li = document.createElement('li');
        li.className = 'nx-mk-leise';
        li.textContent = text;
        liste.appendChild(li);
    }

    function ortWaehlen(a) {
        var ort = a.closest('[data-nx-mk-ort]');
        ort.querySelector('[data-nx-mk-ort-feld]').value = a.getAttribute('data-kurz');
        ort.querySelector('[data-nx-mk-ort-lat]').value = a.getAttribute('data-lat');
        ort.querySelector('[data-nx-mk-ort-lng]').value = a.getAttribute('data-lng');
        ort.querySelector('[data-nx-mk-ort-liste]').hidden = true;
        var status = ort.querySelector('[data-nx-mk-ort-status]');
        if (status) { status.textContent = '📍 ' + a.textContent; }
        if (ort.hasAttribute('data-absenden')) { absenden(ort.closest('form')); }
    }

    // --- Formular ---
    function lebensmittelHinweis(sel) {
        var hinweis = document.querySelector('[data-nx-mk-lebensmittel-hinweis]');
        var opt = sel.options[sel.selectedIndex];
        if (hinweis) { hinweis.hidden = !(opt && opt.getAttribute('data-lebensmittel') === '1'); }
    }

    function bilderPruefen(form) {
        var feld = form.querySelector('[data-nx-mk-bilder]');
        if (!feld) { return true; }
        var max = parseInt(feld.getAttribute('data-max'), 10);
        var alt = alle('.nx-mk-bild-alt input:not(:checked)', form).length;
        if (feld.files.length + alt > max) {
            window.alert(feld.getAttribute('data-t-zu-viele'));
            return false;
        }
        return true;
    }

    function bilderVorschau(feld) {
        var ziel = document.querySelector('[data-nx-mk-bilder-vorschau]');
        if (!ziel) { return; }
        ziel.textContent = '';
        Array.prototype.forEach.call(feld.files, function (datei) {
            if (!/^image\//.test(datei.type)) { return; }
            var img = document.createElement('img');
            img.alt = '';
            img.src = URL.createObjectURL(datei);
            ziel.appendChild(img);
        });
    }

    // --- Anzeige ---
    function daumen(knopf) {
        var gross = document.querySelector('[data-nx-mk-gross]');
        var link = document.querySelector('[data-nx-mk-gross-link]');
        if (!gross) { return; }
        gross.src = knopf.getAttribute('data-nx-mk-daumen');
        if (link) { link.href = knopf.getAttribute('data-nx-mk-daumen'); }
        alle('[data-nx-mk-daumen]').forEach(function (k) { k.classList.toggle('nx-mk-gewaehlt', k === knopf); });
    }

    function merken(form) {
        fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                form.querySelector('[data-nx-mk-merk-stern]').textContent = d.gemerkt ? '★' : '☆';
                form.querySelector('[data-nx-mk-merk-text]').textContent = d.text;
                form.querySelector('button').setAttribute('aria-pressed', d.gemerkt ? 'true' : 'false');
            })
            .catch(function () { form.removeAttribute('data-nx-mk-merken'); absenden(form); });
    }

    function uebersetzen(knopf) {
        var bereich = document.querySelector('[data-nx-mk-tr-bereich]');
        var titel = document.querySelector('[data-nx-mk-tr="titel"]');
        var text = document.querySelector('[data-nx-mk-tr="beschreibung"]');
        var status = document.querySelector('[data-nx-mk-tr-status]');
        var beschriftung = knopf.querySelector('span');
        if (knopf.getAttribute('data-zustand') === 'uebersetzt') {
            titel.textContent = knopf._original.titel;
            text.innerHTML = knopf._original.text;
            knopf.setAttribute('data-zustand', 'original');
            beschriftung.textContent = knopf.getAttribute('data-t-an');
            return;
        }
        if (knopf._uebersetzt) {
            titel.textContent = knopf._uebersetzt.titel;
            text.innerHTML = knopf._uebersetzt.beschreibung;
            knopf.setAttribute('data-zustand', 'uebersetzt');
            beschriftung.textContent = knopf.getAttribute('data-t-aus');
            return;
        }
        knopf.disabled = true;
        status.hidden = false;
        status.textContent = knopf.getAttribute('data-t-laeuft');
        fetch(knopf.getAttribute('data-url'), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                knopf.disabled = false;
                if (!d.ok) { status.textContent = d.fehler || knopf.getAttribute('data-t-fehler'); return; }
                status.hidden = true;
                knopf._original = { titel: titel.textContent, text: text.innerHTML };
                knopf._uebersetzt = d;   // beschreibung kommt vom Server bereits sicher aufbereitet (asNtext)
                titel.textContent = d.titel;
                text.innerHTML = d.beschreibung;
                knopf.setAttribute('data-zustand', 'uebersetzt');
                beschriftung.textContent = knopf.getAttribute('data-t-aus');
            })
            .catch(function () { knopf.disabled = false; status.textContent = knopf.getAttribute('data-t-fehler'); });
        return bereich;
    }

    // --- Kachel auf der Startseite: alle 6 Sekunden die naechste Anzeige ---
    var ruhig = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    setInterval(function () {
        alle('[data-nx-mk-rotation]').forEach(function (rot) {
            if (rot.matches(':hover') || rot.contains(document.activeElement) || document.hidden) { return; }
            var folien = alle('.nx-mk-folie', rot);
            if (folien.length < 2) { return; }
            var i = folien.findIndex(function (f) { return !f.hidden; });
            var n = (i + 1) % folien.length;
            folien[i].hidden = true;
            folien[i].classList.remove('nx-mk-aktiv');
            folien[n].hidden = false;
            if (!ruhig) { folien[n].classList.add('nx-mk-aktiv'); }
            var punkte = rot.parentNode.querySelectorAll('.nx-mk-punkte span');
            Array.prototype.forEach.call(punkte, function (p, j) { p.classList.toggle('nx-mk-aktiv', j === n); });
        });
    }, 6000);

    // --- Karte ---
    function karten() {
        alle('[data-nx-mk-karte]:not([data-fertig])').forEach(function (el) {
            if (!window.L) { return; }
            el.setAttribute('data-fertig', '1');
            var punkte = [];
            try { punkte = JSON.parse(el.getAttribute('data-punkte')); } catch (e) { return; }
            var kachel = el.getAttribute('data-kachel');
            var karte = L.map(el, { minZoom: 2, maxZoom: 11, scrollWheelZoom: false, worldCopyJump: true });
            karte.attributionControl.setPrefix(false);
            L.tileLayer(kachel + (kachel.indexOf('?') === -1 ? '?' : '&') + 'z={z}&x={x}&y={y}', {
                minZoom: 2, maxZoom: 11,
                attribution: el.getAttribute('data-quelle') + ': © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
            }).addTo(karte);
            karte.on('click', function () { karte.scrollWheelZoom.enable(); });
            var grenzen = [];
            punkte.forEach(function (p, i) {
                // Gleicher Ort: leicht versetzen, damit alle Anzeigen anklickbar bleiben
                var lat = p.lat + (i % 5) * 0.004, lng = p.lng + Math.floor(i / 5) % 5 * 0.004;
                var inhalt = document.createElement('div');
                var art = document.createElement('div');
                art.className = 'nx-mk-leise';
                art.textContent = (p.kat ? p.kat + ' ' : '') + el.getAttribute(p.art === 'biete' ? 'data-t-biete' : 'data-t-suche') + ' · ' + p.ort;
                var a = document.createElement('a');
                a.href = p.url;
                a.textContent = p.titel;
                inhalt.appendChild(a);
                inhalt.appendChild(art);
                L.circleMarker([lat, lng], { radius: 9, weight: 2, color: '#fff', fillOpacity: 0.95, fillColor: p.art === 'biete' ? '#2f7d4f' : '#c08a1e' })
                    .bindPopup(inhalt).addTo(karte);
                grenzen.push([lat, lng]);
            });
            if (grenzen.length) { karte.fitBounds(grenzen, { padding: [30, 30], maxZoom: 9 }); } else { karte.setView([48, 10], 4); }
        });
    }

    function start() {
        karten();
        alle('[data-nx-mk-kategorie]').forEach(lebensmittelHinweis);
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
    document.addEventListener('humhub:ready', start);
    if (window.jQuery) { jQuery(document).on('humhub:ready', start); }
})();
