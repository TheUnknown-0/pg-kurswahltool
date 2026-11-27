<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;

/** Termine pflegen (Admin) (Platzhalter aus dem Fundament, gebaut von: Agent Admin) */
final class AdminTermineController extends Controller
{
    public function save(): string
    {
        throw new HttpException(501, 'Noch nicht gebaut.');
    }
}
