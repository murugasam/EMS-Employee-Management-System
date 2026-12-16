<?php
require_once __DIR__ . '/../inc/security.php';
require_once __DIR__ . '/../inc/env.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function ems_assistant_json(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function ems_openai_request(array $payload, string $apiKey): array
{
    $handle = curl_init('https://api.openai.com/v1/responses');
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 35,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
    ]);
    $responseBody = curl_exec($handle);
    $curlError = curl_error($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    curl_close($handle);

    if ($responseBody === false) {
        error_log('EMS assistant request failed: ' . $curlError);
        return ['status' => 0, 'body' => []];
    }
    $decoded = json_decode($responseBody, true);
    if (!is_array($decoded)) {
        error_log('EMS assistant returned a non-JSON response. HTTP ' . $status);
        return ['status' => $status ?: 502, 'body' => []];
    }
    return ['status' => $status, 'body' => $decoded];
}

function ems_response_text(array $response): string
{
    $parts = [];
    foreach (($response['output'] ?? []) as $item) {
        if (($item['type'] ?? '') !== 'message') {
            continue;
        }
        foreach (($item['content'] ?? []) as $content) {
            if (($content['type'] ?? '') === 'output_text' && isset($content['text'])) {
                $parts[] = (string) $content['text'];
            }
        }
    }
    return trim(implode("\n", $parts));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ems_assistant_json(405, ['error' => 'Use POST to send a message.']);
}
if (ems_role() === null) {
    ems_assistant_json(401, ['error' => 'Sign in to use the EMS assistant.']);
}
if (!ems_valid_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    ems_assistant_json(403, ['error' => 'Refresh the assistant page and try again.']);
}

$rawBody = file_get_contents('php://input');
if (strlen($rawBody) > 22000) {
    ems_assistant_json(413, ['error' => 'That conversation is too long. Start a new message.']);
}
$request = json_decode($rawBody, true);
if (!is_array($request) || ($request['consent'] ?? false) !== true) {
    ems_assistant_json(428, ['error' => 'Confirm consent before sending this message to OpenAI.']);
}

$apiKey = ems_env('OPENAI_API_KEY');
if ($apiKey === null) {
    ems_assistant_json(503, ['error' => 'AI is not configured yet. Add OPENAI_API_KEY to the local .env file and restart PHP.']);
}
if (!function_exists('curl_init')) {
    ems_assistant_json(503, ['error' => 'The server needs the PHP cURL extension to connect to the AI provider.']);
}

$now = time();
$recentCalls = array_values(array_filter(
    $_SESSION['ems_ai_calls'] ?? [],
    static fn ($timestamp) => is_int($timestamp) && $timestamp > $now - 3600
));
if (count($recentCalls) >= 20) {
    ems_assistant_json(429, ['error' => 'You’ve reached the current assistant limit. Please try again later.']);
}
$recentCalls[] = $now;
$_SESSION['ems_ai_calls'] = $recentCalls;

$messages = $request['messages'] ?? null;
if (!is_array($messages) || count($messages) < 1 || count($messages) > 8) {
    ems_assistant_json(400, ['error' => 'Send between one and eight recent messages.']);
}

$input = [];
$totalCharacters = 0;
foreach ($messages as $message) {
    if (!is_array($message) || !in_array($message['role'] ?? '', ['user', 'assistant'], true) || !is_string($message['content'] ?? null)) {
        ems_assistant_json(400, ['error' => 'The conversation format is not valid.']);
    }
    $content = trim($message['content']);
    if ($content === '' || strlen($content) > 2000) {
        ems_assistant_json(400, ['error' => 'Each message must be between 1 and 2,000 characters.']);
    }
    $totalCharacters += strlen($content);
    $input[] = ['role' => $message['role'], 'content' => $content];
}
if ($totalCharacters > 9000 || end($input)['role'] !== 'user') {
    ems_assistant_json(400, ['error' => 'Send a shorter message to the assistant.']);
}

$role = ems_role();
$pages = $role === 'admin'
    ? [
        'leave_requests' => ['label' => 'Open leave management', 'path' => 'Admin/leave_record.php'],
        'admin_accounts' => ['label' => 'Open administrator accounts', 'path' => 'Admin/user-record.php'],
        'add_admin' => ['label' => 'Open add administrator', 'path' => 'Admin/add-admin.php'],
    ]
    : [
        'apply_leave' => ['label' => 'Open apply for leave', 'path' => 'Employee/apply_leave.php'],
        'leave_history' => ['label' => 'Open leave history', 'path' => 'Employee/leave_history.php'],
        'my_profile' => ['label' => 'Open my profile', 'path' => 'Employee/profile.php'],
    ];
$pageOptions = array_keys($pages);
$instructions = "You are the EMS People Assistant in an Employee Management System. Help the signed-in user understand this portal, find an authorized page, and draft routine HR messages. The user role is {$role}. You have no access to employee records, payroll, leave data, passwords or official policy documents. Do not ask for confidential or personal details. Do not claim to submit, approve, decline, edit or look up any record. HR policy, legal and employment decisions must be confirmed with the user's HR team. Keep answers concise, practical and kind. When an existing portal page would help, call suggest_ems_page with the matching page key. Available page keys for this role: " . implode(', ', $pageOptions) . '. If a request asks for an action you cannot take, say so and point to the relevant portal page if one exists.';
$tool = [
    'type' => 'function',
    'name' => 'suggest_ems_page',
    'description' => 'Suggest a page available to the current user. This opens no page and does not modify any EMS data.',
    'parameters' => [
        'type' => 'object',
        'properties' => ['page' => ['type' => 'string', 'enum' => $pageOptions]],
        'required' => ['page'],
        'additionalProperties' => false,
    ],
    'strict' => true,
];
$payload = [
    'model' => ems_env('OPENAI_MODEL', 'gpt-6.2-sol'),
    'instructions' => $instructions,
    'input' => $input,
    'tools' => [$tool],
    'tool_choice' => 'auto',
    'max_output_tokens' => 500,
    'store' => false,
];

$firstResult = ems_openai_request($payload, $apiKey);
if ($firstResult['status'] < 200 || $firstResult['status'] >= 300) {
    error_log('EMS assistant provider returned HTTP ' . $firstResult['status']);
    ems_assistant_json(502, ['error' => 'The AI provider could not answer right now. Please try again shortly.']);
}
$providerResponse = $firstResult['body'];
$action = null;
$toolOutput = [];
foreach (($providerResponse['output'] ?? []) as $item) {
    if (($item['type'] ?? '') !== 'function_call' || ($item['name'] ?? '') !== 'suggest_ems_page') {
        continue;
    }
    $arguments = json_decode((string) ($item['arguments'] ?? ''), true);
    $pageKey = is_array($arguments) ? ($arguments['page'] ?? '') : '';
    $callId = (string) ($item['call_id'] ?? '');
    if ($callId === '') {
        continue;
    }
    if (is_string($pageKey) && isset($pages[$pageKey])) {
        $page = $pages[$pageKey];
        $action = ['label' => $page['label'], 'href' => ems_base_url() . $page['path']];
        $outputText = 'The user can open the ' . $page['label'] . ' page.';
    } else {
        $outputText = 'No page was selected. Explain that you cannot perform that action.';
    }
    $toolOutput[] = ['type' => 'function_call_output', 'call_id' => $callId, 'output' => $outputText];
}

$answer = ems_response_text($providerResponse);
if ($toolOutput) {
    $followUpPayload = $payload;
    $followUpPayload['input'] = array_merge($input, $providerResponse['output'] ?? [], $toolOutput);
    $followUpPayload['tool_choice'] = 'none';
    $followUp = ems_openai_request($followUpPayload, $apiKey);
    if ($followUp['status'] >= 200 && $followUp['status'] < 300) {
        $followUpAnswer = ems_response_text($followUp['body']);
        if ($followUpAnswer !== '') {
            $answer = $followUpAnswer;
        }
    } else {
        error_log('EMS assistant follow-up returned HTTP ' . $followUp['status']);
    }
}
if ($answer === '') {
    $answer = $action ? 'Here’s the page for that task.' : 'I’m not sure I can help with that one. Please check with your EMS administrator.';
}

ems_assistant_json(200, ['answer' => $answer, 'action' => $action]);
