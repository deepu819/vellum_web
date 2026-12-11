<?php
/**
 * VELLUM — Step 3: full preview + Step 4: export.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$active = 'preview';
$pageTitle = 'Preview — ' . APP_NAME;
$steps = 3;

$b = load_biodata((int)$user['id']);
$prefs = get_prefs((int)$user['id']);
$pct = completeness($b);
$fonts = font_choices();
$templates = template_choices();
$hasRecord = !empty($b['id']);

/* Standalone print view: just the sheet, no application chrome. */
if (!empty($_GET['print'])) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
       . '<title>' . e($b['full_name'] ?: 'Bio-data') . '</title>'
       . '<style>@page{size:A4;margin:12mm} body{margin:0;background:#fff}' . biodata_stylesheet()
       . '.bd{width:186mm;margin:0 auto}</style></head><body>'
       . render_biodata($b, $prefs, 'print')
       . '<script>window.addEventListener("load",function(){setTimeout(function(){window.print()},350)});</script>'
       . '</body></html>';
    exit;
}

require_once __DIR__ . '/includes/header.php';
?>
<?= steps_ticket(3) ?>

<?php if (!$hasRecord): ?>
  <div class="card">
    <div class="card-head"><div><div class="kicker">No record yet</div><h2>Nothing to preview</h2></div></div>
    <p class="muted">You have not saved any details yet. The preview below shows an empty sheet — fill in your details first.</p>
    <div class="actions"><a class="btn" href="<?= e(url('biodata.php')) ?>">Fill in details</a></div>
  </div>
<?php endif; ?>

<div class="grid-2">
  <div>
    <div class="desk">
      <div class="desk-tools no-print">
        <span class="mono small" style="color:var(--terra-dk)">Final sheet</span>
        <span class="spacer"></span>
        <a class="btn sm" href="<?= e(url('download.php')) ?>">Download PDF</a>
        <a class="btn sm ghost" href="<?= e(url('preview.php?print=1')) ?>" target="_blank" rel="noopener">Print view</a>
      </div>
      <div class="sheet">
        <?= render_biodata($b, $prefs, 'web') ?>
      </div>
    </div>

    <div class="actions no-print">
      <a class="btn" href="<?= e(url('download.php')) ?>">Download PDF</a>
      <a class="btn ghost" href="<?= e(url('biodata.php')) ?>">Edit details</a>
      <a class="btn ghost" href="<?= e(url('customize.php')) ?>">Change style</a>
      <span class="spacer"></span>
      <a class="btn ghost sm" href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
    </div>
  </div>

  <aside class="stack">
    <div class="card plain">
      <div class="card-head" style="margin-bottom:10px">
        <div><div class="kicker">Sheet strength</div><h2 style="font-size:17px">Completeness</h2></div>
      </div>
      <div class="meter" data-completeness>
        <div class="meter-ticks"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
        <div class="meter-label"><span data-pct><?= $pct ?>%</span><b data-verdict>—</b></div>
      </div>
      <p class="small muted" style="margin:10px 0 0"><?= e(completeness_hint($b)) ?></p>
      <hr class="rule">
      <table class="tbl">
        <tr><td>Education rows</td><td style="text-align:right"><b><?= count($b['education']) ?></b></td></tr>
        <tr><td>Skills</td><td style="text-align:right"><b><?= count($b['skills']) ?></b></td></tr>
        <tr><td>Projects</td><td style="text-align:right"><b><?= count($b['projects']) ?></b></td></tr>
        <tr><td>Photograph</td><td style="text-align:right"><b><?= $b['photo_path'] ? 'Yes' : 'No' ?></b></td></tr>
        <tr><td>Last updated</td><td style="text-align:right"><b><?= e(pretty_date($b['updated_at'])) ?></b></td></tr>
      </table>
    </div>

    <div class="card plain">
      <div class="kicker">Active style</div>
      <table class="tbl" style="margin-top:8px">
        <tr><td>Template</td><td style="text-align:right"><b><?= e($templates[$prefs['template']]['label'] ?? '') ?></b></td></tr>
        <tr><td>Font</td><td style="text-align:right"><b><?= e($fonts[$prefs['font_family']]['label'] ?? '') ?></b></td></tr>
        <tr><td>Size</td><td style="text-align:right"><b><?= (int)$prefs['font_size'] ?>pt</b></td></tr>
        <tr><td>Text</td><td style="text-align:right"><b class="mono"><?= e($prefs['font_color']) ?></b></td></tr>
        <tr><td>Accent</td><td style="text-align:right"><b class="mono"><?= e($prefs['accent_color']) ?></b></td></tr>
        <tr><td>Paper</td><td style="text-align:right"><b class="mono"><?= e($prefs['bg_color']) ?></b></td></tr>
        <tr><td>Headings</td><td style="text-align:right"><b><?= e($prefs['heading_style']) ?></b></td></tr>
      </table>
      <div class="actions"><a class="btn ghost sm" href="<?= e(url('customize.php')) ?>">Change style</a></div>
    </div>

    <div class="card plain">
      <div class="kicker">About the PDF</div>
      <p class="small muted" style="margin:8px 0 0">
        The export is generated from the same layout engine as this page — A4, embedded photograph,
        your typeface, colours and template. It needs no internet connection and no extra PHP extension.
      </p>
    </div>
  </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
