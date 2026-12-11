<?php
/**
 * VELLUM — preview fragment.
 * Rendered inside the iframe on customize.php; accepts GET overrides so the
 * style can be previewed without writing to the database.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';

$user = require_login();
$b = load_biodata((int)$user['id']);
$prefs = get_prefs((int)$user['id']);

if (!empty($_GET)) {
    $candidate = $prefs;
    foreach (['template', 'font_family', 'font_size', 'font_color', 'accent_color', 'bg_color', 'heading_style', 'text_align'] as $k) {
        if (isset($_GET[$k]) && is_scalar($_GET[$k])) {
            $candidate[$k] = (string)$_GET[$k];
        }
    }
    // validate without persisting
    $fonts = font_choices();
    $candidate['template']      = array_key_exists($candidate['template'], template_choices()) ? $candidate['template'] : 'classic';
    $candidate['font_family']   = array_key_exists($candidate['font_family'], $fonts) ? $candidate['font_family'] : 'times';
    $candidate['font_size']     = max(9, min(16, (int)$candidate['font_size']));
    $candidate['heading_style'] = array_key_exists($candidate['heading_style'], heading_choices()) ? $candidate['heading_style'] : 'rule';
    $candidate['text_align']    = in_array($candidate['text_align'], ['left', 'center', 'justify'], true) ? $candidate['text_align'] : 'left';
    $candidate['font_color']    = vellum_hex($candidate['font_color'], '#1B2430');
    $candidate['accent_color']  = vellum_hex($candidate['accent_color'], '#BC5A31');
    $candidate['bg_color']      = vellum_hex($candidate['bg_color'], '#FFFFFF');
    $prefs = $candidate;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Preview</title>
<style>
  html,body{ margin:0; padding:0; background:#fff; }
  .paper{ width:100%; min-height:100vh; }
  <?= biodata_stylesheet() ?>
  .bd{ min-height:100vh; }
</style>
</head>
<body>
<div class="paper"><?= render_biodata($b, $prefs, 'web') ?></div>
</body>
</html>
