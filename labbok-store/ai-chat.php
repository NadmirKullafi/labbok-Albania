<?php
require __DIR__ . '/app.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}
if (ANTHROPIC_API_KEY === '') {
    echo json_encode(['error' => 'The AI assistant is not configured yet.']);
    exit;
}

// Light per-session throttle to limit abuse of the paid API (≈20 / 5 min).
$now = time();
$hits = array_filter($_SESSION['ai_hits'] ?? [], fn($t) => $t > $now - 300);
if (count($hits) >= 20) {
    http_response_code(429);
    echo json_encode(['error' => 'Please slow down a moment and try again shortly.']);
    exit;
}
$hits[] = $now;
$_SESSION['ai_hits'] = array_values($hits);

$input = json_decode(file_get_contents('php://input'), true);
$history = is_array($input['messages'] ?? null) ? $input['messages'] : [];

// Sanitize: keep only role/content, cap length and turns
$messages = [];
foreach (array_slice($history, -12) as $m) {
    $role = ($m['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
    $content = trim((string) ($m['content'] ?? ''));
    if ($content === '') continue;
    $messages[] = ['role' => $role, 'content' => mb_substr($content, 0, 2000)];
}
if (!$messages || $messages[0]['role'] !== 'user') {
    echo json_encode(['error' => 'Ask a question to get started.']);
    exit;
}

// Build a compact catalog so the model only recommends real products.
$catalog = '';
try {
    $rows = db()->query(
        'SELECT p.name, p.price, p.size, c.name AS category
         FROM ' . tbl('products') . ' p LEFT JOIN ' . tbl('categories') . ' c ON c.id = p.category_id
         WHERE p.is_published = 1 ORDER BY c.name, p.name'
    )->fetchAll();
    foreach ($rows as $r) {
        $catalog .= '- ' . $r['name'] . ' (' . ($r['category'] ?: 'Other') . ')'
            . ($r['size'] ? ', ' . $r['size'] : '') . ' — ' . number_format((float) $r['price'], 0) . " ALL\n";
    }
} catch (Throwable $e) { /* catalog optional */ }

$system = "You are the shopping assistant for LABBOK, an organic cosmetics store in Albania. "
    . "Be warm, concise, and helpful. Recommend ONLY products from the catalog below; never invent products or prices. "
    . "Prices are in Albanian Lek (ALL). For order tracking, point customers to the 'Track order' page; for anything you can't resolve, suggest the Contact page or live chat. "
    . "If asked something unrelated to skincare or the store, gently steer back.\n\nCATALOG:\n" . $catalog;

$payload = json_encode([
    'model'      => ANTHROPIC_MODEL,
    'max_tokens' => 1024,
    'system'     => $system,
    'messages'   => $messages,
], JSON_UNESCAPED_UNICODE);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'content-type: application/json',
        'x-api-key: ' . ANTHROPIC_API_KEY,
        'anthropic-version: 2023-06-01',
    ],
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_TIMEOUT => 60,
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$cErr = curl_error($ch);
curl_close($ch);

if ($resp === false) {
    error_log('ai-chat.php: curl_exec failed: ' . $cErr);
    echo json_encode(['error' => 'Could not reach the assistant. Please try again.']);
    exit;
}
$data = json_decode($resp, true);
if ($code !== 200 || !is_array($data)) {
    echo json_encode(['error' => 'The assistant is unavailable right now.']);
    exit;
}
if (($data['stop_reason'] ?? '') === 'refusal') {
    echo json_encode(['reply' => "I'm sorry, I can't help with that. Ask me about our products and I'll gladly help."]);
    exit;
}

$reply = '';
foreach ($data['content'] ?? [] as $block) {
    if (($block['type'] ?? '') === 'text') { $reply .= $block['text']; }
}
echo json_encode(['reply' => $reply !== '' ? $reply : "Sorry, I didn't catch that — could you rephrase?"]);
