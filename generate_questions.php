<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

$host    = "localhost";
$db      = "gamedb";
$user    = "root";
$pass    = "";
$groqKey = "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";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit;
}

$userId = isset($_POST["user_id"]) ? intval($_POST["user_id"]) : 0;
if ($userId <= 0) {
    echo json_encode(["success" => false, "message" => "User ID required"]);
    exit;
}

// ── Fetch both topic and handout from the user row ─────────────────
$stmt = $conn->prepare("SELECT topic, handout FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$stmt->bind_result($topic, $handout);
$stmt->fetch();
$stmt->close();
$conn->close();

// ── Determine question source based on topic ──────────────────────
$topic = strtolower(trim($topic ?? ""));

if ($topic === "english" || $topic === "math") {
    // Prompt AI directly about the subject — no PDF needed
    $subjectLabel = ucfirst($topic); // "English" or "Math"
    $questions    = generateQuestionsAboutSubject($subjectLabel, $groqKey);
} else {
    // topic === "handout" (or anything else) → use the user's uploaded PDF
    if (empty($handout) || !file_exists($handout)) {
        echo json_encode([
            "success" => false,
            "message" => "No handout found for this user"
        ]);
        exit;
    }

    $extractedText = extractTextFromPdf($handout);
    if (empty(trim($extractedText))) {
        echo json_encode(["success" => false, "message" => "Could not extract text from PDF"]);
        exit;
    }

    $trimmedText = substr($extractedText, 0, 3000);
    $questions   = generateQuestionsFromGroq($trimmedText, $groqKey);
}

if ($questions === null) {
    echo json_encode(["success" => false, "message" => "Failed to generate questions from AI"]);
    exit;
}

echo json_encode([
    "success"   => true,
    "message"   => "Questions generated successfully",
    "questions" => $questions
]);

// ── FUNCTIONS ──────────────────────────────────────────────────────

function extractTextFromPdf(string $pdfPath): string
{
    $escapedPath = escapeshellarg($pdfPath);
    $output      = shell_exec("pdftotext $escapedPath - 2>&1");

    if (empty(trim($output ?? "")))
        $output = shell_exec("C:\\poppler\\bin\\pdftotext.exe $escapedPath - 2>&1");

    return $output ?? "";
}

// ── Generate questions about a subject directly (no PDF) ──────────
function generateQuestionsAboutSubject(string $subject, string $apiKey): ?array
{
    $prompt = "You are a quiz generator. Generate exactly 5 multiple choice questions about $subject.\n\n"
            . "Rules:\n"
            . "- Each question must have exactly 4 choices\n"
            . "- Only one choice is correct\n"
            . "- Questions should be appropriate for school-level students\n"
            . "- Return ONLY valid JSON, no explanation, no markdown, no code fences\n"
            . "- Format: [{\"question\":\"...\",\"choices\":[\"Choice A\",\"Choice B\",\"Choice C\",\"Choice D\"],\"answer\":\"Choice A\"}]";

    $payload = json_encode([
        "model"       => "llama-3.3-70b-versatile",
        "messages"    => [
            ["role" => "system", "content" => "You are a quiz generator. You only respond with valid raw JSON arrays. No markdown, no explanation."],
            ["role" => "user",   "content" => $prompt]
        ],
        "temperature" => 0.7,
        "max_tokens"  => 1500
    ]);

    return callGroqApi($payload, $apiKey);
}

// ── Generate questions from extracted PDF text ────────────────────
function generateQuestionsFromGroq(string $text, string $apiKey): ?array
{
    $prompt = "You are a quiz generator. Based on the following text, generate exactly 5 multiple choice questions.\n\n"
            . "Rules:\n"
            . "- Each question must have exactly 4 choices\n"
            . "- Only one choice is correct\n"
            . "- Return ONLY valid JSON, no explanation, no markdown, no code fences\n"
            . "- Format: [{\"question\":\"...\",\"choices\":[\"Choice A\",\"Choice B\",\"Choice C\",\"Choice D\"],\"answer\":\"Choice A\"}]\n\n"
            . "Text:\n$text";

    $payload = json_encode([
        "model"       => "llama-3.3-70b-versatile",
        "messages"    => [
            ["role" => "system", "content" => "You are a quiz generator. You only respond with valid raw JSON arrays. No markdown, no explanation."],
            ["role" => "user",   "content" => $prompt]
        ],
        "temperature" => 0.7,
        "max_tokens"  => 1500
    ]);

    return callGroqApi($payload, $apiKey);
}

// ── Shared Groq API call ───────────────────────────────────────────
function callGroqApi(string $payload, string $apiKey): ?array
{
    $ch = curl_init("https://api.groq.com/openai/v1/chat/completions");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST,           true);
    curl_setopt($ch, CURLOPT_POSTFIELDS,     $payload);
    curl_setopt($ch, CURLOPT_TIMEOUT,        30);
    curl_setopt($ch, CURLOPT_HTTPHEADER,     [
        "Content-Type: application/json",
        "Authorization: Bearer $apiKey"
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || $response === false) {
        error_log("[GenerateQuestions] Groq error ($httpCode): $response");
        return null;
    }

    $decoded   = json_decode($response, true);
    $content   = $decoded["choices"][0]["message"]["content"] ?? "";
    $content   = preg_replace('/```json|```/', '', $content);
    $content   = trim($content);

    $questions = json_decode($content, true);

    if (!is_array($questions) || count($questions) === 0) {
        error_log("[GenerateQuestions] Bad JSON from Groq: $content");
        return null;
    }

    shuffle($questions);
    return array_slice($questions, 0, 5);
}
?>