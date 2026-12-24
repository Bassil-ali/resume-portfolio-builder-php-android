<?php
// Day 4: AI agent chat — get help improving your resume and portfolio.
// AI provider is configured by environment variables only (never commit keys):
//   AI_API_KEY  - API key for an OpenAI-compatible chat endpoint
//   AI_API_URL  - e.g. https://api.openai.com/v1/chat/completions
//   AI_MODEL    - model name to request
// With no key configured, a built-in offline assistant answers from your
// saved resume draft, so the page still works on its own.
declare(strict_types=1);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$draft = isset($_SESSION['resume']) && is_array($_SESSION['resume']) ? $_SESSION['resume'] : [];
$draftValue = static function (string $key) use ($draft): string {
    return trim((string) ($draft[$key] ?? ''));
};
$hasDraft = $draftValue('name') !== '' || $draftValue('title') !== '';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = (string) $_SESSION['csrf'];

if (!isset($_SESSION['ai_chat']) || !is_array($_SESSION['ai_chat'])) {
    $_SESSION['ai_chat'] = [];
}

/** Built-in assistant used when no AI provider is configured. */
function offlineReply(string $message, callable $draftValue): string
{
    $text = strtolower($message);
    $name = $draftValue('name');
    $title = $draftValue('title');
    $summary = $draftValue('summary');
    $skills = array_values(array_filter(array_map('trim', explode(',', $draftValue('skills')))));
    $experience = $draftValue('experience');

    if (str_contains($text, 'summary')) {
        if ($summary === '') {
            $who = $title !== '' ? $title : 'professional';
            return "Your summary is empty. Try this starter and edit it: \""
                . $who . " with hands-on experience building and shipping real products. "
                . "Strong at turning requirements into clean, working software and communicating clearly with clients and teams.\" "
                . "Add your years of experience and one measurable result to make it yours.";
        }
        $words = str_word_count($summary);
        $advice = $words < 30
            ? 'It is quite short (' . $words . ' words). Aim for 40-70 words: role, years, top strengths, one result.'
            : 'Length looks good (' . $words . ' words). Check it names your role, years, top strengths and one measurable result.';
        return 'Current summary: "' . $summary . '" ' . $advice;
    }

    if (str_contains($text, 'skill')) {
        if ($skills === []) {
            return 'No skills saved yet. Add 8-12 skills on the Resume page, strongest first, '
                . 'mixing languages, frameworks and tools that match the jobs you want.';
        }
        return 'You list ' . count($skills) . ' skills: ' . implode(', ', $skills) . '. '
            . 'Keep the strongest 8-12, order them for the target job, and drop anything you could not discuss in an interview.';
    }

    if (str_contains($text, 'interview')) {
        $role = $title !== '' ? $title : 'your target role';
        return 'Interview prep for ' . $role . ': prepare a 60-second intro (who you are, best project, what you want next), '
            . 'two stories with a problem, your action and a measurable result, and one honest answer about a weakness you are improving.';
    }

    if (str_contains($text, 'experience') || str_contains($text, 'bullet')) {
        if ($experience === '') {
            return 'Your experience section is empty. For each job add: title, company, dates, then 3-5 bullets '
                . 'starting with an action verb and ending with a result (users, speed, revenue, time saved).';
        }
        return 'Strong bullets follow: action verb + what you built + measurable result. '
            . 'Rewrite any bullet that only lists duties, and put numbers wherever you honestly can.';
    }

    if (str_contains($text, 'portfolio') || str_contains($text, 'template')) {
        return 'Pick a template on the Templates page, then make sure your portfolio shows: who you are, '
            . 'your best 3-5 projects with links, your skills, and a clear contact button. '
            . 'One strong project with screenshots beats ten unfinished ones.';
    }

    $missing = [];
    foreach (['name', 'title', 'email', 'summary', 'skills', 'experience', 'education'] as $field) {
        if ($draftValue($field) === '') {
            $missing[] = $field;
        }
    }
    $greeting = $name !== '' ? 'Hi ' . $name . '. ' : '';
    if ($missing === []) {
        return $greeting . 'Your resume draft looks complete. Ask me about your summary, skills, '
            . 'experience bullets, portfolio, or interview prep for the next improvement.';
    }
    return $greeting . 'Your draft is still missing: ' . implode(', ', $missing) . '. '
        . 'Fill those in on the Resume page, or ask me about your summary, skills, experience, portfolio, or interview prep.';
}

/** Ask the configured AI provider; returns null so the caller can fall back. */
function providerReply(string $message, array $history, callable $draftValue): ?string
{
    $apiKey = (string) (getenv('AI_API_KEY') ?: '');
    $apiUrl = (string) (getenv('AI_API_URL') ?: '');
    if ($apiKey === '' || $apiUrl === '') {
        return null;
    }
    $model = (string) (getenv('AI_MODEL') ?: 'gpt-4o-mini');

    $context = 'You are a helpful resume and portfolio coach inside a mobile app. '
        . 'Answer briefly and practically. User draft: name=' . $draftValue('name')
        . ', title=' . $draftValue('title')
        . ', summary=' . $draftValue('summary')
        . ', skills=' . $draftValue('skills') . '.';
    $messages = [['role' => 'system', 'content' => $context]];
    foreach (array_slice($history, -6) as $turn) {
        $messages[] = ['role' => (string) $turn['role'], 'content' => (string) $turn['text']];
    }
    $messages[] = ['role' => 'user', 'content' => $message];

    $payload = json_encode(['model' => $model, 'messages' => $messages]);
    if ($payload === false) {
        return null;
    }
    $contextOptions = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nAuthorization: Bearer " . $apiKey . "\r\n",
            'content' => $payload,
            'timeout' => 20,
            'ignore_errors' => true,
        ],
    ]);
    $response = @file_get_contents($apiUrl, false, $contextOptions);
    if ($response === false) {
        return null;
    }
    $decoded = json_decode($response, true);
    $reply = $decoded['choices'][0]['message']['content'] ?? null;
    return is_string($reply) && trim($reply) !== '' ? trim($reply) : null;
}

$quickPrompts = [
    'Improve my summary',
    'Review my skills',
    'Help with experience bullets',
    'Portfolio advice',
    'Interview prep',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenOk = hash_equals($csrf, (string) ($_POST['csrf'] ?? ''));
    if ($tokenOk && isset($_POST['clear'])) {
        $_SESSION['ai_chat'] = [];
    } elseif ($tokenOk) {
        $message = trim((string) ($_POST['message'] ?? ''));
        if ($message !== '') {
            $message = substr($message, 0, 1000);
            $reply = providerReply($message, $_SESSION['ai_chat'], $draftValue);
            $source = 'AI provider';
            if ($reply === null) {
                $reply = offlineReply($message, $draftValue);
                $source = 'built-in assistant';
            }
            $_SESSION['ai_chat'][] = ['role' => 'user', 'text' => $message];
            $_SESSION['ai_chat'][] = ['role' => 'assistant', 'text' => $reply, 'source' => $source];
            $_SESSION['ai_chat'] = array_slice($_SESSION['ai_chat'], -20);
        }
    }
    header('Location: ai.php');
    exit;
}

$providerConfigured = (string) (getenv('AI_API_KEY') ?: '') !== ''
    && (string) (getenv('AI_API_URL') ?: '') !== '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>AI Agent — Resume &amp; Portfolio Builder</title>
<style>
  body { font-family: system-ui, sans-serif; margin: 0; background: #f8fafc; color: #111827; }
  header { background: #2563eb; color: #fff; padding: 16px; }
  header h1 { margin: 0 0 8px; font-size: 1.3rem; }
  nav a { color: #dbeafe; margin-right: 14px; text-decoration: none; font-weight: 600; }
  main { max-width: 760px; margin: 0 auto; padding: 16px; }
  .status { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 10px 12px; font-size: .9rem; }
  .chat { display: flex; flex-direction: column; gap: 10px; margin: 16px 0; }
  .msg { max-width: 85%; padding: 10px 12px; border-radius: 14px; white-space: pre-wrap; line-height: 1.45; }
  .msg.user { align-self: flex-end; background: #2563eb; color: #fff; border-bottom-right-radius: 4px; }
  .msg.assistant { align-self: flex-start; background: #fff; border: 1px solid #e5e7eb; border-bottom-left-radius: 4px; }
  .msg small { display: block; margin-top: 6px; opacity: .7; font-size: .72rem; }
  .quick { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
  .quick button { background: #fff; border: 1px solid #2563eb; color: #2563eb; border-radius: 999px; padding: 7px 12px; cursor: pointer; }
  form.ask { display: flex; gap: 8px; }
  form.ask input[type="text"] { flex: 1; padding: 12px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 1rem; }
  form.ask button, .clear button { background: #2563eb; color: #fff; border: 0; border-radius: 10px; padding: 12px 18px; font-weight: 600; cursor: pointer; }
  .clear button { background: #e5e7eb; color: #374151; padding: 8px 12px; }
  .empty { color: #6b7280; text-align: center; padding: 24px 8px; }
</style>
</head>
<body>
<header>
  <h1>AI Agent</h1>
  <nav>
    <a href="index.php">Home</a>
    <a href="resume.php">Resume</a>
    <a href="templates.php">Templates</a>
    <a href="ai.php">AI Agent</a>
  </nav>
</header>
<main>
  <p class="status">
    <?php if ($providerConfigured): ?>
      AI provider configured via environment variables.
    <?php else: ?>
      No AI provider configured yet (set <code>AI_API_KEY</code>, <code>AI_API_URL</code> and
      <code>AI_MODEL</code> in the server environment) — the built-in assistant is answering
      <?php if ($hasDraft): ?>from your saved resume draft.<?php else: ?>; save a draft on the Resume page for personalised help.<?php endif; ?>
    <?php endif; ?>
  </p>

  <div class="chat">
    <?php if ($_SESSION['ai_chat'] === []): ?>
      <p class="empty">Ask for help with your summary, skills, experience bullets, portfolio, or interview prep.</p>
    <?php endif; ?>
    <?php foreach ($_SESSION['ai_chat'] as $turn): ?>
      <div class="msg <?= e((string) $turn['role']) ?>"><?= e((string) $turn['text']) ?><?php if (!empty($turn['source'])): ?><small><?= e((string) $turn['source']) ?></small><?php endif; ?></div>
    <?php endforeach; ?>
  </div>

  <form method="post" class="quick">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <?php foreach ($quickPrompts as $prompt): ?>
      <button type="submit" name="message" value="<?= e($prompt) ?>"><?= e($prompt) ?></button>
    <?php endforeach; ?>
  </form>

  <form method="post" class="ask">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="text" name="message" maxlength="1000" placeholder="Ask the AI agent…" autocomplete="off" required>
    <button type="submit">Send</button>
  </form>

  <?php if ($_SESSION['ai_chat'] !== []): ?>
    <form method="post" class="clear" style="margin-top:12px">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <button type="submit" name="clear" value="1">Clear chat</button>
    </form>
  <?php endif; ?>
</main>
</body>
</html>
