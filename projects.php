<?php
// Day 8: Projects page — manage the portfolio projects shown on the
// public profile. Add, edit, delete and feature projects, each with a
// description, tech tags and links. Everything lives in the session, so
// it works on a plain PHP host or in an Android WebView wrapper with no
// database and no secrets.
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function cleanUrl(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    // Only allow http/https links, so a pasted javascript: URL can never
    // end up as a clickable link on the public profile.
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $url : '';
}

if (!isset($_SESSION['projects']) || !is_array($_SESSION['projects'])) {
    $_SESSION['projects'] = [];
}

$message = '';
$error = '';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (string) ($_POST['id'] ?? '');
        $_SESSION['projects'] = array_values(array_filter(
            $_SESSION['projects'],
            static fn (array $p): bool => $p['id'] !== $id
        ));
        $message = 'Project deleted.';
    } elseif ($action === 'toggle-featured') {
        $id = (string) ($_POST['id'] ?? '');
        foreach ($_SESSION['projects'] as &$project) {
            if ($project['id'] === $id) {
                $project['featured'] = empty($project['featured']);
            }
        }
        unset($project);
        $message = 'Featured projects updated.';
    } else {
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $tech = trim((string) ($_POST['tech'] ?? ''));
        $liveUrl = cleanUrl((string) ($_POST['live_url'] ?? ''));
        $codeUrl = cleanUrl((string) ($_POST['code_url'] ?? ''));
        $id = trim((string) ($_POST['id'] ?? ''));

        if ($title === '') {
            $error = 'Give the project a title.';
        } elseif (mb_strlen($title) > 120 || mb_strlen($description) > 600) {
            $error = 'Title must be 120 characters or less and description 600 or less.';
        } elseif ($id === '' && count($_SESSION['projects']) >= 50) {
            $error = 'You can save up to 50 projects.';
        } else {
            $tags = array_values(array_filter(array_map(
                'trim',
                explode(',', $tech)
            )));
            $record = [
                'id' => $id !== '' ? $id : bin2hex(random_bytes(6)),
                'title' => $title,
                'description' => $description,
                'tech' => array_slice($tags, 0, 12),
                'live_url' => $liveUrl,
                'code_url' => $codeUrl,
                'featured' => isset($_POST['featured']),
            ];
            $found = false;
            foreach ($_SESSION['projects'] as $index => $project) {
                if ($project['id'] === $record['id']) {
                    $_SESSION['projects'][$index] = $record;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $_SESSION['projects'][] = $record;
            }
            $message = $found ? 'Project updated.' : 'Project added.';
        }
    }
}

$editId = trim((string) ($_GET['edit'] ?? ''));
if ($editId !== '') {
    foreach ($_SESSION['projects'] as $project) {
        if ($project['id'] === $editId) {
            $editing = $project;
            break;
        }
    }
}

$query = trim((string) ($_GET['q'] ?? ''));
$projects = $_SESSION['projects'];
// Featured projects first, then newest additions.
usort($projects, static function (array $a, array $b): int {
    return (int) !empty($b['featured']) <=> (int) !empty($a['featured']);
});
if ($query !== '') {
    $needle = mb_strtolower($query);
    $projects = array_values(array_filter($projects, static function (array $p) use ($needle): bool {
        $haystack = mb_strtolower($p['title'] . ' ' . $p['description'] . ' ' . implode(' ', $p['tech']));
        return str_contains($haystack, $needle);
    }));
}

$featuredCount = count(array_filter(
    $_SESSION['projects'],
    static fn (array $p): bool => !empty($p['featured'])
));

$settings = isset($_SESSION['settings']) && is_array($_SESSION['settings'])
    ? $_SESSION['settings'] : [];
$isLight = ($settings['theme'] ?? 'dark') === 'light';
$isArabic = ($settings['language'] ?? 'en') === 'ar';
$form = $editing ?? [
    'id' => '', 'title' => '', 'description' => '', 'tech' => [],
    'live_url' => '', 'code_url' => '', 'featured' => false,
];
?>
<!doctype html>
<html lang="<?= $isArabic ? 'ar' : 'en' ?>" dir="<?= $isArabic ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Projects — Resume &amp; Portfolio Builder</title>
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
  input[type=text],input[type=url],textarea{width:100%;padding:12px;
    border:1px solid #cbd5e1;border-radius:10px;font:inherit}
  .check{display:flex;gap:10px;align-items:center;font-weight:400;margin:14px 0}
  .check input{width:20px;height:20px;flex:none}
  .btn{margin-top:16px;width:100%;padding:14px;border:0;border-radius:12px;
       background:#2563eb;color:#fff;font:inherit;font-weight:700;cursor:pointer}
  .small{width:auto;margin:8px 8px 0 0;padding:8px 14px;font-size:.9rem}
  .small.secondary{background:transparent;border:2px solid #64748b;
                   color:<?= $isLight ? '#334155' : '#cbd5e1' ?>}
  .small.danger{background:#dc2626}
  .ok{color:<?= $isLight ? '#166534' : '#86efac' ?>;font-weight:700}
  .err{color:<?= $isLight ? '#b91c1c' : '#fca5a5' ?>;font-weight:700}
  .hint{color:<?= $isLight ? '#64748b' : '#94a3b8' ?>;font-size:.9rem}
  .tag{display:inline-block;padding:2px 10px;margin:2px 4px 2px 0;
       border-radius:999px;background:<?= $isLight ? '#dbeafe' : '#334155' ?>;
       font-size:.85rem}
  .badge{display:inline-block;padding:2px 10px;border-radius:999px;
         background:#fef9c3;color:#854d0e;font-weight:700;font-size:.8rem}
  form.inline{display:inline}
</style>
</head>
<body>
<main>
  <p><a href="index.php">&larr; Home</a> · <a href="profile.php">Public profile</a></p>
  <h1>Projects</h1>
  <p class="hint"><?= count($_SESSION['projects']) ?> saved ·
     <?= $featuredCount ?> featured on your profile.</p>
  <?php if ($message !== ''): ?><p class="ok"><?= e($message) ?></p><?php endif; ?>
  <?php if ($error !== ''): ?><p class="err"><?= e($error) ?></p><?php endif; ?>

  <section class="panel">
    <h2><?= $editing ? 'Edit project' : 'Add a project' ?></h2>
    <form method="post">
      <input type="hidden" name="id" value="<?= e($form['id']) ?>">
      <label for="title">Title *</label>
      <input type="text" id="title" name="title" maxlength="120" required
             value="<?= e($form['title']) ?>" placeholder="e.g. HR Operations Platform">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="4" maxlength="600"
        placeholder="What it does, your role, and the result."><?= e($form['description']) ?></textarea>
      <label for="tech">Tech stack (comma-separated)</label>
      <input type="text" id="tech" name="tech"
             value="<?= e(implode(', ', $form['tech'])) ?>"
             placeholder="e.g. Laravel, Vue.js, MySQL">
      <label for="live_url">Live URL</label>
      <input type="url" id="live_url" name="live_url"
             value="<?= e($form['live_url']) ?>" placeholder="https://…">
      <label for="code_url">Code URL</label>
      <input type="url" id="code_url" name="code_url"
             value="<?= e($form['code_url']) ?>" placeholder="https://github.com/…">
      <label class="check">
        <input type="checkbox" name="featured" value="1"
               <?= !empty($form['featured']) ? 'checked' : '' ?>>
        Feature on public profile
      </label>
      <button class="btn" type="submit">
        <?= $editing ? 'Save changes' : 'Add project' ?>
      </button>
      <?php if ($editing): ?>
        <p><a href="projects.php">Cancel editing</a></p>
      <?php endif; ?>
    </form>
  </section>

  <section class="panel">
    <h2>Your projects</h2>
    <form method="get">
      <label for="q">Search</label>
      <input type="text" id="q" name="q" value="<?= e($query) ?>"
             placeholder="Search title, description or tech">
      <button class="btn small" type="submit">Search</button>
      <?php if ($query !== ''): ?><a href="projects.php">Clear</a><?php endif; ?>
    </form>

    <?php if ($projects === []): ?>
      <p class="hint"><?= $query !== ''
          ? 'No projects match your search.'
          : 'No projects yet — add your first one above.' ?></p>
    <?php endif; ?>

    <?php foreach ($projects as $project): ?>
      <article>
        <h3><?= e($project['title']) ?>
          <?php if (!empty($project['featured'])): ?>
            <span class="badge">Featured</span>
          <?php endif; ?>
        </h3>
        <?php if ($project['description'] !== ''): ?>
          <p><?= e($project['description']) ?></p>
        <?php endif; ?>
        <p>
          <?php foreach ($project['tech'] as $tag): ?>
            <span class="tag"><?= e($tag) ?></span>
          <?php endforeach; ?>
        </p>
        <p>
          <?php if ($project['live_url'] !== ''): ?>
            <a href="<?= e($project['live_url']) ?>" target="_blank" rel="noopener">Live</a>
          <?php endif; ?>
          <?php if ($project['code_url'] !== ''): ?>
            <a href="<?= e($project['code_url']) ?>" target="_blank" rel="noopener">Code</a>
          <?php endif; ?>
        </p>
        <a class="btn small secondary" href="projects.php?edit=<?= e($project['id']) ?>">Edit</a>
        <form class="inline" method="post">
          <input type="hidden" name="action" value="toggle-featured">
          <input type="hidden" name="id" value="<?= e($project['id']) ?>">
          <button class="btn small secondary" type="submit">
            <?= !empty($project['featured']) ? 'Unfeature' : 'Feature' ?>
          </button>
        </form>
        <form class="inline" method="post"
              onsubmit="return confirm('Delete this project?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= e($project['id']) ?>">
          <button class="btn small danger" type="submit">Delete</button>
        </form>
      </article>
    <?php endforeach; ?>
  </section>
</main>
</body>
</html>
