<?php
/**
 * VELLUM — dashboard: the file drawer for the signed-in user's record.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$active = 'dashboard';
$pageTitle = 'Dashboard — ' . APP_NAME;

$b = load_biodata((int)$user['id']);
$prefs = get_prefs((int)$user['id']);
$pct = completeness($b);
$templates = template_choices();
$hasRecord = !empty($b['id']);
require_once __DIR__ . '/includes/header.php';
?>
<div class="grid-2">
  <div>
    <div class="card">
      <div class="card-head">
        <div>
          <div class="kicker">Your file</div>
          <h2><?= $hasRecord ? e($b['full_name']) : 'No sheet saved yet' ?></h2>
        </div>
        <?php if ($hasRecord): ?>
          <span class="stamp sage spacer">Saved</span>
        <?php else: ?>
          <span class="stamp muted spacer">Empty</span>
        <?php endif; ?>
      </div>

      <?php if ($hasRecord): ?>
        <p class="small muted" style="margin-bottom:14px">
          Last edited <?= e(pretty_date($b['updated_at'])) ?> · template
          <b><?= e($templates[$prefs['template']]['label'] ?? '—') ?></b>
        </p>

        <div class="meter" data-completeness style="margin-bottom:16px">
          <div class="meter-ticks"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
          <div class="meter-label"><span data-pct><?= $pct ?>%</span><b data-verdict>—</b></div>
        </div>
        <p class="small muted" style="margin-top:-6px"><?= e(completeness_hint($b)) ?></p>

        <table class="tbl" style="margin:10px 0 4px">
          <tr>
            <th>Education</th><th>Skills</th><th>Projects</th><th>Photo</th>
          </tr>
          <tr>
            <td><b><?= count($b['education']) ?></b> rows</td>
            <td><b><?= count($b['skills']) ?></b> listed</td>
            <td><b><?= count($b['projects']) ?></b> listed</td>
            <td><b><?= $b['photo_path'] ? 'Uploaded' : 'Missing' ?></b></td>
          </tr>
        </table>

        <div class="actions">
          <a class="btn" href="<?= e(url('preview.php')) ?>">View sheet</a>
          <a class="btn ghost" href="<?= e(url('biodata.php')) ?>">Edit details</a>
          <a class="btn ghost" href="<?= e(url('customize.php')) ?>">Restyle</a>
          <span class="spacer"></span>
          <a class="btn sage" href="<?= e(url('download.php')) ?>">Download PDF</a>
        </div>
      <?php else: ?>
        <p class="muted">
          Your record is empty. Start with the details form — it takes about ten minutes, and you can
          restyle or re-export as often as you like afterwards.
        </p>
        <div class="actions">
          <a class="btn" href="<?= e(url('biodata.php')) ?>">Start my bio-data</a>
          <a class="btn ghost" href="<?= e(url('customize.php')) ?>">Pick a style first</a>
        </div>
      <?php endif; ?>
    </div>

    <div class="grid-2-eq">
      <div class="card plain">
        <div class="kicker">Next step</div>
        <h3 style="font-size:16px;margin:6px 0 6px">Polish the typography</h3>
        <p class="small muted">Three typefaces, four heading treatments, three templates — the sheet is yours, not a form dump.</p>
        <a class="btn ghost sm" href="<?= e(url('customize.php')) ?>">Open style studio</a>
      </div>
      <div class="card plain">
        <div class="kicker">Export</div>
        <h3 style="font-size:16px;margin:6px 0 6px">Take it with you</h3>
        <p class="small muted">The PDF is A4, includes your photograph, and keeps the colours and typeface you picked.</p>
        <a class="btn ghost sm" href="<?= e(url('download.php')) ?>">Download PDF</a>
      </div>
    </div>
  </div>

  <aside class="stack">
    <div class="card plain">
      <div class="kicker">Session</div>
      <table class="tbl" style="margin-top:8px">
        <tr><td>Signed in as</td><td style="text-align:right"><b><?= e($user['full_name']) ?></b></td></tr>
        <tr><td>Last sign-in</td><td style="text-align:right"><b><?= e(pretty_date($user['last_login'])) ?></b></td></tr>
        <tr><td>Total users</td><td style="text-align:right"><b><?= (int)user_count() ?></b></td></tr>
        <tr><td>Record ID</td><td style="text-align:right"><b class="mono"><?= $hasRecord ? (int)$b['id'] : '—' ?></b></td></tr>
      </table>
      <div class="actions">
        <a class="btn ghost sm" href="<?= e(url('account.php')) ?>">Change password</a>
      </div>
    </div>

    <div class="card plain">
      <div class="kicker">Checklist before you submit</div>
      <ul class="small" style="padding-left:16px;color:var(--ink-2);margin:8px 0 0">
        <li>Photograph uploaded and visible in the PDF</li>
        <li>Objective under 60 words</li>
        <li>Scores in one consistent format</li>
        <li>At least one project with technologies</li>
        <li>Template and colours chosen deliberately</li>
      </ul>
    </div>
  </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
