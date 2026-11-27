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

    protected function redirect(string $path): string
    {
        header('Location: ' . $this->ctx->url($path), true, 303);

        return '';
    }
}
