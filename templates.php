<?php
// Day 3: Portfolio templates — pick a style and preview it with your resume draft.
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$templates = [
    'classic' => [
        'name' => 'Classic',
        'description' => 'Clean serif layout, centred header. Safe for corporate roles.',
        'accent' => '#1e40af',
        'font' => 'Georgia, serif',
        'dark' => false,
    ],
    'modern' => [
        'name' => 'Modern',
        'description' => 'Bold sans-serif with a coloured sidebar feel. Good for tech roles.',
        'accent' => '#2563eb',
        'font' => 'system-ui, sans-serif',
        'dark' => false,
    ],
    'minimal' => [
        'name' => 'Minimal',
        'description' => 'Lots of white space, thin rules, nothing extra.',
        'accent' => '#111827',
        'font' => 'system-ui, sans-serif',
        'dark' => false,
    ],
    'midnight' => [
        'name' => 'Midnight',
        'description' => 'Dark theme with a bright accent. Stands out on mobile.',
        'accent' => '#38bdf8',
        'font' => 'system-ui, sans-serif',
        'dark' => true,
    ],
];

$selected = (string) ($_SESSION['template'] ?? 'modern');
$saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $choice = (string) ($_POST['template'] ?? '');
    if (isset($templates[$choice])) {
        $selected = $choice;
        $_SESSION['template'] = $choice;
        $saved = true;
    }
} elseif (isset($_GET['template']) && isset($templates[(string) $_GET['template']])) {
    $selected = (string) $_GET['template'];
}

$template = $templates[$selected];

// Preview uses the Day 2 resume draft when there is one, sample data otherwise.
$draft = isset($_SESSION['resume']) && is_array($_SESSION['resume']) ? $_SESSION['resume'] : [];
$preview = [
    'name' => (string) ($draft['name'] ?? '') !== '' ? (string) $draft['name'] : 'Your Name',
    'title' => (string) ($draft['title'] ?? '') !== '' ? (string) $draft['title'] : 'Your Job Title',
    'summary' => (string) ($draft['summary'] ?? '') !== ''
        ? (string) $draft['summary']
        : 'A short paragraph about your experience and strengths will appear here.',
    'skills' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) ($draft['skills'] ?? 'PHP, Laravel, React, .NET'))
    ))),
];
$hasDraft = $draft !== [];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portfolio Templates — Resume &amp; Portfolio Builder</title>
<style>
  *{box-sizing:border-box} body{font-family:system-ui,sans-serif;margin:0;background:#0f172a;color:#fff}
  main{max-width:960px;margin:auto;padding:32px 20px 56px} a{color:#93c5fd}
  .grid{display:grid;grid-template-columns:1fr;gap:24px} @media(min-width:760px){.grid{grid-template-columns:1fr 1fr}}
  .card{background:#1e293b;border:2px solid transparent;border-radius:16px;padding:18px;margin-bottom:14px}
  .card.active{border-color:#2563eb}
  .card h3{margin:0 0 6px} .card p{margin:0 0 12px;color:#cbd5e1}
  .swatch{display:inline-block;width:22px;height:22px;border-radius:6px;vertical-align:middle;margin-right:8px}
  button{padding:10px 18px;border:0;border-radius:10px;background:#2563eb;color:#fff;font:inherit;font-weight:700;cursor:pointer}
  button[disabled]{background:#334155;cursor:default}
  .ok{background:#14532d;padding:12px;border-radius:10px}
  .preview{border-radius:16px;padding:24px;position:sticky;top:20px}
  .preview h2{margin:0} .preview h4{margin:20px 0 6px;text-transform:uppercase;letter-spacing:.08em;font-size:.8rem}
  .chip{display:inline-block;border-radius:999px;padding:4px 10px;margin:3px 2px;font-size:.85rem}
</style>
</head>
<body>
<main>
  <p><a href="index.php">&larr; Home</a> · <a href="resume.php">Create Resume</a></p>
  <h1>Portfolio Templates</h1>
  <p>Choose a template. The preview uses
    <?= $hasDraft ? 'your saved resume draft.' : 'sample content — <a href="resume.php">create a resume</a> to preview your own.' ?>
  </p>
  <?php if ($saved): ?><p class="ok">Template saved: <?= e($template['name']) ?>.</p><?php endif; ?>

  <div class="grid">
    <div>
      <?php foreach ($templates as $key => $item): ?>
        <section class="card<?= $key === $selected ? ' active' : '' ?>">
          <h3><span class="swatch" style="background:<?= e($item['accent']) ?>"></span><?= e($item['name']) ?></h3>
          <p><?= e($item['description']) ?></p>
          <form method="post">
            <input type="hidden" name="template" value="<?= e($key) ?>">
            <button type="submit"<?= $key === $selected ? ' disabled' : '' ?>>
              <?= $key === $selected ? 'Selected' : 'Use ' . e($item['name']) ?>
            </button>
            <a href="templates.php?template=<?= e($key) ?>" style="margin-left:10px">Preview</a>
          </form>
        </section>
      <?php endforeach; ?>
    </div>

    <article class="preview" aria-label="Template preview" style="
      font-family:<?= e($template['font']) ?>;
      background:<?= $template['dark'] ? '#111827' : '#ffffff' ?>;
      color:<?= $template['dark'] ? '#f9fafb' : '#111827' ?>;
      <?= $selected === 'classic' ? 'text-align:center;' : '' ?>">
      <h2 style="color:<?= e($template['accent']) ?>"><?= e($preview['name']) ?></h2>
      <p><?= e($preview['title']) ?></p>
      <h4 style="color:<?= e($template['accent']) ?>">About</h4>
      <p><?= e($preview['summary']) ?></p>
      <h4 style="color:<?= e($template['accent']) ?>">Skills</h4>
      <p>
        <?php foreach ($preview['skills'] as $skill): ?>
          <span class="chip" style="background:<?= e($template['accent']) ?>22;color:<?= e($template['accent']) ?>"><?= e($skill) ?></span>
        <?php endforeach; ?>
      </p>
      <h4 style="color:<?= e($template['accent']) ?>">Projects</h4>
      <p>Your portfolio projects will be listed here in the <?= e($template['name']) ?> style.</p>
    </article>
  </div>
</main>
</body>
</html>
