<?php
/**
 * Datenschutzhinweise (DatenschutzController::index). Der Text beschreibt, was die Anwendung tatsächlich speichert;
 * verantwortliche Stelle und Impressum trägt die Schule in den Admin-Einstellungen ein.
 *
 * @var \App\Core\Context $ctx
 * @var array{verantwortlich: string, impressum: string} $ds
 * @var array{log_days: int, import_days: int, backup_keep: int} $retention
 */
?>
<main class="pub-main ds">
  <header class="pub-pagehead">
    <span class="pub-eyebrow">Datenschutz</span>
    <h1>Datenschutzhinweise zum Kurswahl-Planer</h1>
    <p>Welche Daten der Planer speichert, wofür, wer sie sieht und wann sie gelöscht werden.</p>
  </header>

  <section class="pub-card pub-block">
    <h2>Verantwortliche Stelle</h2>
    <?php if ($ds['verantwortlich'] !== ''): ?>
      <p class="ds-pre"><?= e($ds['verantwortlich']) ?></p>
    <?php else: ?>
      <p>Verantwortlich ist die Schule, die diesen Planer betreibt. <span class="pub-small">(Die Schule hat ihre Kontaktdaten hier noch nicht eingetragen.)</span></p>
    <?php endif; ?>
    <?php if ($ds['impressum'] !== ''): ?>
      <p><a href="<?= e($ds['impressum']) ?>" rel="noopener">Impressum der Schule</a></p>
    <?php endif; ?>
  </section>

  <section class="pub-card pub-block">
    <h2>Welche Daten gespeichert werden</h2>
    <ul>
      <li><b>Schülerkonto:</b> Login (<code>vorname.nachname</code>), Name, das Passwort nur verschlüsselt (als Hash), Zeitpunkt der letzten Anmeldung.</li>
      <li><b>Kurswahl-PDF der Schule:</b> die PDF vom Schulserver mit Name, Klasse, Jahrgang und Schüler-ID.</li>
      <li><b>Deine Kurswahl:</b> deine Planung, wann sie zuletzt gespeichert und wann sie abgegeben wurde.</li>
      <li><b>Für die Sicherheit:</b> fehlgeschlagene Anmeldeversuche mit IP-Adresse (ein Tag), ein Protokoll der Aktionen der Administration mit IP-Adresse.</li>
      <li><b>Ein Sitzungs-Cookie</b> (<code>kurswahl_session</code>) hält dich angemeldet. Es ist technisch nötig, wird nicht für Werbung oder Statistik genutzt und endet spätestens nach acht Stunden ohne Nutzung.</li>
      <li><b>Nur in deinem Browser</b> (nicht auf dem Server): die Planung zum Ausprobieren ohne Anmeldung, eine selbst hochgeladene PDF und eine noch nicht gespeicherte Änderung, bis sie auf dem Server angekommen ist.</li>
    </ul>
    <p>Der Planer lädt keine Inhalte von fremden Servern nach und verwendet keine Analyse- oder Werbedienste.</p>
  </section>

  <section class="pub-card pub-block">
    <h2>Wofür und wer sie sieht</h2>
    <p>Die Daten dienen allein der Planung und Abgabe der Kurswahl für die Qualifikationsphase. Rechtsgrundlage ist die Erfüllung
      der schulischen Aufgaben (Art. 6 Abs. 1 lit. e DSGVO in Verbindung mit dem Berliner Schulgesetz).</p>
    <p>Du siehst nur deine eigenen Daten. Die Administration der Schule (Pädagogische Koordination) sieht die Konten, PDFs und Wahlen,
      um die Kurswahl zu organisieren. Eine Weitergabe an Dritte findet nicht statt; der Server wird von der Schule betrieben.</p>
  </section>

  <section class="pub-card pub-block">
    <h2>Wann gelöscht wird</h2>
    <ul>
      <li>Konten, PDFs und Wahlen löscht die Schule nach dem Abitur für den ganzen Jahrgang.</li>
      <li>Das Import- und das Administrationsprotokoll werden nach <?= (int) $retention['log_days'] ?> Tagen gelöscht.</li>
      <li>Eingelesene Import-Dateien werden nach <?= (int) $retention['import_days'] ?> Tagen gelöscht.</li>
      <li>Datensicherungen werden täglich erstellt; die jeweils letzten <?= (int) $retention['backup_keep'] ?> bleiben erhalten, ältere werden gelöscht.</li>
    </ul>
  </section>

  <section class="pub-card pub-block">
    <h2>Deine Rechte</h2>
    <p>Du hast das Recht auf Auskunft über deine gespeicherten Daten, auf Berichtigung, Löschung und Einschränkung der Verarbeitung
      sowie auf Widerspruch. Wende dich dafür an die verantwortliche Stelle oben. Außerdem kannst du dich bei der Berliner Beauftragten
      für Datenschutz und Informationsfreiheit beschweren.</p>
  </section>
</main>
