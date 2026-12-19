/*
 * Zurueck an dieselbe Stelle in "Letzte Aktivitaeten" (Kasten rechts auf der Uebersicht).
 *
 * HumHub laedt den Kasten beim Zurueckkommen neu -- nur mit den ersten Eintraegen, ganz oben.
 * Wer weit hinuntergescrollt hatte, verlor die Stelle. Deshalb: beim Anklicken eines Eintrags merken,
 * welcher es war (nur im Browser, nur fuer diesen Tab), und beim Zurueckkommen so lange nachladen,
 * bis er wieder da ist, dorthin scrollen und ihn kurz hervorheben.
 *
 * Ab HumHub 1.19 ist der Kasten kein "Stream" mehr, sondern das Widget activity.ActivityBox:
 * Kasten #activity-box-content, Eintraege .activity-entry[data-activity-id], am Ende .stream-end,
 * solange es mehr gibt; nachgeladen wird mit loadMore() (je 10 Eintraege).
 */
(function () {
    if (window.nexusOrientierung) { return; }
    window.nexusOrientierung = true;

    var SCHLUESSEL = 'nexus-orientierung-aktivitaet';
    var MAX_ALTER_MS = 60 * 60 * 1000;     // nach einer Stunde zaehlt es nicht mehr als "zurueck"
    var MAX_NACHLADEN = 30;                // hoechstens 30 x 10 Eintraege nachladen
    var WARTEN_MS = 200;
    var MAX_WARTEN = 75;                   // ~15 Sekunden auf den Kasten warten
    var MARKIERT_MS = 2500;
    var zurueck = false;

    try {
        var nav = performance.getEntriesByType('navigation')[0];
        zurueck = !!nav && nav.type === 'back_forward';
    } catch (e) { /* aeltere Browser: nur Seitenwechsel ohne Neuladen */ }
    window.addEventListener('popstate', function () { zurueck = true; });

    function lesen() {
        try { return JSON.parse(sessionStorage.getItem(SCHLUESSEL) || 'null'); } catch (e) { return null; }
    }
    function schreiben(wert) {
        try {
            if (wert) { sessionStorage.setItem(SCHLUESSEL, JSON.stringify(wert)); } else { sessionStorage.removeItem(SCHLUESSEL); }
        } catch (e) { /* privates Fenster o. ae.: dann eben ohne */ }
    }
    function hier() { return location.pathname + location.search; }

    var KASTEN = '#activity-box-content';

    // Klick auf einen Eintrag im Kasten: Stelle merken
    document.addEventListener('click', function (e) {
        var eintrag = e.target.closest && e.target.closest(KASTEN + ' [data-activity-id]');
        if (!eintrag) { return; }
        var kasten = document.querySelector(KASTEN);
        schreiben({
            seite: hier(),
            id: eintrag.getAttribute('data-activity-id'),
            oben: kasten ? kasten.scrollTop : 0,
            fenster: window.scrollY,
            zeit: Date.now()
        });
    }, true);

    function kastenWidget(kasten) {
        try {
            var w = humhub.require('ui.widget').Widget.instance(kasten);
            return w && typeof w.loadMore === 'function' ? w : null;
        } catch (e) { return null; }
    }

    function zeigen(kasten, el, stelle) {
        if (kasten.scrollHeight > kasten.clientHeight + 5) {
            kasten.scrollTop += el.getBoundingClientRect().top - kasten.getBoundingClientRect().top - kasten.clientHeight / 3;
            try { window.jQuery(kasten).getNiceScroll().resize(); } catch (e) { /* ohne Zierleiste */ }
        }
        if (stelle.fenster > 0) { window.scrollTo(0, stelle.fenster); }
        var r = el.getBoundingClientRect();
        if (r.top < 0 || r.bottom > window.innerHeight) {
            window.scrollBy(0, r.top - window.innerHeight / 3);
        }
        el.classList.add('nx-or-markiert');
        setTimeout(function () { el.classList.remove('nx-or-markiert'); }, MARKIERT_MS);
    }

    function wiederherstellen() {
        var stelle = lesen();
        if (!zurueck || !stelle || stelle.seite !== hier() || Date.now() - stelle.zeit > MAX_ALTER_MS) {
            zurueck = false;
            return;
        }
        zurueck = false;
        schreiben(null);
        if (!stelle.id) { return; }       // gemerkt mit einer alten Fassung dieses Skripts
        var gewartet = 0, nachgeladen = 0;
        (function versuch() {
            var kasten = document.querySelector(KASTEN);
            var widget = kasten && kastenWidget(kasten);
            if (!widget) {
                if (gewartet++ < MAX_WARTEN) { setTimeout(versuch, WARTEN_MS); }
                return;
            }
            var el = kasten.querySelector('[data-activity-id="' + String(stelle.id).replace(/[^0-9]/g, '') + '"]');
            // Kasten noch nicht fertig aufgebaut (Hoehe 0)? Kurz warten, sonst greift das Rollen nicht.
            if (el && kasten.clientHeight === 0 && gewartet++ < MAX_WARTEN) { setTimeout(versuch, WARTEN_MS); return; }
            if (el) { zeigen(kasten, el, stelle); return; }
            var ende = kasten.querySelector('.stream-end');
            if (ende && window.jQuery(ende).data('isLoading')) {
                if (gewartet++ < MAX_WARTEN) { setTimeout(versuch, WARTEN_MS); }
                return;
            }
            if (!ende || nachgeladen++ >= MAX_NACHLADEN) {
                if (stelle.fenster > 0) { window.scrollTo(0, stelle.fenster); }
                return;
            }
            widget.loadMore();                // laedt 10 weitere; danach erneut nachsehen
            setTimeout(versuch, WARTEN_MS);
        })();
    }

    // ── Vorschau-Fenster mit "Zurück" schließen ─────────────────────────
    // PDFs (Modul pdf-viewer) und die Datei-Ansicht öffnen sich als Fenster über der Seite, nicht als
    // neue Seite. "Zurück" im Browser verließ deshalb gleich die ganze Seite -- aus der Übersicht
    // landete man z. B. bei "Kreise" und musste die Stelle neu suchen (Rückmeldung eines Mitgestalters).
    // Jetzt bekommt das geöffnete Fenster einen eigenen Schritt im Verlauf: "Zurück" schließt nur das
    // Fenster. Wird es über das Kreuz geschlossen, wird dieser Schritt wieder entfernt.
    var VORSCHAU_MARKE = 'nexusVorschau';
    var VORSCHAU_NACHLAUF_MS = 300;        // Datei-Ansicht -> PDF: kurz ist kein Fenster offen
    var DATEI_KLICK_GILT_MS = 10000;
    var dateiAnsichtGeklickt = 0;
    var schliesstUeberZurueck = false;

    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('a[href*="/file/view"]')) { dateiAnsichtGeklickt = Date.now(); }
    }, true);

    function istVorschau(fenster) {
        if (fenster.id === 'pdf-viewer-modal') { return true; }
        return fenster.id === 'globalModal' && Date.now() - dateiAnsichtGeklickt < DATEI_KLICK_GILT_MS;
    }
    function offeneVorschauen() {
        return Array.prototype.filter.call(document.querySelectorAll('.modal.show'), function (m) {
            return m.getAttribute('data-nexus-vorschau') === '1';
        });
    }
    function unserSchritt() { return !!(history.state && history.state[VORSCHAU_MARKE]); }

    function fensterZu(fenster) {
        try {
            if (window.bootstrap && window.bootstrap.Modal) { window.bootstrap.Modal.getOrCreateInstance(fenster).hide(); return; }
        } catch (e) { /* weiter unten versuchen */ }
        var knopf = fenster.querySelector('[data-bs-dismiss="modal"], [data-dismiss="modal"]');
        if (knopf) { knopf.click(); }
    }

    document.addEventListener('shown.bs.modal', function (e) {
        var fenster = e.target;
        if (!fenster || !fenster.classList || !fenster.classList.contains('modal') || !istVorschau(fenster)) { return; }
        fenster.setAttribute('data-nexus-vorschau', '1');
        if (fenster.id === 'globalModal') { dateiAnsichtGeklickt = 0; }
        if (unserSchritt()) { return; }   // Datei-Ansicht -> PDF: ein Schritt reicht für beide
        var stand = {};
        if (history.state && typeof history.state === 'object') {
            Object.keys(history.state).forEach(function (k) { stand[k] = history.state[k]; });
        }
        stand[VORSCHAU_MARKE] = true;
        history.pushState(stand, '', location.href);
    });

    document.addEventListener('hidden.bs.modal', function (e) {
        var fenster = e.target;
        if (!fenster || fenster.getAttribute('data-nexus-vorschau') !== '1') { return; }
        fenster.removeAttribute('data-nexus-vorschau');
        if (schliesstUeberZurueck) { return; }
        // Erst nachsehen, ob gleich das nächste Vorschau-Fenster aufgeht oder die Seite wechselt --
        // dann den Schritt nicht entfernen.
        setTimeout(function () {
            if (offeneVorschauen().length === 0 && unserSchritt()) { history.back(); }
        }, VORSCHAU_NACHLAUF_MS);
    });

    window.addEventListener('popstate', function () {
        if (unserSchritt()) { return; }
        var offen = offeneVorschauen();
        if (offen.length === 0) { return; }
        zurueck = false;                  // nur ein Fenster geschlossen, keine Seite zurück
        schliesstUeberZurueck = true;
        offen.forEach(fensterZu);
        setTimeout(function () { schliesstUeberZurueck = false; }, VORSCHAU_NACHLAUF_MS * 2);
    });

    if (window.jQuery) {
        window.jQuery(document).on('humhub:ready', wiederherstellen);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', wiederherstellen);
    } else {
        wiederherstellen();
    }
})();

/*
 * Linkliste mit zugeklappten Kategorien (controllers/LinklisteController): Antippen einer Kategorie laedt ihre Links
 * nach. Welche Kategorien offen waren, merkt sich nur der Browser-Tab -- nach "Link hinzufuegen" oder Zurueck sind
 * sie wieder offen.
 */
(function () {
    if (window.nexusLinkliste) { return; }
    window.nexusLinkliste = true;

    function liste(el) { return el.closest('.nx-ll'); }
    function schluessel(l) { return 'nexus-linkliste-offen-' + l.getAttribute('data-nx-ll-schluessel'); }

    function offeneMerken(l) {
        try {
            var ids = [];
            l.querySelectorAll('.nx-ll-kopf[aria-expanded="true"]').forEach(function (k) {
                ids.push(k.closest('.nx-ll-kategorie').getAttribute('data-id'));
            });
            sessionStorage.setItem(schluessel(l), JSON.stringify(ids));
        } catch (e) { /* ohne sessionStorage: nichts merken */ }
    }

    function laden(inhalt, l) {
        // Hauptthema: die Unterrubriken stehen schon da, es gibt nichts zu laden
        if (!inhalt.hasAttribute('data-nx-ll-url') || inhalt.getAttribute('data-nx-ll-geladen') === '1'
            || inhalt.getAttribute('data-nx-ll-laeuft') === '1') {
            return Promise.resolve();
        }
        inhalt.setAttribute('data-nx-ll-laeuft', '1');
        inhalt.innerHTML = '<p class="nx-ll-hinweis">' + l.getAttribute('data-nx-ll-laden') + '</p>';
        return Promise.resolve(jQuery.ajax({ url: inhalt.getAttribute('data-nx-ll-url'), dataType: 'html' })).then(function (html) {
            jQuery(inhalt).html(html);
            inhalt.setAttribute('data-nx-ll-geladen', '1');
            try { humhub.require('ui.additions').applyTo(inhalt); } catch (e) { /* Zusatzfunktionen fehlen: Links gehen trotzdem */ }
        }, function () {
            var p = document.createElement('p');
            p.className = 'nx-ll-hinweis nx-ll-fehler';
            p.textContent = l.getAttribute('data-nx-ll-fehler');
            inhalt.innerHTML = '';
            inhalt.appendChild(p);
        }).then(function () { inhalt.removeAttribute('data-nx-ll-laeuft'); });
    }

    // Nur der eigene Inhalt -- ein Hauptthema enthaelt die Inhalte seiner Unterrubriken
    function eigenerInhalt(kat) {
        for (var i = 0; i < kat.children.length; i++) {
            if (kat.children[i].classList.contains('nx-ll-inhalt')) { return kat.children[i]; }
        }
        return null;
    }

    function setzen(kopf, offen, merken) {
        var kat = kopf.closest('.nx-ll-kategorie');
        var inhalt = eigenerInhalt(kat);
        var l = liste(kopf);
        kopf.setAttribute('aria-expanded', offen ? 'true' : 'false');
        kat.classList.toggle('nx-ll-offen', offen);
        inhalt.hidden = !offen;
        if (merken) { offeneMerken(l); }
        return offen ? laden(inhalt, l) : Promise.resolve();
    }

    document.addEventListener('click', function (e) {
        var kopf = e.target.closest ? e.target.closest('.nx-ll-kopf') : null;
        if (kopf) {
            var inhalt = eigenerInhalt(kopf.closest('.nx-ll-kategorie'));
            // Nach einem Ladefehler oeffnet erneutes Antippen nicht nur, sondern laedt neu
            setzen(kopf, kopf.getAttribute('aria-expanded') !== 'true' || inhalt.querySelector('.nx-ll-fehler') !== null, true);
            return;
        }
        var alle = e.target.closest ? e.target.closest('[data-nx-ll-alle]') : null;
        if (alle) {
            var l = liste(alle);
            var auf = alle.getAttribute('data-nx-ll-alle') === 'auf';
            var koepfe = Array.prototype.slice.call(l.querySelectorAll('.nx-ll-kopf'));
            // Nacheinander laden, damit der Server nicht 50 Anfragen auf einmal bekommt
            koepfe.reduce(function (kette, k) {
                return kette.then(function () { return setzen(k, auf, false); });
            }, Promise.resolve()).then(function () { offeneMerken(l); });
        }
    });

    function wiederherstellen() {
        document.querySelectorAll('.nx-ll:not([data-nx-ll-bereit])').forEach(function (l) {
            l.setAttribute('data-nx-ll-bereit', '1');
            var ids = [];
            try { ids = JSON.parse(sessionStorage.getItem(schluessel(l)) || '[]'); } catch (e) { ids = []; }
            ids.forEach(function (id) {
                var k = l.querySelector('.nx-ll-kategorie[data-id="' + String(id).replace(/[^a-z0-9]/g, '') + '"] .nx-ll-kopf');
                // Unterrubrik eines zugeklappten Hauptthemas nicht unsichtbar nachladen
                if (k && !k.closest('.nx-ll-inhalt[hidden]')) { setzen(k, true, false); }
            });
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', wiederherstellen);
    } else {
        wiederherstellen();
    }
    jQuery(document).on('humhub:ready', wiederherstellen);
})();
