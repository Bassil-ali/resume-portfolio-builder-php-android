<?php
// Day 11: Education page — manage the qualifications shown on the
// resume and public profile. Each entry has a degree level, field of
// study, institution, location, start/end year (or "currently
// studying"), an optional grade and notes. The list lives in the
// session and is synced back into the resume draft's education text
// (current studies first, then newest first), so resume.php,
// profile.php, export.php and ai.php all see the same education.
// No database and no secrets, so it works on a plain PHP host or in
// an Android WebView wrapper.
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$degreeLevels = ['Certificate', 'Diploma', "Bachelor's", "Master's", 'PhD', 'Course', 'Other'];

if (!isset($_SESSION['education_list']) || !is_array($_SESSION['education_list'])) {
    $_SESSION['education_list'] = [];
}

// Current studies first, then newest end year first, then newest start.
function sortEducation(array $entries): array
{
    usort($entries, static function (array $a, array $b): int {
        $endA = $a['current'] ? PHP_INT_MAX : (int) $a['end_year'];
        $endB = $b['current'] ? PHP_INT_MAX : (int) $b['end_year'];
        return [$endB, (int) $b['start_year']] <=> [$endA, (int) $a['start_year']];
    });
    return $entries;
}

function educationHeading(array $entry): string
{
    $period = $entry['start_year'] . ' – '
        . ($entry['current'] ? 'Present' : $entry['end_year']);
    $heading = $entry['degree'] . ' in ' . $entry['field']
        . ' — ' . $entry['institution'] . ' (' . $period . ')';
    if ($entry['location'] !== '') {
        $heading .= ', ' . $entry['location'];
    }
    if ($entry['grade'] !== '') {
        $heading .= ' · ' . $entry['grade'];
    }
    return $heading;
}

// Keep the resume draft's free-text education in step with this list,
// without touching the other resume fields.
function syncResumeEducation(): void
{
    $blocks = [];
    foreach (sortEducation($_SESSION['education_list']) as $entry) {
        $heading = educationHeading($entry);
        $blocks[] = $entry['description'] !== ''
            ? $heading . "\n" . $entry['description']
            : $heading;
    }
    if (!isset($_SESSION['resume']) || !is_array($_SESSION['resume'])) {
        $_SESSION['resume'] = [];
    }
    $_SESSION['resume']['education'] = implode("\n\n", $blocks);
}

function validYear(string $year): bool
{
    return preg_match('/^\d{4}$/', $year) === 1
        && (int) $year >= 1950 && (int) $year <= 2100;
}

$message = '';
$error = '';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (string) ($_POST['id'] ?? '');
        $_SESSION['education_list'] = array_values(array_filter(
            $_SESSION['education_list'],
            static fn (array $entry): bool => $entry['id'] !== $id
        ));
        syncResumeEducation();
        $message = 'Education entry deleted.';
    } else {
        $degree = (string) ($_POST['degree'] ?? "Bachelor's");
        $field = trim((string) ($_POST['field'] ?? ''));
        $institution = trim((string) ($_POST['institution'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $startYear = trim((string) ($_POST['start_year'] ?? ''));
        $current = isset($_POST['current']);
        $endYear = $current ? '' : trim((string) ($_POST['end_year'] ?? ''));
        $grade = trim((string) ($_POST['grade'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $id = trim((string) ($_POST['id'] ?? ''));

        if (!in_array($degree, $degreeLevels, true)) {
            $degree = 'Other';
        }

        if ($field === '' || $institution === '') {
            $error = 'Give the field of study and the institution.';
        } elseif (mb_strlen($field) > 100 || mb_strlen($institution) > 100
            || mb_strlen($location) > 100 || mb_strlen($grade) > 50) {
            $error = 'Field, institution and location must be 100 characters '
                . 'or less, and grade 50 or less.';
        } elseif (!validYear($startYear)) {
            $error = 'Enter the year you started (e.g. 2015).';
        } elseif (!$current && !validYear($endYear)) {
            $error = 'Enter the graduation year, or tick "Currently studying".';
        } elseif (!$current && (int) $endYear < (int) $startYear) {
            $error = 'The graduation year cannot be before the start year.';
        } elseif (mb_strlen($description) > 2000) {
            $error = 'Notes must be 2,000 characters or less.';
        } elseif ($id === '' && count($_SESSION['education_list']) >= 20) {
            $error = 'You can save up to 20 education entries.';
        } else {
            $record = [
                'id' => $id !== '' ? $id : bin2hex(random_bytes(6)),
                'degree' => $degree,
                'field' => $field,
                'institution' => $institution,
                'location' => $location,
                'start_year' => $startYear,
                'end_year' => $endYear,
                'current' => $current,
                'grade' => $grade,
                'description' => $description,
            ];
            $found = false;
            foreach ($_SESSION['education_list'] as $index => $entry) {
                if ($entry['id'] === $record['id']) {
                    $_SESSION['education_list'][$index] = $record;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $_SESSION['education_list'][] = $record;
            }
            syncResumeEducation();
            $message = $found ? 'Education entry updated.' : 'Education entry added.';
        }
    }
}

$editId = trim((string) ($_GET['edit'] ?? ''));
if ($editId !== '') {
    foreach ($_SESSION['education_list'] as $entry) {
        if ($entry['id'] === $editId) {
            $editing = $entry;
            break;
        }
    }
}

$query = trim((string) ($_GET['q'] ?? ''));
$entries = sortEducation($_SESSION['education_list']);
if ($query !== '') {
    $needle = mb_strtolower($query);
    $entries = array_values(array_filter($entries, static function (array $entry) use ($needle): bool {
        $haystack = $entry['degree'] . ' ' . $entry['field'] . ' '
            . $entry['institution'] . ' ' . $entry['location'];
        return str_contains(mb_strtolower($haystack), $needle);
    }));
}

$studyingCount = count(array_filter(
    $_SESSION['education_list'],
    static fn (array $entry): bool => $entry['current']
));

$settings = isset($_SESSION['settings']) && is_array($_SESSION['settings'])
    ? $_SESSION['settings'] : [];
$isLight = ($settings['theme'] ?? 'dark') === 'light';
$isArabic = ($settings['language'] ?? 'en') === 'ar';
$form = $editing ?? [
    'id' => '', 'degree' => "Bachelor's", 'field' => '', 'institution' => '',
    'location' => '', 'start_year' => '', 'end_year' => '', 'current' => false,
    'grade' => '', 'description' => '',
];
?>
<!doctype html>
<html lang="<?= $isArabic ? 'ar' : 'en' ?>" dir="<?= $isArabic ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Education — Resume &amp; Portfolio Builder</title>
<style>
  *{box-sizing:border-box}
  body{font-family:system-ui,sans-serif;margin:0;
       background:<?= $isLight ? '#f1f5f9' : '#0f172a' ?>;
       color:<?= $isLight ? '#111827' : '#fff' ?>}
  main{max-width:720px;margin:auto;padding:32px 20px 56px}
  a{color:<?= $isLight ? '#1d4ed8' : '#93c5fd' ?>}
  .panel{background:<?= $isLight ? '#fff' : '#1e293b' ?>;border-radius:16px;
         padding:20px;margin-bottom:20px}
  .panel h2{margin-top:0;font-size:1.15rem}
  label{display:block;font-weight:700;margin:16px 0 6px}
  label.check{display:flex;align-items:center;gap:8px;font-weight:600}
  input[type=text],input[type=number],select,textarea{width:100%;padding:12px;
    border:1px solid #cbd5e1;border-radius:10px;font:inherit}
  .row{display:flex;gap:12px}
  .row>div{flex:1}
  .btn{margin-top:16px;width:100%;padding:14px;border:0;border-radius:12px;
       background:#2563eb;color:#fff;font:inherit;font-weight:700;cursor:pointer}
  .small{width:auto;margin:8px 8px 0 0;padding:8px 14px;font-size:.9rem;
         text-decoration:none;display:inline-block}
  .small.secondary{background:transparent;border:2px solid #64748b;
                   color:<?= $isLight ? '#334155' : '#cbd5e1' ?>}
  .small.danger{background:#dc2626}
  .ok{color:<?= $isLight ? '#166534' : '#86efac' ?>;font-weight:700}
  .err{color:<?= $isLight ? '#b91c1c' : '#fca5a5' ?>;font-weight:700}
  .hint{color:<?= $isLight ? '#64748b' : '#94a3b8' ?>;font-size:.9rem}
  .entry{padding:12px 0;border-bottom:1px solid <?= $isLight ? '#e2e8f0' : '#334155' ?>}
  .entry:last-child{border-bottom:0}
  .entry h4{margin:0 0 4px;font-size:1rem}
  .badge{display:inline-block;background:#14532d;color:#bbf7d0;border-radius:999px;
         padding:2px 10px;font-size:.8rem;font-weight:700}
  pre{white-space:pre-wrap;font:inherit;margin:8px 0 0}
  form.inline{display:inline}
</style>
</head>
<body>
<main>
  <p><a href="index.php">&larr; Home</a> · <a href="resume.php">Resume</a> ·
     <a href="experience.php">Experience</a> · <a href="skills.php">Skills</a> ·
     <a href="profile.php">Public profile</a></p>
  <h1>Education</h1>
  <p class="hint"><?= count($_SESSION['education_list']) ?> qualification(s) saved<?php
     if ($studyingCount > 0): ?> · <?= $studyingCount ?> in progress<?php endif; ?>.
     Entries sync to your resume draft, current studies first.</p>
  <?php if ($message !== ''): ?><p class="ok"><?= e($message) ?></p><?php endif; ?>
  <?php if ($error !== ''): ?><p class="err"><?= e($error) ?></p><?php endif; ?>

  <section class="panel">
    <h2><?= $editing ? 'Edit qualification' : 'Add a qualification' ?></h2>
    <form method="post">
      <input type="hidden" name="id" value="<?= e($form['id']) ?>">
      <div class="row">
        <div>
          <label for="degree">Degree level</label>
          <select id="degree" name="degree">
            <?php foreach ($degreeLevels as $level): ?>
              <option value="<?= e($level) ?>"
                <?= $form['degree'] === $level ? 'selected' : '' ?>>
                <?= e($level) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="field">Field of study *</label>
          <input type="text" id="field" name="field" maxlength="100" required
                 value="<?= e($form['field']) ?>"
                 placeholder="e.g. Computer Science">
        </div>
      </div>
      <label for="institution">Institution *</label>
      <input type="text" id="institution" name="institution" maxlength="100" required
             value="<?= e($form['institution']) ?>"
             placeholder="e.g. University of Science and Technology">
      <label for="location">Location</label>
      <input type="text" id="location" name="location" maxlength="100"
             value="<?= e($form['location']) ?>"
             placeholder="e.g. Omdurman, Sudan (or Online)">
      <div class="row">
        <div>
          <label for="start_year">Start year *</label>
          <input type="number" id="start_year" name="start_year"
                 min="1950" max="2100" required
                 value="<?= e($form['start_year']) ?>" placeholder="2015">
        </div>
        <div>
          <label for="end_year">Graduation year</label>
          <input type="number" id="end_year" name="end_year"
                 min="1950" max="2100"
                 value="<?= e($form['end_year']) ?>" placeholder="2019">
        </div>
        <div>
          <label for="grade">Grade / GPA</label>
          <input type="text" id="grade" name="grade" maxlength="50"
                 value="<?= e($form['grade']) ?>"
                 placeholder="e.g. First class">
        </div>
      </div>
      <label class="check">
        <input type="checkbox" name="current" value="1"
               <?= $form['current'] ? 'checked' : '' ?>>
        Currently studying (ignore the graduation year)
      </label>
      <label for="description">Notes</label>
      <textarea id="description" name="description" rows="4" maxlength="2000"
                placeholder="Relevant courses, thesis, honours — one per line."><?= e($form['description']) ?></textarea>
      <button class="btn" type="submit">
        <?= $editing ? 'Save changes' : 'Add qualification' ?>
      </button>
      <?php if ($editing): ?>
        <p><a href="education.php">Cancel editing</a></p>
      <?php endif; ?>
    </form>
  </section>

  <section class="panel">
    <h2>Your qualifications</h2>
    <form method="get">
      <label for="q">Search</label>
      <input type="text" id="q" name="q" value="<?= e($query) ?>"
             placeholder="Search degree, field, institution or location">
      <button class="btn small" type="submit">Search</button>
      <?php if ($query !== ''): ?><a href="education.php">Clear</a><?php endif; ?>
    </form>

    <?php if ($entries === []): ?>
      <p class="hint"><?= $query !== ''
          ? 'No qualifications match your search.'
          : 'No qualifications yet — add your degree above.' ?></p>
    <?php endif; ?>

    <?php foreach ($entries as $entry): ?>
      <article class="entry">
        <h4><?= e($entry['degree']) ?> in <?= e($entry['field']) ?>
          <?php if ($entry['current']): ?><span class="badge">Studying</span><?php endif; ?>
        </h4>
        <p class="hint"><?= e($entry['institution']) ?> ·
          <?= e($entry['start_year']) ?> –
          <?= $entry['current'] ? 'Present' : e($entry['end_year']) ?><?php
          if ($entry['location'] !== ''): ?> · <?= e($entry['location']) ?><?php endif; ?><?php
          if ($entry['grade'] !== ''): ?> · <?= e($entry['grade']) ?><?php endif; ?></p>
        <?php if ($entry['description'] !== ''): ?>
          <pre><?= e($entry['description']) ?></pre>
        <?php endif; ?>
        <a class="btn small secondary"
           href="education.php?edit=<?= e($entry['id']) ?>">Edit</a>
        <form class="inline" method="post"
              onsubmit="return confirm('Delete this qualification?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= e($entry['id']) ?>">
          <button class="btn small danger" type="submit">Delete</button>
        </form>
      </article>
    <?php endforeach; ?>
  </section>
</main>
</body>
</html>
