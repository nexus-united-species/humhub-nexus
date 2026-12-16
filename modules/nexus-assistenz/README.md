# N.E.X.U.S. Assistenz

Eine Person bekommt viele private Nachrichten und möchte, dass eine Vertrauensperson (Assistenz) mitliest und in
Absprache antwortet – **offen, nicht heimlich**:

- Wer der Person schreibt, sieht vorher einen Hinweis: im Fenster „Neue Nachricht“, sobald die Person der einzige
  Empfänger ist, und unter der Unterhaltung.
- Die Assistenz tritt der Unterhaltung als normale Teilnehmerin bei („ist beigetreten“) und antwortet unter ihrem
  eigenen Namen. Niemand bekommt Zugriff auf das Konto der Person.
- Gilt nur für Unterhaltungen **zu zweit**, die **nach dem Stichtag** begonnen wurden. Ältere Nachrichten wurden ohne
  Hinweis geschrieben und bleiben privat; Gruppen-Unterhaltungen bleiben unberührt.
- Die Person kann jede Unterhaltung auf **„Nur für mich“** stellen: Die Assistenz verlässt sie und kommt nicht wieder.
  „… dazuholen“ macht das rückgängig.

Das Nachrichten-Modul (mail) bleibt unverändert; eingehängt wird über Ereignisse.

## Einstellungen (`/data/config/common.php`)

```php
'modules' => [
    'nexus-assistenz' => [
        'inhaber' => 1,                     // Konto der Person
        'assistenz' => [16],                // Konten der Assistenz
        'ab' => '2026-12-16 20:00:00',      // Stichtag (Serverzeit)
        'ohne' => [29],                     // Konten, deren Unterhaltungen nicht zählen (z. B. ein Bot)
    ],
],
```

Ohne `inhaber`, `assistenz` und `ab` tut das Modul nichts. Erst einspielen und einschalten, dann eintragen.
