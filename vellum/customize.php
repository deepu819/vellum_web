<?php
/**
 * VELLUM — Step 2: customization (typography, colour, layout).
 * The preview iframe re-renders on every change via preview_frame.php,
 * so nothing is committed until the user presses Save.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$active = 'style';
$pageTitle = 'Style your sheet — ' . APP_NAME;
$steps = 2;

$prefs = get_prefs((int)$user['id']);
$b = load_biodata((int)$user['id']);
$saved = false;

if (is_post()) {
    csrf_verify();
    $prefs = save_prefs((int)$user['id'], $_POST);
    $saved = true;
    flash('ok', 'Style saved. Your preview and PDF export will both use it.');
}

$fonts = font_choices();
$templates = template_choices();
$headings = heading_choices();

$presets = [
    'editorial' => ['label' => 'Editorial', 'template' => 'classic', 'font_family' => 'times', 'font_size' => 11, 'font_color' => '#1B2430', 'accent_color' => '#BC5A31', 'bg_color' => '#FFFDF7', 'heading_style' => 'rule', 'text_align' => 'left'],
    'modern'    => ['label' => 'Modern',    'template' => 'modern',  'font_family' => 'helvetica', 'font_size' => 11, 'font_color' => '#17222C', 'accent_color' => '#2F6E63', 'bg_color' => '#FFFFFF', 'heading_style' => 'caps', 'text_align' => 'left'],
    'technical' => ['label' => 'Technical', 'template' => 'compact', 'font_family' => 'courier', 'font_size' => 10, 'font_color' => '#20262B', 'accent_color' => '#1F6FEB', 'bg_color' => '#FFFFFF', 'heading_style' => 'boxed', 'text_align' => 'left'],
    'warm'      => ['label' => 'Warm',      'template' => 'classic', 'font_family' => 'times', 'font_size' => 12, 'font_color' => '#3B2A1E', 'accent_color' => '#A8552E', 'bg_color' => '#FDF6E9', 'heading_style' => 'plain', 'text_align' => 'center'],
];
require_once __DIR__ . '/includes/header.php';
?>
<?= steps_ticket(2) ?>

<div class="grid-2">
  <div>
    <form method="post" action="<?= e(url('customize.php')) ?>" id="style-form">
      <?= csrf_field() ?>

      <div class="card">
        <div class="card-head">
          <div>
            <div class="kicker">Presets</div>
            <h2>Start from a look</h2>
          </div>
          <span class="stamp muted spacer">Optional</span>
        </div>
        <div class="actions" style="margin-top:0">
          <?php foreach ($presets as $key => $p): ?>
            <button type="button" class="btn ghost sm" data-preset='<?= e(json_encode($p, JSON_UNESCAPED_SLASHES)) ?>'>
              <?= e($p['label']) ?>
            </button>
          <?php endforeach; ?>
        </div>
        <p class="hint">A preset only fills the controls — you can adjust anything afterwards.</p>
      </div>

      <div class="card">
        <div class="card-head">
          <div>
            <div class="kicker">Layout</div>
            <h2>Template</h2>
          </div>
        </div>
        <div class="tpl-grid">
          <?php foreach ($templates as $key => $t): ?>
            <label class="tpl">
              <input type="radio" name="template" value="<?= e($key) ?>" data-style
                     <?= $prefs['template'] === $key ? 'checked' : '' ?>>
              <span class="mini <?= $key === 'modern' ? 'side' : ($key === 'compact' ? 'two' : '') ?>">
                <?php if ($key === 'modern'): ?>
                  <span class="band"></span><span><i></i><i class="w70"></i><i></i><i class="w90"></i></span>
                <?php elseif ($key === 'compact'): ?>
                  <i></i><i class="w70"></i><i></i><i class="w90"></i><i class="w50"></i><i class="w70"></i>
                <?php else: ?>
                  <i class="w50"></i><i></i><i class="w90"></i><i class="w70"></i><i></i>
                <?php endif; ?>
              </span>
              <b><?= e($t['label']) ?></b>
              <small><?= e($t['note']) ?></small>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="card">
        <div class="card-head">
          <div>
            <div class="kicker">Typography</div>
            <h2>Typeface &amp; size</h2>
          </div>
        </div>

        <div class="field">
          <label for="font_family">Font family</label>
          <select id="font_family" name="font_family" data-style>
            <?php foreach ($fonts as $key => $f): ?>
              <option value="<?= e($key) ?>" <?= $prefs['font_family'] === $key ? 'selected' : '' ?>>
                <?= e($f['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="hint">These three families exist inside every PDF reader, so the download matches exactly.</div>
        </div>

        <div class="field-row">
          <div class="field">
            <label for="font_size">Base font size — <span class="mono" id="size-out"><?= (int)$prefs['font_size'] ?>pt</span></label>
            <input type="range" id="font_size" name="font_size" min="9" max="16" step="1"
                   value="<?= (int)$prefs['font_size'] ?>" data-style
                   oninput="document.getElementById('size-out').textContent=this.value+'pt'">
            <div class="hint">9pt fits the most content; 13pt+ is easy to read.</div>
          </div>
          <div class="field">
            <label for="text_align">Body alignment</label>
            <select id="text_align" name="text_align" data-style>
              <?php foreach (['left' => 'Left', 'center' => 'Centred', 'justify' => 'Justified'] as $k => $v): ?>
                <option value="<?= e($k) ?>" <?= $prefs['text_align'] === $k ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="field">
          <label for="heading_style">Heading treatment</label>
          <select id="heading_style" name="heading_style" data-style>
            <?php foreach ($headings as $k => $v): ?>
              <option value="<?= e($k) ?>" <?= $prefs['heading_style'] === $k ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="card">
        <div class="card-head">
          <div>
            <div class="kicker">Colour</div>
            <h2>Ink, accent &amp; paper</h2>
          </div>
        </div>

        <div class="field">
          <label for="font_color">Text colour</label>
          <div class="color-row">
            <input type="color" id="font_color" name="font_color" value="<?= e($prefs['font_color']) ?>" data-style>
            <code id="hex-font_color"><?= e($prefs['font_color']) ?></code>
            <div class="swatches">
              <?php foreach (['#1B2430', '#000000', '#333333', '#3B2A1E', '#1F3A5F'] as $c): ?>
                <button type="button" class="swatch" style="background:<?= e($c) ?>" data-set="font_color" data-val="<?= e($c) ?>" aria-label="Text colour <?= e($c) ?>"></button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="field">
          <label for="accent_color">Accent (headings, rules, pips)</label>
          <div class="color-row">
            <input type="color" id="accent_color" name="accent_color" value="<?= e($prefs['accent_color']) ?>" data-style>
            <code id="hex-accent_color"><?= e($prefs['accent_color']) ?></code>
            <div class="swatches">
              <?php foreach (['#BC5A31', '#2F6E63', '#1F6FEB', '#8A3A6B', '#8C6A17', '#34495E'] as $c): ?>
                <button type="button" class="swatch" style="background:<?= e($c) ?>" data-set="accent_color" data-val="<?= e($c) ?>" aria-label="Accent <?= e($c) ?>"></button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="field">
          <label for="bg_color">Paper colour</label>
          <div class="color-row">
            <input type="color" id="bg_color" name="bg_color" value="<?= e($prefs['bg_color']) ?>" data-style>
            <code id="hex-bg_color"><?= e($prefs['bg_color']) ?></code>
            <div class="swatches">
              <?php foreach (['#FFFFFF', '#FFFDF7', '#FDF6E9', '#F4F7F5', '#F7F7FA'] as $c): ?>
                <button type="button" class="swatch" style="background:<?= e($c) ?>" data-set="bg_color" data-val="<?= e($c) ?>" aria-label="Paper <?= e($c) ?>"></button>
              <?php endforeach; ?>
            </div>
          </div>
          <input type="hidden" name="ts_ping" value="1">
        </div>
      </div>

      <div class="actions" style="margin-bottom:10px">
        <button class="btn" type="submit">Save style</button>
        <a class="btn ghost" href="<?= e(url('preview.php')) ?>">Go to preview</a>
        <a class="btn ghost" href="<?= e(url('biodata.php')) ?>">Back to details</a>
        <span class="spacer"></span>
        <span class="mono small muted">Live preview · not saved until you press Save</span>
      </div>
    </form>
  </div>

  <aside style="position:sticky;top:18px">
    <div class="desk">
      <div class="desk-tools">
        <span class="mono small" style="color:var(--terra-dk)">Live preview</span>
        <span class="spacer"></span>
        <span class="zoom-note">A4 · updates as you type</span>
      </div>
      <div class="sheet">
        <iframe id="style-preview" data-src="<?= e(url('preview_frame.php')) ?>"
                title="Live bio-data preview" style="height:560px"></iframe>
      </div>
    </div>
    <p class="small muted" style="margin-top:10px">
      The frame on the right is the same renderer used for the PDF. If it looks right here, it will look right in the download.
    </p>
  </aside>
</div>

<script>
/* swatch buttons write into the colour inputs, then nudge the preview */
document.addEventListener('click', function (ev) {
  var btn = ev.target.closest('[data-set]');
  if (!btn) { return; }
  var name = btn.getAttribute('data-set');
  var input = document.getElementById(name);
  if (!input) { return; }
  input.value = btn.getAttribute('data-val');
  if (window.jQuery) { jQuery(input).trigger('change'); }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
