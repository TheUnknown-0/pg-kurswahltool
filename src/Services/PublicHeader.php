<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Context;

/**
 * Kopfzeile des öffentlichen Bereichs: Navigation und oben rechts „Anmelden“ bzw. „Meine Kurswahl“/„Admin“.
 * Template-Seiten nutzen das Layout „public“. Seiten mit eigenem HTML (Leitfaden, Planer zum Ausprobieren)
 * enthalten die Markierung <!--PUBLIC-HEADER-->, die der Controller mit inject() ersetzt; sie binden
 * assets/public.css selbst ein.
 */
final class PublicHeader
{
    /** Navigationspunkte: Schlüssel => [Pfad, Beschriftung] */
    public const NAV = [
        'start' => ['/', 'Start'],
        'hilfe' => ['/hilfe', 'Leitfaden und Video'],
        'ausprobieren' => ['/ausprobieren', 'Planer ausprobieren'],
        'kursangebot' => ['/kursangebot', 'Kursangebot'],
        'termine' => ['/termine', 'Termine'],
    ];

    /** @param string $active Schlüssel aus NAV oder '' */
    public static function html(Context $ctx, string $active): string
    {
        return $ctx->view->renderPartial('partials/public_header', ['active' => $active]);
    }

    /** Setzt die Kopfzeile in eine statische Seite ein (Markierung <!--PUBLIC-HEADER-->). */
    public static function inject(Context $ctx, string $html, string $active): string
    {
        return str_replace('<!--PUBLIC-HEADER-->', self::html($ctx, $active), $html);
    }
}
