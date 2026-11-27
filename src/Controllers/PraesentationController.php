<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;

/** Präsentation im Admin-Bereich (Platzhalter aus dem Fundament, gebaut von: Agent Admin) */
final class PraesentationController extends Controller
{
    public function index(): string
    {
        throw new HttpException(501, 'Noch nicht gebaut.');
    }

    public function asset(array $p): string
    {
        throw new HttpException(501, 'Noch nicht gebaut.');
    }
}
