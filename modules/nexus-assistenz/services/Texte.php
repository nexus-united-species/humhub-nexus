<?php

namespace nexus\modules\assistenz\services;

use Yii;

/**
 * Oberflaechentexte (DE/EN/ES/RU/FR/NL/EL). {inhaber} = Name der Person, {namen} = Name(n) der Assistenz.
 * Bewusst ohne er/sie: die Texte gelten fuer jede Besetzung.
 */
class Texte
{
    private const TEXTE = [
        'de' => [
            'und' => 'und',
            'hinweis' => 'Gut zu wissen: Nachrichten an {inhaber} liest auch {namen} als Assistenz mit und kann dir in Absprache antworten. Ist etwas nur für {inhaber} bestimmt? Schreib es einfach dazu.',
            'liest_mit' => '{namen} liest diese Unterhaltung als Assistenz mit.',
            'kommt_dazu' => '{namen} liest mit, sobald dir hier jemand schreibt.',
            'privat' => 'Nur für dich: {namen} liest diese Unterhaltung nicht mit.',
            'knopf_nur_ich' => '🔒 Nur für mich',
            'knopf_dazu' => '{namen} dazuholen',
            'frage_nur_ich' => '{namen} verlässt diese Unterhaltung und kommt nicht wieder dazu. Was bisher hier steht, wurde schon gelesen.',
            'fertig_nur_ich' => 'Erledigt: {namen} liest diese Unterhaltung nicht mehr mit.',
            'fertig_dazu' => '{namen} liest diese Unterhaltung jetzt mit.',
        ],
        'en' => [
            'und' => 'and',
            'hinweis' => 'Good to know: messages to {inhaber} are also read by {namen} as assistant, who may reply on their behalf. Is something meant for {inhaber} only? Just say so in your message.',
            'liest_mit' => '{namen} reads this conversation as assistant.',
            'kommt_dazu' => '{namen} will read along as soon as someone writes to you here.',
            'privat' => 'Only for you: {namen} does not read this conversation.',
            'knopf_nur_ich' => '🔒 Only for me',
            'knopf_dazu' => 'Bring in {namen}',
            'frage_nur_ich' => '{namen} will leave this conversation and will not be added again. What is already here has been read.',
            'fertig_nur_ich' => 'Done: {namen} no longer reads this conversation.',
            'fertig_dazu' => '{namen} now reads this conversation.',
        ],
        'es' => [
            'und' => 'y',
            'hinweis' => 'Bueno saberlo: los mensajes a {inhaber} también los lee {namen} como asistente y puede responderte de común acuerdo. ¿Algo es solo para {inhaber}? Simplemente indícalo en tu mensaje.',
            'liest_mit' => '{namen} lee esta conversación como asistente.',
            'kommt_dazu' => '{namen} leerá en cuanto alguien te escriba aquí.',
            'privat' => 'Solo para ti: {namen} no lee esta conversación.',
            'knopf_nur_ich' => '🔒 Solo para mí',
            'knopf_dazu' => 'Añadir a {namen}',
            'frage_nur_ich' => '{namen} saldrá de esta conversación y no volverá a ser añadido/a. Lo que ya hay aquí ya se ha leído.',
            'fertig_nur_ich' => 'Hecho: {namen} ya no lee esta conversación.',
            'fertig_dazu' => '{namen} lee ahora esta conversación.',
        ],
        'ru' => [
            'und' => 'и',
            'hinweis' => 'Полезно знать: сообщения для {inhaber} также читает {namen} в роли ассистента и может ответить тебе по согласованию. Что-то предназначено только для {inhaber}? Просто напиши об этом.',
            'liest_mit' => '{namen} читает эту переписку в роли ассистента.',
            'kommt_dazu' => '{namen} начнёт читать, как только тебе здесь напишут.',
            'privat' => 'Только для тебя: {namen} не читает эту переписку.',
            'knopf_nur_ich' => '🔒 Только для меня',
            'knopf_dazu' => 'Добавить: {namen}',
            'frage_nur_ich' => '{namen} покинет эту переписку и больше не будет добавлен(а). То, что здесь уже есть, уже прочитано.',
            'fertig_nur_ich' => 'Готово: {namen} больше не читает эту переписку.',
            'fertig_dazu' => '{namen} теперь читает эту переписку.',
        ],
        'fr' => [
            'und' => 'et',
            'hinweis' => 'Bon à savoir : les messages adressés à {inhaber} sont aussi lus par {namen} en tant qu’assistance, qui peut te répondre en concertation. C’est uniquement pour {inhaber} ? Précise-le simplement dans ton message.',
            'liest_mit' => '{namen} lit cette conversation en tant qu’assistance.',
            'kommt_dazu' => '{namen} lira dès que quelqu’un t’écrira ici.',
            'privat' => 'Rien que pour toi : {namen} ne lit pas cette conversation.',
            'knopf_nur_ich' => '🔒 Rien que pour moi',
            'knopf_dazu' => 'Ajouter {namen}',
            'frage_nur_ich' => '{namen} quittera cette conversation et ne sera plus ajouté·e. Ce qui s’y trouve déjà a été lu.',
            'fertig_nur_ich' => 'C’est fait : {namen} ne lit plus cette conversation.',
            'fertig_dazu' => '{namen} lit désormais cette conversation.',
        ],
        'nl' => [
            'und' => 'en',
            'hinweis' => 'Goed om te weten: berichten aan {inhaber} worden ook gelezen door {namen} als assistentie, die je in overleg kan antwoorden. Is iets alleen voor {inhaber} bedoeld? Schrijf het er gewoon bij.',
            'liest_mit' => '{namen} leest dit gesprek mee als assistentie.',
            'kommt_dazu' => '{namen} leest mee zodra iemand je hier schrijft.',
            'privat' => 'Alleen voor jou: {namen} leest dit gesprek niet mee.',
            'knopf_nur_ich' => '🔒 Alleen voor mij',
            'knopf_dazu' => '{namen} erbij halen',
            'frage_nur_ich' => '{namen} verlaat dit gesprek en wordt niet opnieuw toegevoegd. Wat hier al staat, is al gelezen.',
            'fertig_nur_ich' => 'Klaar: {namen} leest dit gesprek niet meer mee.',
            'fertig_dazu' => '{namen} leest dit gesprek nu mee.',
        ],
        'el' => [
            'und' => 'και',
            'hinweis' => 'Καλό να ξέρεις: τα μηνύματα προς {inhaber} τα διαβάζει επίσης {namen} ως βοηθός και μπορεί να σου απαντήσει σε συνεννόηση. Είναι κάτι μόνο για {inhaber}; Απλώς γράψ’ το στο μήνυμά σου.',
            'liest_mit' => '{namen} διαβάζει αυτή τη συνομιλία ως βοηθός.',
            'kommt_dazu' => '{namen} θα διαβάζει μόλις κάποιος σου γράψει εδώ.',
            'privat' => 'Μόνο για σένα: {namen} δεν διαβάζει αυτή τη συνομιλία.',
            'knopf_nur_ich' => '🔒 Μόνο για μένα',
            'knopf_dazu' => 'Προσθήκη: {namen}',
            'frage_nur_ich' => '{namen} θα αποχωρήσει από αυτή τη συνομιλία και δεν θα προστεθεί ξανά. Ό,τι υπάρχει ήδη εδώ έχει διαβαστεί.',
            'fertig_nur_ich' => 'Έγινε: {namen} δεν διαβάζει πλέον αυτή τη συνομιλία.',
            'fertig_dazu' => '{namen} διαβάζει τώρα αυτή τη συνομιλία.',
        ],
    ];

    public static function t(string $schluessel, array $werte = []): string
    {
        $code = strtolower(explode('-', (string)Yii::$app->language)[0]);
        $text = self::TEXTE[$code][$schluessel] ?? self::TEXTE['en'][$schluessel] ?? $schluessel;
        return strtr($text, $werte);
    }
}
