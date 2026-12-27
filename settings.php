<?php
// Day 7: Settings page — language, theme, default template, privacy
// toggles, export preferences and data controls for the whole builder.
// Everything lives in the session, so it works in a plain PHP host or an
// Android WebView wrapper with no database. No secrets are stored here:
// the AI API key is read from the server environment only (see ai.php),
// and this page only reports whether it is set, never its value.
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$languages = [
    'en' => 'English',
    'ar' => 'العربية (Arabic)',
];
$themes = [
    'dark' => 'Dark',
    'light' => 'Light',
];
$templates = [
    'classic' => 'Classic',
    'modern' => 'Modern',
    'minimal' => 'Minimal',
    'midnight' => 'Midnight',
];
$pageSizes = [
    'a4' => 'A4',
    'letter' => 'US Letter',
];

$defaults = [
    'language' => 'en',
    'theme' => 'dark',
    'template' => 'modern',
    'page_size' => 'a4',
    'public_profile' => '1',
    'show_email' => '0',
    'show_phone' => '0',
];

$settings = isset($_SESSION['settings']) && is_array($_SESSION['settings'])
    ? array_merge($defaults, $_SESSION['settings'])
    : $defaults;
$saved = false;
$cleared = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'clear-data') {
        // Only clear when the confirm box is ticked, so a stray tap on a
        // phone cannot wipe the resume draft.
        if (($_POST['confirm_clear'] ?? '') === '1') {
            unset(
                $_SESSION['resume'],
                $_SESSION['profile'],
                $_SESSION['template'],
                $_SESSION['ai_history']
            );
            $cleared = true;
        }
    } elseif ($action === 'reset') {
        $settings = $defaults;
        $_SESSION['settings'] = $settings;
        $_SESSION['template'] = $settings['template'];
        $saved = true;
    } else {
        $settings = [
            'language' => (string) ($_POST['language'] ?? 'en'),
            'theme' => (string) ($_POST['theme'] ?? 'dark'),
            'template' => (string) ($_POST['template'] ?? 'modern'),
            'page_size' => (string) ($_POST['page_size'] ?? 'a4'),
            'public_profile' => isset($_POST['public_profile']) ? '1' : '0',
            'show_email' => isset($_POST['show_email']) ? '1' : '0',
            'show_phone' => isset($_POST['show_phone']) ? '1' : '0',
        ];
        // Allow-list every choice; anything unexpected falls back safely.
        if (!isset($languages[$settings['language']])) {
            $settings['language'] = $defaults['language'];
        }
        if (!isset($themes[$settings['theme']])) {
            $settings['theme'] = $defaults['theme'];
        }
        if (!isset($templates[$settings['template']])) {
            $settings['template'] = $defaults['template'];
        }
        if (!isset($pageSizes[$settings['page_size']])) {
            $settings['page_size'] = $defaults['page_size'];
        }
        $_SESSION['settings'] = $settings;
        // Keep the templates/profile pages in step with the chosen default.
        $_SESSION['template'] = $settings['template'];
        $saved = true;
    }
}

// AI status: presence only. The key itself never reaches the browser.
$aiConfigured = (string) (getenv('AI_API_KEY') ?: '') !== '';
$aiModel = trim((string) (getenv('AI_MODEL') ?: ''));

$hasDraft = isset($_SESSION['resume']) && is_array($_SESSION['resume'])
    && trim((string) ($_SESSION['resume']['name'] ?? '')) !== '';

$isArabic = $settings['language'] === 'ar';
$isLight = $settings['theme'] === 'light';
?>
<!doctype html>
<html lang="<?= e($settings['language']) ?>" dir="<?= $isArabic ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Settings — Resume &amp; Portfolio Builder</title>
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
  select{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit}
  .check{display:flex;gap:10px;align-items:flex-start;font-weight:400;margin:14px 0}
  .check input{width:20px;height:20px;margin-top:2px;flex:none}
  .btn{margin-top:20px;width:100%;padding:14px;border:0;border-radius:12px;
       background:#2563eb;color:#fff;font:inherit;font-weight:700;cursor:pointer}
  .btn.secondary{background:transparent;border:2px solid #64748b;
                 color:<?= $isLight ? '#334155' : '#cbd5e1' ?>}
  .btn.danger{background:#dc2626}
  .ok{color:<?= $isLight ? '#166534' : '#86efac' ?>;font-weight:700}
  .hint{color:<?= $isLight ? '#64748b' : '#94a3b8' ?>;font-size:.9rem}
  .status{display:inline-block;padding:4px 12px;border-radius:999px;font-weight:700;
          font-size:.85rem;background:<?= $aiConfigured ? '#dcfce7' : '#fef9c3' ?>;
          color:<?= $aiConfigured ? '#166534' : '#854d0e' ?>}
</style>
</head>
<body>
<main>
  <p><a href="index.php">&larr; Home</a></p>
  <h1>Settings</h1>
  <?php if ($saved): ?><p class="ok">Settings saved.</p><?php endif; ?>
  <?php if ($cleared): ?><p class="ok">Your saved draft data was cleared.</p><?php endif; ?>

  <form method="post">
    <section class="panel">
      <h2>Appearance</h2>
      <label for="language">Language</label>
      <select id="language" name="language">
        <?php foreach ($languages as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $settings['language'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>

      <label for="theme">Theme</label>
      <select id="theme" name="theme">
        <?php foreach ($themes as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $settings['theme'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>

      <label for="template">Default template</label>
      <select id="template" name="template">
        <?php foreach ($templates as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $settings['template'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </section>

    <section class="panel">
      <h2>Privacy</h2>
      <label class="check">
        <input type="checkbox" name="public_profile" value="1"<?= $settings['public_profile'] === '1' ? ' checked' : '' ?>>
        <span>Make my profile public</span>
      </label>
      <label class="check">
        <input type="checkbox" name="show_email" value="1"<?= $settings['show_email'] === '1' ? ' checked' : '' ?>>
        <span>Show my email on the public profile</span>
      </label>
      <label class="check">
        <input type="checkbox" name="show_phone" value="1"<?= $settings['show_phone'] === '1' ? ' checked' : '' ?>>
        <span>Show my phone number on the public profile</span>
      </label>
    </section>

    <section class="panel">
      <h2>Export</h2>
      <label for="page_size">PDF page size</label>
      <select id="page_size" name="page_size">
        <?php foreach ($pageSizes as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $settings['page_size'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <p class="hint">Used when you print or save your resume as PDF on the export page.</p>
    </section>

    <button class="btn" type="submit" name="action" value="save">Save settings</button>
    <button class="btn secondary" type="submit" name="action" value="reset">Reset to defaults</button>
  </form>

  <section class="panel">
    <h2>AI agent</h2>
    <p><span class="status"><?= $aiConfigured ? 'AI API configured' : 'Offline assistant only' ?></span></p>
    <?php if ($aiModel !== ''): ?><p class="hint">Model: <?= e($aiModel) ?></p><?php endif; ?>
    <p class="hint">The API key is set on the server as the <code>AI_API_KEY</code>
    environment variable — it is never stored in this app or shown here.
    Without it, the AI chat page uses its built-in assistant.</p>
    <p><a href="ai.php">Open AI agent chat</a></p>
  </section>

  <section class="panel">
    <h2>Your data</h2>
    <p class="hint"><?= $hasDraft
        ? 'You have a saved resume draft in this session.'
        : 'No resume draft saved yet — start on the resume page.' ?></p>
    <form method="post">
      <label class="check">
        <input type="checkbox" name="confirm_clear" value="1">
        <span>I understand this deletes my resume draft, profile extras and AI chat history from this session.</span>
      </label>
      <button class="btn danger" type="submit" name="action" value="clear-data">Clear my saved data</button>
    </form>
  </section>
</main>
</body>
</html>
