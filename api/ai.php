<?php
/** AI assistant endpoint (server-side API key only). */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/ai.php';

if (!is_logged_in()) {
    json_response(['ok' => false, 'message' => 'Please sign in to use the maintenance assistant.'], 401);
}
if (!is_post()) {
    json_response(['ok' => false, 'message' => 'POST required.'], 405);
}
require_csrf();

$input = json_input();
$action = $input['action'] ?? 'analyze';
$description = ai_clean_text((string) ($input['description'] ?? ''));
$title = ai_clean_text((string) ($input['title'] ?? ''));

if (mb_strlen($description) < 5) {
    json_response(['ok' => false, 'message' => 'Add a few more details about the issue first.'], 422);
}
if (mb_strlen($description) > 2000) {
    json_response(['ok' => false, 'message' => 'Keep the description under 2,000 characters.'], 422);
}

$analysis = ai_analyze_issue($description, $title);
$public = ai_public_mode();

if ($action === 'improve') {
    json_response([
        'ok' => true,
        'action' => 'improve',
        'improved_description' => $analysis['improved_description'],
        'category' => $analysis['category'],
        'priority' => $analysis['priority'],
        'mode' => $analysis['mode'],
        'mode_label' => $analysis['mode'] === 'ai' ? 'AI connected' : 'Demo mode',
        'notice' => $analysis['notice'],
    ]);
}

$response = [
    'ok' => true,
    'action' => 'analyze',
    'category' => $analysis['category'],
    'priority' => $analysis['priority'],
    'safety_warning' => $analysis['safety_warning'],
    'summary' => $analysis['summary'],
    'improved_description' => $analysis['improved_description'],
    'mode' => $analysis['mode'],
    'mode_label' => $analysis['mode'] === 'ai' ? 'AI connected' : 'Demo mode',
    'notice' => $analysis['notice'],
    'configured_mode' => $public['mode'],
];
json_response($response);
