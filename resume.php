<?php
// Day 2: Resume form with validation, session draft and live preview.
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$fields = ['name', 'title', 'email', 'phone', 'location', 'summary', 'skills', 'experience', 'education'];
$resume = array_fill_keys($fields, '');
$errors = [];
$saved = false;

if (isset($_SESSION['resume']) && is_array($_SESSION['resume'])) {
    foreach ($fields as $field) {
        $resume[$field] = (string) ($_SESSION['resume'][$field] ?? '');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $field) {
        $resume[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    if ($resume['name'] === '') {
        $errors['name'] = 'Full name is required.';
    }
    if ($resume['title'] === '') {
        $errors['title'] = 'Job title is required.';
    }
    if ($resume['email'] === '' || filter_var($resume['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if ($errors === []) {
        $_SESSION['resume'] = $resume;
        $saved = true;
    }
}

$skills = array_values(array_filter(array_map('trim', explode(',', $resume['skills']))));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Resume — Resume &amp; Portfolio Builder</title>
<style>
  *{box-sizing:border-box} body{font-family:system-ui,sans-serif;margin:0;background:#0f172a;color:#fff}
  main{max-width:960px;margin:auto;padding:32px 20px 56px} a{color:#93c5fd}
  .grid{display:grid;grid-template-columns:1fr;gap:24px} @media(min-width:760px){.grid{grid-template-columns:1fr 1fr}}
  form,.preview{background:#1e293b;border-radius:16px;padding:20px}
  label{display:block;margin:14px 0 6px;font-weight:600}
  input,textarea{width:100%;padding:12px;border:1px solid #475569;border-radius:10px;background:#0f172a;color:#fff;font:inherit}
  button{width:100%;margin-top:20px;padding:14px;border:0;border-radius:12px;background:#2563eb;color:#fff;font:inherit;font-weight:700;cursor:pointer}
  .error{color:#fca5a5;font-size:.9rem;margin-top:4px} .ok{background:#14532d;padding:12px;border-radius:10px}
  .preview{background:#fff;color:#111827} .preview h2{margin:0} .muted{color:#6b7280}
  .chip{display:inline-block;background:#dbeafe;color:#1e40af;border-radius:999px;padding:4px 10px;margin:3px 2px;font-size:.85rem}
  .preview section{margin-top:18px} .preview h3{border-bottom:2px solid #2563eb;padding-bottom:4px}
  pre{white-space:pre-wrap;font:inherit;margin:0}
</style>
</head>
<body>
<main>
  <p><a href="index.php">&larr; Home</a></p>
  <h1>Create Resume</h1>
  <?php if ($saved): ?><p class="ok">Draft saved. Your preview is ready below.</p><?php endif; ?>
  <div class="grid">
    <form method="post" novalidate>
      <?php
      $inputs = [
          'name' => ['Full name *', 'text', 'e.g. Basel Ali'],
          'title' => ['Job title *', 'text', 'e.g. Senior Full Stack Developer'],
          'email' => ['Email *', 'email', 'you@example.com'],
          'phone' => ['Phone', 'tel', '+966 ...'],
          'location' => ['Location', 'text', 'e.g. Riyadh, Saudi Arabia'],
      ];
      foreach ($inputs as $field => [$label, $type, $placeholder]):
      ?>
        <label for="<?= e($field) ?>"><?= e($label) ?></label>
        <input id="<?= e($field) ?>" name="<?= e($field) ?>" type="<?= e($type) ?>"
               placeholder="<?= e($placeholder) ?>" value="<?= e($resume[$field]) ?>">
        <?php if (isset($errors[$field])): ?><div class="error"><?= e($errors[$field]) ?></div><?php endif; ?>
      <?php endforeach; ?>

      <?php
      $areas = [
          'summary' => ['Professional summary', 'A short paragraph about your experience and strengths.'],
          'skills' => ['Skills (comma separated)', 'PHP, Laravel, React, .NET'],
          'experience' => ['Work experience', "Job title — Company (2023–2026)\nWhat you built and achieved."],
          'education' => ['Education', "BSc Computer Science — University (2019)"],
      ];
      foreach ($areas as $field => [$label, $placeholder]):
      ?>
        <label for="<?= e($field) ?>"><?= e($label) ?></label>
        <textarea id="<?= e($field) ?>" name="<?= e($field) ?>" rows="4"
                  placeholder="<?= e($placeholder) ?>"><?= e($resume[$field]) ?></textarea>
      <?php endforeach; ?>

      <button type="submit">Save &amp; Preview</button>
    </form>

    <article class="preview" aria-label="Resume preview">
      <h2><?= e($resume['name'] !== '' ? $resume['name'] : 'Your Name') ?></h2>
      <p class="muted"><?= e($resume['title'] !== '' ? $resume['title'] : 'Your Job Title') ?></p>
      <p class="muted"><?= e(implode(' · ', array_filter([$resume['email'], $resume['phone'], $resume['location']]))) ?></p>

      <?php if ($resume['summary'] !== ''): ?>
        <section><h3>Summary</h3><pre><?= e($resume['summary']) ?></pre></section>
      <?php endif; ?>
      <?php if ($skills !== []): ?>
        <section><h3>Skills</h3>
          <?php foreach ($skills as $skill): ?><span class="chip"><?= e($skill) ?></span><?php endforeach; ?>
        </section>
      <?php endif; ?>
      <?php if ($resume['experience'] !== ''): ?>
        <section><h3>Experience</h3><pre><?= e($resume['experience']) ?></pre></section>
      <?php endif; ?>
      <?php if ($resume['education'] !== ''): ?>
        <section><h3>Education</h3><pre><?= e($resume['education']) ?></pre></section>
      <?php endif; ?>
    </article>
  </div>
</main>
</body>
</html>
