<?php
// Day 5: Export page — print / save as PDF, or download your resume as
// plain text or a standalone HTML file, using the saved resume draft
// (Day 2) and the template style chosen on Day 3. No libraries needed:
// the browser's own "Save as PDF" does the PDF step, which also works
// in an Android WebView wrapper.
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$fields = ['name', 'title', 'email', 'phone', 'location', 'summary', 'skills', 'experience', 'education'];
$draft = isset($_SESSION['resume']) && is_array($_SESSION['resume']) ? $_SESSION['resume'] : [];
$resume = [];
foreach ($fields as $field) {
    $resume[$field] = trim((string) ($draft[$field] ?? ''));
}
$hasDraft = $resume['name'] !== '' || $resume['title'] !== '';
$skills = array_values(array_filter(array_map('trim', explode(',', $resume['skills']))));

// Accent colours match the templates offered in templates.php.
$accents = [
    'classic' => '#1e40af',
    'modern' => '#2563eb',
    'minimal' => '#111827',
    'midnight' => '#0284c7',
];
$template = (string) ($_SESSION['template'] ?? 'modern');
$accent = $accents[$template] ?? $accents['modern'];

// Safe download filename from the person's name, e.g. "basel-ali-resume".
$slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $resume['name']));
$slug = trim($slug, '-');
$baseName = ($slug !== '' ? $slug : 'my') . '-resume';

$download = (string) ($_GET['download'] ?? '');

if ($download === 'txt') {
    $lines = [];
    $lines[] = $resume['name'] !== '' ? $resume['name'] : 'Your Name';
    if ($resume['title'] !== '') {
        $lines[] = $resume['title'];
    }
    $contact = implode(' | ', array_filter([$resume['email'], $resume['phone'], $resume['location']]));
    if ($contact !== '') {
        $lines[] = $contact;
    }
    $sections = [
        'SUMMARY' => $resume['summary'],
        'SKILLS' => implode(', ', $skills),
        'EXPERIENCE' => $resume['experience'],
        'EDUCATION' => $resume['education'],
    ];
    foreach ($sections as $heading => $body) {
        if ($body !== '') {
            $lines[] = '';
            $lines[] = $heading;
            $lines[] = str_repeat('-', strlen($heading));
            $lines[] = $body;
        }
    }
    header('Content-Type: text/plain; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $baseName . '.txt"');
    echo implode("\n", $lines) . "\n";
    exit;
}

if ($download === 'html') {
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $baseName . '.html"');
    $contact = implode(' &middot; ', array_map('e', array_filter([$resume['email'], $resume['phone'], $resume['location']])));
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($resume['name'] !== '' ? $resume['name'] : 'Resume') . '</title>'
        . '<style>body{font-family:system-ui,sans-serif;max-width:760px;margin:40px auto;padding:0 20px;color:#111827}'
        . 'h1{margin:0}h2{color:' . $accent . ';border-bottom:2px solid ' . $accent . ';padding-bottom:4px}'
        . '.muted{color:#6b7280}pre{white-space:pre-wrap;font:inherit}</style></head><body>'
        . '<h1>' . e($resume['name'] !== '' ? $resume['name'] : 'Your Name') . '</h1>'
        . '<p class="muted">' . e($resume['title']) . '</p>'
        . ($contact !== '' ? '<p class="muted">' . $contact . '</p>' : '');
    $sections = [
        'Summary' => $resume['summary'],
        'Skills' => implode(', ', $skills),
        'Experience' => $resume['experience'],
        'Education' => $resume['education'],
    ];
    foreach ($sections as $heading => $body) {
        if ($body !== '') {
            echo '<section><h2>' . e($heading) . '</h2><pre>' . e($body) . '</pre></section>';
        }
    }
    echo '</body></html>';
    exit;
}

// Completeness checklist so gaps are fixed before exporting.
$checks = [
    'Full name' => $resume['name'] !== '',
    'Job title' => $resume['title'] !== '',
    'Email' => $resume['email'] !== '',
    'Summary' => $resume['summary'] !== '',
    'At least 5 skills' => count($skills) >= 5,
    'Experience' => $resume['experience'] !== '',
    'Education' => $resume['education'] !== '',
];
$doneCount = count(array_filter($checks));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Export Resume — Resume &amp; Portfolio Builder</title>
<style>
  *{box-sizing:border-box} body{font-family:system-ui,sans-serif;margin:0;background:#0f172a;color:#fff}
  main{max-width:820px;margin:auto;padding:32px 20px 56px} a{color:#93c5fd}
  .panel{background:#1e293b;border-radius:16px;padding:20px;margin-bottom:24px}
  .actions{display:grid;grid-template-columns:1fr;gap:12px} @media(min-width:640px){.actions{grid-template-columns:repeat(3,1fr)}}
  .btn{display:block;text-align:center;padding:14px;border:0;border-radius:12px;background:#2563eb;color:#fff;
       font:inherit;font-weight:700;cursor:pointer;text-decoration:none}
  .btn.secondary{background:#334155}
  ul.checks{list-style:none;padding:0;margin:12px 0 0} ul.checks li{padding:6px 0}
  .done{color:#86efac} .missing{color:#fca5a5}
  .sheet{background:#fff;color:#111827;border-radius:8px;padding:40px}
  .sheet h2{margin:0;font-size:1.8rem} .sheet .muted{color:#6b7280}
  .sheet section{margin-top:20px} .sheet h3{color:<?= e($accent) ?>;border-bottom:2px solid <?= e($accent) ?>;padding-bottom:4px}
  .chip{display:inline-block;background:#dbeafe;color:#1e40af;border-radius:999px;padding:4px 10px;margin:3px 2px;font-size:.85rem}
  pre{white-space:pre-wrap;font:inherit;margin:0}
  @media print{
    body{background:#fff} main{padding:0;max-width:none}
    .no-print{display:none !important}
    .sheet{border-radius:0;padding:0}
    @page{margin:18mm}
  }
</style>
</head>
<body>
<main>
  <p class="no-print"><a href="index.php">&larr; Home</a> &middot; <a href="resume.php">Resume</a>
     &middot; <a href="templates.php">Templates</a> &middot; <a href="ai.php">AI Agent</a></p>
  <h1 class="no-print">Export Resume</h1>

  <?php if (!$hasDraft): ?>
    <div class="panel no-print">
      <p>No saved draft yet. Fill in the <a href="resume.php">resume form</a> first,
         then come back here to export it. The preview below uses placeholders.</p>
    </div>
  <?php endif; ?>

  <div class="panel no-print">
    <strong>Ready to export? <?= $doneCount ?> of <?= count($checks) ?> checks passed</strong>
    <ul class="checks">
      <?php foreach ($checks as $label => $ok): ?>
        <li class="<?= $ok ? 'done' : 'missing' ?>"><?= $ok ? '&#10003;' : '&#10007;' ?> <?= e($label) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="panel no-print">
    <div class="actions">
      <button class="btn" type="button" onclick="window.print()">Print / Save as PDF</button>
      <a class="btn secondary" href="export.php?download=txt">Download .txt</a>
      <a class="btn secondary" href="export.php?download=html">Download .html</a>
    </div>
    <p>For PDF, choose &ldquo;Save as PDF&rdquo; in the print dialog. Only the resume
       sheet below is printed, in your chosen template colour.</p>
  </div>

  <article class="sheet" aria-label="Resume to export">
    <h2><?= e($resume['name'] !== '' ? $resume['name'] : 'Your Name') ?></h2>
    <p class="muted"><?= e($resume['title'] !== '' ? $resume['title'] : 'Your Job Title') ?></p>
    <?php $contactLine = implode(' · ', array_filter([$resume['email'], $resume['phone'], $resume['location']])); ?>
    <?php if ($contactLine !== ''): ?><p class="muted"><?= e($contactLine) ?></p><?php endif; ?>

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
</main>
</body>
</html>
