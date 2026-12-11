<?php
/**
 * VELLUM — VellumPdf
 * ------------------------------------------------------------------
 * A tiny, dependency-free PDF writer written for this project.
 *
 * Why not a library? The assignment requires the downloaded PDF to
 * reflect the user's chosen font, size, colours, background and
 * layout. Writing the PDF primitives ourselves (text, rectangles,
 * lines, JPEG images, multi-page flow) lets every customization
 * option survive the export exactly, with no Composer install.
 *
 * Coordinate system: (0,0) is the TOP-LEFT corner, y grows downward.
 * That matches CSS, so the layout maths mirrors the HTML templates.
 * ------------------------------------------------------------------
 */
class VellumPdf
{
    private float $W;
    private float $H;

    /** @var string[] finished page content streams */
    private array $pages = [];
    private string $buf = '';

    /** @var array<string,string> resource name => core font PostScript name */
    private array $fonts = [];

    private string $curFont = 'F1';
    private float $curSize = 11;
    private float $curCharSpacing = 0.0;
    private array $textColor = [0, 0, 0];
    private array $fillColor = [1, 1, 1];
    private array $drawColor = [0, 0, 0];

    /** @var array<string,array> images collected for the document */
    private array $images = [];
    private array $widths;

    public function __construct(float $w = 595.28, float $h = 841.89)
    {
        $this->W = $w;
        $this->H = $h;
        $this->widths = require __DIR__ . '/pdf_widths.php';
    }

    /* ---------------- geometry ---------------- */
    public function width(): float  { return $this->W; }
    public function height(): float { return $this->H; }

    public function addPage(): void
    {
        if ($this->buf !== '') {
            $this->pages[] = $this->buf;
        }
        $this->buf = '';
    }

    /* ---------------- fonts & colours ---------------- */
    public function setFont(string $psf, float $size): void
    {
        if (!isset($this->fonts[$psf])) {
            $this->fonts[$psf] = $psf;
        }
        $name = array_search($psf, $this->fonts, true);
        // stable resource name per font
        foreach ($this->fonts as $res => $f) {
            if ($f === $psf) {
                $name = $res;
                break;
            }
        }
        $this->curFont = (string)$name;
        $this->curSize = $size;
        $this->buf .= sprintf("/%s %.2f Tf\n", $this->curFont, $size);
    }

    public function setTextColor(int $r, int $g, int $b): void
    {
        $this->textColor = [$r, $g, $b];
        $this->buf .= sprintf("%.3f %.3f %.3f rg\n", $r / 255, $g / 255, $b / 255);
    }

    public function setFillColor(int $r, int $g, int $b): void
    {
        $this->fillColor = [$r, $g, $b];
        $this->buf .= sprintf("%.3f %.3f %.3f rg\n", $r / 255, $g / 255, $b / 255);
    }

    public function setDrawColor(int $r, int $g, int $b): void
    {
        $this->drawColor = [$r, $g, $b];
        $this->buf .= sprintf("%.3f %.3f %.3f RG\n", $r / 255, $g / 255, $b / 255);
    }

    /** Word spacing in points — used for justified paragraphs. */
    public function setWordSpacing(float $spacing): void
    {
        $this->buf .= sprintf("%.2f Tw\n", $spacing);
    }

    /** Extra letter-spacing in points (0 = normal). */
    public function setCharSpacing(float $spacing): void
    {
        $this->curCharSpacing = $spacing;
        $this->buf .= sprintf("%.2f Tc\n", $spacing);
    }

    public function hex(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return [0, 0, 0];
        }
        return [
            (int)hexdec(substr($hex, 0, 2)),
            (int)hexdec(substr($hex, 2, 2)),
            (int)hexdec(substr($hex, 4, 2)),
        ];
    }

    /* ---------------- primitives ---------------- */
    private function n(float $v): string
    {
        $s = number_format($v, 2, '.', '');
        return $s === '-0.00' ? '0.00' : $s;
    }

    /** Filled / stroked rectangle. $y is the TOP edge. */
    public function rect(float $x, float $y, float $w, float $h, string $style = 'F'): void
    {
        $this->buf .= sprintf("%s %s %s %s re %s\n", $this->n($x), $this->n($this->H - $y - $h), $this->n($w), $this->n($h), $style);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, float $lw = 0.6): void
    {
        $this->buf .= sprintf("%s w %s %s m %s %s l S\n", $this->n($lw), $this->n($x1), $this->n($this->H - $y1), $this->n($x2), $this->n($this->H - $y2));
    }

    /** Width of a string in points at the current font size. */
    public function textWidth(string $txt): float
    {
        $key = array_search($this->curFont, $this->fonts, true) ?: 'Times-Roman';
        $w = $this->widths[$this->mapWidthKey((string)$key)] ?? null;
        if ($w === null) {
            return strlen($txt) * $this->curSize * 0.5;
        }
        $total = 0;
        $len = strlen($txt);
        for ($i = 0; $i < $len; $i++) {
            $c = ord($txt[$i]);
            $total += ($c >= 32 && $c <= 126) ? $w[$c - 32] : 500;
        }
        return $total / 1000 * $this->curSize + $this->curCharSpacing * $len;
    }

    private function mapWidthKey(string $psf): string
    {
        $map = [
            'Times-Roman' => 'timesr', 'Times-Bold' => 'timesb', 'Times-Italic' => 'timesi',
            'Helvetica' => 'helvr', 'Helvetica-Bold' => 'helvb', 'Helvetica-Oblique' => 'helvo',
            'Courier' => 'courr', 'Courier-Bold' => 'courb', 'Courier-Oblique' => 'couro',
        ];
        return $map[$psf] ?? 'timesr';
    }

    /** Draw text with its BASELINE at $y (measured from the top edge). */
    public function text(float $x, float $y, string $txt): void
    {
        $this->buf .= sprintf("BT %s %s Td (%s) Tj ET\n", $this->n($x), $this->n($this->H - $y), $this->esc($txt));
    }

    public function textRight(float $right, float $y, string $txt): void
    {
        $this->text($right - $this->textWidth($txt), $y, $txt);
    }

    public function textCenter(float $center, float $y, string $txt): void
    {
        $this->text($center - $this->textWidth($txt) / 2, $y, $txt);
    }

    private function esc(string $s): string
    {
        // PDF strings are single-byte; transliterate common UTF-8 punctuation.
        $s = str_replace(
            ["\xE2\x80\x94", "\xE2\x80\x93", "\xE2\x80\x99", "\xE2\x80\x9C", "\xE2\x80\x9D", "\xE2\x80\xA2", "\xC2\xB7"],
            [' - ', '-', "'", '"', '"', '-', '-'],
            $s
        );
        $s = preg_replace('/[^\x20-\x7E\n]/', '', $s) ?? '';
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s);
    }

    /**
     * Wrap a paragraph into lines that fit $width.
     * @return string[]
     */
    public function wrap(string $text, float $width): array
    {
        $lines = [];
        foreach (preg_split("/\r\n|\n|\r/", $text) as $para) {
            $words = preg_split('/\s+/', trim($para)) ?: [];
            $cur = '';
            foreach ($words as $w) {
                $try = $cur === '' ? $w : $cur . ' ' . $w;
                if ($this->textWidth($try) <= $width || $cur === '') {
                    $cur = $try;
                } else {
                    $lines[] = $cur;
                    $cur = $w;
                }
            }
            $lines[] = $cur;
        }
        return $lines;
    }

    /**
     * Draw a wrapped paragraph. Returns the y of the next free line.
     */
    public function para(float $x, float $y, float $width, string $text, float $leading, string $align = 'left'): float
    {
        $lines = $this->wrap($text, $width);
        $last  = count($lines) - 1;
        foreach ($lines as $i => $line) {
            $ly = $y + $i * $leading;
            if ($align === 'center') {
                $this->textCenter($x + $width / 2, $ly, $line);
            } elseif ($align === 'justify' && $i !== $last) {
                // distribute the slack across the gaps between words
                $spaces = substr_count($line, ' ');
                $slack  = $width - $this->textWidth($line);
                $this->setWordSpacing($spaces > 0 ? max(0.0, $slack / $spaces) : 0.0);
                $this->text($x, $ly, $line);
                $this->setWordSpacing(0.0);
            } else {
                $this->text($x, $ly, $line);
            }
        }
        return $y + count($lines) * $leading;
    }

    /** Number of lines a paragraph occupies. */
    public function lineCount(string $text, float $width): int
    {
        return count($this->wrap($text, $width));
    }

    /* ---------------- images ---------------- */
    /** Place a JPEG (or a PNG that GD can convert) with its TOP edge at $y. */
    public function image(string $path, float $x, float $y, float $w, float $h): void
    {
        $path = $this->ensureJpeg($path);
        if (!$path) {
            return;
        }
        $key = md5_file($path) ?: md5($path);
        if (!isset($this->images[$key])) {
            $info = getimagesize($path);
            $this->images[$key] = [
                'path' => $path,
                'w' => $info[0] ?? 100,
                'h' => $info[1] ?? 100,
                'name' => 'Im' . (count($this->images) + 1),
            ];
        }
        $img = $this->images[$key];
        $this->buf .= sprintf(
            "q %s 0 0 %s %s %s cm /%s Do Q\n",
            $this->n($w), $this->n($h), $this->n($x), $this->n($this->H - $y - $h), $img['name']
        );
    }

    private function ensureJpeg(string $path): ?string
    {
        if (!is_file($path)) {
            return null;
        }
        $info = @getimagesize($path);
        if (!$info) {
            return null;
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            return $path;
        }
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        $data = @file_get_contents($path);
        $src = $data ? @imagecreatefromstring($data) : null;
        if (!$src) {
            return null;
        }
        $tmp = sys_get_temp_dir() . '/vellum_' . md5($path . filemtime($path)) . '.jpg';
        $ok = imagejpeg($src, $tmp, 92);
        imagedestroy($src);
        return $ok ? $tmp : null;
    }

    /* ---------------- output ---------------- */
    public function output(): string
    {
        if ($this->buf !== '') {
            $this->pages[] = $this->buf;
            $this->buf = '';
        }
        if (!$this->pages) {
            $this->pages[] = '';
        }

        $objects = [];      // 1-based object bodies
        $pageObjIds = [];

        // Reserve: 1 Catalog, 2 Pages, 3 Info
        $objects[1] = null;
        $objects[2] = null;
        $objects[3] = null;

        // Font objects
        $fontObjs = [];
        foreach ($this->fonts as $res => $psf) {
            $id = count($objects) + 1;
            $objects[$id] = "<< /Type /Font /Subtype /Type1 /BaseFont /$psf /Encoding /WinAnsiEncoding >>";
            $fontObjs[$res] = $id;
        }

        // Image objects
        $imgObjs = [];
        foreach ($this->images as $key => $img) {
            $id = count($objects) + 1;
            $raw = file_get_contents($img['path']);
            $objects[$id] = [
                'dict' => sprintf(
                    "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>",
                    $img['w'], $img['h'], strlen($raw)
                ),
                'stream' => $raw,
            ];
            $imgObjs[$img['name']] = $id;
        }

        // Page + content objects
        $pageEntries = [];
        foreach ($this->pages as $raw) {
            $contentId = count($objects) + 1;
            $compressed = gzcompress($raw, 6);
            $objects[$contentId] = [
                'dict' => '<< /Length ' . strlen($compressed) . " /Filter /FlateDecode >>",
                'stream' => $compressed,
            ];

            $res = '<< /Font <<';
            foreach ($fontObjs as $r => $fid) {
                $res .= " /$r $fid 0 R";
            }
            $res .= ' >>';
            if ($imgObjs) {
                $res .= ' /XObject <<';
                foreach ($imgObjs as $nm => $iid) {
                    $res .= " /$nm $iid 0 R";
                }
                $res .= ' >>';
            }
            $res .= ' >>';

            $pageId = count($objects) + 1;
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources %s /Contents %d 0 R >>",
                $this->W, $this->H, $res, $contentId
            );
            $pageEntries[] = $pageId;
        }

        $kids = implode(' ', array_map(fn($i) => "$i 0 R", $pageEntries));
        $objects[2] = "<< /Type /Pages /Kids [$kids] /Count " . count($pageEntries) . " >>";
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Title (Bio-data) /Producer (Vellum Bio-data Studio) /Creator (Vellum) >>";

        ksort($objects);

        // Serialize
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $obj) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n";
            if (is_array($obj)) {
                $pdf .= $obj['dict'] . "\nstream\n" . $obj['stream'] . "\nendstream\n";
            } else {
                $pdf .= $obj . "\n";
            }
            $pdf .= "endobj\n";
        }

        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size $count /Root 1 0 R /Info 3 0 R >>\nstartxref\n$xrefPos\n%%EOF\n";

        return $pdf;
    }

    public function send(string $filename): void
    {
        $data = $this->output();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($data));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $data;
        exit;
    }
}
