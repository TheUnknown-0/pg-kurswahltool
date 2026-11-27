<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Termine;

/** Öffentliche Startseite: Erklärvideo, Einstieg, Bereiche, Ablauf und die nächsten Termine. */
final class StartController extends Controller
{
    public function index(): string
    {
        $this->publicGate();
        $kommend = array_values(array_filter(
            (new Termine($this->ctx->db))->oeffentlich(),
            static fn (array $t): bool => !$t['vergangen'],
        ));

        return $this->ctx->view->render('start', [
            'termine' => array_slice($kommend, 0, 3),
            'weitereTermine' => max(0, count($kommend) - 3),
            'user' => $this->ctx->auth->user(),
            'title' => 'Start',
            'active' => 'start',
        ], 'public');
    }
}
