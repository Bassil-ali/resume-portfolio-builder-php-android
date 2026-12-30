<?php
// Day 10: Experience page — manage the work-history entries shown on the
// resume and public profile. Each role has a title, company, location,
// start/end month (or "current role") and achievement lines. The list
// lives in the session and is synced back into the resume draft's
// experience text (current role first, then newest first), so
// resume.php, profile.php, export.php and ai.php all see the same
// history. No database and no secrets, so it works on a plain PHP host
// or in an Android WebView wrapper.
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['experience_list']) || !is_array($_SESSION['experience_list'])) {
    $_SESSION['experience_list'] = [];
}

// Current roles first, then newest start date first.
function sortExperience(array $roles): array
{
    usort($roles, static function (array $a, array $b): int {
        return [!$a['current'], $b['start']] <=> [!$b['current'], $a['start']];
    });
    return $roles;
}

// Keep the resume draft's free-text experience in step with this list,
// without touching the other resume fields.
function syncResumeExperience(): void
{
    $blocks = [];
    foreach (sortExperience($_SESSION['experience_list']) as $role) {
        $period = formatMonth($role['start']) . ' – '
            . ($role['current'] ? 'Present' : formatMonth($role['end']));
        $heading = $role['title'] . ' — ' . $role['company'] . ' (' . $period . ')';
        if ($role['location'] !== '') {
            $heading .= ', ' . $role['location'];
        }
        $blocks[] = $role['description'] !== ''
            ? $heading . "\n" . $role['description']
            : $heading;
    }
    if (!isset($_SESSION['resume']) || !is_array($_SESSION['resume'])) {
        $_SESSION['resume'] = [];
    }
    $_SESSION['resume']['experience'] = implode("\n\n", $blocks);
}

function formatMonth(string $month): string
{
    $date = DateTimeImmutable::createFromFormat('Y-m', $month);
    return $date === false ? $month : $date->format('M Y');
}

function validMonth(string $month): bool
{
    $date = DateTimeImmutable::createFromFormat('Y-m', $month);
    return $date !== false && $date->format('Y-m') === $month;
}

// Whole months between a start month and an end month, inclusive.
function roleMonths(array $role): int
{
    $start = DateTimeImmutable::createFromFormat('Y-m', $role['start']);
    $end = $role['current']
        ? new DateTimeImmutable('first day of this month')
        : DateTimeImmutable::createFromFormat('Y-m', $role['end']);
    if ($start === false || $end === false || $end < $start) {
        return 0;
    }
    $diff = $start->diff($end);
    return $diff->y * 12 + $diff->m + 1;
}

$message = '';
$error = '';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (string) ($_POST['id'] ?? '');
        $_SESSION['experience_list'] = array_values(array_filter(
            $_SESSION['experience_list'],
            static fn (array $r): bool => $r['id'] !== $id
        ));
        syncResumeExperience();
        $message = 'Role deleted.';
    } else {
        $title = trim((string) ($_POST['title'] ?? ''));
        $company = trim((string) ($_POST['company'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $start = trim((string) ($_POST['start'] ?? ''));
        $current = isset($_POST['current']);
        $end = $current ? '' : trim((string) ($_POST['end'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $id = trim((string) ($_POST['id'] ?? ''));

        if ($title === '' || $company === '') {
            $error = 'Give the role a job title and a company.';
        } elseif (mb_strlen($title) > 100 || mb_strlen($company) > 100
            || mb_strlen($location) > 100) {
            $error = 'Title, company and location must be 100 characters or less.';
        } elseif (!validMonth($start)) {
            $error = 'Pick the month you started this role.';
        } elseif (!$current && !validMonth($end)) {
            $error = 'Pick the end month, or tick "Current role".';
        } elseif (!$current && $end < $start) {
            $error = 'The end month cannot be before the start month.';
        } elseif (mb_strlen($description) > 2000) {
            $error = 'Description must be 2,000 characters or less.';
        } elseif ($id === '' && count($_SESSION['experience_list']) >= 30) {
            $error = 'You can save up to 30 roles.';
        } else {
            $record = [
                'id' => $id !== '' ? $id : bin2hex(random_bytes(6)),
                'title' => $title,
                'company' => $company,
                'location' => $location,
                'start' => $start,
                'end' => $end,
                'current' => $current,
                'description' => $description,
            ];
            $found = false;
            foreach ($_SESSION['experience_list'] as $index => $role) {
                if ($role['id'] === $record['id']) {
                    $_SESSION['experience_list'][$index] = $record;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $_SESSION['experience_list'][] = $record;
            }
            syncResumeExperience();
            $message = $found ? 'Role updated.' : 'Role added.';
        }
    }
}

$editId = trim((string) ($_GET['edit'] ?? ''));
if ($editId !== '') {
    foreach ($_SESSION['experience_list'] as $role) {
        if ($role['id'] === $editId) {
            $editing = $role;
            break;
        }
    }
}

$query = trim((string) ($_GET['q'] ?? ''));
$roles = sortExperience($_SESSION['experience_list']);
if ($query !== '') {
    $needle = mb_strtolower($query);
    $roles = array_values(array_filter($roles, static function (array $r) use ($needle): bool {
        $haystack = $r['title'] . ' ' . $r['company'] . ' ' . $r['location'];
        return str_contains(mb_strtolower($haystack), $needle);
    }));
}

$totalMonths = array_sum(array_map('roleMonths', $_SESSION['experience_list']));
$totalLabel = intdiv($totalMonths, 12) . ' year(s) ' . ($totalMonths % 12) . ' month(s)';

$settings = isset($_SESSION['settings']) && is_array($_SESSION['settings'])
    ? $_SESSION['settings'] : [];
$isLight = ($settings['theme'] ?? 'dark') === 'light';
$isArabic = ($settings['language'] ?? 'en') === 'ar';
$form = $editing ?? [
    'id' => '', 'title' => '', 'company' => '', 'location' => '',
    'start' => '', 'end' => '', 'current' => false, 'description' => '',
];
?>
<!doctype html>
<html lang="<?= $isArabic ? 'ar' : 'en' ?>" dir="<?= $isArabic ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Experience — Resume &amp; Portfolio Builder</title>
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
  input[type=text],input[type=month],textarea{width:100%;padding:12px;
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
  .role{padding:12px 0;border-bottom:1px solid <?= $isLight ? '#e2e8f0' : '#334155' ?>}
  .role:last-child{border-bottom:0}
  .role h4{margin:0 0 4px;font-size:1rem}
  .badge{display:inline-block;background:#14532d;color:#bbf7d0;border-radius:999px;
         padding:2px 10px;font-size:.8rem;font-weight:700}
  pre{white-space:pre-wrap;font:inherit;margin:8px 0 0}
  form.inline{display:inline}
</style>
</head>
<body>
<main>
  <p><a href="index.php">&larr; Home</a> · <a href="resume.php">Resume</a> ·
     <a href="skills.php">Skills</a> · <a href="profile.php">Public profile</a></p>
  <h1>Work experience</h1>
  <p class="hint"><?= count($_SESSION['experience_list']) ?> role(s) saved ·
     about <?= e($totalLabel) ?> in total (overlapping roles counted separately).
     Roles sync to your resume draft, current role first.</p>
  <?php if ($message !== ''): ?><p class="ok"><?= e($message) ?></p><?php endif; ?>
  <?php if ($error !== ''): ?><p class="err"><?= e($error) ?></p><?php endif; ?>

  <section class="panel">
    <h2><?= $editing ? 'Edit role' : 'Add a role' ?></h2>
    <form method="post">
      <input type="hidden" name="id" value="<?= e($form['id']) ?>">
      <div class="row">
        <div>
          <label for="title">Job title *</label>
          <input type="text" id="title" name="title" maxlength="100" required
                 value="<?= e($form['title']) ?>"
                 placeholder="e.g. Senior Full Stack Developer">
        </div>
        <div>
          <label for="company">Company *</label>
          <input type="text" id="company" name="company" maxlength="100" required
                 value="<?= e($form['company']) ?>" placeholder="e.g. Acme">
        </div>
      </div>
      <label for="location">Location</label>
      <input type="text" id="location" name="location" maxlength="100"
             value="<?= e($form['location']) ?>"
             placeholder="e.g. Riyadh, Saudi Arabia (or Remote)">
      <div class="row">
        <div>
          <label for="start">Start month *</label>
          <input type="month" id="start" name="start" required
                 value="<?= e($form['start']) ?>">
        </div>
        <div>
          <label for="end">End month</label>
          <input type="month" id="end" name="end" value="<?= e($form['end']) ?>">
        </div>
      </div>
      <label class="check">
        <input type="checkbox" name="current" value="1"
               <?= $form['current'] ? 'checked' : '' ?>>
        Current role (ignore the end month)
      </label>
      <label for="description">What you did and achieved</label>
      <textarea id="description" name="description" rows="5" maxlength="2000"
                placeholder="One achievement per line, with numbers where you can."><?= e($form['description']) ?></textarea>
      <button class="btn" type="submit">
        <?= $editing ? 'Save changes' : 'Add role' ?>
      </button>
      <?php if ($editing): ?>
        <p><a href="experience.php">Cancel editing</a></p>
      <?php endif; ?>
    </form>
  </section>

  <section class="panel">
    <h2>Your roles</h2>
    <form method="get">
      <label for="q">Search</label>
      <input type="text" id="q" name="q" value="<?= e($query) ?>"
             placeholder="Search title, company or location">
      <button class="btn small" type="submit">Search</button>
      <?php if ($query !== ''): ?><a href="experience.php">Clear</a><?php endif; ?>
    </form>

    <?php if ($roles === []): ?>
      <p class="hint"><?= $query !== ''
          ? 'No roles match your search.'
          : 'No roles yet — add your most recent job above.' ?></p>
    <?php endif; ?>

    <?php foreach ($roles as $role): ?>
      <article class="role">
        <h4><?= e($role['title']) ?> — <?= e($role['company']) ?>
          <?php if ($role['current']): ?><span class="badge">Current</span><?php endif; ?>
        </h4>
        <p class="hint"><?= e(formatMonth($role['start'])) ?> –
          <?= $role['current'] ? 'Present' : e(formatMonth($role['end'])) ?>
          · <?= roleMonths($role) ?> month(s)<?php if ($role['location'] !== ''): ?>
          · <?= e($role['location']) ?><?php endif; ?></p>
        <?php if ($role['description'] !== ''): ?>
          <pre><?= e($role['description']) ?></pre>
        <?php endif; ?>
        <a class="btn small secondary"
           href="experience.php?edit=<?= e($role['id']) ?>">Edit</a>
        <form class="inline" method="post"
              onsubmit="return confirm('Delete this role?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= e($role['id']) ?>">
          <button class="btn small danger" type="submit">Delete</button>
        </form>
      </article>
    <?php endforeach; ?>
  </section>
</main>
</body>
</html>
