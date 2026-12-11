<?php
/**
 * VELLUM — the single source of truth for how a Bio-data looks.
 *
 * render_biodata() is used by the live preview, the print view AND the PDF
 * builder (via includes/pdf_document.php). One renderer => what the user
 * previews is exactly what downloads.
 */

function bio_photo_src(array $b, string $mode = 'web'): ?string
{
    if (empty($b['photo_path'])) {
        return null;
    }
    if ($mode === 'pdf') {
        $abs = dirname(__DIR__) . '/' . $b['photo_path'];
        return file_exists($abs) ? $abs : null;
    }
    return url($b['photo_path']);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $out .= mb_strtoupper(mb_substr($p, 0, 1));
        }
    }
    return $out !== '' ? $out : 'V';
}

function years_range(array $edu): string
{
    $a = trim((string)($edu['year_from'] ?? ''));
    $b = trim((string)($edu['year_to'] ?? ''));
    if ($a && $b) { return $a . ' – ' . $b; }
    if ($b === '') { return $a ?: ''; }
    return $b;
}

function contact_line(array $b): array
{
    $items = [];
    if (!empty($b['phone']))     { $items[] = $b['phone']; }
    if (!empty($b['email']))     { $items[] = $b['email']; }
    if (!empty($b['address']))   { $items[] = preg_replace('/\s*\n\s*/', ', ', $b['address']); }
    if (!empty($b['dob']))       { $items[] = 'Born ' . date('d M Y', strtotime($b['dob'])); }
    if (!empty($b['gender']))    { $items[] = $b['gender']; }
    if (!empty($b['languages'])) { $items[] = $b['languages']; }
    return array_values(array_filter(array_map('trim', $items)));
}

/**
 * @param array  $b     bio-data row + education/projects/skills arrays
 * @param array  $prefs customization preferences
 * @param string $mode  web | print | pdf
 */
function render_biodata(array $b, array $prefs, string $mode = 'web'): string
{
    $fonts = font_choices();
    $font  = $fonts[$prefs['font_family']] ?? $fonts['times'];

    $fs     = (int)$prefs['font_size'];
    $fc     = $prefs['font_color'];
    $ac     = $prefs['accent_color'];
    $bg     = $prefs['bg_color'];
    $align  = $prefs['text_align'];
    $tpl    = $prefs['template'];
    $head   = $prefs['heading_style'];
    $photo  = bio_photo_src($b, $mode === 'pdf' ? 'pdf' : 'web');

    $cls = 'bd bd--' . e($tpl) . ' bd--h-' . e($head) . ' bd--a-' . e($align);
    $style = sprintf(
        '--fs:%dpx;--fc:%s;--ac:%s;--bg:%s;font-family:%s;font-size:%dpx;color:%s;background:%s;text-align:%s;',
        $fs, $fc, $ac, $bg, $font['css'], $fs, $fc, $bg, $align
    );

    /* ---------- section builders ---------- */
    $heading = function (string $title) use ($head, $ac) {
        return '<h3 class="bd-h bd-h--' . e($head) . '">' . e($title) . '</h3>';
    };

    $objective = '';
    if (trim((string)$b['career_objective']) !== '') {
        $objective = '<section class="bd-sec">' . $heading('Career Objective')
            . '<p class="bd-para">' . nl2br(e($b['career_objective'])) . '</p></section>';
    }

    /* Education */
    $educationHtml = '';
    if (!empty($b['education'])) {
        $rows = '';
        foreach ($b['education'] as $ed) {
            $meta = array_filter([
                $ed['institution'] ?? '',
                $ed['board'] ?? '',
                years_range($ed),
            ], fn($v) => trim((string)$v) !== '');
            $rows .= '<li class="bd-edu">'
                . '<div class="bd-edu-main">'
                . '<span class="bd-edu-level">' . e($ed['level'] ?? '') . '</span>'
                . ($ed['score'] !== '' && $ed['score'] !== null
                    ? '<span class="bd-edu-score">' . e($ed['score']) . '</span>' : '')
                . '</div>'
                . ($meta ? '<div class="bd-edu-meta">' . e(implode(' · ', $meta)) . '</div>' : '')
                . '</li>';
        }
        $educationHtml = '<section class="bd-sec">' . $heading('Educational Qualifications')
            . '<ul class="bd-list bd-list--edu">' . $rows . '</ul></section>';
    }

    /* Skills */
    $skillsHtml = '';
    if (!empty($b['skills'])) {
        $chips = '';
        foreach ($b['skills'] as $sk) {
            $lvl = max(1, min(5, (int)($sk['level'] ?? 3)));
            $dots = '';
            for ($i = 1; $i <= 5; $i++) {
                $dots .= '<i class="bd-dot' . ($i <= $lvl ? ' on' : '') . '"></i>';
            }
            $chips .= '<li class="bd-chip"><span>' . e($sk['name']) . '</span><span class="bd-dots">' . $dots . '</span></li>';
        }
        $skillsHtml = '<section class="bd-sec">' . $heading('Technical Skills')
            . '<ul class="bd-skills">' . $chips . '</ul></section>';
    }

    /* Projects */
    $projectsHtml = '';
    if (!empty($b['projects'])) {
        $rows = '';
        foreach ($b['projects'] as $pr) {
            $rows .= '<li class="bd-proj">'
                . '<div class="bd-proj-title">' . e($pr['title']) . '</div>'
                . (!empty($pr['tech']) ? '<div class="bd-proj-tech">' . e($pr['tech']) . '</div>' : '')
                . (!empty($pr['description']) ? '<p class="bd-para">' . nl2br(e($pr['description'])) . '</p>' : '')
                . '</li>';
        }
        $projectsHtml = '<section class="bd-sec">' . $heading('Projects')
            . '<ul class="bd-list">' . $rows . '</ul></section>';
    }

    /* Achievements */
    $achHtml = '';
    if (trim((string)$b['achievements']) !== '') {
        $items = preg_split('/\r?\n/', trim((string)$b['achievements'])) ?: [];
        $lis = '';
        foreach ($items as $it) {
            if (trim($it) !== '') {
                $lis .= '<li>' . e(trim($it)) . '</li>';
            }
        }
        $achHtml = '<section class="bd-sec">' . $heading('Achievements')
            . '<ul class="bd-list bd-list--bul">' . $lis . '</ul></section>';
    }

    /* Hobbies */
    $hobHtml = '';
    if (trim((string)$b['hobbies']) !== '') {
        $hobHtml = '<section class="bd-sec">' . $heading('Hobbies & Interests')
            . '<p class="bd-para">' . nl2br(e($b['hobbies'])) . '</p></section>';
    }

    /* Photo */
    $photoHtml = $photo
        ? '<img class="bd-photo" src="' . e($photo) . '" alt="Photograph of ' . e($b['full_name']) . '">'
        : '<div class="bd-photo bd-photo--empty">' . e(initials((string)$b['full_name'])) . '</div>';

    $contact = contact_line($b);
    $contactHtml = '';
    if ($contact) {
        $contactHtml = '<ul class="bd-contact">';
        foreach ($contact as $c) {
            $contactHtml .= '<li>' . e($c) . '</li>';
        }
        $contactHtml .= '</ul>';
    }

    /* Watermark-free footer */
    $footer = '<div class="bd-foot"><span>' . e($b['full_name']) . '</span><span>Curriculum Vit&aelig; · Vellum</span></div>';

    /* ---------- template shells ---------- */
    if ($tpl === 'modern') {
        $html = '<div class="' . $cls . '" style="' . e($style) . '">'
            . '<aside class="bd-band">' . $photoHtml
            . '<div class="bd-band-name">' . e($b['full_name']) . '</div>'
            . '<div class="bd-band-role">' . e($b['career_objective'] ? mb_substr(trim(explode('.', $b['career_objective'])[0]), 0, 70) : 'Bio-data') . '</div>'
            . $contactHtml
            . '</aside>'
            . '<main class="bd-body">'
            . $objective . $educationHtml . $skillsHtml . $projectsHtml . $achHtml . $hobHtml
            . $footer
            . '</main></div>';
    } elseif ($tpl === 'compact') {
        $html = '<div class="' . $cls . '" style="' . e($style) . '">'
            . '<header class="bd-top">' . $photoHtml
            . '<div><h1 class="bd-name">' . e($b['full_name']) . '</h1>' . $contactHtml . '</div>'
            . '</header>'
            . '<div class="bd-grid">'
            . '<div class="bd-col">' . $objective . $educationHtml . $achHtml . '</div>'
            . '<div class="bd-col">' . $skillsHtml . $projectsHtml . $hobHtml . '</div>'
            . '</div>' . $footer . '</div>';
    } else {
        $html = '<div class="' . $cls . '" style="' . e($style) . '">'
            . '<header class="bd-top bd-top--centered">' . $photoHtml
            . '<h1 class="bd-name">' . e($b['full_name']) . '</h1>'
            . '<div class="bd-rule"></div>' . $contactHtml
            . '</header>'
            . '<div class="bd-body">' . $objective . $educationHtml . $skillsHtml . $projectsHtml . $achHtml . $hobHtml . $footer . '</div>'
            . '</div>';
    }

    return $html;
}

/** CSS for the sheet only — shared by the app and the print window. */
function biodata_stylesheet(): string
{
    return <<<CSS
.bd{ box-sizing:border-box; background:var(--bg); color:var(--fc); line-height:1.55;
     width:100%; padding:34px 40px; }
.bd *{ box-sizing:border-box; }
.bd h1,.bd h2,.bd h3{ margin:0; font-weight:700; color:var(--fc); }
.bd .bd-name{ font-size:2.35em; letter-spacing:.01em; line-height:1.1; }
.bd .bd-rule{ height:3px; background:var(--ac); width:72px; margin:10px 0 10px; }
.bd--a-center .bd-rule{ margin-left:auto; margin-right:auto; }

/* header */
.bd-top{ display:flex; gap:26px; align-items:center; margin-bottom:22px; }
.bd-top--centered{ flex-direction:column; text-align:center; }
.bd--a-center .bd-top--centered{ align-items:center; }
.bd-photo{ width:96px; height:96px; object-fit:cover; border-radius:4px;
           border:1px solid color-mix(in srgb, var(--ac) 45%, transparent); background:#fff; }
.bd-top--centered .bd-photo{ width:104px; height:104px; border-radius:50%; }
.bd-photo--empty{ display:flex; align-items:center; justify-content:center; font-size:2em;
                  font-weight:700; color:var(--ac); border:1px dashed color-mix(in srgb, var(--ac) 55%, transparent); }

/* alignment-aware details */
.bd--a-center .bd-skills{ justify-content:center; }
.bd--a-center .bd-list--bul{ display:inline-block; text-align:left; }
.bd--a-center .bd-edu-main{ text-align:center; }

/* contact */
.bd-contact{ list-style:none; margin:8px 0 0; padding:0; display:flex; flex-wrap:wrap; gap:4px 16px;
             font-size:.92em; opacity:.9; }
.bd--a-center .bd-contact{ justify-content:center; }
.bd-contact li{ position:relative; }
.bd-contact li+li::before{ content:"·"; position:absolute; left:-10px; color:var(--ac); }

/* sections */
.bd-sec{ margin-top:20px; }
.bd-h{ font-size:.98em; text-transform:uppercase; letter-spacing:.16em; color:var(--ac);
       margin-bottom:8px; }
.bd-h--rule{ border-bottom:1.5px solid color-mix(in srgb, var(--ac) 60%, transparent);
             padding-bottom:5px; }
.bd-h--boxed{ display:inline-block; padding:2px 8px; background:var(--ac); color:#fff; }
.bd-h--caps{ border-left:3px solid var(--ac); padding-left:8px; }
.bd-h--plain{ color:var(--fc); }

/* paragraph */
.bd-para{ margin:0; white-space:pre-line; }

/* lists */
.bd-list{ list-style:none; margin:0; padding:0; }
.bd-list--bul{ list-style:disc; padding-left:18px; }
.bd-list--bul li{ margin:2px 0; }

/* education */
.bd-edu{ margin-bottom:9px; }
.bd-edu-main{ display:flex; justify-content:space-between; gap:12px; align-items:baseline; }
.bd-edu-level{ font-weight:700; }
.bd-edu-score{ font-variant-numeric:tabular-nums; color:var(--ac); font-weight:700; white-space:nowrap; }
.bd-edu-meta{ font-size:.9em; opacity:.82; }

/* skills */
.bd-skills{ list-style:none; margin:0; padding:0; display:flex; flex-wrap:wrap; gap:6px 8px; }
.bd-chip{ border:1px solid color-mix(in srgb, var(--ac) 35%, transparent); border-radius:3px;
          padding:2px 8px; display:inline-flex; gap:8px; align-items:center; font-size:.92em; }
.bd-dots{ display:inline-flex; gap:2px; }
.bd-dot{ width:4px; height:4px; border-radius:50%; background:color-mix(in srgb, var(--fc) 22%, transparent); display:block; }
.bd-dot.on{ background:var(--ac); }

/* projects */
.bd-proj{ margin-bottom:10px; }
.bd-proj-title{ font-weight:700; }
.bd-proj-tech{ font-size:.86em; text-transform:uppercase; letter-spacing:.09em; color:var(--ac); margin-bottom:2px; }

/* footer */
.bd-foot{ margin-top:26px; padding-top:8px; border-top:1px dashed color-mix(in srgb, var(--fc) 25%, transparent);
          display:flex; justify-content:space-between; font-size:.76em; letter-spacing:.08em;
          text-transform:uppercase; opacity:.55; }

/* ===== modern band ===== */
.bd--modern{ display:flex; gap:0; padding:0; }
.bd--modern .bd-band{ width:33%; min-width:33%; background:color-mix(in srgb, var(--ac) 92%, #000 8%);
                      color:#fff; padding:30px 22px; display:flex; flex-direction:column; gap:10px; }
.bd--modern .bd-band .bd-photo{ width:104px; height:104px; border-radius:50%; margin:0 auto;
                                border-color:rgba(255,255,255,.6); }
.bd--modern .bd-band .bd-photo--empty{ color:#fff; border-color:rgba(255,255,255,.7); }
.bd--modern .bd-band-name{ font-size:1.5em; font-weight:700; line-height:1.15; }
.bd--modern .bd-band-role{ font-size:.82em; text-transform:uppercase; letter-spacing:.12em; opacity:.85; }
.bd--modern .bd-contact{ flex-direction:column; gap:6px; font-size:.85em; opacity:1; }
.bd--modern .bd-contact li+li::before{ content:"—"; left:-14px; }
.bd--modern .bd-contact li{ padding-left:12px; word-break:break-word; }
.bd--modern .bd-body{ flex:1; padding:30px 30px 24px; }
.bd--modern .bd-h{ color:var(--ac); }
.bd--modern .bd-foot span:last-child{ display:none; }

/* ===== compact grid ===== */
.bd--compact .bd-grid{ display:grid; grid-template-columns:1fr 1fr; gap:0 26px; margin-top:18px; }
.bd--compact .bd-name{ font-size:1.9em; }
.bd--compact .bd-top{ align-items:flex-start; border-bottom:3px solid var(--ac); padding-bottom:14px; }
CSS;
}
