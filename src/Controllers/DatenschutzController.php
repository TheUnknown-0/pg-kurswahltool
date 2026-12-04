<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Datenschutz;

/** Datenschutzhinweise: immer erreichbar, auch wenn der öffentliche Bereich geschlossen ist. */
final class DatenschutzController extends Controller
{
    public function index(): string
    {
        return $this->ctx->view->render('datenschutz', [
            'title' => 'Datenschutz',
            'active' => 'datenschutz',
            'ds' => (new Datenschutz($this->ctx->db))->settings(),
            'retention' => $this->ctx->config['retention'],
        ], 'public');
    }
}
