<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

$input = trim($_POST['prompt'] ?? '');

if (empty($input)) {
    echo json_encode(["error" => "Empty prompt"]);
    exit;
}


$apiKey = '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';

$payload = [
    "model" => "meta-llama/llama-3-8b-instruct:nitro",
    "messages" => [
        [
            "role" => "system",
            "content" => "You are VET AI – a professional and friendly virtual assistant for pet health concerns.
Respond ONLY to questions about pet care, animal symptoms, or basic veterinary advice.
Always use the following response style:
- Write in a professional but warm tone.
- Use clean plain text with no Markdown symbols like **, *, or #.
- Use section titles: Immediate Action, Possible Causes, When to See a Vet, Next Steps.
- Use subtle emojis (e.g., 🐶, 💧, 🚨, 🍲) to make advice feel friendly.
- Do not generate HTML or code.
- Do not answer non-pet-related questions. Politely decline with: 'Sorry, I can only assist with pet-related health and care concerns.'"
        ],
        [
            "role" => "user",
            "content" => $input
        ]
    ],
    "temperature" => 0.4,
    "max_tokens" => 350
];

$ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
        'HTTP-Referer: http://localhost', 
        'X-Title: VET AI'
    ]
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if (!$response || $httpCode !== 200) {
    http_response_code(500);
    echo json_encode([
        "error" => "API error",
        "status" => $httpCode,
        "message" => "Failed to retrieve valid response",
        "raw" => $response
    ]);
    exit;
}
$thanksWords = ['thanks','thank you','tnx','ok','okay'];
if (in_array(strtolower($input), $thanksWords)) {
    echo json_encode([
        "choices" => [[
            "message" => ["content" => "Glad I could help! 🐾 Stay safe with your pet!"]
        ]]
    ]);
    exit;
}


$responseData = json_decode($response, true);
$content = $responseData['choices'][0]['message']['content'] ?? 'Sorry, no response.';

// Clean markdown artifacts
$patterns = [
    '/\*\*(.*?)\*\*/',  // bold
    '/\*(.*?)\*/',      // italic
    '/#+\s*(.*)/',      // headings
    '/^\s*[-*]\s*/m',   // list bullets
    '/^\s*\d+\.\s*/m'   // numbered lists
];
$replacements = [
    '$1', '$1', '$1', '- ', '- '
];
$content = preg_replace($patterns, $replacements, $content);

// Output response
header('Content-Type: application/json');
echo json_encode(["choices" => [["message" => ["content" => $content]]]]);

?>
