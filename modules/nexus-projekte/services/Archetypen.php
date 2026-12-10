<?php

namespace nexus\modules\projekte\services;

/**
 * Die Archetypen von N.E.X.U.S. -- "Welche Gabe bringst du mit?" (Webseite, ThinkTank). Sechs stehen dort fest,
 * Brueckenbauer und Pruefer kamen am 10.12.2026 dazu (Josh). Aufgaben der Teams tragen bis zu zwei davon, damit
 * jeder Mensch auf der Seite "Mitgestalten" sieht, was zu ihm passt.
 */
class Archetypen
{
    /** Schluessel => Symbol, in der Reihenfolge der Webseite */
    public const ALLE = [
        'architekt' => '🏛️',
        'macher' => '🛠️',
        'denker' => '💭',
        'bewahrer' => '💚',
        'erzaehler' => '✍️',
        'unterstuetzer' => '🤲',
        'brueckenbauer' => '🌉',
        'pruefer' => '🔍',
    ];

    /** Name und ein Satz je Sprache */
    private const TEXTE = [
        'de' => [
            'architekt' => ['Architekt', 'Du denkst in Strukturen, Technik, Recht oder Systemen und machst aus der Vision tragfähige Grundlagen.'],
            'macher' => ['Macher', 'Du packst praktisch an: Versorgung, Handwerk, Energie, Landwirtschaft, Infrastruktur, konkreter Aufbau.'],
            'denker' => ['Denker', 'Du hinterfragst und vertiefst: Philosophie, Ökonomie, Ethik, Recht oder Gesellschaftsmodelle.'],
            'bewahrer' => ['Bewahrer', 'Du achtest auf den Menschen: Gesundheit, Psychologie, Konfliktlösung, Fürsorge und Gemeinschaftskultur.'],
            'erzaehler' => ['Erzähler', 'Du erklärst, schreibst, gestaltest, filmst oder sprichst und machst N.E.X.U.S. verständlich und fühlbar.'],
            'unterstuetzer' => ['Unterstützer', 'Du bringst Ressourcen, Kontakte, Reichweite, Räume, Werkzeug, Geld oder Erfahrung ein.'],
            'brueckenbauer' => ['Brückenbauer', 'Du verbindest Menschen, Gruppen und Perspektiven: begrüßen, vermitteln, zusammenbringen.'],
            'pruefer' => ['Prüfer', 'Du findest Fehler, Risiken und blinde Flecken: Texte gegenlesen, Funktionen testen, genau nachfragen.'],
        ],
        'en' => [
            'architekt' => ['Architect', 'You think in structures, technology, law or systems and turn the vision into solid foundations.'],
            'macher' => ['Maker', 'You get things done hands-on: supply, crafts, energy, farming, infrastructure, concrete building.'],
            'denker' => ['Thinker', 'You question and go deeper: philosophy, economics, ethics, law or models of society.'],
            'bewahrer' => ['Guardian', 'You look after people: health, psychology, conflict resolution, care and community culture.'],
            'erzaehler' => ['Storyteller', 'You explain, write, design, film or speak and make N.E.X.U.S. understandable and tangible.'],
            'unterstuetzer' => ['Supporter', 'You contribute resources, contacts, reach, spaces, tools, money or experience.'],
            'brueckenbauer' => ['Bridge builder', 'You connect people, groups and perspectives: welcoming, mediating, bringing together.'],
            'pruefer' => ['Reviewer', 'You find mistakes, risks and blind spots: proofreading, testing features, asking precise questions.'],
        ],
        'es' => [
            'architekt' => ['Arquitecto', 'Piensas en estructuras, técnica, derecho o sistemas y conviertes la visión en bases sólidas.'],
            'macher' => ['Hacedor', 'Pones manos a la obra: abastecimiento, oficios, energía, agricultura, infraestructura, construcción.'],
            'denker' => ['Pensador', 'Cuestionas y profundizas: filosofía, economía, ética, derecho o modelos de sociedad.'],
            'bewahrer' => ['Guardián', 'Cuidas de las personas: salud, psicología, resolución de conflictos, cuidados y cultura comunitaria.'],
            'erzaehler' => ['Narrador', 'Explicas, escribes, diseñas, filmas o hablas y haces que N.E.X.U.S. se entienda y se sienta.'],
            'unterstuetzer' => ['Apoyo', 'Aportas recursos, contactos, alcance, espacios, herramientas, dinero o experiencia.'],
            'brueckenbauer' => ['Constructor de puentes', 'Unes personas, grupos y perspectivas: dar la bienvenida, mediar, reunir.'],
            'pruefer' => ['Revisor', 'Encuentras errores, riesgos y puntos ciegos: revisar textos, probar funciones, preguntar con precisión.'],
        ],
        'ru' => [
            'architekt' => ['Архитектор', 'Ты мыслишь структурами, техникой, правом или системами и превращаешь видение в прочный фундамент.'],
            'macher' => ['Практик', 'Ты действуешь руками: снабжение, ремесло, энергия, сельское хозяйство, инфраструктура, стройка.'],
            'denker' => ['Мыслитель', 'Ты задаёшь вопросы и углубляешься: философия, экономика, этика, право, модели общества.'],
            'bewahrer' => ['Хранитель', 'Ты заботишься о людях: здоровье, психология, разрешение конфликтов, забота, культура общины.'],
            'erzaehler' => ['Рассказчик', 'Ты объясняешь, пишешь, оформляешь, снимаешь или говоришь и делаешь N.E.X.U.S. понятным и живым.'],
            'unterstuetzer' => ['Помощник', 'Ты вносишь ресурсы, контакты, охват, помещения, инструменты, деньги или опыт.'],
            'brueckenbauer' => ['Строитель мостов', 'Ты соединяешь людей, группы и взгляды: встречаешь, посредничаешь, сводишь вместе.'],
            'pruefer' => ['Проверяющий', 'Ты находишь ошибки, риски и слепые пятна: вычитываешь тексты, тестируешь функции, точно уточняешь.'],
        ],
        'fr' => [
            'architekt' => ['Architecte', 'Tu penses en structures, technique, droit ou systèmes et fais de la vision des bases solides.'],
            'macher' => ['Bâtisseur', 'Tu mets la main à la pâte : approvisionnement, artisanat, énergie, agriculture, infrastructures, construction.'],
            'denker' => ['Penseur', 'Tu questionnes et approfondis : philosophie, économie, éthique, droit ou modèles de société.'],
            'bewahrer' => ['Gardien', 'Tu prends soin des personnes : santé, psychologie, résolution des conflits, soin et culture commune.'],
            'erzaehler' => ['Conteur', 'Tu expliques, écris, crées, filmes ou parles et rends N.E.X.U.S. compréhensible et sensible.'],
            'unterstuetzer' => ['Soutien', 'Tu apportes des ressources, contacts, visibilité, lieux, outils, argent ou expérience.'],
            'brueckenbauer' => ['Bâtisseur de ponts', 'Tu relies personnes, groupes et points de vue : accueillir, faire le lien, rassembler.'],
            'pruefer' => ['Vérificateur', 'Tu trouves erreurs, risques et angles morts : relire des textes, tester des fonctions, poser les bonnes questions.'],
        ],
        'nl' => [
            'architekt' => ['Architect', 'Je denkt in structuren, techniek, recht of systemen en maakt van de visie een stevig fundament.'],
            'macher' => ['Doener', 'Je pakt praktisch aan: voorziening, ambacht, energie, landbouw, infrastructuur, concreet bouwen.'],
            'denker' => ['Denker', 'Je stelt vragen en gaat de diepte in: filosofie, economie, ethiek, recht of maatschappijmodellen.'],
            'bewahrer' => ['Hoeder', 'Je let op de mens: gezondheid, psychologie, conflictoplossing, zorg en gemeenschapscultuur.'],
            'erzaehler' => ['Verteller', 'Je legt uit, schrijft, ontwerpt, filmt of spreekt en maakt N.E.X.U.S. begrijpelijk en voelbaar.'],
            'unterstuetzer' => ['Ondersteuner', 'Je brengt middelen, contacten, bereik, ruimtes, gereedschap, geld of ervaring in.'],
            'brueckenbauer' => ['Bruggenbouwer', 'Je verbindt mensen, groepen en perspectieven: verwelkomen, bemiddelen, samenbrengen.'],
            'pruefer' => ['Controleur', 'Je vindt fouten, risico’s en blinde vlekken: teksten nalezen, functies testen, precies doorvragen.'],
        ],
        'el' => [
            'architekt' => ['Αρχιτέκτονας', 'Σκέφτεσαι σε δομές, τεχνική, δίκαιο ή συστήματα και κάνεις το όραμα στέρεη βάση.'],
            'macher' => ['Πρακτικός', 'Πιάνεις δουλειά στην πράξη: εφοδιασμός, χειροτεχνία, ενέργεια, γεωργία, υποδομές, κατασκευή.'],
            'denker' => ['Στοχαστής', 'Αμφισβητείς και εμβαθύνεις: φιλοσοφία, οικονομία, ηθική, δίκαιο ή μοντέλα κοινωνίας.'],
            'bewahrer' => ['Φύλακας', 'Νοιάζεσαι για τους ανθρώπους: υγεία, ψυχολογία, επίλυση συγκρούσεων, φροντίδα, κουλτούρα κοινότητας.'],
            'erzaehler' => ['Αφηγητής', 'Εξηγείς, γράφεις, σχεδιάζεις, κινηματογραφείς ή μιλάς και κάνεις το N.E.X.U.S. κατανοητό και ζωντανό.'],
            'unterstuetzer' => ['Υποστηρικτής', 'Προσφέρεις πόρους, επαφές, απήχηση, χώρους, εργαλεία, χρήματα ή εμπειρία.'],
            'brueckenbauer' => ['Γεφυροποιός', 'Ενώνεις ανθρώπους, ομάδες και οπτικές: υποδοχή, διαμεσολάβηση, σύνδεση.'],
            'pruefer' => ['Ελεγκτής', 'Βρίσκεις λάθη, κινδύνους και τυφλά σημεία: διόρθωση κειμένων, δοκιμή λειτουργιών, ακριβείς ερωτήσεις.'],
        ],
    ];

    public static function name(string $schluessel): string
    {
        return self::text($schluessel)[0];
    }

    public static function satz(string $schluessel): string
    {
        return self::text($schluessel)[1];
    }

    public static function symbol(string $schluessel): string
    {
        return self::ALLE[$schluessel] ?? '';
    }

    /** "🌉 Brückenbauer" -- fuer Auswahllisten und Chips */
    public static function etikett(string $schluessel): string
    {
        return self::symbol($schluessel) . ' ' . self::name($schluessel);
    }

    private static function text(string $schluessel): array
    {
        $sprache = Texte::sprache();
        return self::TEXTE[$sprache][$schluessel] ?? self::TEXTE['en'][$schluessel] ?? [$schluessel, ''];
    }
}
