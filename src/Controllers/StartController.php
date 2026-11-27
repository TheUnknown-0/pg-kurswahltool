<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;

/** Öffentliche Startseite / (Platzhalter aus dem Fundament, gebaut von: Agent Öffentlich) */
final class StartController extends Controller
{
    public function index(): string
    {
        throw new HttpException(501, 'Noch nicht gebaut.');
    }
}
