<?php

namespace nexus\modules\bibliothek\services;

use Yii;

/** Oberflaechentexte (DE/EN/ES/RU/FR/NL/EL) */
class Texte
{
    private const T = [
        'de' => ['menue' => 'Bibliothek', 'pflegen' => 'Link ergänzen oder ändern: in der Linkliste von %s', 'beitreten' => 'Du möchtest einen Link ergänzen? Tritt dem Kreis %s bei – dort wird die Sammlung gepflegt.', 'leer' => 'Hier stehen noch keine Links.', 'links' => '%d Links'],
        'en' => ['menue' => 'Library', 'pflegen' => 'Add or change a link: in the link list of %s', 'beitreten' => 'Would you like to add a link? Join the circle %s – that is where the collection is maintained.', 'leer' => 'There are no links here yet.', 'links' => '%d links'],
        'es' => ['menue' => 'Biblioteca', 'pflegen' => 'Añadir o cambiar un enlace: en la lista de enlaces de %s', 'beitreten' => '¿Quieres añadir un enlace? Únete al círculo %s: allí se cuida la colección.', 'leer' => 'Aquí todavía no hay enlaces.', 'links' => '%d enlaces'],
        'ru' => ['menue' => 'Библиотека', 'pflegen' => 'Добавить или изменить ссылку: в списке ссылок круга %s', 'beitreten' => 'Хочешь добавить ссылку? Вступи в круг %s – там ведётся коллекция.', 'leer' => 'Здесь пока нет ссылок.', 'links' => 'Ссылок: %d'],
        'fr' => ['menue' => 'Bibliothèque', 'pflegen' => 'Ajouter ou modifier un lien : dans la liste de liens de %s', 'beitreten' => 'Tu veux ajouter un lien ? Rejoins le cercle %s – c’est là que la collection est entretenue.', 'leer' => 'Il n’y a pas encore de liens ici.', 'links' => '%d liens'],
        'nl' => ['menue' => 'Bibliotheek', 'pflegen' => 'Een link toevoegen of wijzigen: in de linklijst van %s', 'beitreten' => 'Wil je een link toevoegen? Word lid van de kring %s – daar wordt de verzameling bijgehouden.', 'leer' => 'Hier staan nog geen links.', 'links' => '%d links'],
        'el' => ['menue' => 'Βιβλιοθήκη', 'pflegen' => 'Πρόσθεσε ή άλλαξε σύνδεσμο: στη λίστα συνδέσμων του %s', 'beitreten' => 'Θέλεις να προσθέσεις σύνδεσμο; Γίνε μέλος του κύκλου %s – εκεί συντηρείται η συλλογή.', 'leer' => 'Δεν υπάρχουν ακόμη σύνδεσμοι εδώ.', 'links' => '%d σύνδεσμοι'],
    ];

    public static function t(string $k): string
    {
        $code = strtolower(explode('-', (string)Yii::$app->language)[0]);
        return self::T[$code][$k] ?? self::T['en'][$k] ?? $k;
    }
}
