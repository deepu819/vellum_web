<?php
/**
 * VELLUM — Step 1: bio-data details form.
 * Handles: personal details, photograph, education, skills, projects,
 * achievements, hobbies — with client + server validation and a transaction.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$active = 'biodata';
$pageTitle = 'Your details — ' . APP_NAME;
$steps = 1;

/* ---------------------------------------------------------------- *
 |  Load current record                                             |
 * ---------------------------------------------------------------- */
$b = load_biodata((int)$user['id']);
$prefs = get_prefs((int)$user['id']);
$errors = [];

/* ---------------------------------------------------------------- *
 |  Helpers                                                         |
 * ---------------------------------------------------------------- */
function post_rows(string $key): array
{
    $rows = $_POST[$key] ?? [];
    if (!is_array($rows)) {
        return [];
    }
    $out = [];
    foreach ($rows as $row) {
        if (!is_array($row)) { continue; }
        $clean = array_map(fn($v) => is_scalar($v) ? trim((string)$v) : '', $row);
        if (implode('', $clean) !== '') {
            $out[] = $clean;
        }
    }
    return $out;
}

function handle_photo(array $user, array &$errors): ?string
{
    if (empty($_FILES['photo']) || ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES['photo'];

    if ($f['error'] !== UPLOAD_ERR_OK) {
        $errors['photo'] = 'The upload failed (code ' . $f['error'] . '). Try a smaller image.';
        return null;
    }
    if ($f['size'] > PHOTO_MAX_BYTES) {
        $errors['photo'] = 'Photograph must be smaller than 2 MB.';
        return null;
    }
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        $errors['photo'] = 'Upload a JPG, PNG or WEBP image.';
        return null;
    }

    $src = @imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$src) {
        $errors['photo'] = 'That image could not be read. Try another file.';
        return null;
    }

    // Re-encode to a bounded JPEG — strips metadata and guarantees the PDF can embed it.
    $w = imagesx($src);
    $h = imagesy($src);
    if ($w > PHOTO_MAX_W) {
        $nh = (int)round($h * (PHOTO_MAX_W / $w));
        $dst = imagecreatetruecolor(PHOTO_MAX_W, $nh);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, PHOTO_MAX_W, $nh, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, PHOTO_MAX_W, $nh, $w, $h);
        imagedestroy($src);
        $src = $dst;
    }

    if (!is_dir(PHOTO_DIR)) {
        @mkdir(PHOTO_DIR, 0777, true);
    }
    $name = 'u' . (int)$user['id'] . '-' . bin2hex(random_bytes(6)) . '.jpg';
    $path = PHOTO_DIR . '/' . $name;
    if (!imagejpeg($src, $path, 90)) {
        $errors['photo'] = 'Could not save the photograph. Check folder permissions on uploads/photos.';
        imagedestroy($src);
        return null;
    }
    imagedestroy($src);

    return PHOTO_URL . '/' . $name;
}

/* ---------------------------------------------------------------- *
 |  POST                                                            |
 * ---------------------------------------------------------------- */
if (is_post()) {
    csrf_verify();

    $in = [
        'full_name'        => trim((string)post('full_name')),
        'dob'              => trim((string)post('dob')),
        'gender'           => trim((string)post('gender')),
        'phone'            => trim((string)post('phone')),
        'email'            => trim((string)post('email')),
        'address'          => trim((string)post('address')),
        'career_objective' => trim((string)post('career_objective')),
        'hobbies'          => trim((string)post('hobbies')),
        'achievements'     => trim((string)post('achievements')),
        'languages'        => trim((string)post('languages')),
    ];

    if ($in['full_name'] === '' || mb_strlen($in['full_name']) < 3) {
        $errors['full_name'] = 'Your full name is required.';
    }
    if ($in['dob'] === '' || !strtotime($in['dob']) || strtotime($in['dob']) > time()) {
        $errors['dob'] = 'Enter a valid date of birth.';
    }
    if (!in_array($in['gender'], ['Female', 'Male', 'Other', 'Prefer not to say'], true)) {
        $errors['gender'] = 'Select a gender option.';
    }
    if (!preg_match('/^[0-9+\-\s()]{10,15}$/', $in['phone'])) {
        $errors['phone'] = 'Enter a phone number with 10–15 digits.';
    }
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (mb_strlen($in['address']) < 10) {
        $errors['address'] = 'Give a full postal address (at least 10 characters).';
    }
    if (mb_strlen($in['career_objective']) < 40) {
        $errors['career_objective'] = 'Write at least 40 characters — it is the first thing a recruiter reads.';
    }

    $education = post_rows('education');
    $skills    = post_rows('skills');
    $projects  = post_rows('projects');

    if (!$education) {
        $errors['education'] = 'Add at least one educational qualification.';
    }
    if (!$skills) {
        $errors['skills'] = 'Add at least one technical skill.';
    }

    $newPhoto = handle_photo($user, $errors);

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $existingId = $b['id'];
            $photoPath = $newPhoto ?: $b['photo_path'];

            if ($existingId) {
                $st = $pdo->prepare('UPDATE biodata SET full_name=?, dob=?, gender=?, phone=?, email=?, address=?, career_objective=?, hobbies=?, achievements=?, languages=?, photo_path=?, updated_at=? WHERE id=? AND user_id=?');
                $st->execute([
                    $in['full_name'], $in['dob'], $in['gender'], $in['phone'], $in['email'],
                    $in['address'], $in['career_objective'], $in['hobbies'], $in['achievements'],
                    $in['languages'], $photoPath, now(), $existingId, $user['id'],
                ]);
                $bid = (int)$existingId;
            } else {
                $st = $pdo->prepare('INSERT INTO biodata (user_id, full_name, dob, gender, phone, email, address, career_objective, hobbies, achievements, languages, photo_path, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $st->execute([
                    $user['id'], $in['full_name'], $in['dob'], $in['gender'], $in['phone'], $in['email'],
                    $in['address'], $in['career_objective'], $in['hobbies'], $in['achievements'],
                    $in['languages'], $photoPath, now(), now(),
                ]);
                $bid = (int)$pdo->lastInsertId();
            }

            // Replace child rows — simplest correct model for repeatable fields.
            $pdo->prepare('DELETE FROM education WHERE biodata_id = ?')->execute([$bid]);
            $pdo->prepare('DELETE FROM skills WHERE biodata_id = ?')->execute([$bid]);
            $pdo->prepare('DELETE FROM projects WHERE biodata_id = ?')->execute([$bid]);

            $ins = $pdo->prepare('INSERT INTO education (biodata_id, level, institution, board, year_from, year_to, score, sort_order) VALUES (?,?,?,?,?,?,?,?)');
            foreach (array_values($education) as $i => $row) {
                $ins->execute([
                    $bid, $row['level'] ?? '', $row['institution'] ?? '', $row['board'] ?? '',
                    $row['year_from'] ?? '', $row['year_to'] ?? '', $row['score'] ?? '', $i,
                ]);
            }

            $ins = $pdo->prepare('INSERT INTO skills (biodata_id, name, level, sort_order) VALUES (?,?,?,?)');
            foreach (array_values($skills) as $i => $row) {
                $ins->execute([$bid, $row['name'] ?? '', max(1, min(5, (int)($row['level'] ?? 3))), $i]);
            }

            $ins = $pdo->prepare('INSERT INTO projects (biodata_id, title, tech, description, sort_order) VALUES (?,?,?,?,?)');
            foreach (array_values($projects) as $i => $row) {
                $ins->execute([$bid, $row['title'] ?? '', $row['tech'] ?? '', $row['description'] ?? '', $i]);
            }

            $pdo->commit();

            if ($newPhoto && $b['photo_path'] && is_file(dirname(__DIR__) . '/' . $b['photo_path'])) {
                @unlink(dirname(__DIR__) . '/' . $b['photo_path']);
            }

            flash('ok', 'Details saved. Next: choose how your bio-data should look.');
            redirect('customize.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors['general'] = 'Could not save: ' . $e->getMessage();
        }
    } else {
        // keep what the user typed so nothing is lost
        $b = array_merge($b, $in);
        $b['education'] = $education;
        $b['skills'] = $skills;
        $b['projects'] = $projects;
        flash('error', 'Please fix the highlighted fields — your work is still here.');
    }
}

if (!$b['education']) {
    $b['education'] = [['level' => '', 'institution' => '', 'board' => '', 'year_from' => '', 'year_to' => '', 'score' => '']];
}
if (!$b['skills']) {
    $b['skills'] = [['name' => '', 'level' => 3]];
}
if (!$b['projects']) {
    $b['projects'] = [['title' => '', 'tech' => '', 'description' => '']];
}

$pct = completeness($b);
$initials = initials((string)$b['full_name']);
require_once __DIR__ . '/includes/header.php';
?>
<?= steps_ticket(1) ?>

<form method="post" enctype="multipart/form-data" data-validate novalidate action="<?= e(url('biodata.php')) ?>">
<?= csrf_field() ?>

<div class="grid-2">
  <div>
    <?php if (!empty($errors['general'])): ?>
      <div class="flash error"><span class="ico">!!</span><span><?= e($errors['general']) ?></span></div>
    <?php endif; ?>

    <div class="card">
      <div class="card-head">
        <div>
          <div class="kicker">Section 01</div>
          <h2>Identity &amp; contact</h2>
        </div>
        <span class="stamp muted spacer">Required</span>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="full_name">Full name</label>
          <input type="text" id="full_name" name="full_name" value="<?= e($b['full_name']) ?>"
                 data-rule="name" data-weight="3" required maxlength="60">
          <div class="err-msg <?= isset($errors['full_name']) ? 'show' : '' ?>"><?= e($errors['full_name'] ?? '') ?></div>
        </div>
        <div class="field">
          <label for="dob">Date of birth</label>
          <input type="date" id="dob" name="dob" value="<?= e($b['dob']) ?>" data-weight="2" required>
          <div class="err-msg <?= isset($errors['dob']) ? 'show' : '' ?>"><?= e($errors['dob'] ?? '') ?></div>
        </div>
      </div>

      <div class="field">
        <label>Gender</label>
        <div class="checks">
          <?php foreach (['Female', 'Male', 'Other', 'Prefer not to say'] as $g): ?>
            <label class="radio-tile">
              <input type="radio" name="gender" value="<?= e($g) ?>" data-weight="2"
                     <?= $b['gender'] === $g ? 'checked' : '' ?> required>
              <span><?= e($g) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="err-msg <?= isset($errors['gender']) ? 'show' : '' ?>"><?= e($errors['gender'] ?? '') ?></div>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="phone">Contact number</label>
          <input type="tel" id="phone" name="phone" value="<?= e($b['phone']) ?>"
                 data-rule="phone" data-weight="2" required maxlength="15" placeholder="+91 98450 12345">
          <div class="err-msg <?= isset($errors['phone']) ? 'show' : '' ?>"><?= e($errors['phone'] ?? '') ?></div>
        </div>
        <div class="field">
          <label for="email">Email address</label>
          <input type="email" id="email" name="email" value="<?= e($b['email']) ?>"
                 data-rule="email" data-weight="2" required>
          <div class="err-msg <?= isset($errors['email']) ? 'show' : '' ?>"><?= e($errors['email'] ?? '') ?></div>
        </div>
      </div>

      <div class="field">
        <label for="address">Postal address</label>
        <textarea id="address" name="address" rows="3" data-weight="2" required
                  placeholder="House / street, area, city, PIN"><?= e($b['address']) ?></textarea>
        <div class="err-msg <?= isset($errors['address']) ? 'show' : '' ?>"><?= e($errors['address'] ?? '') ?></div>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <div class="kicker">Section 02</div>
          <h2>Photograph</h2>
        </div>
        <span class="stamp muted spacer">JPG · PNG · WEBP</span>
      </div>

      <div style="display:flex;gap:18px;align-items:flex-start;flex-wrap:wrap">
        <div style="flex:none">
          <img data-photo-preview
               src="<?= $b['photo_path'] ? e(url($b['photo_path'])) : '' ?>"
               alt="Photograph preview"
               style="width:104px;height:112px;object-fit:cover;border:1px solid var(--rule);border-radius:2px;background:#fff;<?= $b['photo_path'] ? '' : 'display:none' ?>">
          <?php if (!$b['photo_path']): ?>
            <div class="bd-photo bd-photo--empty" style="width:104px;height:112px;font-size:32px"
                 aria-hidden="true"><?= e($initials) ?></div>
          <?php endif; ?>
        </div>
        <div style="flex:1;min-width:220px">
          <div class="field">
            <label for="photo">Upload a photograph</label>
            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" data-photo>
            <div class="hint">Square-cropped looks best. Max 2 MB; resized to <?= (int)PHOTO_MAX_W ?>px wide on save.</div>
            <div class="err-msg <?= isset($errors['photo']) ? 'show' : '' ?>"><?= e($errors['photo'] ?? '') ?></div>
            <div class="mono small muted" data-photo-name style="margin-top:6px"></div>
          </div>
          <?php if ($b['photo_path']): ?>
            <p class="small muted" style="margin:0">Current photograph is stored at <span class="mono"><?= e($b['photo_path']) ?></span>. Uploading a new file replaces it.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <div class="kicker">Section 03</div>
          <h2>Educational qualifications</h2>
        </div>
        <span class="mono small muted spacer" data-count="education"></span>
      </div>

      <div class="repeat" data-repeat="education" data-weight-row="4">
        <?php foreach ($b['education'] as $i => $ed): ?>
          <div class="rrow">
            <div class="rrow-head">
              <span class="idx">#<?= $i + 1 ?></span>
              <button type="button" class="remove" data-remove>Remove</button>
            </div>
            <div class="field-row">
              <div class="field">
                <label>Qualification</label>
                <input type="text" name="education[<?= $i ?>][level]" value="<?= e($ed['level'] ?? '') ?>"
                       placeholder="B.E. Computer Science" maxlength="80">
              </div>
              <div class="field">
                <label>Institution</label>
                <input type="text" name="education[<?= $i ?>][institution]" value="<?= e($ed['institution'] ?? '') ?>"
                       placeholder="College / school name" maxlength="120">
              </div>
            </div>
            <div class="field-row-3">
              <div class="field">
                <label>Board / University</label>
                <input type="text" name="education[<?= $i ?>][board]" value="<?= e($ed['board'] ?? '') ?>" maxlength="80">
              </div>
              <div class="field">
                <label>Years</label>
                <div style="display:flex;gap:6px">
                  <input type="text" name="education[<?= $i ?>][year_from]" value="<?= e($ed['year_from'] ?? '') ?>" placeholder="2022" maxlength="9" style="width:50%">
                  <input type="text" name="education[<?= $i ?>][year_to]" value="<?= e($ed['year_to'] ?? '') ?>" placeholder="2026" maxlength="9" style="width:50%">
                </div>
              </div>
              <div class="field">
                <label>Score</label>
                <input type="text" name="education[<?= $i ?>][score]" value="<?= e($ed['score'] ?? '') ?>" placeholder="8.9 CGPA / 92%" maxlength="24">
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="actions">
        <button type="button" class="btn ghost sm" data-add="education">+ Add qualification</button>
        <?php if (!empty($errors['education'])): ?><span class="err-msg show"><?= e($errors['education']) ?></span><?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <div class="kicker">Section 04</div>
          <h2>Technical skills</h2>
        </div>
        <span class="mono small muted spacer" data-count="skills"></span>
      </div>

      <div class="repeat" data-repeat="skills" data-weight-row="4">
        <?php foreach ($b['skills'] as $i => $sk): ?>
          <div class="rrow">
            <div class="rrow-head">
              <span class="idx">#<?= $i + 1 ?></span>
              <button type="button" class="remove" data-remove>Remove</button>
            </div>
            <div class="field-row">
              <div class="field">
                <label>Skill</label>
                <input type="text" name="skills[<?= $i ?>][name]" value="<?= e($sk['name'] ?? '') ?>"
                       placeholder="PHP &amp; MySQL" maxlength="48">
              </div>
              <div class="field">
                <label>Proficiency</label>
                <select name="skills[<?= $i ?>][level]">
                  <?php foreach ([1 => '1 — Beginner', 2 => '2 — Learning', 3 => '3 — Comfortable', 4 => '4 — Strong', 5 => '5 — Expert'] as $lv => $label): ?>
                    <option value="<?= $lv ?>" <?= (int)($sk['level'] ?? 3) === $lv ? 'selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="actions">
        <button type="button" class="btn ghost sm" data-add="skills">+ Add skill</button>
        <?php if (!empty($errors['skills'])): ?><span class="err-msg show"><?= e($errors['skills']) ?></span><?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <div class="kicker">Section 05</div>
          <h2>Projects</h2>
        </div>
        <span class="mono small muted spacer" data-count="projects"></span>
      </div>

      <div class="repeat" data-repeat="projects" data-weight-row="3">
        <?php foreach ($b['projects'] as $i => $pr): ?>
          <div class="rrow">
            <div class="rrow-head">
              <span class="idx">#<?= $i + 1 ?></span>
              <button type="button" class="remove" data-remove>Remove</button>
            </div>
            <div class="field-row">
              <div class="field">
                <label>Project title</label>
                <input type="text" name="projects[<?= $i ?>][title]" value="<?= e($pr['title'] ?? '') ?>" maxlength="90">
              </div>
              <div class="field">
                <label>Technology used</label>
                <input type="text" name="projects[<?= $i ?>][tech]" value="<?= e($pr['tech'] ?? '') ?>"
                       placeholder="PHP · MySQL · jQuery" maxlength="80">
              </div>
            </div>
            <div class="field">
              <label>What it does</label>
              <textarea name="projects[<?= $i ?>][description]" rows="2" maxlength="400"><?= e($pr['description'] ?? '') ?></textarea>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="actions">
        <button type="button" class="btn ghost sm" data-add="projects">+ Add project</button>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <div class="kicker">Section 06</div>
          <h2>Objective, achievements &amp; interests</h2>
        </div>
      </div>

      <div class="field">
        <label for="career_objective">Career objective</label>
        <textarea id="career_objective" name="career_objective" rows="4" data-weight="3" required
                  maxlength="600"><?= e($b['career_objective']) ?></textarea>
        <div class="hint">Two or three sentences: who you are, what you want, what you bring.</div>
        <div class="err-msg <?= isset($errors['career_objective']) ? 'show' : '' ?>"><?= e($errors['career_objective'] ?? '') ?></div>
      </div>

      <div class="field">
        <label for="achievements">Achievements <span class="muted">— one per line</span></label>
        <textarea id="achievements" name="achievements" rows="3" data-weight="2"
                  placeholder="Runner-up, Smart India Hackathon 2025"><?= e($b['achievements']) ?></textarea>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="hobbies">Hobbies &amp; interests</label>
          <textarea id="hobbies" name="hobbies" rows="2" data-weight="1"><?= e($b['hobbies']) ?></textarea>
        </div>
        <div class="field">
          <label for="languages">Languages known</label>
          <input type="text" id="languages" name="languages" value="<?= e($b['languages']) ?>"
                 data-weight="1" placeholder="English, Kannada, Hindi" maxlength="90">
        </div>
      </div>
    </div>

    <div class="actions" style="margin-bottom:10px">
      <button class="btn" type="submit">Save &amp; continue to style</button>
      <a class="btn ghost" href="<?= e(url('preview.php')) ?>">Preview without saving</a>
      <span class="spacer"></span>
      <span class="mono small muted">Stored in MySQL · row per user</span>
    </div>
  </div>

  <!-- right rail -->
  <aside class="stack" style="position:sticky;top:18px">
    <div class="card plain">
      <div class="card-head" style="margin-bottom:10px">
        <div>
          <div class="kicker">Right now</div>
          <h2 style="font-size:17px">Sheet strength</h2>
        </div>
      </div>
      <div class="meter" data-completeness>
        <div class="meter-ticks"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
        <div class="meter-label"><span data-pct><?= $pct ?>%</span><b data-verdict>—</b></div>
      </div>
      <p class="small muted" style="margin:10px 0 0"><?= e(completeness_hint($b)) ?></p>
      <script>document.addEventListener('DOMContentLoaded',function(){});</script>
    </div>

    <div class="card plain">
      <div class="kicker">Writing tips</div>
      <ul class="small" style="padding-left:16px;color:var(--ink-2);margin:8px 0 0">
        <li>Lead each project line with a verb: <i>built, designed, automated</i>.</li>
        <li>Quantify: “used by 400+ residents” beats “used by many”.</li>
        <li>Keep the objective under 60 words.</li>
        <li>Scores: use one format throughout — CGPA or percentage.</li>
      </ul>
    </div>

    <div class="card plain">
      <div class="kicker">CGPA helper</div>
      <div style="display:grid;gap:6px;margin-top:8px">
        <input type="text" data-cgpa placeholder="Sem 1 SGPA" inputmode="decimal">
        <input type="text" data-cgpa placeholder="Sem 2 SGPA" inputmode="decimal">
        <input type="text" data-cgpa placeholder="Sem 3 SGPA" inputmode="decimal">
        <input type="text" data-cgpa placeholder="Sem 4 SGPA" inputmode="decimal">
      </div>
      <div class="mono small" id="cgpa-out" style="margin-top:8px;color:var(--terra-dk)">—</div>
      <div class="hint" style="margin-top:4px">Average SGPA, converted at ×9.5 for reference only.</div>
    </div>
  </aside>
</div>
</form>

<!-- row prototypes (cloned by assets/js/vellum.js) -->
<template id="tpl-education">
  <div class="rrow">
    <div class="rrow-head"><span class="idx">#1</span><button type="button" class="remove" data-remove>Remove</button></div>
    <div class="field-row">
      <div class="field"><label>Qualification</label><input type="text" name="education[__i__][level]" placeholder="B.E. Computer Science" maxlength="80"></div>
      <div class="field"><label>Institution</label><input type="text" name="education[__i__][institution]" placeholder="College / school name" maxlength="120"></div>
    </div>
    <div class="field-row-3">
      <div class="field"><label>Board / University</label><input type="text" name="education[__i__][board]" maxlength="80"></div>
      <div class="field"><label>Years</label>
        <div style="display:flex;gap:6px">
          <input type="text" name="education[__i__][year_from]" placeholder="2022" maxlength="9" style="width:50%">
          <input type="text" name="education[__i__][year_to]" placeholder="2026" maxlength="9" style="width:50%">
        </div>
      </div>
      <div class="field"><label>Score</label><input type="text" name="education[__i__][score]" placeholder="8.9 CGPA / 92%" maxlength="24"></div>
    </div>
  </div>
</template>

<template id="tpl-skills">
  <div class="rrow">
    <div class="rrow-head"><span class="idx">#1</span><button type="button" class="remove" data-remove>Remove</button></div>
    <div class="field-row">
      <div class="field"><label>Skill</label><input type="text" name="skills[__i__][name]" placeholder="PHP &amp; MySQL" maxlength="48"></div>
      <div class="field"><label>Proficiency</label>
        <select name="skills[__i__][level]">
          <option value="1">1 — Beginner</option>
          <option value="2">2 — Learning</option>
          <option value="3" selected>3 — Comfortable</option>
          <option value="4">4 — Strong</option>
          <option value="5">5 — Expert</option>
        </select>
      </div>
    </div>
  </div>
</template>

<template id="tpl-projects">
  <div class="rrow">
    <div class="rrow-head"><span class="idx">#1</span><button type="button" class="remove" data-remove>Remove</button></div>
    <div class="field-row">
      <div class="field"><label>Project title</label><input type="text" name="projects[__i__][title]" maxlength="90"></div>
      <div class="field"><label>Technology used</label><input type="text" name="projects[__i__][tech]" placeholder="PHP · MySQL · jQuery" maxlength="80"></div>
    </div>
    <div class="field"><label>What it does</label><textarea name="projects[__i__][description]" rows="2" maxlength="400"></textarea></div>
  </div>
</template>

<?php require __DIR__ . '/includes/footer.php'; ?>
