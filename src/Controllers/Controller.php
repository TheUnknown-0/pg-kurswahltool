<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Context;
use App\Core\HttpException;

abstract class Controller
{
    public function __construct(protected readonly Context $ctx)
    {
    }

    /** CSRF-Prüfung für Formulare (Feld _csrf) und API-Aufrufe (Header X-CSRF-Token). */
    protected function verifyCsrf(): void
    {
        $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!$this->ctx->csrf->validate(is_string($token) ? $token : null)) {
            throw new HttpException(419);
        }
    }

    /**
     * Seiten des öffentlichen Bereichs: offen für alle, solange der Admin ihn nicht geschlossen hat;
     * geschlossen nur für angemeldete Konten (sonst Umleitung zur Anmeldung über HttpException 401).
     */
    protected function publicGate(): void
    {
        if (!(new \App\Services\OeffentlicherBereich($this->ctx->db))->isOpen()) {
            $this->ctx->auth->require();
        }
    }

    /**
     * Schülerkonto oder 404.
     *
     * @return array<string, mixed>
     */
    protected function studentOr404(int $id): array
    {
        $u = $this->ctx->db->fetchOne("SELECT id, login, role, display_name FROM users WHERE id = ? AND role = 'student'", [$id]);
        if ($u === null) {
            throw new HttpException(404, 'Konto nicht gefunden.');
        }

        return $u;
    }

    protected function redirect(string $path): string
    {
        $url = $this->ctx->url($path);
        // Nach einem Formular zurück auf dieselbe Ansicht: Seite, Suche und Filter der Herkunftsseite behalten
        // (app.js schickt sie als _back mit). Nur wenn das Ziel derselbe Pfad ist, sonst gilt das Ziel.
        $back = (string) ($_POST['_back'] ?? '');
        if ($back !== '' && $back[0] === '/' && !str_starts_with($back, '//')) {
            $b = parse_url($back);
            $t = parse_url($url);
            if (($b['path'] ?? null) === ($t['path'] ?? '') && isset($b['query']) && !isset($t['query'])) {
                $url = strtok($url, '#') . '?' . $b['query'] . (isset($t['fragment']) ? '#' . $t['fragment'] : '');
            }
        }
        header('Location: ' . $url, true, 303);

        return '';
    }

    protected function loginOf(int $id): string
    {
        return (string) ($this->ctx->db->fetchValue('SELECT login FROM users WHERE id = ?', [$id]) ?? "#{$id}");
    }
}
