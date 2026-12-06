<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Sehr kleiner PDF-Schreiber für schlichte Textseiten (Bestätigungen, Listen): Helvetica in WinAnsi-Kodierung,
 * A4 hochkant, automatischer Seitenumbruch. Ohne Bilder, ohne Tabellenlayout.
 */
final class SimplePdf
{
    private const W = 595.28;
    private const H = 841.89;
    private const MARGIN = 56.0;

    /** @var list<string> Inhaltsströme je Seite */
    private array $pages = [];
    private string $cur = '';
    private float $y = 0;

    public function __construct(private readonly string $title = '')
    {
        $this->newPage();
    }

    /** Überschrift */
    public function heading(string $text, float $size = 16): self
    {
        return $this->line($text, $size, true, 6);
    }

    /** Absatz, wird umbrochen */
    public function text(string $text, float $size = 10.5, bool $bold = false): self
    {
        foreach (preg_split('/\R/u', $text) ?: [] as $para) {
            foreach (self::wrap($para, $size) as $l) {
                $this->line($l, $size, $bold);
            }
        }

        return $this;
    }

    /** Zeile mit Beschriftung links und Wert rechts daneben */
    public function field(string $label, string $value, float $size = 10.5): self
    {
        $lines = self::wrap($value, $size, self::W - 2 * self::MARGIN - 150);
        foreach ($lines ?: [''] as $i => $l) {
            $this->ensure($size * 1.45);
            if ($i === 0) {
                $this->put(self::MARGIN, $this->y, $label, $size, true);
            }
            $this->put(self::MARGIN + 150, $this->y, $l, $size, false);
            $this->y -= $size * 1.45;
        }

        return $this;
    }

    public function space(float $pt = 8): self
    {
        $this->y -= $pt;

        return $this;
    }

    public function rule(): self
    {
        $this->ensure(10);
        $this->cur .= sprintf("0.6 G 0.5 w %.2F %.2F m %.2F %.2F l S 0 G\n", self::MARGIN, $this->y + 4, self::W - self::MARGIN, $this->y + 4);
        $this->y -= 8;

        return $this;
    }

    public function output(): string
    {
        $this->pages[] = $this->cur;
        $this->cur = '';
        $n = count($this->pages);
        // Objekte: 1 Katalog, 2 Seitenbaum, 3 Helvetica, 4 Helvetica-Bold, 5 Info, dann je Seite Seite + Inhalt
        $objs = [];
        $kids = [];
        for ($i = 0; $i < $n; $i++) {
            $kids[] = (6 + 2 * $i) . ' 0 R';
        }
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count {$n} >>";
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objs[5] = '<< /Title ' . self::str($this->title) . ' /Producer (Kurswahl-Planer) /CreationDate (D:' . date('YmdHis') . ') >>';
        foreach ($this->pages as $i => $content) {
            $content .= sprintf("BT /F1 8 Tf 0.45 g %.2F 30 Td %s Tj ET\n", self::MARGIN, self::str('Seite ' . ($i + 1) . ' von ' . $n));
            $objs[6 + 2 * $i] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::W, self::H, 7 + 2 * $i);
            $objs[7 + 2 * $i] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
        }
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $num => $body) {
            $offsets[$num] = strlen($out);
            $out .= "{$num} 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($out);
        $out .= 'xref' . "\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }
        $out .= 'trailer' . "\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $out;
    }

    private function line(string $text, float $size, bool $bold, float $after = 0): self
    {
        $this->ensure($size * 1.45);
        $this->put(self::MARGIN, $this->y, $text, $size, $bold);
        $this->y -= $size * 1.45 + $after;

        return $this;
    }

    private function put(float $x, float $y, string $text, float $size, bool $bold): void
    {
        $this->cur .= sprintf("BT /%s %.1F Tf %.2F %.2F Td %s Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $y, self::str($text));
    }

    private function ensure(float $need): void
    {
        if ($this->y - $need < self::MARGIN) {
            $this->pages[] = $this->cur;
            $this->newPage();
        }
    }

    private function newPage(): void
    {
        $this->cur = '';
        $this->y = self::H - self::MARGIN;
    }

    /** PDF-Zeichenkette in WinAnsi; Zeichen außerhalb werden zu „?“ */
    private static function str(string $s): string
    {
        $w = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s);
        $w = $w === false ? (string) preg_replace('/[^\x20-\x7E]/', '?', $s) : $w;

        return '(' . strtr($w, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']) . ')';
    }

    /**
     * Umbruch nach geschätzter Breite (Helvetica: im Mittel gut eine halbe Schriftgröße je Zeichen).
     *
     * @return list<string>
     */
    private static function wrap(string $text, float $size, ?float $width = null): array
    {
        $width ??= self::W - 2 * self::MARGIN;
        $max = max(10, (int) floor($width / ($size * 0.52)));
        $out = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            if ($word === '') {
                continue;
            }
            $try = $line === '' ? $word : $line . ' ' . $word;
            if (mb_strlen($try) > $max && $line !== '') {
                $out[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        if ($line !== '' || $out === []) {
            $out[] = $line;
        }

        return $out;
    }
}
