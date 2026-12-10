# N.E.X.U.S. Marktplatz

Classified ads for a HumHub community: people **offer** and **search** goods, services, knowledge and courses,
rooms, rides, food and more. Every ad says what it **accepts** – euro, community currencies (e.g. Gradido, Ğ1),
swap, time or "give away". The list of currencies is maintained by the marketplace admins in the portal.

**No money flows through the platform.** People pay each other directly. (Handling payments for others would
quickly require a licence as a payment service.)

## Features

- Top menu entry "Marktplatz", list with filters (offer/search, category, currency, text, place + radius) and a map view
- Ad page with photos, accepted currencies with optional price, place, owner, "met in person" count
  (from `nexus-agora`, if installed), message button, bookmark, translate button (`nexus-translate`), comments
- Commercial offers allowed: name, address and e-mail are then required and shown at the ad
- Optional: also show the ad in a local circle (spaces with sort order 200–299 where the person is a member)
- "My ads & bookmarks": status (available / reserved / done), extend by 30 days, delete
- Moderation: report ads; system admins, people with "Manage all content" and admins of the marketplace space can hide
  (with a reason sent to the owner) or delete ads
- Rotating tile on the dashboard
- Daily reminder shortly before an ad expires (needs `nexus-arbeitszeit` for the private messages)
- UI texts in German, English, Spanish, Russian, French, Dutch, Greek

## Setup

1. Enable the module: `/app/yii module/enable nexus-marktplatz` (creates the tables, 12 categories, 7 payment types).
2. Create the image folder outside the web root and give it to the web server user, e.g.
   `mkdir /data/nexus-marktplatz-bilder && chown www-data:www-data /data/nexus-marktplatz-bilder`.
3. **Then** add the space that holds the ads (comments and search run there) to `protected/config/common.php`:

```php
'modules' => [
    'nexus-marktplatz' => [
        'kreis' => 32,                       // space ID of the marketplace space (required)
        // 'bilderPfad' => '/data/nexus-marktplatz-bilder',
        // 'ortsKreisSortierung' => [200, 299],
    ],
],
```

Without `kreis` the marketplace stays hidden.

Uses, if present: `nexus-karte` (place search and map tiles via the server), `nexus-agora` (met in person),
`nexus-translate` (translation), `nexus-arbeitszeit` (private notifications).
