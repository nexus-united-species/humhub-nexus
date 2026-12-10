<?php

use humhub\components\Migration;

/**
 * Marktplatz: Anzeigen, Kategorien, Waehrungen (je Anzeige mit optionalem Preis), Bilder, Merkliste, Meldungen.
 * Kategorien und Waehrungen bekommen eine Grundausstattung; danach pflegen die Admins sie im Portal.
 */
class m261210_300000_init extends Migration
{
    private const KATEGORIEN = [
        ['waren', '📦', ['de' => 'Waren & Gegenstände', 'en' => 'Goods & items', 'es' => 'Artículos y objetos', 'ru' => 'Товары и вещи', 'fr' => 'Biens & objets', 'nl' => 'Goederen & spullen', 'el' => 'Αγαθά & αντικείμενα'], 0],
        ['dienst', '🛠️', ['de' => 'Dienstleistungen', 'en' => 'Services', 'es' => 'Servicios', 'ru' => 'Услуги', 'fr' => 'Services', 'nl' => 'Diensten', 'el' => 'Υπηρεσίες'], 0],
        ['wissen', '🎓', ['de' => 'Wissen & Kurse', 'en' => 'Knowledge & courses', 'es' => 'Conocimiento y cursos', 'ru' => 'Знания и курсы', 'fr' => 'Savoirs & cours', 'nl' => 'Kennis & cursussen', 'el' => 'Γνώση & μαθήματα'], 0],
        ['raum', '🏠', ['de' => 'Räume & Unterkunft', 'en' => 'Rooms & accommodation', 'es' => 'Espacios y alojamiento', 'ru' => 'Помещения и жильё', 'fr' => 'Espaces & hébergement', 'nl' => 'Ruimtes & onderdak', 'el' => 'Χώροι & διαμονή'], 0],
        ['mitfahren', '🚗', ['de' => 'Mitfahren & Transport', 'en' => 'Rides & transport', 'es' => 'Viajes compartidos y transporte', 'ru' => 'Попутки и перевозки', 'fr' => 'Covoiturage & transport', 'nl' => 'Meerijden & vervoer', 'el' => 'Συνεπιβατισμός & μεταφορές'], 0],
        ['lebensmittel', '🥕', ['de' => 'Lebensmittel & Selbstgemachtes', 'en' => 'Food & homemade', 'es' => 'Alimentos y hecho en casa', 'ru' => 'Продукты и домашнее', 'fr' => 'Alimentation & fait maison', 'nl' => 'Voedsel & zelfgemaakt', 'el' => 'Τρόφιμα & σπιτικά'], 1],
        ['handwerk', '🔨', ['de' => 'Handwerk & Reparatur', 'en' => 'Crafts & repairs', 'es' => 'Oficios y reparaciones', 'ru' => 'Ремесло и ремонт', 'fr' => 'Artisanat & réparation', 'nl' => 'Ambacht & reparatie', 'el' => 'Χειροτεχνία & επισκευές'], 0],
        ['gesundheit', '🌿', ['de' => 'Gesundheit & Wohlbefinden', 'en' => 'Health & well-being', 'es' => 'Salud y bienestar', 'ru' => 'Здоровье и благополучие', 'fr' => 'Santé & bien-être', 'nl' => 'Gezondheid & welzijn', 'el' => 'Υγεία & ευεξία'], 0],
        ['garten', '🌱', ['de' => 'Garten & Landwirtschaft', 'en' => 'Garden & farming', 'es' => 'Jardín y agricultura', 'ru' => 'Сад и сельское хозяйство', 'fr' => 'Jardin & agriculture', 'nl' => 'Tuin & landbouw', 'el' => 'Κήπος & γεωργία'], 0],
        ['familie', '👨‍👩‍👧', ['de' => 'Kinder & Familie', 'en' => 'Children & family', 'es' => 'Niños y familia', 'ru' => 'Дети и семья', 'fr' => 'Enfants & famille', 'nl' => 'Kinderen & gezin', 'el' => 'Παιδιά & οικογένεια'], 0],
        ['kunst', '🎨', ['de' => 'Kunst & Kreatives', 'en' => 'Art & creativity', 'es' => 'Arte y creatividad', 'ru' => 'Искусство и творчество', 'fr' => 'Art & création', 'nl' => 'Kunst & creatief', 'el' => 'Τέχνη & δημιουργία'], 0],
        ['sonstiges', '✨', ['de' => 'Sonstiges', 'en' => 'Other', 'es' => 'Otros', 'ru' => 'Другое', 'fr' => 'Divers', 'nl' => 'Overig', 'el' => 'Άλλα'], 0],
    ];

    private const WAEHRUNGEN = [
        ['Euro', '€', '💶', 'waehrung', '', null],
        ['Gradido', 'GDD', '🌸', 'waehrung', 'https://gradido.net', null],
        ['Ğ1 (June)', 'Ğ1', '🔷', 'waehrung', 'https://monnaie-libre.fr', null],
        ['Abundance', '', '🌾', 'waehrung', '', null],
        ['Tausch', '', '🔄', 'tausch', '', ['de' => 'Tausch', 'en' => 'Swap', 'es' => 'Trueque', 'ru' => 'Обмен', 'fr' => 'Échange', 'nl' => 'Ruil', 'el' => 'Ανταλλαγή']],
        ['Zeit', 'Std.', '⏳', 'zeit', '', ['de' => 'Zeit', 'en' => 'Time', 'es' => 'Tiempo', 'ru' => 'Время', 'fr' => 'Temps', 'nl' => 'Tijd', 'el' => 'Χρόνος']],
        ['Verschenken', '', '🎁', 'geschenk', '', ['de' => 'Verschenken', 'en' => 'Give away', 'es' => 'Regalo', 'ru' => 'Даром', 'fr' => 'Don', 'nl' => 'Weggeven', 'el' => 'Δωρεάν']],
    ];

    public function safeUp()
    {
        $this->safeCreateTable('nexus_markt_kategorie', [
            'id' => $this->primaryKey(),
            'schluessel' => $this->string(40)->notNull()->unique(),
            'symbol' => $this->string(16)->notNull()->defaultValue(''),
            'namen' => $this->text()->notNull(),
            'hinweis_lebensmittel' => $this->boolean()->notNull()->defaultValue(0),
            'sortierung' => $this->integer()->notNull()->defaultValue(100),
            'aktiv' => $this->boolean()->notNull()->defaultValue(1),
        ]);
        $this->safeCreateTable('nexus_markt_waehrung', [
            'id' => $this->primaryKey(),
            'name' => $this->string(60)->notNull(),
            'namen' => $this->text()->null(),
            'zeichen' => $this->string(12)->notNull()->defaultValue(''),
            'symbol' => $this->string(16)->notNull()->defaultValue(''),
            'art' => $this->string(12)->notNull()->defaultValue('waehrung'),
            'beschreibung' => $this->string(500)->notNull()->defaultValue(''),
            'link' => $this->string(255)->notNull()->defaultValue(''),
            'sortierung' => $this->integer()->notNull()->defaultValue(100),
            'aktiv' => $this->boolean()->notNull()->defaultValue(1),
        ]);
        $this->safeCreateTable('nexus_markt_anzeige', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'art' => $this->string(10)->notNull(),
            'kategorie_id' => $this->integer()->notNull(),
            'titel' => $this->string(120)->notNull(),
            'beschreibung' => $this->text()->notNull(),
            'ort' => $this->string(120)->notNull()->defaultValue(''),
            'lat' => $this->decimal(8, 4)->null(),
            'lng' => $this->decimal(8, 4)->null(),
            'online' => $this->boolean()->notNull()->defaultValue(0),
            'bis' => $this->date()->notNull(),
            'stand' => $this->string(12)->notNull()->defaultValue('verfuegbar'),
            'gewerblich' => $this->boolean()->notNull()->defaultValue(0),
            'anbieter_name' => $this->string(160)->notNull()->defaultValue(''),
            'anbieter_anschrift' => $this->string(300)->notNull()->defaultValue(''),
            'anbieter_email' => $this->string(160)->notNull()->defaultValue(''),
            'oeffentlich' => $this->boolean()->notNull()->defaultValue(0),
            'ortskreis_id' => $this->integer()->null(),
            'ausgeblendet' => $this->boolean()->notNull()->defaultValue(0),
            'ausgeblendet_grund' => $this->string(500)->null(),
            'ausgeblendet_von' => $this->integer()->null(),
            'erinnert_am' => $this->dateTime()->null(),
            'erstellt_am' => $this->dateTime()->notNull(),
            'geaendert_am' => $this->dateTime()->notNull(),
        ]);
        $this->safeCreateIndex('idx_nx_markt_anzeige_liste', 'nexus_markt_anzeige', ['ausgeblendet', 'stand', 'bis']);
        $this->safeCreateIndex('idx_nx_markt_anzeige_user', 'nexus_markt_anzeige', 'user_id');
        $this->safeCreateIndex('idx_nx_markt_anzeige_kreis', 'nexus_markt_anzeige', 'ortskreis_id');
        $this->safeAddForeignKey('fk_nx_markt_anzeige_kat', 'nexus_markt_anzeige', 'kategorie_id', 'nexus_markt_kategorie', 'id', 'RESTRICT');
        $this->safeCreateTable('nexus_markt_anzeige_waehrung', [
            'anzeige_id' => $this->integer()->notNull(),
            'waehrung_id' => $this->integer()->notNull(),
            'preis' => $this->string(60)->notNull()->defaultValue(''),
        ]);
        $this->safeAddPrimaryKey('pk_nx_markt_aw', 'nexus_markt_anzeige_waehrung', ['anzeige_id', 'waehrung_id']);
        $this->safeAddForeignKey('fk_nx_markt_aw_anzeige', 'nexus_markt_anzeige_waehrung', 'anzeige_id', 'nexus_markt_anzeige', 'id', 'CASCADE');
        $this->safeAddForeignKey('fk_nx_markt_aw_waehrung', 'nexus_markt_anzeige_waehrung', 'waehrung_id', 'nexus_markt_waehrung', 'id', 'RESTRICT');
        $this->safeCreateTable('nexus_markt_bild', [
            'id' => $this->primaryKey(),
            'anzeige_id' => $this->integer()->notNull(),
            'datei' => $this->string(60)->notNull(),
            'position' => $this->integer()->notNull()->defaultValue(0),
        ]);
        $this->safeAddForeignKey('fk_nx_markt_bild_anzeige', 'nexus_markt_bild', 'anzeige_id', 'nexus_markt_anzeige', 'id', 'CASCADE');
        $this->safeCreateTable('nexus_markt_merk', [
            'user_id' => $this->integer()->notNull(),
            'anzeige_id' => $this->integer()->notNull(),
            'erstellt_am' => $this->dateTime()->notNull(),
        ]);
        $this->safeAddPrimaryKey('pk_nx_markt_merk', 'nexus_markt_merk', ['user_id', 'anzeige_id']);
        $this->safeAddForeignKey('fk_nx_markt_merk_anzeige', 'nexus_markt_merk', 'anzeige_id', 'nexus_markt_anzeige', 'id', 'CASCADE');
        $this->safeCreateTable('nexus_markt_meldung', [
            'id' => $this->primaryKey(),
            'anzeige_id' => $this->integer()->notNull(),
            'user_id' => $this->integer()->notNull(),
            'grund' => $this->string(500)->notNull(),
            'erstellt_am' => $this->dateTime()->notNull(),
            'erledigt_von' => $this->integer()->null(),
            'erledigt_am' => $this->dateTime()->null(),
        ]);
        $this->safeAddForeignKey('fk_nx_markt_meldung_anzeige', 'nexus_markt_meldung', 'anzeige_id', 'nexus_markt_anzeige', 'id', 'CASCADE');

        foreach (self::KATEGORIEN as $i => [$schluessel, $symbol, $namen, $lebensmittel]) {
            $this->insert('nexus_markt_kategorie', [
                'schluessel' => $schluessel, 'symbol' => $symbol, 'hinweis_lebensmittel' => $lebensmittel,
                'namen' => json_encode($namen, JSON_UNESCAPED_UNICODE), 'sortierung' => ($i + 1) * 10, 'aktiv' => 1,
            ]);
        }
        foreach (self::WAEHRUNGEN as $i => [$name, $zeichen, $symbol, $art, $link, $namen]) {
            $this->insert('nexus_markt_waehrung', [
                'name' => $name, 'zeichen' => $zeichen, 'symbol' => $symbol, 'art' => $art, 'link' => $link,
                'namen' => $namen === null ? null : json_encode($namen, JSON_UNESCAPED_UNICODE),
                'beschreibung' => '', 'sortierung' => ($i + 1) * 10, 'aktiv' => 1,
            ]);
        }
    }

    public function safeDown()
    {
        foreach (['nexus_markt_meldung', 'nexus_markt_merk', 'nexus_markt_bild', 'nexus_markt_anzeige_waehrung', 'nexus_markt_anzeige', 'nexus_markt_waehrung', 'nexus_markt_kategorie'] as $t) {
            $this->safeDropTable($t);
        }
    }
}
