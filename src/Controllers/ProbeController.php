<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;

/** Planer zum Ausprobieren ohne Anmeldung (Platzhalter aus dem Fundament, gebaut von: Agent Probe-Planer) */
final class ProbeController extends Controller
{
    public function index(): string
    {
        throw new HttpException(501, 'Noch nicht gebaut.');
    }
}
