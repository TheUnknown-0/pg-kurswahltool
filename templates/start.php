<?php
/**
 * Öffentliche Startseite (StartController::index).
 *
 * @var \App\Core\Context $ctx @var ?array $user
 * @var list<array{datum: string, zeit: string, text: string, frist: bool, vergangen: bool}> $termine
 * @var int $weitereTermine
 */
use App\Controllers\TermineController;

$asset = static fn (string $f): string => e($ctx->url('/assets/hilfe/' . $f));
if ($user === null) {
    [$zielHref, $zielText] = ['/login', 'Anmelden'];
} elseif (in_array($user['role'], \App\Core\Auth::STAFF, true)) {
    [$zielHref, $zielText] = ['/admin', 'Zum Admin-Bereich'];
} elseif ($user['role'] === 'feedback') {
    [$zielHref, $zielText] = ['/admin/feedback', 'Zum Feedback'];
} else {
    [$zielHref, $zielText] = ['/planer', 'Zu meiner Kurswahl'];
}
?>
<main class="pub-main">
  <section class="pub-card st-hero">
    <div class="st-video">
      <div class="pub-video">
        <video controls preload="metadata" playsinline poster="<?= $asset('kurswahl-video-poster.jpg') ?>">
          <source src="<?= $asset('kurswahl-video.mp4') ?>" type="video/mp4">
          <track kind="subtitles" srclang="de" label="Deutsch" src="<?= $asset('kurswahl-video.vtt') ?>" default>
          Dein Browser kann das Video nicht abspielen. Im <a href="<?= e($ctx->url('/hilfe')) ?>">Leitfaden</a> steht alles auch zum Lesen.
        </video>
      </div>
      <p class="pub-note"><span>Sprecherstimme KI-generiert (Gemini TTS)</span><span>Untertitel im Player abschaltbar</span></p>
    </div>
    <div class="st-intro">
      <span class="pub-eyebrow">Kurswahl für Q1 bis Q4</span>
      <h1>Plane deine Kurse bis zum Abitur</h1>
      <p>Im Kurswahl-Planer stellst du deine Leistungskurse, Prüfungsfächer und Grundkurse für die vier Halbjahre der Qualifikationsphase zusammen. Er prüft die Regeln der VO-GO laufend mit und zeigt dir, was noch fehlt.</p>
      <p>Das Video erklärt die Kurswahl in knapp sechs Minuten. Danach kannst du den Planer gleich ohne Anmeldung ausprobieren.</p>
      <div class="st-actions">
        <a class="pub-btn primary big" href="<?= e($ctx->url('/ausprobieren')) ?>">Planer ausprobieren</a>
        <a class="pub-btn big" href="<?= e($ctx->url($zielHref)) ?>"><?= e($zielText) ?></a>
      </div>
      <?php if ($user === null): ?>
        <p class="pub-small">Anmelden kannst du dich mit den Zugangsdaten, die du von der Schule bekommst. Dann speichert der Planer deine Wahl und du gibst sie dort ab.</p>
      <?php endif; ?>
    </div>
  </section>

  <nav class="st-tiles" aria-label="Bereiche">
    <a class="pub-card st-tile" href="<?= e($ctx->url('/hilfe')) ?>">
      <svg viewBox="0 0 120 28" aria-hidden="true"><path class="bg" d="M14 14H106"/><path class="ln" d="M14 14H106"/><circle cx="14" cy="14" r="6"/><circle cx="45" cy="14" r="6"/><circle cx="75" cy="14" r="6"/><circle cx="106" cy="14" r="6"/></svg>
      <h2>Leitfaden und Video</h2>
      <p>Alle Regeln Schritt für Schritt: Leistungskurse, Prüfungsfächer, Belegpflichten, Sport, Nachrechnen und eine Checkliste.</p>
      <span class="st-more">Zum Leitfaden</span>
    </a>
    <a class="pub-card st-tile" href="<?= e($ctx->url('/ausprobieren')) ?>">
      <svg viewBox="0 0 120 28" aria-hidden="true"><path class="bg" d="M14 14H106"/><path class="ln" d="M14 14H75"/><circle cx="14" cy="14" r="6"/><circle cx="45" cy="14" r="6"/><circle cx="75" cy="14" r="6"/><circle class="off" cx="106" cy="14" r="4"/></svg>
      <h2>Planer ausprobieren</h2>
      <p>Spiel eine Wahl einmal durch, ganz ohne Anmeldung. So siehst du vorab, welche Kombinationen funktionieren.</p>
      <span class="st-more">Zum Planer</span>
    </a>
    <a class="pub-card st-tile" href="<?= e($ctx->url('/kursangebot')) ?>">
      <svg viewBox="0 0 120 28" aria-hidden="true"><path class="bg" d="M14 14H106"/><path class="ln af2" d="M14 14H45"/><path class="ln" d="M75 14H106"/><circle class="af2" cx="14" cy="14" r="6"/><circle class="af2" cx="45" cy="14" r="6"/><circle cx="75" cy="14" r="6"/><circle cx="106" cy="14" r="6"/></svg>
      <h2>Kursangebot</h2>
      <p>Welche Fächer, Zusatzkurse und Sportkurse dein Abiturjahrgang in Q1 bis Q4 angeboten bekommt.</p>
      <span class="st-more">Zum Kursangebot</span>
    </a>
    <a class="pub-card st-tile" href="<?= e($ctx->url('/termine')) ?>">
      <svg viewBox="0 0 120 28" aria-hidden="true"><path class="bg" d="M14 14H106"/><path class="ln sp" d="M14 14H106"/><circle class="sp" cx="14" cy="14" r="6"/><circle class="sp" cx="45" cy="14" r="6"/><circle class="sp" cx="75" cy="14" r="6"/><circle class="goal" cx="106" cy="14" r="8"/></svg>
      <h2>Termine</h2>
      <p>Infoabende, Beratung und die Abgabefrist der Kurswahl auf einen Blick.</p>
      <span class="st-more">Zu den Terminen</span>
    </a>
  </nav>

  <div class="st-cols">
    <section class="pub-card pub-block" aria-labelledby="ablauf-h">
      <span class="pub-eyebrow">In fünf Schritten</span>
      <h2 id="ablauf-h">So läuft die Kurswahl</h2>
      <ol class="pub-route">
        <li><h3>Ausgangslage klären</h3><p>Seit wann lernst du welche Fremdsprache, welches Wahlpflichtfach hattest du in Klasse 10? Davon hängt ab, was du wählen darfst.</p></li>
        <li><h3>Leistungskurse und Prüfungsfächer</h3><p>Zwei Leistungskurse, das 3. und 4. Prüfungsfach und das Referenzfach der 5. Prüfungskomponente. Zusammen decken sie alle drei Aufgabenfelder ab.</p></li>
        <li><h3>Auffüllen und prüfen</h3><p>Belegpflichten, Sport und Zusatzkurse ergänzen, bis es mindestens 40 Kurse und 66 Jahreswochenstunden sind. Der Planer zeigt Rot und Orange, bis alles passt.</p></li>
        <li><h3>Beratung beim Päko</h3><p>Nimm deine Wahl mit und kläre alle orangen Hinweise mit dem Pädagogischen Koordinator.</p></li>
        <li class="goal"><h3>Abgeben, vor der Frist</h3><p>Im Planer „Wahl abgeben“ klicken, dort ist sie gespeichert. Du bekommst einen Prüfcode und eine Bestätigung als PDF; ausdrucken musst du nichts.</p></li>
      </ol>
      <p class="pub-small"><a href="<?= e($ctx->url('/hilfe')) ?>#ablauf">Ausführlich im Leitfaden</a></p>
    </section>

    <section class="pub-card pub-block" aria-labelledby="termine-h">
      <span class="pub-eyebrow">Kalender</span>
      <h2 id="termine-h">Nächste Termine</h2>
      <?php if ($termine === []): ?>
        <p class="pub-empty">Gerade stehen keine Termine an. Die Schule trägt sie hier ein, sobald sie feststehen. Schau einfach später wieder vorbei.</p>
      <?php else: ?>
        <ol class="pub-dates">
          <?php foreach ($termine as $t): [$tag, $wt] = TermineController::tag($t['datum']); ?>
            <li class="<?= $t['frist'] ? 'frist' : '' ?>">
              <span class="pub-day"><b><?= e($tag) ?></b><small><?= e(mb_substr(TermineController::monat($t['datum']), 0, 3)) ?></small></span>
              <span class="pub-date-text">
                <?php if ($t['frist']): ?><span class="pub-badge">Abgabefrist</span><?php endif; ?>
                <b><?= e($t['text']) ?></b>
                <small><?= e(TermineController::datum($t['datum'], $t['zeit'])) ?></small>
              </span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
      <p class="pub-small"><a href="<?= e($ctx->url('/termine')) ?>"><?= $weitereTermine > 0 ? 'Alle Termine (' . $weitereTermine . ' weitere)' : 'Alle Termine' ?></a></p>
    </section>
  </div>
</main>
