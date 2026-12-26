<?php
// Day 6: Profile page — a public portfolio profile built from the saved
// resume draft (Day 2) and template style (Day 3), plus profile extras
// edited here: social links, availability and featured projects.
// Everything lives in the session, so it works in a plain PHP host or an
// Android WebView wrapper with no database and no secrets.
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Only http(s) links are shown, so a pasted "javascript:" URL can never
// become a clickable link on the public profile.
function safeUrl(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $value)) {
        $value = 'https://' . $value;
    }
    return filter_var($value, FILTER_VALIDATE_URL) !== false ? $value : '';
}

$resume = isset($_SESSION['resume']) && is_array($_SESSION['resume']) ? $_SESSION['resume'] : [];
$name = trim((string) ($resume['name'] ?? ''));
$title = trim((string) ($resume['title'] ?? ''));
$summary = trim((string) ($resume['summary'] ?? ''));
$location = trim((string) ($resume['location'] ?? ''));
$skills = array_values(array_filter(array_map('trim', explode(',', (string) ($resume['skills'] ?? '')))));

$accents = [
    'classic' => '#1e40af',
    'modern' => '#2563eb',
    'minimal' => '#111827',
    'midnight' => '#0284c7',
];
$template = (string) ($_SESSION['template'] ?? 'modern');
$accent = $accents[$template] ?? $accents['modern'];

$availabilityOptions = [
    'open' => 'Open to work',
    'freelance' => 'Available for freelance',
    'not-looking' => 'Not looking right now',
];

$profile = isset($_SESSION['profile']) && is_array($_SESSION['profile']) ? $_SESSION['profile'] : [];
$errors = [];
$saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $profile = [
        'github' => trim((string) ($_POST['github'] ?? '')),
        'linkedin' => trim((string) ($_POST['linkedin'] ?? '')),
        'website' => trim((string) ($_POST['website'] ?? '')),
        'availability' => (string) ($_POST['availability'] ?? 'open'),
        'projects' => trim((string) ($_POST['projects'] ?? '')),
    ];
    foreach (['github', 'linkedin', 'website'] as $field) {
        if ($profile[$field] !== '' && safeUrl($profile[$field]) === '') {
            $errors[] = ucfirst($field) . ' does not look like a valid web address.';
        }
    }
    if (!isset($availabilityOptions[$profile['availability']])) {
        $profile['availability'] = 'open';
    }
    if ($errors === []) {
        $_SESSION['profile'] = $profile;
        $saved = true;
    }
}

$links = array_filter([
    'GitHub' => safeUrl((string) ($profile['github'] ?? '')),
    'LinkedIn' => safeUrl((string) ($profile['linkedin'] ?? '')),
    'Website' => safeUrl((string) ($profile['website'] ?? '')),
]);
$availability = $availabilityOptions[(string) ($profile['availability'] ?? 'open')] ?? $availabilityOptions['open'];

// One project per line: "Name | https://link | short description".
// The link and description parts are optional.
$projects = [];
foreach (preg_split('/\r\n|\r|\n/', (string) ($profile['projects'] ?? '')) ?: [] as $line) {
    $parts = array_map('trim', explode('|', $line));
    if (($parts[0] ?? '') === '') {
        continue;
    }
    $projects[] = [
        'name' => $parts[0],
        'url' => safeUrl($parts[1] ?? ''),
        'description' => $parts[2] ?? '',
    ];
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Profile — Resume &amp; Portfolio Builder</title>
<style>
  *{box-sizing:border-box} body{font-family:system-ui,sans-serif;margin:0;background:#0f172a;color:#fff}
  main{max-width:820px;margin:auto;padding:32px 20px 56px} a{color:#93c5fd}
  .card{background:#fff;color:#111827;border-radius:16px;padding:32px;margin-bottom:24px;
        border-top:8px solid <?= e($accent) ?>}
  .card h2{margin:0;font-size:1.9rem} .card .muted{color:#6b7280}
  .badge{display:inline-block;padding:4px 12px;border-radius:999px;background:#dcfce7;
         color:#166534;font-weight:700;font-size:.85rem}
  .links{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
  .links a{padding:8px 16px;border:2px solid <?= e($accent) ?>;border-radius:999px;
           color:<?= e($accent) ?>;font-weight:700;text-decoration:none}
  .skills{display:flex;flex-wrap:wrap;gap:8px;padding:0;list-style:none}
  .skills li{background:#eef2ff;color:#1e3a8a;padding:4px 12px;border-radius:999px;font-size:.9rem}
  .project{border-top:1px solid #e5e7eb;padding:14px 0} .project h4{margin:0 0 4px}
  .project p{margin:0;color:#374151}
  .panel{background:#1e293b;border-radius:16px;padding:20px}
  label{display:block;font-weight:700;margin:16px 0 6px}
  input,select,textarea{width:100%;padding:12px;border:0;border-radius:10px;font:inherit}
  textarea{min-height:110px}
  .btn{margin-top:20px;width:100%;padding:14px;border:0;border-radius:12px;background:#2563eb;
       color:#fff;font:inherit;font-weight:700;cursor:pointer}
  .ok{color:#86efac} .err{color:#fca5a5} .hint{color:#94a3b8;font-size:.9rem}
</style>
</head>
<body>
<main>
  <p><a href="index.php">&larr; Home</a></p>
  <h1>Your public profile</h1>

  <section class="card">
    <h2><?= e($name !== '' ? $name : 'Your Name') ?></h2>
    <?php if ($title !== ''): ?><p class="muted"><?= e($title) ?></p><?php endif; ?>
    <p><span class="badge"><?= e($availability) ?></span>
    <?php if ($location !== ''): ?> <span class="muted"><?= e($location) ?></span><?php endif; ?></p>
    <?php if ($summary !== ''): ?><p><?= e($summary) ?></p><?php endif; ?>
    <?php if ($name === ''): ?>
      <p class="muted">No resume draft yet — <a href="resume.php">fill in your resume</a>
      and this profile will use your name, title, summary and skills.</p>
    <?php endif; ?>
    <?php if ($links !== []): ?>
      <div class="links">
        <?php foreach ($links as $label => $url): ?>
          <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e($label) ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($skills !== []): ?>
      <h3>Skills</h3>
      <ul class="skills">
        <?php foreach ($skills as $skill): ?><li><?= e($skill) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php if ($projects !== []): ?>
      <h3>Featured projects</h3>
      <?php foreach ($projects as $project): ?>
        <div class="project">
          <h4><?php if ($project['url'] !== ''): ?>
            <a href="<?= e($project['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($project['name']) ?></a>
          <?php else: ?><?= e($project['name']) ?><?php endif; ?></h4>
          <?php if ($project['description'] !== ''): ?><p><?= e($project['description']) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="panel">
    <h2>Edit profile extras</h2>
    <?php if ($saved): ?><p class="ok">Profile saved.</p><?php endif; ?>
    <?php foreach ($errors as $error): ?><p class="err"><?= e($error) ?></p><?php endforeach; ?>
    <form method="post" action="profile.php">
      <label for="github">GitHub</label>
      <input id="github" name="github" type="text" inputmode="url"
             placeholder="github.com/your-name" value="<?= e((string) ($profile['github'] ?? '')) ?>">
      <label for="linkedin">LinkedIn</label>
      <input id="linkedin" name="linkedin" type="text" inputmode="url"
             placeholder="linkedin.com/in/your-name" value="<?= e((string) ($profile['linkedin'] ?? '')) ?>">
      <label for="website">Website</label>
      <input id="website" name="website" type="text" inputmode="url"
             placeholder="your-site.example" value="<?= e((string) ($profile['website'] ?? '')) ?>">
      <label for="availability">Availability</label>
      <select id="availability" name="availability">
        <?php foreach ($availabilityOptions as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= ($profile['availability'] ?? 'open') === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <label for="projects">Featured projects</label>
      <textarea id="projects" name="projects"
        placeholder="Resume Builder | github.com/you/resume-builder | PHP app with an AI agent"><?= e((string) ($profile['projects'] ?? '')) ?></textarea>
      <p class="hint">One project per line: Name | link | short description (link and description are optional).</p>
      <button class="btn" type="submit">Save profile</button>
    </form>
  </section>
</main>
</body>
</html>
