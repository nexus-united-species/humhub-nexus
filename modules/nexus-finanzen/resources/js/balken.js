/*
 * Spendenbalken: Fuellstand setzen und "fuer heute ausblenden" (nur in diesem Browser gemerkt).
 * HumHub haengt den Balken bei jedem Seitenwechsel (pjax) neu an -- dann bleibt nur der neueste stehen.
 */
(function () {
    var MERKER = 'nx-fin-balken-zu';

    function heute() {
        var d = new Date();
        return d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate();
    }

    function ausgeblendet() {
        try { return window.localStorage.getItem(MERKER) === heute(); } catch (e) { return false; }
    }

    function einrichten() {
        var alle = document.querySelectorAll('.nx-fin-balken');
        if (!alle.length) { return; }
        for (var i = 0; i < alle.length - 1; i++) { alle[i].parentNode.removeChild(alle[i]); }
        var balken = alle[alle.length - 1];
        if (balken.getAttribute('data-nx-fb-fertig')) { return; }
        balken.setAttribute('data-nx-fb-fertig', '1');
        if (ausgeblendet()) { balken.hidden = true; return; }
        var fuellung = balken.querySelector('.nx-fb-fuellung');
        if (fuellung) { fuellung.style.width = Math.max(0, Math.min(100, parseInt(balken.getAttribute('data-prozent'), 10) || 0)) + '%'; }
        var zu = balken.querySelector('.nx-fb-zu');
        if (zu) {
            zu.addEventListener('click', function () {
                try { window.localStorage.setItem(MERKER, heute()); } catch (e) { /* privates Fenster: nur jetzt ausblenden */ }
                balken.hidden = true;
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', einrichten);
    } else {
        einrichten();
    }
    if (window.jQuery) { window.jQuery(document).on('humhub:ready pjax:end', einrichten); }
})();
