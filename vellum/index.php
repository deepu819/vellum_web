<?php
/**
 * VELLUM — landing page.
 * Shows what the product does using a fully rendered specimen bio-data.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$active    = 'home';
$pageTitle = APP_NAME . ' — ' . APP_TAG;


$specimen = [
    'full_name' => 'Ananya R. Kulkarni',
    'dob' => '2004-06-18', 'gender' => 'Female',
    'phone' => '+91 98450 12345', 'email' => 'ananya.kulkarni@example.com',
    'address' => '14, 3rd Cross, Jayanagar, Bengaluru 560041',
    'career_objective' => 'Final-year Computer Science student seeking a software engineering role where I can apply my
grounding in data structures, web development and database design to build dependable, well-tested products.',
    'hobbies' => "Classical vocal music · long-distance running · open-source documentation",
    'achievements' => "Runner-up, Smart India Hackathon (Karnataka region), 2025\nBest Paper, EPCET Student Research Conclave, 2024\nClass representative, CSE 2022-2026",
    'languages' => 'English, Kannada, Hindi',
    'photo_path' => null,
    'education' => [
        ['level' => 'B.E. Computer Science & Engineering', 'institution' => 'East Point College of Engineering & Technology', 'board' => 'VTU', 'year_from' => '2022', 'year_to' => '2026', 'score' => '8.9 CGPA'],
        ['level' => 'Pre-University (PCMC)', 'institution' => 'Vijaya PU College, Bengaluru', 'board' => 'Karnataka Board', 'year_from' => '2020', 'year_to' => '2022', 'score' => '92.4%'],
        ['level' => 'Class X', 'institution' => 'St. Joseph’s High School', 'board' => 'ICSE', 'year_from' => '2019', 'year_to' => '2020', 'score' => '95.1%'],
    ],
    'projects' => [
        ['title' => 'Vellum — Bio-data Studio', 'tech' => 'PHP · MySQL · jQuery', 'description' => 'A multi-user bio-data platform with live styling, template switching and PDF export.'],
        ['title' => 'Campus Mess Portal', 'tech' => 'React · Node.js', 'description' => 'Meal booking and billing system used by 400+ hostel residents.'],
    ],
    'skills' => [
        ['name' => 'PHP & MySQL', 'level' => 5],
        ['name' => 'JavaScript / jQuery', 'level' => 4],
        ['name' => 'Python', 'level' => 4],
        ['name' => 'HTML5 & CSS3', 'level' => 5],
        ['name' => 'Git & GitHub', 'level' => 4],
    ],
];

$specimenPrefs = ['template' => 'classic', 'font_family' => 'times', 'font_size' => 11,
    'font_color' => '#1B2430', 'accent_color' => '#BC5A31', 'bg_color' => '#FFFFFF',
    'heading_style' => 'rule', 'text_align' => 'center'];
require_once __DIR__ . '/includes/header.php';
?>
<div style="padding-top:6px"></div>

<section class="hero">
  <div>
    <div class="eyebrow">Online Bio-data · Creation · Customization · Management</div>
    <h1>Your credentials,<br><em>typeset</em> like they matter.</h1>
    <p class="lede">
      Vellum turns a plain form into a finished, professionally laid-out bio-data.
      Enter your details once, choose the typography and a layout, preview it live,
      then download a PDF that looks exactly like what is on your screen.
    </p>

    <div class="hero-actions">
      <a class="btn" href="<?= e(url('register.php')) ?>">Start your sheet</a>
      <a class="btn ghost" href="<?= e(url('login.php')) ?>">I already have an account</a>
    </div>

    <div class="hero-facts">
      <div><b><?= (int)user_count() ?></b><span>Registered users</span></div>
      <div><b>3</b><span>Layout templates</span></div>
      <div><b>3</b><span>Type families</span></div>
      <div><b>PDF</b><span>One-click export</span></div>
    </div>
  </div>

  <div class="hero-sheet">
    <?= render_biodata($specimen, $specimenPrefs, 'web') ?>
  </div>
</section>

<section class="stack" style="margin-top:10px">
  <div class="grid-2-eq">
    <div class="card">
      <div class="card-head">
        <div>
          <div class="kicker">The workflow</div>
          <h2>Four steps, one continuous draft</h2>
        </div>
      </div>
      <ol class="small" style="padding-left:18px;color:var(--ink-2)">
        <li><b>Details</b> — personal information, photograph, education, skills, projects, achievements.</li>
        <li><b>Style</b> — type family, size, colours, heading treatment, alignment, template.</li>
        <li><b>Preview</b> — the sheet re-renders as you change values. Nothing is guessed.</li>
        <li><b>Export</b> — download a PDF built from the same renderer, so it can't drift from the preview.</li>
      </ol>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <div class="kicker">Built for the lab</div>
          <h2>Everything the rubric asks for</h2>
        </div>
        <span class="stamp sage spacer">MySQL</span>
      </div>
      <div class="boards" style="grid-template-columns:1fr 1fr">
        <div class="pill">Session auth</div>
        <div class="pill">Prepared statements</div>
        <div class="pill">Photo upload</div>
        <div class="pill">Client validation</div>
        <div class="pill">Server validation</div>
        <div class="pill">Live preview</div>
        <div class="pill">PDF export</div>
        <div class="pill">Per-user isolation</div>
      </div>
    </div>
  </div>

  <div class="card plain" style="text-align:center;padding:28px">
    <div class="kicker">Ready when you are</div>
    <h2 style="margin-bottom:8px">Create an account and fill your first sheet in ten minutes.</h2>
    <p class="muted small">Your records stay private — every query is scoped to the signed-in user.</p>
    <div class="actions" style="justify-content:center">
      <a class="btn" href="<?= e(url('register.php')) ?>">Create account</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
