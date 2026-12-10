<?php

namespace nexus\modules\communityAssistant\services;

use humhub\modules\user\models\User;
use nexus\modules\communityAssistant\Module;
use Yii;

/**
 * Nova-Gespraeche (seit 23.10.2026, Abstimmung in Kreis 1): Zugang, Grenzen, Gespraechsarten.
 *
 * Alle Einstellungen pflegen Systemadmins auf Novas Verwaltungsseite (gespeichert in den
 * Moduleinstellungen, nicht in common.php -- Josh: "sollte ein Admin manuell aendern koennen"):
 * - Zugang: Benutzernamen, eine je Zeile (Testgruppe). Systemadmins haben immer Zugang.
 * - Tageslimit: Nachrichten je Mensch und Tag (Vorgabe 20).
 * - Monatsgrenze: geschaetzte KI-Kosten aller Gespraeche im Monat in Euro (Vorgabe 50); danach Pause.
 * - Modell: Claude-Modell im Cockpit (Vorgabe Opus 5.5).
 * Die KI laeuft im Cockpit (Schluessel, Suche in den freigegebenen Quellen) -- hier liegt nur der
 * Zugangsschluessel zur Cockpit-Schnittstelle.
 */
class Gespraeche
{
    public const TAGESLIMIT = 20;
    public const MONATSGRENZE = 50.0;
    public const MODELLE = [
        'claude-opus-5-5' => 'Claude Opus 5.5 (Standard, gründlichste Antworten)',
        'claude-sonnet-5-5' => 'Claude Sonnet 5.5 (etwas günstiger)',
        'claude-haiku-5-5' => 'Claude Haiku 5.5 (am günstigsten, einfacher)',
    ];
    public const MAX_NACHRICHT = 8000;
    /** So viele Nachrichten eines Gespraechs bekommt die KI mit -- aeltere fallen weg */
    public const VERLAUF = 30;

    /** art => [Symbol, Anweisung an Nova] -- Beschriftungen in TEXTE ('art_<art>', 'art_<art>_hilfe') */
    public const ARTEN = [
        'frage' => ['question-circle',
            'Der Mitgestalter hat Fragen zu N.E.X.U.S. Antworte klar und verstaendlich, belege Inhaltliches mit den '
            . 'Dokumenten und sag ehrlich, wenn etwas dort nicht steht oder noch nicht entschieden ist.'],
        'kritik' => ['comments-o',
            'Der Mitgestalter moechte auf Kritik antworten -- meist ein Kommentar oder eine Frage von aussen (soziale '
            . 'Medien, Familie, Presse). Hilf zuerst zu verstehen, was die Kritik eigentlich meint. Pruefe dann '
            . 'mit den Dokumenten, was davon zutrifft. Erkenne berechtigte Punkte offen an. Schlage danach eine '
            . 'Antwort vor: respektvoll, ruhig, ehrlich, ohne Abwehr und ohne mehr zu versprechen, als die '
            . 'Dokumente hergeben. Passe Laenge und Ton an den Ort an, an dem geantwortet wird.'],
        'idee' => ['lightbulb-o',
            'Der Mitgestalter moechte eine Idee entwickeln. Sei ein ermutigender Denkpartner: stelle Rueckfragen, '
            . 'biete Varianten an, verbinde die Idee mit dem Bauplan und mit dem, was es in N.E.X.U.S. schon gibt '
            . '(Kreise, Projekte), und nenne naechste kleine Schritte. Lass dem Mitgestalter die Entscheidung.'],
        'pruefen' => ['search',
            'Der Mitgestalter moechte eine Idee, einen Plan oder einen Text kritisch pruefen lassen. Sei ein '
            . 'wohlwollender, ehrlicher Kritiker: Was traegt, wo sind Luecken, Risiken oder Widersprueche zum '
            . 'Bauplan und zur Charta, was wuerden Skeptiker einwenden? Ordne nach Wichtigkeit und schlage '
            . 'Verbesserungen vor. Nicht schoenreden, nicht abwerten.'],
        'text' => ['pencil',
            'Der Mitgestalter moechte einen Text ueberarbeiten (Beitrag, Brief, Flyer, Einladung ...). Behalte seine '
            . 'Stimme und seine Aussage bei, mache den Text klarer, verstaendlicher und fehlerfrei und achte auf '
            . 'die N.E.X.U.S.-Begriffe. Gib zuerst den ueberarbeiteten Text, danach kurz die wichtigsten '
            . 'Aenderungen. Frag nach Zweck und Leserkreis, wenn das unklar ist.'],
        'antwort' => ['reply',
            'Der Mitgestalter moechte eine Nachricht beantworten, die an sein Team oder an N.E.X.U.S. ging -- meist steht '
            . 'der bisherige Verlauf in der ersten Nachricht. Erfasse, was die schreibende Person eigentlich wissen '
            . 'oder erreichen will, pruefe Inhaltliches mit den Dokumenten und schlage eine kurze, freundliche, '
            . 'ehrliche Antwort in der Sprache der Unterhaltung vor. Versprich nichts, was nicht entschieden ist, und '
            . 'nenne offen, was das Team noch klaeren oder an die Kreisleitung geben sollte.'],
    ];

    private const TEXTE = [
        'de' => [
            'titel' => 'Nova – Gespräche',
            'neues' => 'Neues Gespräch',
            'art_frage' => 'Frage zu N.E.X.U.S.', 'art_frage_hilfe' => 'Fragen zum Bauplan, zur Charta, zu Gemeinschaften, zur OneApp …',
            'art_kritik' => 'Auf Kritik antworten', 'art_kritik_hilfe' => 'Einen kritischen Kommentar verstehen und gut darauf antworten',
            'art_idee' => 'Idee entwickeln', 'art_idee_hilfe' => 'Gemeinsam eine Idee weiterdenken',
            'art_pruefen' => 'Kritisch prüfen lassen', 'art_pruefen_hilfe' => 'Nova sucht Lücken und Risiken in deiner Idee oder deinem Text',
            'art_text' => 'Text überarbeiten', 'art_text_hilfe' => 'Einen Beitrag, Brief oder Flyer klarer und fehlerfrei machen',
            'art_antwort' => 'Antwort vorbereiten', 'art_antwort_hilfe' => 'Eine Nachricht an dich oder dein Team gut beantworten',
            'starten' => 'Gespräch beginnen',
            'keine' => 'Noch keine Gespräche. Wähle links, worum es gehen soll.',
            'eingabe' => 'Deine Nachricht an Nova …',
            'senden' => 'Senden',
            'denkt' => 'Nova denkt nach und sucht in den Dokumenten … (das kann bis zu einer Minute dauern)',
            'sprechen' => 'Sprechen',
            'sprechen_hilfe' => 'Einsprechen statt tippen – der Text erscheint im Feld und kann vor dem Senden geändert werden.',
            'sprechen_stopp' => 'Aufnahme beenden',
            'sprechen_laeuft' => 'Ich höre zu …',
            'sprechen_schreibt' => 'Text wird erstellt …',
            'sprechen_nichts' => 'Es wurde nichts verstanden. Bitte noch einmal sprechen.',
            'sprechen_fehler' => 'Die Aufnahme konnte gerade nicht in Text umgewandelt werden. Bitte tippe den Text.',
            'sprechen_keinmikro' => 'Das Mikrofon ist nicht erreichbar. Bitte erlaube dem Browser den Zugriff.',
            'vorlesen' => 'Vorlesen',
            'vorlesen_stopp' => 'Vorlesen beenden',
            'quellen' => 'Quellen',
            'loeschen' => 'Gespräch löschen',
            'loeschen_frage' => 'Dieses Gespräch mit allen Nachrichten löschen?',
            'gedaechtnis' => 'Was Nova sich über dich merkt',
            'gedaechtnis_hilfe' => 'Damit Nova dich in späteren Gesprächen besser versteht. Du kannst jeden Eintrag löschen.',
            'gedaechtnis_leer' => 'Noch nichts.',
            'vergessen' => 'Vergessen',
            'heute' => 'Heute noch %d von %d Nachrichten',
            'limit' => 'Für heute hast du alle %d Nachrichten genutzt. Morgen geht es weiter.',
            'pause' => 'Die Nova-Gespräche machen für diesen Monat Pause (das gemeinsame Budget ist aufgebraucht).',
            'stoerung' => 'Nova konnte gerade nicht antworten (technische Störung). Deine Nachricht ist gespeichert – versuche es gleich noch einmal.',
            'kein_zugang' => 'Die Nova-Gespräche sind gerade in der Testphase und noch nicht für alle freigeschaltet.',
            'datenschutz' => 'Gut zu wissen: Deine Gespräche sieht im Portal nur du – auch die Admins nicht. Damit Nova antworten kann, gehen deine Nachrichten an eine KI-Software; deine Gespräche werden jedoch nicht zum Trainieren verwendet. Schreib bitte trotzdem keine Gesundheitsdaten, Passwörter oder Angaben über andere Menschen hinein. Nova kann sich irren – prüfe Wichtiges in den Quellen nach.',
            'zu_lang' => 'Die Nachricht ist zu lang (höchstens %d Zeichen).',
            'nova' => 'Nova',
            'du' => 'Du',
        ],
        'en' => [
            'titel' => 'Nova – Conversations',
            'neues' => 'New conversation',
            'art_frage' => 'Question about N.E.X.U.S.', 'art_frage_hilfe' => 'Questions about the Blueprint, the Charter, communities, the OneApp …',
            'art_kritik' => 'Respond to criticism', 'art_kritik_hilfe' => 'Understand a critical comment and answer it well',
            'art_idee' => 'Develop an idea', 'art_idee_hilfe' => 'Think an idea further together',
            'art_pruefen' => 'Get critical feedback', 'art_pruefen_hilfe' => 'Nova looks for gaps and risks in your idea or text',
            'art_text' => 'Improve a text', 'art_text_hilfe' => 'Make a post, letter or flyer clearer and error-free',
            'art_antwort' => 'Prepare a reply', 'art_antwort_hilfe' => 'Answer a message to you or your team well',
            'starten' => 'Start conversation',
            'keine' => 'No conversations yet. Choose on the left what it should be about.',
            'eingabe' => 'Your message to Nova …',
            'senden' => 'Send',
            'denkt' => 'Nova is thinking and searching the documents … (this can take up to a minute)',
            'sprechen' => 'Speak',
            'sprechen_hilfe' => 'Speak instead of typing – the text appears in the field and can be edited before sending.',
            'sprechen_stopp' => 'Stop recording',
            'sprechen_laeuft' => 'Listening …',
            'sprechen_schreibt' => 'Creating text …',
            'sprechen_nichts' => 'Nothing was understood. Please try again.',
            'sprechen_fehler' => 'The recording could not be turned into text right now. Please type it instead.',
            'sprechen_keinmikro' => 'The microphone is not available. Please allow the browser to use it.',
            'vorlesen' => 'Read aloud',
            'vorlesen_stopp' => 'Stop reading',
            'quellen' => 'Sources',
            'loeschen' => 'Delete conversation',
            'loeschen_frage' => 'Delete this conversation with all its messages?',
            'gedaechtnis' => 'What Nova remembers about you',
            'gedaechtnis_hilfe' => 'So Nova understands you better in later conversations. You can delete any entry.',
            'gedaechtnis_leer' => 'Nothing yet.',
            'vergessen' => 'Forget',
            'heute' => '%d of %d messages left today',
            'limit' => 'You have used all %d messages for today. See you tomorrow.',
            'pause' => 'Nova conversations are paused for this month (the shared budget is used up).',
            'stoerung' => 'Nova could not answer right now (technical problem). Your message is saved – please try again in a moment.',
            'kein_zugang' => 'Nova conversations are in a test phase and not yet open to everyone.',
            'datenschutz' => 'Good to know: only you can see your conversations in the portal – not even the admins. So that Nova can answer, your messages are sent to AI software; however, your conversations are not used for training. Please still do not enter health data, passwords or information about other people. Nova can be wrong – check important things in the sources.',
            'zu_lang' => 'The message is too long (at most %d characters).',
            'nova' => 'Nova',
            'du' => 'You',
        ],
        'es' => [
            'titel' => 'Nova – Conversaciones',
            'neues' => 'Nueva conversación',
            'art_frage' => 'Pregunta sobre N.E.X.U.S.', 'art_frage_hilfe' => 'Preguntas sobre el Plan, la Carta, las comunidades, la OneApp …',
            'art_kritik' => 'Responder a una crítica', 'art_kritik_hilfe' => 'Entender un comentario crítico y responder bien',
            'art_idee' => 'Desarrollar una idea', 'art_idee_hilfe' => 'Pensar juntos una idea',
            'art_pruefen' => 'Revisión crítica', 'art_pruefen_hilfe' => 'Nova busca lagunas y riesgos en tu idea o tu texto',
            'art_text' => 'Mejorar un texto', 'art_text_hilfe' => 'Hacer más claro y sin errores una publicación, carta o folleto',
            'art_antwort' => 'Preparar una respuesta', 'art_antwort_hilfe' => 'Responder bien a un mensaje para ti o tu equipo',
            'starten' => 'Empezar conversación',
            'keine' => 'Todavía no hay conversaciones. Elige a la izquierda de qué se trata.',
            'eingabe' => 'Tu mensaje a Nova …',
            'senden' => 'Enviar',
            'denkt' => 'Nova está pensando y buscando en los documentos … (puede tardar hasta un minuto)',
            'sprechen' => 'Hablar',
            'sprechen_hilfe' => 'Habla en lugar de escribir: el texto aparece en el campo y puedes cambiarlo antes de enviar.',
            'sprechen_stopp' => 'Terminar grabación',
            'sprechen_laeuft' => 'Escuchando …',
            'sprechen_schreibt' => 'Creando el texto …',
            'sprechen_nichts' => 'No se entendió nada. Inténtalo de nuevo.',
            'sprechen_fehler' => 'Ahora mismo no se pudo convertir la grabación en texto. Por favor, escríbelo.',
            'sprechen_keinmikro' => 'El micrófono no está disponible. Permite al navegador usarlo.',
            'vorlesen' => 'Leer en voz alta',
            'vorlesen_stopp' => 'Detener lectura',
            'quellen' => 'Fuentes',
            'loeschen' => 'Borrar conversación',
            'loeschen_frage' => '¿Borrar esta conversación con todos sus mensajes?',
            'gedaechtnis' => 'Lo que Nova recuerda de ti',
            'gedaechtnis_hilfe' => 'Para que Nova te entienda mejor en conversaciones futuras. Puedes borrar cualquier entrada.',
            'gedaechtnis_leer' => 'Nada todavía.',
            'vergessen' => 'Olvidar',
            'heute' => 'Hoy te quedan %d de %d mensajes',
            'limit' => 'Hoy ya has usado los %d mensajes. Mañana seguimos.',
            'pause' => 'Las conversaciones con Nova están en pausa este mes (el presupuesto común se ha agotado).',
            'stoerung' => 'Nova no ha podido responder ahora (problema técnico). Tu mensaje está guardado; inténtalo de nuevo en un momento.',
            'kein_zugang' => 'Las conversaciones con Nova están en fase de prueba y aún no están abiertas a todos.',
            'datenschutz' => 'Bueno saberlo: en el portal solo tú ves tus conversaciones, ni siquiera los administradores. Para que Nova pueda responder, tus mensajes se envían a un software de IA; sin embargo, tus conversaciones no se usan para entrenar. Aun así, no escribas datos de salud, contraseñas ni información sobre otras personas. Nova puede equivocarse: comprueba lo importante en las fuentes.',
            'zu_lang' => 'El mensaje es demasiado largo (máximo %d caracteres).',
            'nova' => 'Nova',
            'du' => 'Tú',
        ],
        'ru' => [
            'titel' => 'Нова — беседы',
            'neues' => 'Новая беседа',
            'art_frage' => 'Вопрос о N.E.X.U.S.', 'art_frage_hilfe' => 'Вопросы о генеральном плане, Хартии, сообществах, OneApp …',
            'art_kritik' => 'Ответить на критику', 'art_kritik_hilfe' => 'Понять критический комментарий и хорошо на него ответить',
            'art_idee' => 'Развить идею', 'art_idee_hilfe' => 'Вместе продумать идею дальше',
            'art_pruefen' => 'Критическая проверка', 'art_pruefen_hilfe' => 'Нова ищет пробелы и риски в вашей идее или тексте',
            'art_text' => 'Доработать текст', 'art_text_hilfe' => 'Сделать публикацию, письмо или листовку яснее и без ошибок',
            'art_antwort' => 'Подготовить ответ', 'art_antwort_hilfe' => 'Хорошо ответить на сообщение вам или вашей команде',
            'starten' => 'Начать беседу',
            'keine' => 'Бесед пока нет. Выберите слева, о чём пойдёт речь.',
            'eingabe' => 'Ваше сообщение Нове …',
            'senden' => 'Отправить',
            'denkt' => 'Нова думает и ищет в документах … (это может занять до минуты)',
            'sprechen' => 'Говорить',
            'sprechen_hilfe' => 'Говорите вместо набора — текст появится в поле, и его можно изменить перед отправкой.',
            'sprechen_stopp' => 'Закончить запись',
            'sprechen_laeuft' => 'Слушаю …',
            'sprechen_schreibt' => 'Создаю текст …',
            'sprechen_nichts' => 'Ничего не удалось разобрать. Пожалуйста, скажите ещё раз.',
            'sprechen_fehler' => 'Сейчас не удалось преобразовать запись в текст. Пожалуйста, наберите текст.',
            'sprechen_keinmikro' => 'Микрофон недоступен. Пожалуйста, разрешите браузеру доступ к нему.',
            'vorlesen' => 'Прочитать вслух',
            'vorlesen_stopp' => 'Остановить чтение',
            'quellen' => 'Источники',
            'loeschen' => 'Удалить беседу',
            'loeschen_frage' => 'Удалить эту беседу со всеми сообщениями?',
            'gedaechtnis' => 'Что Нова помнит о вас',
            'gedaechtnis_hilfe' => 'Чтобы Нова лучше понимала вас в следующих беседах. Любую запись можно удалить.',
            'gedaechtnis_leer' => 'Пока ничего.',
            'vergessen' => 'Забыть',
            'heute' => 'Сегодня осталось сообщений: %d из %d',
            'limit' => 'На сегодня вы использовали все %d сообщений. Завтра продолжим.',
            'pause' => 'Беседы с Новой на этот месяц приостановлены (общий бюджет исчерпан).',
            'stoerung' => 'Нова сейчас не смогла ответить (техническая неполадка). Ваше сообщение сохранено — попробуйте ещё раз через минуту.',
            'kein_zugang' => 'Беседы с Новой сейчас в тестовой фазе и пока открыты не для всех.',
            'datenschutz' => 'Полезно знать: ваши беседы в портале видите только вы — даже администраторы их не видят. Чтобы Нова могла отвечать, ваши сообщения передаются программе ИИ; однако ваши беседы не используются для обучения. И всё же, пожалуйста, не пишите сюда данные о здоровье, пароли и сведения о других людях. Нова может ошибаться — важное проверяйте по источникам.',
            'zu_lang' => 'Сообщение слишком длинное (не более %d символов).',
            'nova' => 'Нова',
            'du' => 'Вы',
        ],
        'fr' => [
            'titel' => 'Nova – Conversations',
            'neues' => 'Nouvelle conversation',
            'art_frage' => 'Question sur N.E.X.U.S.', 'art_frage_hilfe' => 'Questions sur le Plan directeur, la Charte, les communautés, l’OneApp …',
            'art_kritik' => 'Répondre à une critique', 'art_kritik_hilfe' => 'Comprendre un commentaire critique et y répondre au mieux',
            'art_idee' => 'Développer une idée', 'art_idee_hilfe' => 'Réfléchir ensemble à une idée',
            'art_pruefen' => 'Examen critique', 'art_pruefen_hilfe' => 'Nova cherche les lacunes et les risques dans ton idée ou ton texte',
            'art_text' => 'Retravailler un texte', 'art_text_hilfe' => 'Rendre une publication, une lettre ou un flyer plus clair et sans fautes',
            'art_antwort' => 'Préparer une réponse', 'art_antwort_hilfe' => 'Bien répondre à un message qui t’est adressé ou qui s’adresse à ton équipe',
            'starten' => 'Commencer la conversation',
            'keine' => 'Pas encore de conversations. Choisis à gauche le sujet.',
            'eingabe' => 'Ton message à Nova …',
            'senden' => 'Envoyer',
            'denkt' => 'Nova réfléchit et cherche dans les documents … (cela peut prendre jusqu’à une minute)',
            'sprechen' => 'Parler',
            'sprechen_hilfe' => 'Parle au lieu de taper – le texte apparaît dans le champ et peut être modifié avant l’envoi.',
            'sprechen_stopp' => 'Terminer l’enregistrement',
            'sprechen_laeuft' => 'J’écoute …',
            'sprechen_schreibt' => 'Création du texte …',
            'sprechen_nichts' => 'Rien n’a été compris. Parle à nouveau, s’il te plaît.',
            'sprechen_fehler' => 'L’enregistrement n’a pas pu être converti en texte pour l’instant. Tape le texte, s’il te plaît.',
            'sprechen_keinmikro' => 'Le micro n’est pas accessible. Autorise l’accès dans ton navigateur.',
            'vorlesen' => 'Lire à voix haute',
            'vorlesen_stopp' => 'Arrêter la lecture',
            'quellen' => 'Sources',
            'loeschen' => 'Supprimer la conversation',
            'loeschen_frage' => 'Supprimer cette conversation avec tous ses messages ?',
            'gedaechtnis' => 'Ce que Nova retient sur toi',
            'gedaechtnis_hilfe' => 'Pour que Nova te comprenne mieux dans les conversations suivantes. Tu peux supprimer chaque entrée.',
            'gedaechtnis_leer' => 'Rien pour l’instant.',
            'vergessen' => 'Oublier',
            'heute' => 'Aujourd’hui, il te reste %d messages sur %d',
            'limit' => 'Tu as utilisé les %d messages d’aujourd’hui. À demain.',
            'pause' => 'Les conversations avec Nova sont en pause ce mois-ci (le budget commun est épuisé).',
            'stoerung' => 'Nova n’a pas pu répondre à l’instant (problème technique). Ton message est enregistré – réessaie dans un moment.',
            'kein_zugang' => 'Les conversations avec Nova sont en phase de test et pas encore ouvertes à tous.',
            'datenschutz' => 'Bon à savoir : dans le portail, toi seul(e) vois tes conversations – même pas les administrateurs. Pour que Nova puisse répondre, tes messages sont envoyés à un logiciel d’IA ; tes conversations ne sont toutefois pas utilisées pour l’entraînement. N’y écris quand même pas de données de santé, de mots de passe ni d’informations sur d’autres personnes. Nova peut se tromper – vérifie l’essentiel dans les sources.',
            'zu_lang' => 'Le message est trop long (%d caractères au maximum).',
            'nova' => 'Nova',
            'du' => 'Toi',
        ],
        'nl' => [
            'titel' => 'Nova – Gesprekken',
            'neues' => 'Nieuw gesprek',
            'art_frage' => 'Vraag over N.E.X.U.S.', 'art_frage_hilfe' => 'Vragen over de Blauwdruk, het Handvest, gemeenschappen, de OneApp …',
            'art_kritik' => 'Op kritiek reageren', 'art_kritik_hilfe' => 'Een kritische reactie begrijpen en er goed op antwoorden',
            'art_idee' => 'Een idee uitwerken', 'art_idee_hilfe' => 'Samen een idee verder doordenken',
            'art_pruefen' => 'Kritisch laten bekijken', 'art_pruefen_hilfe' => 'Nova zoekt naar gaten en risico’s in je idee of tekst',
            'art_text' => 'Een tekst verbeteren', 'art_text_hilfe' => 'Een bericht, brief of flyer duidelijker en foutloos maken',
            'art_antwort' => 'Een antwoord voorbereiden', 'art_antwort_hilfe' => 'Goed antwoorden op een bericht aan jou of je team',
            'starten' => 'Gesprek starten',
            'keine' => 'Nog geen gesprekken. Kies links waar het over moet gaan.',
            'eingabe' => 'Jouw bericht aan Nova …',
            'senden' => 'Versturen',
            'denkt' => 'Nova denkt na en zoekt in de documenten … (dit kan tot een minuut duren)',
            'sprechen' => 'Inspreken',
            'sprechen_hilfe' => 'Spreek in in plaats van te typen – de tekst verschijnt in het veld en je kunt hem aanpassen voordat je hem verstuurt.',
            'sprechen_stopp' => 'Opname stoppen',
            'sprechen_laeuft' => 'Aan het luisteren …',
            'sprechen_schreibt' => 'Tekst wordt gemaakt …',
            'sprechen_nichts' => 'Er werd niets verstaan. Probeer het nog eens.',
            'sprechen_fehler' => 'De opname kon nu niet in tekst worden omgezet. Typ het bericht liever.',
            'sprechen_keinmikro' => 'De microfoon is niet beschikbaar. Geef de browser toestemming om hem te gebruiken.',
            'vorlesen' => 'Voorlezen',
            'vorlesen_stopp' => 'Voorlezen stoppen',
            'quellen' => 'Bronnen',
            'loeschen' => 'Gesprek verwijderen',
            'loeschen_frage' => 'Dit gesprek met alle berichten verwijderen?',
            'gedaechtnis' => 'Wat Nova over jou onthoudt',
            'gedaechtnis_hilfe' => 'Zodat Nova je in latere gesprekken beter begrijpt. Je kunt elk punt verwijderen.',
            'gedaechtnis_leer' => 'Nog niets.',
            'vergessen' => 'Vergeten',
            'heute' => 'Nog %d van %d berichten vandaag',
            'limit' => 'Je hebt vandaag alle %d berichten gebruikt. Morgen kun je verder.',
            'pause' => 'De Nova-gesprekken hebben deze maand pauze (het gezamenlijke budget is op).',
            'stoerung' => 'Nova kon nu niet antwoorden (technische storing). Je bericht is opgeslagen – probeer het zo nog eens.',
            'kein_zugang' => 'De Nova-gesprekken zitten nog in de testfase en zijn nog niet voor iedereen beschikbaar.',
            'datenschutz' => 'Goed om te weten: in het portaal zie alleen jij je gesprekken – ook de beheerders niet. Zodat Nova kan antwoorden, gaan je berichten naar AI-software; je gesprekken worden echter niet gebruikt om te trainen. Schrijf hier toch geen gezondheidsgegevens, wachtwoorden of informatie over andere mensen in. Nova kan zich vergissen – controleer belangrijke dingen in de bronnen.',
            'zu_lang' => 'Het bericht is te lang (maximaal %d tekens).',
            'nova' => 'Nova',
            'du' => 'Jij',
        ],
        'el' => [
            'titel' => 'Nova – Συζητήσεις',
            'neues' => 'Νέα συζήτηση',
            'art_frage' => 'Ερώτηση για το N.E.X.U.S.', 'art_frage_hilfe' => 'Ερωτήσεις για το Σχεδιάγραμμα, τη Χάρτα, τις κοινότητες, την OneApp …',
            'art_kritik' => 'Απάντηση σε κριτική', 'art_kritik_hilfe' => 'Να καταλάβεις μια κριτική αντίδραση και να απαντήσεις σωστά',
            'art_idee' => 'Ανάπτυξη μιας ιδέας', 'art_idee_hilfe' => 'Να σκεφτείτε μαζί μια ιδέα πιο διεξοδικά',
            'art_pruefen' => 'Κριτικός έλεγχος', 'art_pruefen_hilfe' => 'Η Nova ψάχνει κενά και κινδύνους στην ιδέα ή στο κείμενό σου',
            'art_text' => 'Βελτίωση κειμένου', 'art_text_hilfe' => 'Να γίνει ένα μήνυμα, μια επιστολή ή ένα φυλλάδιο πιο σαφές και χωρίς λάθη',
            'art_antwort' => 'Προετοιμασία απάντησης', 'art_antwort_hilfe' => 'Να απαντήσεις σωστά σε ένα μήνυμα προς εσένα ή την ομάδα σου',
            'starten' => 'Έναρξη συζήτησης',
            'keine' => 'Δεν υπάρχουν ακόμα συζητήσεις. Διάλεξε αριστερά για τι θα είναι.',
            'eingabe' => 'Το μήνυμά σου προς τη Nova …',
            'senden' => 'Αποστολή',
            'denkt' => 'Η Nova σκέφτεται και ψάχνει στα έγγραφα … (μπορεί να πάρει έως ένα λεπτό)',
            'sprechen' => 'Υπαγόρευση',
            'sprechen_hilfe' => 'Μίλησε αντί να πληκτρολογείς – το κείμενο εμφανίζεται στο πεδίο και μπορείς να το διορθώσεις πριν το στείλεις.',
            'sprechen_stopp' => 'Διακοπή ηχογράφησης',
            'sprechen_laeuft' => 'Ακούω …',
            'sprechen_schreibt' => 'Δημιουργείται το κείμενο …',
            'sprechen_nichts' => 'Δεν αναγνωρίστηκε τίποτα. Δοκίμασε ξανά.',
            'sprechen_fehler' => 'Η ηχογράφηση δεν μπόρεσε να μετατραπεί σε κείμενο αυτή τη στιγμή. Καλύτερα πληκτρολόγησε το μήνυμα.',
            'sprechen_keinmikro' => 'Το μικρόφωνο δεν είναι διαθέσιμο. Επίτρεψε στον browser να το χρησιμοποιεί.',
            'vorlesen' => 'Ανάγνωση φωναχτά',
            'vorlesen_stopp' => 'Διακοπή ανάγνωσης',
            'quellen' => 'Πηγές',
            'loeschen' => 'Διαγραφή συζήτησης',
            'loeschen_frage' => 'Να διαγραφεί αυτή η συζήτηση με όλα τα μηνύματα;',
            'gedaechtnis' => 'Τι θυμάται η Nova για σένα',
            'gedaechtnis_hilfe' => 'Ώστε η Nova να σε καταλαβαίνει καλύτερα στις επόμενες συζητήσεις. Μπορείς να διαγράψεις κάθε σημείο.',
            'gedaechtnis_leer' => 'Τίποτα ακόμα.',
            'vergessen' => 'Ξέχασέ το',
            'heute' => 'Σου απομένουν σήμερα %d από %d μηνύματα',
            'limit' => 'Χρησιμοποίησες σήμερα και τα %d μηνύματα. Αύριο συνεχίζεις.',
            'pause' => 'Οι συζητήσεις με τη Nova κάνουν παύση αυτόν τον μήνα (ο κοινός προϋπολογισμός εξαντλήθηκε).',
            'stoerung' => 'Η Nova δεν μπόρεσε να απαντήσει αυτή τη στιγμή (τεχνικό πρόβλημα). Το μήνυμά σου αποθηκεύτηκε – δοκίμασε ξανά σε λίγο.',
            'kein_zugang' => 'Οι συζητήσεις με τη Nova βρίσκονται ακόμα σε δοκιμαστική φάση και δεν είναι ανοιχτές για όλους.',
            'datenschutz' => 'Καλό να ξέρεις: στην πύλη τις συζητήσεις σου τις βλέπεις μόνο εσύ – ούτε οι διαχειριστές. Για να μπορεί να απαντήσει η Nova, τα μηνύματά σου πηγαίνουν σε λογισμικό ΤΝ· ωστόσο οι συζητήσεις σου δεν χρησιμοποιούνται για εκπαίδευση. Παρ’ όλα αυτά, μη γράφεις εδώ δεδομένα υγείας, κωδικούς πρόσβασης ή πληροφορίες για άλλους ανθρώπους. Η Nova μπορεί να κάνει λάθος – έλεγξε τα σημαντικά στις πηγές.',
            'zu_lang' => 'Το μήνυμα είναι πολύ μεγάλο (έως %d χαρακτήρες).',
            'nova' => 'Nova',
            'du' => 'Εσύ',
        ],
    ];

    /**
     * Eine Nova, zwei Rollen (Josh, 24.10.2026): "Nova (KI-Assistent)" = das Konto mit kurzen Antworten und
     * festen Nachrichten, "Nova – Gespraeche" = ausfuehrlich, mit Quellen und Gedaechtnis. Diese Texte machen
     * den Unterschied sichtbar.
     */
    private const ROLLEN = [
        'de' => [
            'untertitel' => 'ausführlich, mit Quellen und Gedächtnis',
            'wegweiser' => 'Ausführlicher, mit Quellen und Gedächtnis: [Nova – Gespräche](%s)',
            'automatisch' => '🤖 Automatische Nachricht von Nova (KI-Assistent)',
        ],
        'en' => [
            'untertitel' => 'in depth, with sources and memory',
            'wegweiser' => 'In more depth, with sources and memory: [Nova – Conversations](%s)',
            'automatisch' => '🤖 Automatic message from Nova (AI assistant)',
        ],
        'es' => [
            'untertitel' => 'en profundidad, con fuentes y memoria',
            'wegweiser' => 'Con más detalle, con fuentes y memoria: [Nova – Conversaciones](%s)',
            'automatisch' => '🤖 Mensaje automático de Nova (asistente de IA)',
        ],
        'ru' => [
            'untertitel' => 'подробно, с источниками и памятью',
            'wegweiser' => 'Подробнее, с источниками и памятью: [Нова — беседы](%s)',
            'automatisch' => '🤖 Автоматическое сообщение от Новы (ИИ-ассистент)',
        ],
        'fr' => [
            'untertitel' => 'en détail, avec sources et mémoire',
            'wegweiser' => 'Plus en détail, avec sources et mémoire : [Nova – Conversations](%s)',
            'automatisch' => '🤖 Message automatique de Nova (assistante IA)',
        ],
        'nl' => [
            'untertitel' => 'uitgebreid, met bronnen en geheugen',
            'wegweiser' => 'Uitgebreider, met bronnen en geheugen: [Nova – Gesprekken](%s)',
            'automatisch' => '🤖 Automatisch bericht van Nova (AI-assistent)',
        ],
        'el' => [
            'untertitel' => 'αναλυτικά, με πηγές και μνήμη',
            'wegweiser' => 'Πιο αναλυτικά, με πηγές και μνήμη: [Nova – Συζητήσεις](%s)',
            'automatisch' => '🤖 Αυτόματο μήνυμα από τη Nova (βοηθός ΤΝ)',
        ],
    ];

    public static function t(string $schluessel, ?string $sprache = null): string
    {
        $sprache = substr($sprache ?: (string)Yii::$app->language, 0, 2);
        return self::TEXTE[$sprache][$schluessel] ?? self::ROLLEN[$sprache][$schluessel]
            ?? self::TEXTE['de'][$schluessel] ?? self::ROLLEN['de'][$schluessel] ?? $schluessel;
    }

    /** Feste Nachrichten (Erinnerungen, Spendenaufruf) als solche kennzeichnen -- die schreibt keine KI frei */
    public static function mitHinweisAutomatisch(string $text, ?string $sprache = 'de'): string
    {
        return rtrim($text) . "\n\n_" . self::t('automatisch', $sprache) . '_';
    }

    /** Unter Novas kurzer Antwort auf eine private Nachricht: Weg zu den Gespraechen -- nur fuer, wer Zugang hat */
    public static function wegweiser(?User $mensch): string
    {
        if (!self::darfNutzen($mensch)) {
            return '';
        }
        $url = rtrim((string)Yii::$app->settings->get('baseUrl'), '/') . '/nexus-community-assistant/gespraech/index';
        return "\n\n_" . sprintf(self::t('wegweiser', $mensch->language ?: 'de'), $url) . '_';
    }

    // ── Einstellungen ───────────────────────────────────────────────────────

    private static function einstellung(string $name, $vorgabe = null)
    {
        return Module::instanz()->settings->get('gespraeche.' . $name, $vorgabe);
    }

    public static function setze(string $name, $wert): void
    {
        Module::instanz()->settings->set('gespraeche.' . $name, $wert);
    }

    /** @return string[] Benutzernamen mit Zugang (Testgruppe) */
    public static function zugang(): array
    {
        $zeilen = preg_split('/[\s,;]+/', (string)self::einstellung('zugang', ''));
        return array_values(array_unique(array_filter(array_map('trim', $zeilen))));
    }

    public static function tageslimit(): int
    {
        return max(0, (int)self::einstellung('tageslimit', self::TAGESLIMIT));
    }

    public static function monatsgrenze(): float
    {
        return max(0.0, (float)self::einstellung('monatsgrenze', self::MONATSGRENZE));
    }

    public static function modell(): string
    {
        $m = (string)self::einstellung('modell', '');
        return isset(self::MODELLE[$m]) ? $m : array_key_first(self::MODELLE);
    }

    public static function token(): string
    {
        return (string)self::einstellung('token', '');
    }

    /** Ohne Cockpit-Adresse (common.php) oder Schluessel gibt es keine Gespraeche */
    public static function eingerichtet(): bool
    {
        return (string)Module::instanz()->cockpitUrl !== '' && self::token() !== '';
    }

    // ── Zugang und Grenzen ──────────────────────────────────────────────────

    public static function darfNutzen(?User $mensch): bool
    {
        if ($mensch === null || !self::eingerichtet()) {
            return false;
        }
        return $mensch->isSystemAdmin() || in_array(mb_strtolower($mensch->username), array_map('mb_strtolower', self::zugang()), true)
            || self::imTeam($mensch);
    }

    /** Wer in einem Team mitarbeitet (Modul nexus-projekte), bekommt Nova automatisch -- Josh, 24.10.2026 */
    private static function imTeam(User $mensch): bool
    {
        try {
            return (new \yii\db\Query())->from('nexus_team_mitglied')->where(['user_id' => $mensch->id, 'status' => 'dabei'])->exists();
        } catch (\Throwable $e) {
            return false;   // Modul nexus-projekte ohne Teams-Tabelle
        }
    }

    public static function heuteGenutzt(User $mensch): int
    {
        return (int)Yii::$app->db->createCommand('SELECT anzahl FROM nexus_nova_nutzung WHERE user_id = :u AND datum = :d',
            [':u' => $mensch->id, ':d' => date('Y-m-d')])->queryScalar();
    }

    public static function monatsKosten(?string $monat = null): float
    {
        $monat = $monat ?? date('Y-m');
        return (float)Yii::$app->db->createCommand('SELECT COALESCE(SUM(kosten), 0) FROM nexus_nova_nutzung WHERE datum BETWEEN :von AND :bis',
            [':von' => $monat . '-01', ':bis' => $monat . '-31'])->queryScalar();
    }

    /** Warum gerade nichts geht -- oder null, wenn gesendet werden darf */
    public static function sperre(User $mensch): ?string
    {
        if (self::heuteGenutzt($mensch) >= self::tageslimit()) {
            return sprintf(self::t('limit'), self::tageslimit());
        }
        if (self::monatsgrenze() > 0 && self::monatsKosten() >= self::monatsgrenze()) {
            return self::t('pause');
        }
        return null;
    }

    public static function zaehlen(User $mensch, float $kosten): void
    {
        Yii::$app->db->createCommand(
            'INSERT INTO nexus_nova_nutzung (user_id, datum, anzahl, kosten) VALUES (:u, :d, 1, :k) '
            . 'ON DUPLICATE KEY UPDATE anzahl = anzahl + 1, kosten = kosten + VALUES(kosten)',
            [':u' => $mensch->id, ':d' => date('Y-m-d'), ':k' => round($kosten, 5)]
        )->execute();
    }
}
