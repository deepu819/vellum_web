<?php
/**
 * VELLUM — bootstrap: session, security helpers, shared lookups.
 * Every page starts by requiring this file.
 */
require_once __DIR__ . '/../config/db.php';

/* ------------------------------------------------------------------ *
 |  Session                                                            |
 * ------------------------------------------------------------------ */
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* Idle timeout ---------------------------------------------------- */
if (!empty($_SESSION['last_seen']) && (time() - $_SESSION['last_seen']) > SESSION_TTL) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['flash'][] = ['kind' => 'warn', 'text' => 'Your session expired. Please sign in again.'];
}
$_SESSION['last_seen'] = time();

/* ------------------------------------------------------------------ *
 |  Small helpers                                                      |
 * ------------------------------------------------------------------ */
function e(?string $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function post(string $key, $default = '')
{
    return $_POST[$key] ?? $default;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function pretty_date(?string $dt): string
{
    if (!$dt) {
        return 'first visit';
    }
    return date('d M Y, g:i a', strtotime($dt));
}

/* ------------------------------------------------------------------ *
 |  Flash messages (one-shot)                                          |
 * ------------------------------------------------------------------ */
function flash(string $kind, string $text): void
{
    $_SESSION['flash'][] = ['kind' => $kind, 'text' => $text];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ------------------------------------------------------------------ *
 |  CSRF                                                               |
 * ------------------------------------------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Security token mismatch. Reload the page and try again.');
    }
}

/* ------------------------------------------------------------------ *
 |  Authentication                                                     |
 * ------------------------------------------------------------------ */
function auth_user(): ?array
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$_SESSION['uid']]);
    $u = $st->fetch();
    if (!$u) {
        $_SESSION = [];
        return null;
    }
    return $cache = $u;
}

function require_login(): array
{
    $u = auth_user();
    if (!$u) {
        $_SESSION['flash'][] = ['kind' => 'warn', 'text' => 'Please sign in to continue.'];
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? null;
        redirect('login.php');
    }
    return $u;
}

function user_count(): int
{
    try {
        return (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    } catch (Throwable $e) {
        return 0;   // cosmetic value only — never break the page for it
    }
}

/* ------------------------------------------------------------------ *
 |  Customization vocabulary                                           |
 * ------------------------------------------------------------------ */
function font_choices(): array
{
    return [
        'times'     => [
            'label'  => 'Times — classic serif',
            'css'    => '"Times New Roman", Times, Georgia, serif',
            'pdf'    => ['r' => 'Times-Roman', 'b' => 'Times-Bold', 'i' => 'Times-Italic'],
            'cap'    => 1.02,
        ],
        'helvetica' => [
            'label'  => 'Helvetica — modern sans',
            'css'    => '"Helvetica Neue", Helvetica, Arial, sans-serif',
            'pdf'    => ['r' => 'Helvetica', 'b' => 'Helvetica-Bold', 'i' => 'Helvetica-Oblique'],
            'cap'    => 1.10,
        ],
        'courier'   => [
            'label'  => 'Courier — technical mono',
            'css'    => '"Courier New", Courier, monospace',
            'pdf'    => ['r' => 'Courier', 'b' => 'Courier-Bold', 'i' => 'Courier-Oblique'],
            'cap'    => 1.00,
        ],
    ];
}

function template_choices(): array
{
    return [
        'classic' => ['label' => 'Classic Letterhead', 'note' => 'Centred header, ruled sections — the interview-safe default.'],
        'modern'  => ['label' => 'Modern Band',        'note' => 'Coloured side band with your photo and contact block.'],
        'compact' => ['label' => 'Compact Grid',       'note' => 'Two-column body — fits the most content on one page.'],
    ];
}

function heading_choices(): array
{
    return [
        'rule'    => 'Underlined rule',
        'boxed'   => 'Boxed label',
        'caps'    => 'Letterspaced caps',
        'plain'   => 'Plain bold',
    ];
}

function prefs_defaults(): array
{
    return [
        'template'      => 'classic',
        'font_family'   => 'times',
        'font_size'     => 11,
        'font_color'    => '#1B2430',
        'accent_color'  => '#BC5A31',
        'bg_color'      => '#FFFFFF',
        'heading_style' => 'rule',
        'text_align'    => 'left',
    ];
}

function get_prefs(int $userId): array
{
    $st = db()->prepare('SELECT * FROM preferences WHERE user_id = ?');
    $st->execute([$userId]);
    $p = $st->fetch();
    $out = prefs_defaults();
    if ($p) {
        foreach ($out as $k => $v) {
            if (isset($p[$k]) && $p[$k] !== '' && $p[$k] !== null) {
                $out[$k] = in_array($k, ['font_size'], true) ? (int)$p[$k] : $p[$k];
            }
        }
    }
    return $out;
}

function save_prefs(int $userId, array $in): array
{
    $d = prefs_defaults();
    $fonts = font_choices();

    $clean = [
        'template'      => array_key_exists($in['template'] ?? '', template_choices()) ? $in['template'] : $d['template'],
        'font_family'   => array_key_exists($in['font_family'] ?? '', $fonts) ? $in['font_family'] : $d['font_family'],
        'font_size'     => max(9, min(16, (int)($in['font_size'] ?? $d['font_size']))),
        'font_color'    => vellum_hex($in['font_color'] ?? '', $d['font_color']),
        'accent_color'  => vellum_hex($in['accent_color'] ?? '', $d['accent_color']),
        'bg_color'      => vellum_hex($in['bg_color'] ?? '', $d['bg_color']),
        'heading_style' => array_key_exists($in['heading_style'] ?? '', heading_choices()) ? $in['heading_style'] : $d['heading_style'],
        'text_align'    => in_array($in['text_align'] ?? '', ['left', 'center', 'justify'], true) ? $in['text_align'] : 'left',
    ];

    $existing = db()->prepare('SELECT id FROM preferences WHERE user_id = ?');
    $existing->execute([$userId]);

    if ($existing->fetch()) {
        $st = db()->prepare('UPDATE preferences SET template=?, font_family=?, font_size=?, font_color=?, accent_color=?, bg_color=?, heading_style=?, text_align=?, updated_at=? WHERE user_id=?');
        $st->execute([
            $clean['template'], $clean['font_family'], $clean['font_size'], $clean['font_color'],
            $clean['accent_color'], $clean['bg_color'], $clean['heading_style'], $clean['text_align'],
            now(), $userId,
        ]);
    } else {
        $st = db()->prepare('INSERT INTO preferences (user_id, template, font_family, font_size, font_color, accent_color, bg_color, heading_style, text_align, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $st->execute([
            $userId, $clean['template'], $clean['font_family'], $clean['font_size'], $clean['font_color'],
            $clean['accent_color'], $clean['bg_color'], $clean['heading_style'], $clean['text_align'], now(),
        ]);
    }
    return $clean;
}

function vellum_hex(?string $value, string $fallback): string
{
    $v = trim((string)$value);
    if (preg_match('/^#?([0-9a-fA-F]{6})$/', $v, $m)) {
        return '#' . strtoupper($m[1]);
    }
    if (preg_match('/^#?([0-9a-fA-F]{3})$/', $v, $m)) {
        $c = strtoupper($m[1]);
        return '#' . $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2];
    }
    return $fallback;
}

/* ------------------------------------------------------------------ *
 |  Bio-data loading                                                   |
 * ------------------------------------------------------------------ */
function empty_biodata(int $userId): array
{
    $u = db()->prepare('SELECT full_name, email FROM users WHERE id = ?');
    $u->execute([$userId]);
    $row = $u->fetch() ?: ['full_name' => '', 'email' => ''];
    return [
        'id' => null,
        'full_name' => $row['full_name'],
        'dob' => '', 'gender' => '', 'phone' => '', 'email' => $row['email'],
        'address' => '', 'career_objective' => '', 'hobbies' => '',
        'achievements' => '', 'languages' => '', 'photo_path' => null,
        'created_at' => null, 'updated_at' => null,
        'education' => [], 'projects' => [], 'skills' => [],
    ];
}

function load_biodata(int $userId): array
{
    $st = db()->prepare('SELECT * FROM biodata WHERE user_id = ?');
    $st->execute([$userId]);
    $b = $st->fetch();

    if (!$b) {
        return empty_biodata($userId);
    }

    $id = (int)$b['id'];

    $st = db()->prepare('SELECT * FROM education WHERE biodata_id = ? ORDER BY sort_order, id');
    $st->execute([$id]);
    $b['education'] = $st->fetchAll();

    $st = db()->prepare('SELECT * FROM projects WHERE biodata_id = ? ORDER BY sort_order, id');
    $st->execute([$id]);
    $b['projects'] = $st->fetchAll();

    $st = db()->prepare('SELECT * FROM skills WHERE biodata_id = ? ORDER BY sort_order, id');
    $st->execute([$id]);
    $b['skills'] = $st->fetchAll();

    return $b;
}

/** 0–100 completeness score, used by the strength meter. */
function completeness(array $b): int
{
    $checks = [
        !empty($b['full_name']), !empty($b['dob']), !empty($b['gender']),
        !empty($b['phone']), !empty($b['email']), !empty($b['address']),
        !empty($b['photo_path']), !empty($b['career_objective']),
        !empty($b['education']), !empty($b['skills']), !empty($b['projects']),
        strlen((string)$b['career_objective']) > 80,
        !empty($b['achievements']), !empty($b['hobbies']), !empty($b['languages']),
    ];
    $done = count(array_filter($checks));
    return (int)round($done / count($checks) * 100);
}

require_once __DIR__ . '/render.php';

function completeness_hint(array $b): string
{
    $missing = [];
    if (empty($b['photo_path']))      { $missing[] = 'a photograph'; }
    if (empty($b['career_objective'])){ $missing[] = 'a career objective'; }
    if (empty($b['education']))       { $missing[] = 'education rows'; }
    if (empty($b['skills']))          { $missing[] = 'skills'; }
    if (empty($b['projects']))        { $missing[] = 'a project'; }
    if (empty($b['achievements']))    { $missing[] = 'achievements'; }

    if (!$missing) {
        return 'Every field is filled — this sheet is interview-ready.';
    }
    return 'Still missing ' . implode(', ', array_slice($missing, 0, 3)) . '.';
}
