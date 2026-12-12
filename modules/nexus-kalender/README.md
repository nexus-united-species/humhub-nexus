# nexus-kalender

Zeigt einen fertig gestalteten Kalender zum Umblättern: eine einzige HTML-Datei, in der Bilder, Schriften und Code
stecken. Lesen dürfen alle Angemeldeten; die Datei liegt außerhalb des öffentlichen Bereichs. Ist der Kalender fertig
(`entwurf` aus), kann man ihn herunterladen und in Kreise teilen; mit `oeffentlich` gibt es zusätzlich eine Seite ohne
Anmeldung (`/nexus-kalender/oeffentlich/index`) zum Weitergeben und Herunterladen.

## Einrichten

1. Ordner anlegen (Vorgabe `/data/nexus-kalender`, muss für den Webserver lesbar sein), darin `index.html` und
   optional `deckblatt.jpg`.
2. Modul einschalten.
3. Einstellungen unter `'modules' => ['nexus-kalender' => [...]]`:
   - `kreise`: Kreise (Space-IDs) mit Menüpunkt
   - `jahr`: Jahr im Titel
   - `ordner`: anderer Ablageort
   - `entwurf`: Vorgabe `true`: Hinweis „Entwurf“, kein Herunterladen, kein Teilen in Kreise
   - `oeffentlich`: Vorgabe `false`: öffentliche Seite mit „Link weitergeben“ und „Herunterladen“. Wirkt nur ohne
     Entwurf und mit dem Modul `nexus-teilen` (Rahmen, Einladung, Impressum/Datenschutz). Nicht in Suchmaschinen
     (`noindex`), weil der Kalender meist Namen und Fotos zeigt.
   - `bestellLink`: Adresse für den Knopf „Bestellen“

Neue Fassung: `index.html` ersetzen. Die Adresse bleibt, die neue Fassung kommt beim nächsten Öffnen an.

Die Sicherheitsregeln der Kalender-Datei stehen in `services/Datei.php` (`Datei::CSP`) und gelten nur für diese Antwort. Die Datei
muss ohne Inhalte von außen auskommen.
