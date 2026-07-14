<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/translate.php';

$user = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$rawText = trim((string)($body['text'] ?? ''));
$fileName = trim((string)($body['fileName'] ?? '')) ?: null;

if (mb_strlen($rawText) < 50) {
    json_out(['success' => false, 'error' => 'Paste more resume text (at least 50 characters) to grade it.']);
}

// ---------------------------------------------------------------
// Language detection + translation. The scoring engine below is
// English-only (English word lists for action verbs, clichés, etc.),
// so non-English resumes are auto-translated to English first. The
// original text is preserved in $rawText for reference if ever needed.
// ---------------------------------------------------------------
$translation = detect_and_translate($rawText);
$text = $translation['text']; // English text used for scoring from here on

// ---------------------------------------------------------------
// Heuristic scoring engine. Each metric returns 0-100.
// ---------------------------------------------------------------
$lower = mb_strtolower($text);
$words = preg_split('/\s+/', trim($text));
$wordCount = count($words);
$notes = [];

// 1. Contact info present
$hasEmail = (bool)preg_match('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', $text);
$hasPhone = (bool)preg_match('/(\+?\d[\d\-\s().]{7,}\d)/', $text);
$contactScore = ($hasEmail ? 60 : 0) + ($hasPhone ? 40 : 0);
if (!$hasEmail) $notes[] = ['sev' => 'red', 'text' => 'No email address detected — recruiters need a direct way to reach you.'];
if (!$hasPhone) $notes[] = ['sev' => 'amber', 'text' => 'No phone number detected.'];

// 2. Quantified achievements (numbers / % / $)
preg_match_all('/(\$\s?\d[\d,]*|\d+(\.\d+)?\s?%|\b\d{2,}\b)/', $text, $numMatches);
$numHits = count($numMatches[0]);
$quantScore = min(100, $numHits * 12);
if ($numHits === 0) {
    $notes[] = ['sev' => 'red', 'text' => 'No quantified results found. Add numbers — "grew signups 32%" beats "grew signups".'];
} elseif ($numHits < 3) {
    $notes[] = ['sev' => 'amber', 'text' => 'Only a few metrics found — add more measurable outcomes to bullet points.'];
}

// 3. Action verbs at start of bullets vs weak phrases
$weakPhrases = ['responsible for', 'worked on', 'helped with', 'duties included', 'in charge of', 'tasked with'];
$weakHits = 0;
$highlighted = htmlspecialchars($text, ENT_QUOTES);
foreach ($weakPhrases as $phrase) {
    $count = substr_count($lower, $phrase);
    $weakHits += $count;
    if ($count > 0) {
        $highlighted = preg_replace('/(' . preg_quote($phrase, '/') . ')/i', '<mark>$1</mark>', $highlighted);
    }
}
$actionVerbs = ['led', 'built', 'launched', 'designed', 'managed', 'created', 'improved', 'reduced', 'increased', 'delivered', 'drove', 'implemented', 'automated', 'negotiated', 'shipped'];
$verbHits = 0;
foreach ($actionVerbs as $verb) {
    $verbHits += substr_count($lower, $verb);
}
$verbScore = max(0, min(100, ($verbHits * 15) - ($weakHits * 20)));
if ($weakHits > 0) {
    $notes[] = ['sev' => 'red', 'text' => "Found {$weakHits} passive phrase(s) like \"responsible for\" — replace with a strong action verb."];
}
if ($verbHits === 0) {
    $notes[] = ['sev' => 'amber', 'text' => 'Few strong action verbs detected (e.g. "led", "built", "launched").'];
}

// 4. Length check (ideal ~350-700 words for most resumes)
if ($wordCount < 150) {
    $lengthScore = max(20, ($wordCount / 150) * 70);
    $notes[] = ['sev' => 'amber', 'text' => 'Resume looks short — make sure key experience and skills are fully represented.'];
} elseif ($wordCount > 900) {
    $lengthScore = max(30, 100 - (($wordCount - 900) / 20));
    $notes[] = ['sev' => 'amber', 'text' => 'Resume is long — tighten bullets and cut anything older than ~10 years or less relevant.'];
} else {
    $lengthScore = 100;
}
$lengthScore = max(0, min(100, $lengthScore));

// 5. Structure — section headers present
$sections = ['experience', 'education', 'skills', 'summary', 'projects', 'certification'];
$sectionHits = 0;
foreach ($sections as $s) {
    if (str_contains($lower, $s)) $sectionHits++;
}
$structureScore = min(100, $sectionHits * 28);
if ($sectionHits < 3) {
    $notes[] = ['sev' => 'amber', 'text' => 'Add clear section headers (Experience, Education, Skills) so scanners and ATS parse it correctly.'];
}

// 6. Bullet formatting (line breaks / bullet chars)
$bulletHits = preg_match_all('/^\s*[•\-\*]/m', $text);
$bulletScore = min(100, $bulletHits * 10);
if ($bulletHits < 3) {
    $notes[] = ['sev' => 'amber', 'text' => 'Use bullet points for experience entries — dense paragraphs are harder to scan.'];
}

// 7. Buzzword / cliché density
$cliches = ['team player', 'hard worker', 'go-getter', 'think outside the box', 'detail-oriented', 'results-driven', 'synergy'];
$clicheHits = 0;
foreach ($cliches as $c) {
    $count = substr_count($lower, $c);
    $clicheHits += $count;
    if ($count > 0) {
        $highlighted = preg_replace('/(' . preg_quote($c, '/') . ')/i', '<mark>$1</mark>', $highlighted);
    }
}
$clicheScore = max(0, 100 - ($clicheHits * 25));
if ($clicheHits > 0) {
    $notes[] = ['sev' => 'amber', 'text' => "Found {$clicheHits} overused phrase(s) (e.g. \"team player\") — show it with a result instead of stating it."];
}

if (empty($notes)) {
    $notes[] = ['sev' => 'teal', 'text' => 'Clean pass — no major red flags found in this check.'];
}

if ($translation['translated']) {
    array_unshift($notes, [
        'sev'  => 'amber',
        'text' => "Detected language: {$translation['langName']} — this resume was auto-translated to English before scoring. Translation quality can affect a few points; treat the score as approximate.",
    ]);
}

$breakdown = [
    'contact'    => (int)round($contactScore),
    'metrics'    => (int)round($quantScore),
    'actionVerbs'=> (int)round($verbScore),
    'length'     => (int)round($lengthScore),
    'structure'  => (int)round($structureScore),
    'formatting' => (int)round($bulletScore),
    'tone'       => (int)round($clicheScore),
];

$overall = (int)round(array_sum($breakdown) / count($breakdown));

// ---------------------------------------------------------------
// Persist
// ---------------------------------------------------------------
try {
    $pdo = get_pdo();
    try {
        // Preferred path: schema has been migrated to include detected_lang.
        $stmt = $pdo->prepare(
            'INSERT INTO resume_ratings (user_id, file_name, overall_score, breakdown_json, notes_json, detected_lang)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user['id'],
            $fileName,
            $overall,
            json_encode($breakdown),
            json_encode($notes),
            $translation['lang'],
        ]);
    } catch (PDOException $e) {
        // Fallback for existing databases that haven't run the migration yet
        // (see README) — save everything except the language column.
        $stmt = $pdo->prepare(
            'INSERT INTO resume_ratings (user_id, file_name, overall_score, breakdown_json, notes_json)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user['id'],
            $fileName,
            $overall,
            json_encode($breakdown),
            json_encode($notes),
        ]);
    }
    $ratingId = $pdo->lastInsertId();
} catch (PDOException $e) {
    json_out(['success' => false, 'error' => 'Could not save rating. Check your database setup.'], 500);
}

json_out([
    'success'             => true,
    'ratingId'            => $ratingId,
    'overall'             => $overall,
    'breakdown'           => $breakdown,
    'notes'               => $notes,
    'highlighted'         => $highlighted,
    'detectedLanguage'    => $translation['lang'],
    'detectedLanguageName'=> $translation['langName'],
    'translated'          => $translation['translated'],
]);
