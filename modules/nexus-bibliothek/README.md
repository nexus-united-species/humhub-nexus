# N.E.X.U.S. Bibliothek

Zeigt die Linkliste (Marktplatz-Modul `linklist`) eines Kreises als eigene Seite oben in der Navigation, für alle
Angemeldeten – auch für Menschen, die dem Kreis nicht angehören (die Linkliste selbst lässt nur Mitglieder hinein).
Nur lesen, mit „Gefällt mir“ und Kommentaren; ergänzt und gepflegt wird weiter im Kreis.

Einstellungen (`/data/config/common.php`, erst einspielen und einschalten, dann eintragen):

```php
'nexus-bibliothek' => [
    'kreis' => 5,
    'titel' => ['de' => 'Bibliothek des Wandels', 'en' => 'Library of Change'],
    'einleitung' => ['de' => '…', 'en' => '…'],
    'dank' => ['de' => '…', 'en' => '…'],
],
```

Die Kategorien sind zugeklappt; das Aufklappen kommt aus `nexus-orientierung` (Klassen `nx-ll-*`). Kategorien ohne lesbare
Links werden nicht gezeigt.
