<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;

/** Öffentliche Termine (Platzhalter aus dem Fundament, gebaut von: Agent Öffentlich) */
final class TermineController extends Controller
{
    public function index(): string
    {
        throw new HttpException(501, 'Noch nicht gebaut.');
    }
}
