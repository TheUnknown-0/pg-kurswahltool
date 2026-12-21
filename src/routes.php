<?php

declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\AdminTermineController;
use App\Controllers\AdminController;
use App\Controllers\EinstellungenController;
use App\Controllers\PdfController;
use App\Controllers\SchuelerkontenController;
use App\Controllers\AdminKontenController;
use App\Controllers\AuthController;
use App\Controllers\DanksagungController;
use App\Controllers\DatenschutzController;
use App\Controllers\ExportController;
use App\Controllers\FeedbackController;
use App\Controllers\HealthController;
use App\Controllers\HilfeController;
use App\Controllers\JahrgaengeController;
use App\Controllers\KursangebotController;
use App\Controllers\PlanerController;
use App\Controllers\PraesentationController;
use App\Controllers\ProbeController;
use App\Controllers\SammelController;
use App\Controllers\StartController;
use App\Controllers\StatistikController;
use App\Controllers\TermineController;
use App\Controllers\VorfuehrungController;
use App\Controllers\WahlController;
use App\Core\Router;

return static function (Router $r): void {
    $r->get('/healthz', [HealthController::class, 'healthz']);
    $r->get('/readyz', [HealthController::class, 'readyz']);

    // Öffentlicher Bereich: offen, solange der Admin ihn nicht schließt (siehe Controller::publicGate)
    $r->get('/', [StartController::class, 'index']);
    $r->get('/hilfe', [HilfeController::class, 'index']);
    $r->get('/ausprobieren', [ProbeController::class, 'index']);
    $r->get('/kursangebot', [KursangebotController::class, 'index']);
    $r->get('/termine', [TermineController::class, 'index']);
    $r->get('/datenschutz', [DatenschutzController::class, 'index']);
    $r->get('/danksagung/{id}/logo', [DanksagungController::class, 'logo']);

    $r->get('/login', [AuthController::class, 'form']);
    $r->post('/login', [AuthController::class, 'login']);
    $r->post('/logout', [AuthController::class, 'logout']);
    $r->get('/passwort', [AccountController::class, 'passwordForm']);
    $r->post('/passwort', [AccountController::class, 'savePassword']);
    $r->post('/sitzungen/beenden', [AccountController::class, 'endSessions']);
    $r->get('/feedback', [FeedbackController::class, 'form']);
    $r->post('/feedback', [FeedbackController::class, 'submit']);

    // Schüler
    $r->get('/planer', [PlanerController::class, 'index']);
    $r->get('/api/pdf', [PlanerController::class, 'pdf']);
    $r->post('/api/state', [PlanerController::class, 'saveState']);
    $r->post('/api/submit', [PlanerController::class, 'submit']);
    $r->get('/api/bestaetigung', [PlanerController::class, 'bestaetigung']);
    $r->post('/api/hinweise/gelesen', [PlanerController::class, 'hinweiseGelesen']);

    // Admin
    $r->get('/admin', [AdminController::class, 'index']);
    $r->get('/admin/api/status', [AdminController::class, 'status']);
    $r->post('/admin/upload', [PdfController::class, 'upload']);
    $r->post('/admin/users/import', [SchuelerkontenController::class, 'importUsers']);
    $r->post('/admin/users/create', [SchuelerkontenController::class, 'createUser']);
    $r->post('/admin/users/{id}/password', [SchuelerkontenController::class, 'setPassword']);
    $r->post('/admin/users/{id}/delete', [SchuelerkontenController::class, 'deleteUser']);
    $r->post('/admin/pdfs/{id}/assign', [PdfController::class, 'assignPdf']);
    $r->post('/admin/pdfs/{id}/delete', [PdfController::class, 'deletePdf']);
    $r->get('/admin/pdfs/{id}', [PdfController::class, 'downloadPdf']);
    $r->post('/admin/settings', [EinstellungenController::class, 'saveSettings']);
    $r->post('/admin/settings/oeffentlich', [EinstellungenController::class, 'saveOeffentlich']);
    $r->post('/admin/settings/datenschutz', [EinstellungenController::class, 'saveDatenschutz']);
    $r->post('/admin/konten', [AdminKontenController::class, 'create']);
    $r->post('/admin/konten/{id}/passwort', [AdminKontenController::class, 'password']);
    $r->post('/admin/konten/{id}/loeschen', [AdminKontenController::class, 'delete']);
    $r->post('/admin/konten/{id}/abmelden', [AdminKontenController::class, 'endSessions']);
    $r->post('/admin/vorfuehrung', [VorfuehrungController::class, 'create']);
    $r->post('/admin/vorfuehrung/{id}/vorfuehren', [VorfuehrungController::class, 'vorfuehren']);
    $r->post('/admin/vorfuehrung/{id}/frist', [VorfuehrungController::class, 'frist']);
    $r->post('/admin/vorfuehrung/{id}/zuruecksetzen', [VorfuehrungController::class, 'reset']);
    $r->post('/admin/vorfuehrung/{id}/loeschen', [VorfuehrungController::class, 'delete']);
    $r->post('/admin/termine', [AdminTermineController::class, 'save']);
    $r->post('/admin/danksagung', [DanksagungController::class, 'create']);
    $r->post('/admin/danksagung/titel', [DanksagungController::class, 'saveTitel']);
    $r->post('/admin/danksagung/{id}', [DanksagungController::class, 'update']);
    $r->post('/admin/danksagung/{id}/verschieben', [DanksagungController::class, 'move']);
    $r->post('/admin/danksagung/{id}/loeschen', [DanksagungController::class, 'delete']);
    $r->get('/admin/praesentation', [PraesentationController::class, 'index']);
    $r->get('/admin/praesentation/{datei}', [PraesentationController::class, 'asset']);
    $r->get('/admin/jahrgaenge', [JahrgaengeController::class, 'index']);
    $r->post('/admin/jahrgaenge/pflicht', [JahrgaengeController::class, 'savePflicht']);
    $r->post('/admin/jahrgaenge/angebot', [JahrgaengeController::class, 'saveAngebot']);
    $r->post('/admin/jahrgaenge/loeschen', [JahrgaengeController::class, 'delete']);
    $r->post('/admin/jahrgaenge/streichen', [JahrgaengeController::class, 'streichen']);
    $r->post('/admin/jahrgaenge/archiv', [JahrgaengeController::class, 'archiv']);
    $r->get('/admin/statistik', [StatistikController::class, 'index']);
    $r->get('/admin/statistik/csv', [StatistikController::class, 'csv']);
    $r->post('/admin/statistik/mindestgroesse', [StatistikController::class, 'saveMin']);
    $r->get('/admin/einstellungen', [EinstellungenController::class, 'settings']);
    $r->get('/admin/protokoll', [EinstellungenController::class, 'log']);
    $r->get('/admin/feedback', [FeedbackController::class, 'admin']);
    $r->post('/admin/feedback/{id}/status', [FeedbackController::class, 'status']);
    $r->post('/admin/feedback/{id}/aufdecken', [FeedbackController::class, 'aufdecken']);
    $r->post('/admin/feedback/{id}/loeschen', [FeedbackController::class, 'delete']);
    $r->post('/admin/update-check', [EinstellungenController::class, 'updateCheck']);
    $r->get('/admin/students/{id}', [AdminController::class, 'viewStudent']);
    $r->get('/admin/students/{id}/pdf', [PdfController::class, 'studentPdf']);
    $r->get('/admin/students/{id}/form', [ExportController::class, 'studentForm']);
    $r->get('/admin/students/{id}/csv', [ExportController::class, 'studentCsv']);
    $r->get('/admin/students/{id}/bearbeiten', [WahlController::class, 'edit']);
    $r->post('/admin/students/{id}/state', [WahlController::class, 'save']);
    $r->get('/admin/students/{id}/verlauf', [WahlController::class, 'history']);
    $r->get('/admin/students/{id}/bestaetigung', [WahlController::class, 'receipt']);
    $r->get('/admin/students/{id}/pruefen', [WahlController::class, 'recheckFrame']);
    $r->get('/admin/pruefen', [WahlController::class, 'recheckPage']);
    $r->get('/admin/api/pruefen', [WahlController::class, 'recheckList']);
    $r->post('/admin/api/pruefen/fertig', [WahlController::class, 'recheckDone']);
    $r->post('/admin/api/pruefen/{id}', [WahlController::class, 'recheckSave']);
    $r->post('/admin/students/{id}/unlock', [AdminController::class, 'unlock']);
    $r->get('/admin/export/formulare', [ExportController::class, 'forms']);
    $r->get('/admin/export/wahlen', [ExportController::class, 'csv']);
    $r->post('/admin/sammel', [SammelController::class, 'run']);
    $r->get('/admin/offen', [SammelController::class, 'offen']);
};
