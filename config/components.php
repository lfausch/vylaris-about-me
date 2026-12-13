<?php

/*
 * Field schema of every profile component. The builder form, the server side
 * validation and the sanitising are all generated from this file.
 * Field: [type, label] or [type, label, options|subfields]
 */

return [
    'header' => ['label' => 'Profilkopf', 'icon' => 'bx-user-circle', 'fields' => [
        'avatar' => ['media', 'Profilbild'], 'cover' => ['media', 'Titelbild'], 'name' => ['text', 'Name'],
        'display_name' => ['text', 'Anzeigename'], 'description' => ['textarea', 'Beschreibung'],
        'location' => ['text', 'Standort'], 'show_verified' => ['bool', 'Verifizierung anzeigen'],
        'facts' => ['list', 'Weitere Angaben', ['label' => ['text', 'Bezeichnung'], 'value' => ['text', 'Wert']]],
    ]],
    'links' => ['label' => 'Links', 'icon' => 'bx-link', 'fields' => [
        'title' => ['text', 'Gruppentitel'], 'preview' => ['bool', 'Ziel-Domain anzeigen'],
        'items' => ['list', 'Links', [
            'title' => ['text', 'Titel'], 'url' => ['link', 'Adresse'], 'description' => ['text', 'Beschreibung'],
            'icon' => ['text', 'Icon (Boxicons, z. B. bx-globe)'], 'new_tab' => ['bool', 'In neuem Tab öffnen'],
            'active' => ['bool', 'Aktiv'], 'starts_at' => ['datetime', 'Sichtbar ab'], 'ends_at' => ['datetime', 'Sichtbar bis'],
        ]],
    ]],
    'social' => ['label' => 'Social Media', 'icon' => 'bx-share-alt', 'fields' => [
        'items' => ['list', 'Kanäle', [
            'platform' => ['select', 'Plattform', ['instagram', 'facebook', 'youtube', 'tiktok', 'linkedin', 'github', 'twitter', 'twitch', 'discord-alt', 'whatsapp', 'telegram', 'snapchat', 'pinterest', 'spotify', 'mastodon', 'custom']],
            'url' => ['link', 'Adresse'], 'label' => ['text', 'Eigene Bezeichnung'],
        ]],
    ]],
    'media' => ['label' => 'Medien', 'icon' => 'bx-images', 'fields' => [
        'layout' => ['select', 'Darstellung', ['gallery', 'single', 'carousel']],
        'items' => ['list', 'Dateien', ['media' => ['media', 'Datei aus der Bibliothek'], 'caption' => ['text', 'Bildunterschrift']]],
        'embed' => ['url', 'Externes Embed (YouTube, Vimeo, Spotify)'],
    ]],
    'text' => ['label' => 'Text', 'icon' => 'bx-text', 'fields' => [
        'heading' => ['text', 'Überschrift'], 'body' => ['markdown', 'Text (Markdown)'],
        'align' => ['select', 'Ausrichtung', ['left', 'center', 'right']],
    ]],
    'contact' => ['label' => 'Kontakt', 'icon' => 'bx-envelope', 'fields' => [
        'title' => ['text', 'Titel'], 'email' => ['email', 'E-Mail'], 'phone' => ['text', 'Telefon'],
        'address' => ['textarea', 'Adresse'], 'form' => ['bool', 'Kontaktformular anzeigen'],
        'vcard' => ['bool', 'vCard zum Speichern anbieten'], 'recipient' => ['email', 'Formular-Empfänger (nicht öffentlich)'],
    ]],
    'business' => ['label' => 'Business', 'icon' => 'bx-briefcase', 'fields' => [
        'company' => ['text', 'Unternehmen'], 'about' => ['textarea', 'Über uns'],
        'hours' => ['list', 'Öffnungszeiten', ['day' => ['text', 'Tag'], 'time' => ['text', 'Zeiten']]],
        'locations' => ['list', 'Standorte', ['name' => ['text', 'Name'], 'address' => ['text', 'Adresse'], 'map' => ['url', 'Kartenlink']]],
        'services' => ['list', 'Dienstleistungen', ['name' => ['text', 'Name'], 'text' => ['text', 'Beschreibung'], 'price' => ['text', 'Preis']]],
        'people' => ['list', 'Ansprechpartner', ['name' => ['text', 'Name'], 'role' => ['text', 'Funktion'], 'email' => ['email', 'E-Mail'], 'phone' => ['text', 'Telefon']]],
    ]],
    'stats' => ['label' => 'Statistiken', 'icon' => 'bx-bar-chart-alt-2', 'fields' => [
        'items' => ['list', 'Kennzahlen', [
            'label' => ['text', 'Bezeichnung'],
            'source' => ['select', 'Quelle', ['manual', 'views', 'visitors', 'clicks']],
            'value' => ['text', 'Wert (nur bei manuell)'],
        ]],
    ]],
    'html' => ['label' => 'Eigenes HTML/CSS', 'icon' => 'bx-code-alt', 'feature' => 'custom_html', 'fields' => [
        'html' => ['code', 'HTML'], 'css' => ['code', 'CSS'], 'height' => ['number', 'Höhe in Pixeln'],
    ]],
    'commerce' => ['label' => 'Commerce', 'icon' => 'bx-cart', 'fields' => [
        'products' => ['list', 'Produkte', ['name' => ['text', 'Name'], 'description' => ['text', 'Beschreibung'], 'price' => ['text', 'Preis'], 'image' => ['media', 'Bild'], 'url' => ['link', 'Zahlungslink'], 'button' => ['text', 'Button-Text']]],
        'donation_url' => ['link', 'Spendenlink'], 'donation_text' => ['text', 'Spendentext'],
        'booking' => ['bool', 'Buchungsanfragen annehmen'], 'booking_title' => ['text', 'Titel der Buchung'],
        'recipient' => ['email', 'Empfänger der Anfragen (nicht öffentlich)'], 'info' => ['textarea', 'Verkaufsinformationen'],
    ]],
    'widget' => ['label' => 'Interaktiv', 'icon' => 'bx-joystick', 'fields' => [
        'mode' => ['select', 'Art', ['countdown', 'calendar', 'poll', 'faq']],
        'title' => ['text', 'Titel'], 'target' => ['datetime', 'Countdown-Ziel'],
        'events' => ['list', 'Termine (Kalender)', ['title' => ['text', 'Titel'], 'at' => ['datetime', 'Zeitpunkt'], 'place' => ['text', 'Ort']]],
        'options' => ['list', 'Antworten (Umfrage)', ['label' => ['text', 'Antwort']]],
        'faq' => ['list', 'Fragen', ['q' => ['text', 'Frage'], 'a' => ['textarea', 'Antwort']]],
    ]],
    'plugin' => ['label' => 'Plugin-Widget', 'icon' => 'bx-extension', 'feature' => 'integrations', 'fields' => [
        'installation' => ['number', 'ID der Plugin-Installation'],
    ]],
];
