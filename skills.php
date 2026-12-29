<?php
// Day 9: Skills page — manage the skills shown on the resume and public
// profile. Each skill has a category, a level (1-5) and years of
// experience. The list lives in the session and is synced back into the
// resume draft (strongest first), so resume.php, profile.php, export.php
// and ai.php all see the same skills. No database and no secrets, so it
// works on a plain PHP host or in an Android WebView wrapper.
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$categories = ['Backend', 'Frontend', 'Mobile', 'Database', 'DevOps', 'AI', 'Other'];
$levelLabels = [1 => 'Beginner', 2 => 'Basic', 3 => 'Intermediate', 4 => 'Advanced', 5 => 'Expert'];

if (!isset($_SESSION['skills_list']) || !is_array($_SESSION['skills_list'])) {
    $_SESSION['skills_list'] = [];
}

// Keep the resume draft's comma-separated skills in step with this list,
// strongest first, without touching the other resume fields.
function syncResumeSkills(): void
{
    $skills = $_SESSION['skills_list'];
    usort($skills, static function (array $a, array $b): int {
        return [$b['level'], $b['years']] <=> [$a['level'], $a['years']];
    });
    $names = array_map(static fn (array $s): string => $s['name'], $skills);
    if (!isset($_SESSION['resume']) || !is_array($_SESSION['resume'])) {
        $_SESSION['resume'] = [];
    }
    $_SESSION['resume']['skills'] = implode(', ', $names);
}

$message = '';
$error = '';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (string) ($_POST['id'] ?? '');
        $_SESSION['skills_list'] = array_values(array_filter(
            $_SESSION['skills_list'],
            static fn (array $s): bool => $s['id'] !== $id
        ));
        syncResumeSkills();
        $message = 'Skill deleted.';
    } elseif ($action === 'import') {
        // Pull the comma-separated skills already typed on the Resume page.
        $draft = (string) ($_SESSION['resume']['skills'] ?? '');
        $names = array_values(array_filter(array_map('trim', explode(',', $draft))));
        $known = array_map(
            static fn (array $s): string => mb_strtolower($s['name']),
            $_SESSION['skills_list']
        );
        $added = 0;
        foreach ($names as $name) {
            if (in_array(mb_strtolower($name), $known, true)) {
                continue;
            }
            if (count($_SESSION['skills_list']) >= 60) {
                break;
            }
            $_SESSION['skills_list'][] = [
                'id' => bin2hex(random_bytes(6)),
                'name' => mb_substr($name, 0, 60),
                'category' => 'Other',
                'level' => 3,
                'years' => 0,
            ];
            $known[] = mb_strtolower($name);
            $added++;
        }
        syncResumeSkills();
        $message = $added > 0
            ? 'Imported ' . $added . ' skill(s) from your resume draft. Set their levels below.'
            : 'Nothing new to import from your resume draft.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $category = (string) ($_POST['category'] ?? 'Other');
        $level = (int) ($_POST['level'] ?? 3);
        $years = (int) ($_POST['years'] ?? 0);
        $id = trim((string) ($_POST['id'] ?? ''));

        if (!in_array($category, $categories, true)) {
            $category = 'Other';
        }
        $level = max(1, min(5, $level));
        $years = max(0, min(50, $years));

        $duplicate = false;
        foreach ($_SESSION['skills_list'] as $skill) {
            if ($skill['id'] !== $id && mb_strtolower($skill['name']) === mb_strtolower($name)) {
                $duplicate = true;
                break;
            }
        }

        if ($name === '') {
            $error = 'Give the skill a name.';
        } elseif (mb_strlen($name) > 60) {
            $error = 'Skill name must be 60 characters or less.';
        } elseif ($duplicate) {
            $error = 'That skill is already in your list.';
        } elseif ($id === '' && count($_SESSION['skills_list']) >= 60) {
            $error = 'You can save up to 60 skills.';
        } else {
            $record = [
                'id' => $id !== '' ? $id : bin2hex(random_bytes(6)),
                'name' => $name,
                'category' => $category,
                'level' => $level,
                'years' => $years,
            ];
            $found = false;
            foreach ($_SESSION['skills_list'] as $index => $skill) {
                if ($skill['id'] === $record['id']) {
                    $_SESSION['skills_list'][$index] = $record;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $_SESSION['skills_list'][] = $record;
            }
            syncResumeSkills();
            $message = $found ? 'Skill updated.' : 'Skill added.';
        }
    }
}

$editId = trim((string) ($_GET['edit'] ?? ''));
if ($editId !== '') {
    foreach ($_SESSION['skills_list'] as $skill) {
        if ($skill['id'] === $editId) {
            $editing = $skill;
            break;
        }
    }
}

$query = trim((string) ($_GET['q'] ?? ''));
$filterCategory = (string) ($_GET['category'] ?? '');
$skills = $_SESSION['skills_list'];
usort($skills, static function (array $a, array $b): int {
    return [$b['level'], $b['years']] <=> [$a['level'], $a['years']];
});
if ($query !== '') {
    $needle = mb_strtolower($query);
    $skills = array_values(array_filter($skills, static function (array $s) use ($needle): bool {
        return str_contains(mb_strtolower($s['name'] . ' ' . $s['category']), $needle);
    }));
}
if (in_array($filterCategory, $categories, true)) {
    $skills = array_values(array_filter(
        $skills,
        static fn (array $s): bool => $s['category'] === $filterCategory
    ));
}

// Group the visible skills by category, keeping the fixed category order.
$grouped = [];
foreach ($categories as $category) {
    $inCategory = array_values(array_filter(
        $skills,
        static fn (array $s): bool => $s['category'] === $category
    ));
    if ($inCategory !== []) {
        $grouped[$category] = $inCategory;
    }
}

$expertCount = count(array_filter(
    $_SESSION['skills_list'],
    static fn (array $s): bool => $s['level'] >= 4
));
$draftSkillCount = count(array_filter(array_map(
    'trim',
    explode(',', (string) ($_SESSION['resume']['skills'] ?? ''))
)));

$settings = isset($_SESSION['settings']) && is_array($_SESSION['settings'])
    ? $_SESSION['settings'] : [];
$isLight = ($settings['theme'] ?? 'dark') === 'light';
$isArabic = ($settings['language'] ?? 'en') === 'ar';
$form = $editing ?? [
    'id' => '', 'name' => '', 'category' => 'Backend', 'level' => 3, 'years' => 0,
];
?>
<!doctype html>
<html lang="<?= $isArabic ? 'ar' : 'en' ?>" dir="<?= $isArabic ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Skills — Resume &amp; Portfolio Builder</title>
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
  input[type=text],input[type=number],select{width:100%;padding:12px;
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
  .skill{padding:12px 0;border-bottom:1px solid <?= $isLight ? '#e2e8f0' : '#334155' ?>}
  .skill:last-child{border-bottom:0}
  .skill h4{margin:0 0 4px;font-size:1rem}
  .bar{height:8px;border-radius:999px;overflow:hidden;
       background:<?= $isLight ? '#e2e8f0' : '#334155' ?>}
  .bar span{display:block;height:100%;background:#2563eb}
  form.inline{display:inline}
</style>
</head>
<body>
<main>
  <p><a href="index.php">&larr; Home</a> · <a href="resume.php">Resume</a> ·
     <a href="profile.php">Public profile</a></p>
  <h1>Skills</h1>
  <p class="hint"><?= count($_SESSION['skills_list']) ?> saved ·
     <?= $expertCount ?> at Advanced level or above.
     Skills sync to your resume draft, strongest first.</p>
  <?php if ($message !== ''): ?><p class="ok"><?= e($message) ?></p><?php endif; ?>
  <?php if ($error !== ''): ?><p class="err"><?= e($error) ?></p><?php endif; ?>

  <section class="panel">
    <h2><?= $editing ? 'Edit skill' : 'Add a skill' ?></h2>
    <form method="post">
      <input type="hidden" name="id" value="<?= e($form['id']) ?>">
      <label for="name">Skill *</label>
      <input type="text" id="name" name="name" maxlength="60" required
             value="<?= e($form['name']) ?>" placeholder="e.g. Laravel">
      <div class="row">
        <div>
          <label for="category">Category</label>
          <select id="category" name="category">
            <?php foreach ($categories as $category): ?>
              <option value="<?= e($category) ?>"
                <?= $form['category'] === $category ? 'selected' : '' ?>>
                <?= e($category) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="level">Level</label>
          <select id="level" name="level">
            <?php foreach ($levelLabels as $value => $label): ?>
              <option value="<?= $value ?>"
                <?= (int) $form['level'] === $value ? 'selected' : '' ?>>
                <?= $value ?> — <?= e($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="years">Years</label>
          <input type="number" id="years" name="years" min="0" max="50"
                 value="<?= (int) $form['years'] ?>">
        </div>
      </div>
      <button class="btn" type="submit">
        <?= $editing ? 'Save changes' : 'Add skill' ?>
      </button>
      <?php if ($editing): ?>
        <p><a href="skills.php">Cancel editing</a></p>
      <?php endif; ?>
    </form>
    <?php if ($draftSkillCount > 0): ?>
      <form method="post">
        <input type="hidden" name="action" value="import">
        <button class="btn small secondary" type="submit">
          Import <?= $draftSkillCount ?> skill(s) from resume draft
        </button>
      </form>
    <?php endif; ?>
  </section>

  <section class="panel">
    <h2>Your skills</h2>
    <form method="get">
      <label for="q">Search</label>
      <input type="text" id="q" name="q" value="<?= e($query) ?>"
             placeholder="Search skill or category">
      <label for="filter-category">Category</label>
      <select id="filter-category" name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $category): ?>
          <option value="<?= e($category) ?>"
            <?= $filterCategory === $category ? 'selected' : '' ?>>
            <?= e($category) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button class="btn small" type="submit">Filter</button>
      <?php if ($query !== '' || $filterCategory !== ''): ?>
        <a href="skills.php">Clear</a>
      <?php endif; ?>
    </form>

    <?php if ($grouped === []): ?>
      <p class="hint"><?= ($query !== '' || $filterCategory !== '')
          ? 'No skills match your filter.'
          : 'No skills yet — add your first one above, or import from your resume draft.' ?></p>
    <?php endif; ?>

    <?php foreach ($grouped as $category => $inCategory): ?>
      <h3><?= e($category) ?></h3>
      <?php foreach ($inCategory as $skill): ?>
        <article class="skill">
          <h4><?= e($skill['name']) ?></h4>
          <div class="bar" role="img"
               aria-label="<?= e($levelLabels[(int) $skill['level']]) ?>">
            <span style="width:<?= (int) $skill['level'] * 20 ?>%"></span>
          </div>
          <p class="hint"><?= e($levelLabels[(int) $skill['level']]) ?>
            (<?= (int) $skill['level'] ?>/5)<?php if ((int) $skill['years'] > 0): ?>
            · <?= (int) $skill['years'] ?> year<?= (int) $skill['years'] === 1 ? '' : 's' ?>
            <?php endif; ?></p>
          <a class="btn small secondary" href="skills.php?edit=<?= e($skill['id']) ?>">Edit</a>
          <form class="inline" method="post"
                onsubmit="return confirm('Delete this skill?')">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= e($skill['id']) ?>">
            <button class="btn small danger" type="submit">Delete</button>
          </form>
        </article>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </section>
</main>
</body>
</html>
