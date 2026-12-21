<?php

declare(strict_types=1);

/**
 * PHP-Tests ohne Datenbank und ohne Composer: reine Dienste, Datenquellen und ihre Übereinstimmung mit dem Planer.
 * Aufruf: php tests/run.php   (Rückgabewert 1, wenn ein Test fehlschlägt)
 */

use App\Services\Datenschutz;
use App\Services\Download;
use App\Services\Freigabe;
use App\Services\Jahrgaenge;
use App\Services\Kursangebot;
use App\Services\LoginName;
use App\Services\Danksagung;
use App\Services\Passwortablauf;
use App\Services\Passwortregeln;
use App\Services\Pflicht;
use App\Services\SimplePdf;
use App\Services\Verlauf;

error_reporting(E_ALL);
set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
    throw new ErrorException($msg, 0, $no, $file, $line);
});
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
date_default_timezone_set('Europe/Berlin');

$tests = [];
$test = static function (string $name, callable $fn) use (&$tests): void {
    $tests[$name] = $fn;
};
$eq = static function (mixed $expected, mixed $actual, string $what = ''): void {
    if ($expected !== $actual) {
        throw new RuntimeException(($what !== '' ? $what . ': ' : '') . 'erwartet ' . var_export($expected, true) . ', erhalten ' . var_export($actual, true));
    }
};
$true = static function (bool $cond, string $what): void {
    if (!$cond) {
        throw new RuntimeException($what);
    }
};

// ---------------------------------------------------------------- Login-Namen
$test('LoginName: Vorname(n).Nachname, Umlaute, Groß/klein', static function () use ($eq): void {
    $eq('anna.beispiel', LoginName::fromName('Anna Beispiel'));
    $eq('anna-maria.beispiel', LoginName::fromName('Anna Maria Beispiel'));
    $eq('joerg.muellerss', LoginName::fromName('Jörg Müllerß'));
    $eq('', LoginName::fromName('   '));
    $eq('test.konto', LoginName::normalize('  Test.Konto '));
});

// ---------------------------------------------------------------- Downloads
$test('Download: CSV-Zellen gegen Formeln geschützt, Dateiname sauber', static function () use ($eq, $true): void {
    $eq("'=1+1", Download::csvCell('=1+1'));
    $eq("'-2", Download::csvCell('-2'));
    $eq("'@SUM(A1)", Download::csvCell('@SUM(A1)'));
    $eq('Mathe', Download::csvCell('Mathe'));
    $eq('', Download::csvCell(['kein', 'skalar']));
    $h = Download::attachment("Wahl \"Q1\"/ä.csv");
    $true(!str_contains(substr($h, 0, strpos($h, ';', 12)), '"Q1'), 'Anführungszeichen entfernt');
    $true(str_contains($h, "filename*=UTF-8''"), 'UTF-8-Dateiname vorhanden');
    $csv = Download::csv([['a', 'b;c'], ['=x', 1]]);
    $eq("\xEF\xBB\xBF", substr($csv, 0, 3), 'BOM');
    $true(str_contains($csv, "a;\"b;c\"") && str_contains($csv, "'=x;1"), 'Semikolon, Quoting, Formelschutz');
});

// ---------------------------------------------------------------- Passwortregeln
$test('Passwortregeln: Länge je Rolle, Vielfalt, Name, häufige Passwörter', static function () use ($eq, $true): void {
    $eq(5, Passwortregeln::minLength('student'));
    $eq(12, Passwortregeln::minLength('admin'));
    $eq(12, Passwortregeln::minLength('leser'));
    $true(Passwortregeln::check('kurz', 'anna.beispiel', 'student') !== null, 'zu kurz');
    $true(Passwortregeln::check('aaaaaaaaaa', 'anna.beispiel', 'student') !== null, 'zu wenig verschiedene Zeichen');
    $true(Passwortregeln::check('beispiel2024', 'anna.beispiel', 'student') !== null, 'enthält den Login');
    $true(Passwortregeln::check('Passwort!2024', 'anna.beispiel', 'student') !== null, 'häufiges Passwort');
    $true(Passwortregeln::check('12345678xy', 'anna.beispiel', 'student') !== null, 'Zahlenfolge');
    $eq(null, Passwortregeln::check('Blau Tisch Regen', 'anna.beispiel', 'student'));
    $true(Passwortregeln::check('Blau Tisch R', 'chef', 'admin') === null, '12 Zeichen reichen für Admins');
    $true(Passwortregeln::check('Blau Tisch', 'chef', 'admin') !== null, '10 Zeichen reichen nicht für Admins');
});

$test('Passwortablauf: 100 Tage für Admin- und Lesekonten, Startpasswort sofort', static function () use ($eq, $true): void {
    $jetzt = (int) strtotime('2026-12-17 12:00:00');
    $vor = static fn (float $tage): string => date('Y-m-d H:i:s', $jetzt - (int) round($tage * 86400));
    $eq(100, Passwortablauf::TAGE);
    // Startpasswort (kein Änderungsdatum): Admin- und Lesekonten sofort, Schüler und Vorführkonten nie
    $true(Passwortablauf::faellig('admin', null, $jetzt), 'Admin mit Startpasswort');
    $true(Passwortablauf::faellig('leser', null, $jetzt), 'Lesekonto mit Startpasswort');
    $true(Passwortablauf::faellig('feedback', $vor(100), $jetzt), 'Feedbackkonto nach 100 Tagen');
    $eq('/admin/feedback', \App\Core\Auth::home('feedback'));
    $eq('/admin', \App\Core\Auth::home('leser'));
    $eq('/planer', \App\Core\Auth::home('student'));
    $eq(12, \App\Services\Passwortregeln::minLength('feedback'));
    $true(!Passwortablauf::faellig('student', null, $jetzt), 'Schüler nie');
    $true(!Passwortablauf::faellig('demo', $vor(500), $jetzt), 'Vorführkonto nie');
    $true(Passwortablauf::startpasswort('admin', null) && !Passwortablauf::startpasswort('admin', $vor(1)) && !Passwortablauf::startpasswort('student', null), 'Startpasswort erkannt');
    // Grenze bei genau 100 Tagen
    $true(!Passwortablauf::faellig('admin', $vor(0), $jetzt), 'gerade geändert');
    $true(!Passwortablauf::faellig('admin', $vor(99.9), $jetzt), 'kurz vor 100 Tagen');
    $true(Passwortablauf::faellig('admin', $vor(100), $jetzt), 'genau 100 Tage');
    $true(Passwortablauf::faellig('leser', $vor(250), $jetzt), 'lange abgelaufen');
    $eq(100, Passwortablauf::resttage('admin', $vor(0), $jetzt));
    $eq(10, Passwortablauf::resttage('admin', $vor(90), $jetzt));
    $eq(1, Passwortablauf::resttage('admin', $vor(99.5), $jetzt));
    $eq(0, Passwortablauf::resttage('admin', $vor(100), $jetzt));
    $eq(null, Passwortablauf::resttage('admin', null, $jetzt));
    $eq(null, Passwortablauf::resttage('student', $vor(5), $jetzt));
});

// ---------------------------------------------------------------- Jahrgänge
$test('Jahrgaenge: Wechsel im August', static function () use ($eq): void {
    $eq(['Abitur 2026/27', 'Abitur 2027/28', 'Abitur 2028/29'], Jahrgaenge::upcoming(new DateTimeImmutable('2026-08-01')));
    $eq(['Abitur 2025/26', 'Abitur 2026/27', 'Abitur 2027/28'], Jahrgaenge::upcoming(new DateTimeImmutable('2026-07-31')));
    $eq('Abitur 2099/00', Jahrgaenge::upcoming(new DateTimeImmutable('2099-09-01'))[0]);
});

// ---------------------------------------------------------------- Pflichtkurse
$test('Pflicht: Kreuze gelten für ganze Halbjahresblöcke', static function () use ($eq): void {
    $eq([1, 2], Pflicht::blocks([2]));
    $eq([1, 2, 3, 4], Pflicht::blocks(['1', '4']));
    $eq([], Pflicht::blocks([3], [1, 2]), 'Block außerhalb der erlaubten Halbjahre');
    $eq([], Pflicht::blocks([]));
    $g = Pflicht::grid([['id' => 'de', 'sems' => [1, 2, 3, 4]]]);
    $eq([1, 2, 3, 4], $g['de']);
    $eq([], $g['ma']);
});

// ---------------------------------------------------------------- Eine Quelle für Fachdaten
$test('Fachdaten: Katalog in kursangebot.js vollständig und stimmig', static function () use ($eq, $true): void {
    $c = Kursangebot::catalog();
    $eq(['1', '2', '3'], array_map('strval', array_keys($c['aufgabenfelder'])), 'Aufgabenfelder');
    $ids = array_column($c['faecher'], 'id');
    $eq(count($ids), count(array_unique($ids)), 'Fach-IDs eindeutig');
    foreach ($c['faecher'] as $f) {
        $true(in_array($f['af'] ?? null, [1, 2, 3], true), "Aufgabenfeld für {$f['id']}");
        $true(($f['name'] ?? '') !== '', "Name für {$f['id']}");
        $true($f['sems'] !== [] && array_diff($f['sems'], [1, 2, 3, 4]) === [], "Halbjahre für {$f['id']}");
    }
    $eq([], array_values(array_diff(Pflicht::IDS, $ids)), 'Pflichtfächer im Katalog');
    $subjects = Pflicht::subjects();
    $eq('Deutsch', $subjects['de'][0]);
    $true($subjects['ge'][2] && $subjects['pw'][2] && !$subjects['ma'][2], 'bilinguale Varianten von Geschichte und Politikwissenschaft');
    foreach (['de', 'ma'] as $immer) {
        $f = array_values(array_filter($c['faecher'], static fn (array $f): bool => $f['id'] === $immer))[0];
        $true(($f['immer'] ?? false) === true, "{$immer} ist immer angeboten");
    }
});

$test('Fachdaten: Planer (SUBJECTS) und Katalog haben dieselben Fächer', static function () use ($eq): void {
    $js = (string) file_get_contents(dirname(__DIR__) . '/public/assets/planer.js');
    $start = strpos($js, 'const SUBJECTS = [');
    $block = substr($js, $start, strpos($js, "\n];", $start) - $start);
    preg_match_all("/\\{id:'(\\w+)'/", $block, $m);
    $planer = array_values(array_diff($m[1], ['spo']));
    $katalog = array_column(Kursangebot::catalog()['faecher'], 'id');
    sort($planer);
    sort($katalog);
    $eq($katalog, $planer);
});

// ---------------------------------------------------------------- Abgabe, Nachfrist, PDF
$test('Verlauf: Prüfcode stabil und im Format XXXXX-XXXXX', static function () use ($eq, $true): void {
    $a = Verlauf::code('anna.beispiel', 3, '{"x":1}', '2026-12-01 10:00:00');
    $true(preg_match('/^[0-9A-F]{5}-[0-9A-F]{5}$/', $a) === 1, "Format ({$a})");
    $eq($a, Verlauf::code('anna.beispiel', 3, '{"x":1}', '2026-12-01 10:00:00'), 'gleicher Stand, gleicher Code');
    $true($a !== Verlauf::code('anna.beispiel', 4, '{"x":1}', '2026-12-01 10:00:00'), 'andere Version, anderer Code');
});

$test('Freigabe: Ende der Nachfrist', static function () use ($eq, $true): void {
    $eq(strtotime('+3 days 23:59'), Freigabe::bis(''));
    $eq(strtotime('2026-12-24T12:00'), Freigabe::bis('2026-12-24T12:00'));
    $true(Freigabe::bis('kein Datum') === false, 'ungültig');
});

$test('SimplePdf: gültige PDF mit Umlauten und Seitenumbruch', static function () use ($true): void {
    $pdf = new SimplePdf('Test');
    $pdf->heading('Bestätigung der Kurswahl');
    for ($i = 0; $i < 120; $i++) {
        $pdf->field('Zeile ' . $i, 'Größe, Übung, Straße');
    }
    $out = $pdf->output();
    $true(str_starts_with($out, '%PDF-'), 'PDF-Kopf');
    $true(str_contains(rtrim($out), '%%EOF'), 'PDF-Ende');
    $true(preg_match_all('#/Type\s*/Page\b#', $out) >= 2, 'mehrere Seiten');
});

$test('Datenschutz: Text der Schule wird sicher als HTML ausgegeben', static function () use ($eq): void {
    $eq("<h2>Verantwortlich</h2>\n<p>Schule &lt;b&gt;<br>Straße 1</p>\n<ul><li>Login</li><li>Name</li></ul>\n",
        Datenschutz::html("## Verantwortlich\r\n\r\nSchule <b>\nStraße 1\n\n- Login\n- Name"));
    $eq("<p>Siehe <a href=\"https://example.org/x\" rel=\"noopener\">https://example.org/x</a>.</p>\n", Datenschutz::html('Siehe https://example.org/x.'));
    $eq("<h2>Rechte</h2>\n<p>Auskunft</p>\n", Datenschutz::html("## Rechte\nAuskunft"));
    $eq("<p>javascript:alert(1) &quot;x&quot;</p>\n", Datenschutz::html('javascript:alert(1) "x"'));
});

$test('Danksagung: nur echte Bilder als Logo, Felder werden geprüft', static function () use ($eq, $true): void {
    $dir = sys_get_temp_dir();
    // 1x1-PNG
    $png = $dir . '/dank-test.png';
    file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
    $r = Danksagung::logoFromFile($png);
    $true(is_array($r) && $r[0] === 'image/png' && base64_decode($r[1]) === file_get_contents($png), 'PNG angenommen');
    // SVG mit Skript und getarnte Datei werden abgelehnt
    $svg = $dir . '/dank-test.svg';
    file_put_contents($svg, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    $true(is_string(Danksagung::logoFromFile($svg)), 'SVG abgelehnt');
    $html = $dir . '/dank-test.png.html';
    file_put_contents($html, '<html><script>alert(1)</script></html>');
    $true(is_string(Danksagung::logoFromFile($html)), 'HTML abgelehnt');
    // zu groß
    $gross = $dir . '/dank-gross.png';
    file_put_contents($gross, file_get_contents($png) . str_repeat("\0", Danksagung::MAX_LOGO));
    $true(is_string(Danksagung::logoFromFile($gross)), 'zu groß abgelehnt');
    array_map('unlink', [$png, $svg, $html, $gross]);
    $eq(null, Danksagung::check('Förderverein', 'Danke!', ''));
    $eq(null, Danksagung::check('Förderverein', '', 'https://example.org'));
    $true(is_string(Danksagung::check('  ', '', '')), 'Name fehlt');
    $true(is_string(Danksagung::check('X', '', 'javascript:alert(1)')), 'Link ohne http(s)');
    $true(is_string(Danksagung::check('X', str_repeat('a', Danksagung::MAX_TEXT + 1), '')), 'Text zu lang');
});

// ---------------------------------------------------------------- Ausführen
$fail = 0;
foreach ($tests as $name => $fn) {
    try {
        $fn();
        echo "OK    {$name}\n";
    } catch (Throwable $e) {
        $fail++;
        echo "FEHLER {$name}\n       {$e->getMessage()} ({$e->getFile()}:{$e->getLine()})\n";
    }
}
echo "\n" . (count($tests) - $fail) . ' von ' . count($tests) . " Tests bestanden.\n";
exit($fail > 0 ? 1 : 0);
