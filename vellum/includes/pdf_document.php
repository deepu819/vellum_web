<?php
/**
 * VELLUM — PDF document builder.
 *
 * Converts the same bio-data + preferences that feed the on-screen preview
 * into a paginated A4 PDF using VellumPdf (no external libraries).
 *
 * Every block is laid out from a shared block model, so the three templates
 * share one pagination engine.
 */
require_once __DIR__ . '/render.php';
require_once __DIR__ . '/../lib/VellumPdf.php';

function vellum_pdf(array $b, array $prefs): VellumPdf
{
    $fonts = font_choices();
    $fam   = $fonts[$prefs['font_family']]['pdf'] ?? $fonts['times']['pdf'];
    $fs    = (int)$prefs['font_size'];
    $ac    = $prefs['accent_color'];
    $fc    = $prefs['font_color'];
    $bgHex = $prefs['bg_color'];
    $align = $prefs['text_align'];
    $tpl   = $prefs['template'];
    $hStyle = $prefs['heading_style'] ?? 'rule';

    $pdf = new VellumPdf();
    [$acR, $acG, $acB] = $pdf->hex($ac);
    [$fcR, $fcG, $fcB] = $pdf->hex($fc);
    [$bgR, $bgG, $bgB] = $pdf->hex($bgHex);

    $M      = 46.0;              // page margin
    $lead   = $fs * 1.52;        // leading
    $clean  = fn(string $s) => trim(preg_replace('/\s+/u', ' ', $s) ?? '');

    /** Pack short items into lines that fit $width, separated by " · ". */
    $packLine = function (array $items, float $width) use ($pdf, $clean): array {
        $lines = [];
        $cur = '';
        foreach ($items as $it) {
            $it = $clean((string)$it);
            if ($it === '') { continue; }
            $try = $cur === '' ? $it : $cur . '   ·   ' . $it;
            if ($cur !== '' && $pdf->textWidth($try) > $width) {
                $lines[] = $cur;
                $cur = $it;
            } else {
                $cur = $try;
            }
        }
        if ($cur !== '') { $lines[] = $cur; }
        return $lines;
    };

    /* ---------------------------------------------------------------- *
     |  Build the block list (template independent)                      |
     * ---------------------------------------------------------------- */
    $blocks = [];
    if ($clean((string)$b['career_objective']) !== '') {
        $blocks[] = ['h', 'Career Objective'];
        $blocks[] = ['p', (string)$b['career_objective']];
    }
    if (!empty($b['education'])) {
        $blocks[] = ['h', 'Educational Qualifications'];
        foreach ($b['education'] as $ed) {
            $meta = array_filter([
                $clean((string)($ed['institution'] ?? '')),
                $clean((string)($ed['board'] ?? '')),
                trim(years_range($ed)),
            ], fn($v) => $v !== '');
            $blocks[] = ['edu', $clean((string)($ed['level'] ?? '')), implode(' · ', $meta), $clean((string)($ed['score'] ?? ''))];
        }
    }
    if (!empty($b['skills'])) {
        $blocks[] = ['h', 'Technical Skills'];
        $items = [];
        foreach ($b['skills'] as $sk) {
            $items[] = [$clean((string)$sk['name']), max(1, min(5, (int)$sk['level']))];
        }
        $blocks[] = ['skills', $items];   // one block, so a list can never split across columns
    }
    if (!empty($b['projects'])) {
        $blocks[] = ['h', 'Projects'];
        foreach ($b['projects'] as $pr) {
            $blocks[] = ['proj', $clean((string)$pr['title']), $clean((string)($pr['tech'] ?? '')), $clean((string)($pr['description'] ?? ''))];
        }
    }
    if ($clean((string)$b['achievements']) !== '') {
        $blocks[] = ['h', 'Achievements'];
        foreach (preg_split('/\r?\n/', (string)$b['achievements']) ?: [] as $line) {
            if ($clean($line) !== '') {
                $blocks[] = ['bul', $clean($line)];
            }
        }
    }
    if ($clean((string)$b['hobbies']) !== '') {
        $blocks[] = ['h', 'Hobbies & Interests'];
        $blocks[] = ['p', (string)$b['hobbies']];
    }

    /** Fit an image inside a box without distorting it (PDF side). */
    $fitImage = function (string $path, float $maxW, float $maxH): array {
        $info = @getimagesize($path);
        $ar = ($info && !empty($info[1])) ? $info[0] / $info[1] : 0.85;
        $w = $maxW;
        $h = $w / $ar;
        if ($h > $maxH) {
            $h = $maxH;
            $w = $h * $ar;
        }
        return [$w, $h];
    };

    /* ---------------------------------------------------------------- *
     |  Page furniture                                                   |
     * ---------------------------------------------------------------- */
    $pageNo = 1;
    $drawFooter = function () use (&$pdf, $M, $fcR, $fcG, $fcB, $b) {
        $pdf->setFont('Times-Roman', 7.5);
        $pdf->setTextColor($fcR, $fcG, $fcB);
        $pdf->setDrawColor(190, 190, 190);
        $pdf->line($M, $pdf->height() - 34, $pdf->width() - $M, $pdf->height() - 34, 0.4);
        $pdf->text($M, $pdf->height() - 24, strtoupper($b['full_name'] ?? ''));
    };

    $photoPath = bio_photo_src($b, 'pdf');

    /* ---------------------------------------------------------------- *
     |  Template: MODERN — coloured band on page 1                      |
     * ---------------------------------------------------------------- */
    $bandWidth = 186.0;
    $contentX  = $M;
    $contentW  = $pdf->width() - 2 * $M;
    $topY      = $M + 10;

    /* ---- header (per template) ---- */
    if ($tpl === 'modern') {
        // background + band
        $pdf->setFillColor($bgR, $bgG, $bgB);
        $pdf->rect(0, 0, $pdf->width(), $pdf->height(), 'F');
        $pdf->setFillColor($acR, $acG, $acB);
        $pdf->rect(0, 0, $bandWidth, $pdf->height(), 'F');

        $cx = $bandWidth / 2;
        $y  = 74;
        if ($photoPath) {
            [$pw, $ph] = $fitImage($photoPath, 96, 104);
            $px = $cx - $pw / 2;
            $py = $y - 42 + (92 - $ph) / 2;
            $pdf->image($photoPath, $px, $py, $pw, $ph);
            $y += 74;
        }
        $pdf->setTextColor(255, 255, 255);
        $pdf->setFont($fam['b'], 20);
        foreach ($pdf->wrap((string)$b['full_name'], $bandWidth - 34) as $i => $ln) {
            $pdf->textCenter($cx, $y + 12 + $i * 23, $ln);
        }
        $y += 12 + count($pdf->wrap((string)$b['full_name'], $bandWidth - 34)) * 23;

        if (!empty($b['career_objective'])) {
            $role = trim(explode('.', (string)$b['career_objective'])[0]);
            $pdf->setFont($fam['i'], 9);
            $pdf->setTextColor(255, 240, 232);
            foreach ($pdf->wrap($role, $bandWidth - 36) as $i => $ln) {
                $pdf->textCenter($cx, $y + 6 + $i * 13, $ln);
            }
            $y += 6 + count($pdf->wrap($role, $bandWidth - 36)) * 13;
        }

        $y += 16;
        $pdf->setDrawColor(255, 255, 255);
        $pdf->line($cx - 24, $y, $cx + 24, $y, 0.8);
        $y += 16;

        $pdf->setFont($fam['r'], 9);
        foreach (contact_line($b) as $c) {
            foreach ($pdf->wrap((string)$c, $bandWidth - 36) as $ln) {
                $pdf->textCenter($cx, $y, $ln);
                $y += 13;
            }
            $y += 2;
        }

        $contentX = $bandWidth + 28;
        $contentW = $pdf->width() - $contentX - $M;
        $topY     = $M + 6;
        $pdf->setTextColor($fcR, $fcG, $fcB);

    } elseif ($tpl === 'compact') {
        $pdf->setFillColor($bgR, $bgG, $bgB);
        $pdf->rect(0, 0, $pdf->width(), $pdf->height(), 'F');

        $y = $M;
        $textX = $M;
        if ($photoPath) {
            [$pw, $ph] = $fitImage($photoPath, 68, 78);
            $pdf->image($photoPath, $M, $y, $pw, $ph);
            $textX = $M + $pw + 14;
        }
        $pdf->setTextColor($fcR, $fcG, $fcB);
        $pdf->setFont($fam['b'], 21);
        $pdf->text($textX, $y + 20, (string)$b['full_name']);

        $pdf->setFont($fam['r'], 9);
        $y2 = $y + 38;
        foreach (contact_line($b) as $c) {
            $pdf->text($textX, $y2, (string)$c);
            $y2 += 12;
        }
        $y = max($y + 80, $y2 + 4);

        $pdf->setDrawColor($acR, $acG, $acB);
        $pdf->line($M, $y, $pdf->width() - $M, $y, 2.4);
        $topY = $y + 16;

    } else {
        // CLASSIC — centred letterhead
        $pdf->setFillColor($bgR, $bgG, $bgB);
        $pdf->rect(0, 0, $pdf->width(), $pdf->height(), 'F');

        $cx = $pdf->width() / 2;
        $y  = $M;
        if ($photoPath) {
            [$pw, $ph] = $fitImage($photoPath, 62, 70);
            $pdf->image($photoPath, $cx - $pw / 2, $y, $pw, $ph);
            $y += $ph + 10;
        }
        $pdf->setTextColor($fcR, $fcG, $fcB);
        $pdf->setFont($fam['b'], 23);
        $pdf->textCenter($cx, $y + 16, (string)$b['full_name']);
        $y += 30;

        $pdf->setDrawColor($acR, $acG, $acB);
        if ($align === 'left') {
            $pdf->line($M, $y, $M + 60, $y, 2.2);
        } else {
            $pdf->line($cx - 30, $y, $cx + 30, $y, 2.2);
        }
        $y += 16;

        $pdf->setFont($fam['r'], 9);
        foreach ($packLine(contact_line($b), $pdf->width() - 2 * $M) as $ln) {
            if ($align === 'left') {
                $pdf->text($M, $y, $ln);
            } else {
                $pdf->textCenter($cx, $y, $ln);
            }
            $y += 13;
        }
        $topY = $y + 12;
    }

    /* ---------------------------------------------------------------- *
     |  Flow engine                                                      |
     * ---------------------------------------------------------------- */
    $bottom = $pdf->height() - 48;
    $y      = $topY;
    $col    = 0;                     // compact uses 2 columns
    $grid   = $tpl === 'compact';
    $gutter = 22.0;
    $colW   = $grid ? ($contentW - $gutter) / 2 : $contentW;
    $colX   = fn(int $c) => $contentX + $c * ($colW + $gutter);

    $paintBg = function () use (&$pdf, $bgR, $bgG, $bgB) {
        $pdf->setFillColor($bgR, $bgG, $bgB);
        $pdf->rect(0, 0, $pdf->width(), $pdf->height(), 'F');
        $pdf->setTextColor(0, 0, 0);
    };

    $ensure = function (float $need) use (&$pdf, &$y, &$pageNo, $bottom, $drawFooter, $paintBg, $contentX, $topY) {
        if ($y + $need <= $bottom) {
            return;
        }
        $drawFooter();
        $pdf->addPage();
        $pageNo++;
        $paintBg();
        $y = $topY;
    };

    /* --- measure every block once (needed for balanced columns) --- */
    $measure = function (array $blk) use ($pdf, $fam, $fs, $colW, $lead) {
        $pdf->setFont($fam['r'], $fs);
        switch ($blk[0]) {
            case 'h':     return $fs * 2.35;
            case 'p':     return $pdf->lineCount((string)$blk[1], $colW - 2) * $lead + 4;
            case 'edu':   return $lead + 11;
            case 'skills': return count($blk[1]) * $lead + 2;
            case 'proj':  return $lead * 1.1 + ($blk[2] !== '' ? 10 : 0)
                                 + ($blk[3] !== '' ? $pdf->lineCount($blk[3], $colW - 2) * $lead : 0) + 6;
            case 'bul':   return $pdf->lineCount((string)$blk[1], $colW - 14) * $lead + 1;
        }
        return 0;
    };

    $sizes = [];
    foreach ($blocks as $blk) {
        $sizes[] = $measure($blk);
    }

    /* Compact template: choose the block index that best halves the content. */
    $split = null;
    if ($grid) {
        $total = array_sum($sizes);
        $cum = 0.0;
        $best = PHP_FLOAT_MAX;
        foreach ($sizes as $i => $h) {
            $cum += $h;
            if ($i === 0) { continue; }
            if (isset($blocks[$i - 1]) && $blocks[$i - 1][0] === 'h') { continue; } // never orphan a heading
            $diff = abs($cum - $total / 2);
            if ($diff < $best) { $best = $diff; $split = $i; }
        }
    }

    foreach ($blocks as $bi => $blk) {
        $type = $blk[0];
        $h = $sizes[$bi] ?? 0;

        if ($grid && $split !== null && $bi === $split && $col === 0) {
            $col = 1;
            $y = $topY;
        }

        $ensure($h);
        $x = $colX($col);
        $w = $colW;

        /* --- paint --- */
        switch ($type) {
            case 'h':
                $pdf->setFont($fam['b'], $fs * 0.84);
                $pdf->setCharSpacing(0.8);
                $label = mb_strtoupper($blk[1]);
                $labelW = $pdf->textWidth($label);
                $baseY = $y + $fs * 0.9;
                $tx = ($align === 'center') ? $x + ($w - $labelW) / 2 : $x;

                if ($hStyle === 'boxed') {
                    // filled accent chip with reversed text
                    $padX = 6.0;
                    $chipH = $fs * 1.22;
                    $pdf->setFillColor($acR, $acG, $acB);
                    $pdf->rect($tx - $padX, $baseY - $fs * 0.80, $labelW + $padX * 2, $chipH, 'F');
                    $pdf->setTextColor(255, 255, 255);
                    $pdf->text($tx, $baseY, $label);
                } else {
                    $pdf->setTextColor($acR, $acG, $acB);
                    $pdf->text($tx, $baseY, $label);
                    if ($hStyle === 'caps') {
                        // solid vertical bar on the left
                        $pdf->setFillColor($acR, $acG, $acB);
                        $pdf->rect($tx - 7, $baseY - $fs * 0.78, 2.4, $fs * 1.05, 'F');
                    } elseif ($hStyle === 'rule') {
                        $pdf->setDrawColor($acR, $acG, $acB);
                        $pdf->line($x, $y + $fs * 1.35, $x + $w, $y + $fs * 1.35, 0.5);
                    }
                    // 'plain' => text only
                }
                $pdf->setCharSpacing(0);
                $pdf->setTextColor($fcR, $fcG, $fcB);
                $y += $fs * 2.1;
                break;

            case 'p':
                $pdf->setFont($fam['r'], $fs);
                $pdf->setTextColor($fcR, $fcG, $fcB);
                $lines = $pdf->wrap((string)$blk[1], $w - 2);
                $lastIdx = count($lines) - 1;
                foreach ($lines as $li => $ln) {
                    if ($align === 'center') {
                        $pdf->textCenter($x + $w / 2, $y, $ln);
                    } elseif ($align === 'justify' && $li !== $lastIdx) {
                        $spaces = substr_count($ln, ' ');
                        $slack  = ($w - 2) - $pdf->textWidth($ln);
                        $pdf->setWordSpacing($spaces > 0 ? max(0.0, $slack / $spaces) : 0.0);
                        $pdf->text($x, $y, $ln);
                        $pdf->setWordSpacing(0.0);
                    } else {
                        $pdf->text($x, $y, $ln);
                    }
                    $y += $lead;
                }
                $y += 4;
                break;

            case 'edu':
                $pdf->setFont($fam['b'], $fs);
                $pdf->setTextColor($fcR, $fcG, $fcB);
                $levelTxt = (string)$blk[1];
                $levelW   = $pdf->textWidth($levelTxt);
                $scoreTxt = (string)$blk[3];
                $scoreW   = $scoreTxt !== '' ? $pdf->textWidth($scoreTxt) : 0.0;
                $scoreSameLine = $scoreTxt !== '' && ($levelW + 10 + $scoreW) <= $w;

                if ($scoreSameLine) {
                    $pdf->text($x, $y, $levelTxt);
                    $pdf->setTextColor($acR, $acG, $acB);
                    $pdf->textRight($x + $w, $y, $scoreTxt);
                } else {
                    // title and score cannot share a line: draw the title, then drop the score below it
                    $titleLines = $pdf->wrap($levelTxt, $w);
                    foreach ($titleLines as $li => $ln) {
                        $pdf->text($x, $y + $li * $lead, $ln);
                    }
                    $y += count($titleLines) > 1 ? (count($titleLines) - 1) * $lead : $lead * 0.92;
                    if ($scoreTxt !== '') {
                        $pdf->setTextColor($acR, $acG, $acB);
                        $pdf->textRight($x + $w, $y, $scoreTxt);
                    }
                }
                $pdf->setTextColor($fcR, $fcG, $fcB);
                if ($blk[2] !== '') {
                    $pdf->setFont($fam['r'], $fs * 0.9);
                    $pdf->setTextColor($fcR, $fcG, $fcB);
                    foreach ($pdf->wrap((string)$blk[2], $w - 2) as $ln) {
                        $y += $lead * 0.88;
                        $pdf->text($x, $y, $ln);
                    }
                }
                $y += $lead + 4;
                break;

            case 'skills':
                foreach ($blk[1] as [$skillName, $lvl]) {
                    $pdf->setFont($fam['r'], $fs);
                    $pdf->setTextColor($fcR, $fcG, $fcB);
                    $pdf->text($x, $y, $skillName);
                    // pips follow the name, falling back to right alignment if space is tight
                    $afterName = $x + $pdf->textWidth($skillName) + 12;
                    $dotX = ($afterName + 5 * 7 <= $x + $w) ? $afterName : $x + $w - 5 * 7;
                    for ($i = 0; $i < 5; $i++) {
                        if ($i < $lvl) {
                            $pdf->setFillColor($acR, $acG, $acB);
                        } else {
                            $pdf->setFillColor(228, 228, 228);
                        }
                        $pdf->rect($dotX + $i * 7, $y + $fs * 0.42, 3.4, 3.4, 'F');
                    }
                    $y += $lead;
                }
                $y += 2;
                break;

            case 'proj':
                $pdf->setFont($fam['b'], $fs);
                $pdf->setTextColor($fcR, $fcG, $fcB);
                $pdf->text($x, $y, (string)$blk[1]);
                $y += $lead * 0.98;
                if ($blk[2] !== '') {
                    $pdf->setFont($fam['r'], $fs * 0.82);
                    $pdf->setTextColor($acR, $acG, $acB);
                    $pdf->setCharSpacing(0.5);
                    $pdf->text($x, $y, mb_strtoupper((string)$blk[2]));
                    $pdf->setCharSpacing(0);
                    $y += 10;
                }
                if ($blk[3] !== '') {
                    $pdf->setFont($fam['r'], $fs);
                    $pdf->setTextColor($fcR, $fcG, $fcB);
                    foreach ($pdf->wrap((string)$blk[3], $w - 2) as $ln) {
                        $pdf->text($x, $y, $ln);
                        $y += $lead;
                    }
                }
                $y += 6;
                break;

            case 'bul':
                $pdf->setFont($fam['r'], $fs);
                $pdf->setTextColor($fcR, $fcG, $fcB);
                $pdf->setFillColor($acR, $acG, $acB);
                $pdf->rect($x + 2, $y - $fs * 0.34, 2.6, 2.6, 'F');
                foreach ($pdf->wrap((string)$blk[1], $w - 14) as $i => $ln) {
                    $pdf->text($x + 12, $y, $ln);
                    $y += $lead;
                }
                $y += 1;
                break;
        }
    }

    $drawFooter();
    return $pdf;
}
