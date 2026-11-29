<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/db.php';

$input       = json_decode(file_get_contents('php://input'), true);
$userMessage = trim($input['message'] ?? '');
$history     = $input['history'] ?? [];

if (empty($userMessage)) {
    http_response_code(400);
    echo json_encode(['error' => 'Message is required']);
    exit;
}

$msgLower  = strtolower($userMessage);
$dbContext = '';
$webContext = '';

// ─────────────────────────────────────────────────────────────
// STEP 1 — Classify intent PRECISELY
// ─────────────────────────────────────────────────────────────

// Detect blood group mentions
$bloodGroups = ['ab+', 'ab-', 'a+', 'a-', 'b+', 'b-', 'o+', 'o-'];
$foundGroup  = null;
foreach ($bloodGroups as $bg) {
    if (str_contains($msgLower, $bg)) { $foundGroup = strtoupper($bg); break; }
}

// Detect campus mentions
$campusMap = [
    'dhaka university' => 'Dhaka University',
    'buet'             => 'BUET',
    'nsu'              => 'NSU',
    'brac university'  => 'BRAC University',
    'bracu'            => 'BRAC University',
    'aiub'             => 'AIUB',
];
$foundCampus = null;
foreach ($campusMap as $keyword => $name) {
    if (str_contains($msgLower, $keyword)) { $foundCampus = $name; break; }
}

// ── Flexible intent detection ─────────────────────────────────

// Has donor-related words?
$hasDonorWord   = preg_match('/\bdonor(s)?\b/', $msgLower);
// Has request-related words?
$hasRequestWord = preg_match('/\brequest(s)?\b/', $msgLower);
// Has action words (show, find, list, get, search, display)?
$hasActionWord  = preg_match('/\b(show|find|get|list|search|display|give me|tell me|what are|who are)\b/', $msgLower);
// Has blood-context words?
$hasBloodWord   = preg_match('/\b(blood|donate|donation|donor)\b/', $msgLower);
// Has urgency words?
$hasUrgency     = preg_match('/\b(urgent|critical|emergency|open|active|pending)\b/', $msgLower);

// DONOR QUERY: explicit donor phrases OR (action + donor word) OR (blood group + donor/blood/find context)
$isDonorQuery   = preg_match('/\b(find donor|search donor|show donor|list donor|available donor|donor list|who can donate|need donor|looking for donor)\b/', $msgLower)
               || ($hasDonorWord && ($hasActionWord || $hasBloodWord))
               || ($foundGroup && preg_match('/\b(donor|donate|blood|find|search|who|available|show|list)\b/', $msgLower));

// REQUEST QUERY: has "request(s)" word + any blood/urgency/action context
// OR urgency word + blood word (implies a request search)
$isRequestQuery = ($hasRequestWord && ($hasBloodWord || $hasUrgency || $hasActionWord))
               || ($hasUrgency && $hasBloodWord && !$hasDonorWord)
               || ($foundGroup && $hasRequestWord);

// STATS QUERY
$isStatsQuery   = preg_match('/\b(stats|statistics|how many|count|total donor|donor count|number of donor|summary|overview|platform data)\b/', $msgLower);

// NAME SEARCH
$isNameSearch   = preg_match('/\b(find|search|look)\b.{0,20}\b(donor named|person named|donor called|someone named)\b/i', $msgLower)
               || preg_match('/\bfind\s+[A-Z][a-z]+/i', $userMessage);

// ── Is this a general (non-platform) question? ────────────────
$isBloodRelated = preg_match('/\b(blood|donor|donate|donation|eligib|transfus|hemoglobin|plasma|platelet|red cell|rakta|campus|register|request|urgent|critical)\b/', $msgLower);
$isGeneral      = !$isBloodRelated && !$isDonorQuery && !$isRequestQuery && !$isStatsQuery && !$isNameSearch && !$foundGroup;

// ─────────────────────────────────────────────────────────────
// STEP 2 — Web search for general questions (DuckDuckGo)
// ─────────────────────────────────────────────────────────────
if ($isGeneral) {
    $query     = urlencode($userMessage);
    $ddgUrl    = "https://api.duckduckgo.com/?q={$query}&format=json&no_html=1&skip_disambig=1";

    $ch = curl_init($ddgUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERAGENT      => 'RAKTA-Chatbot/1.0',
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $ddgRaw  = curl_exec($ch);
    $ddgCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($ddgCode === 200 && $ddgRaw) {
        $ddg = json_decode($ddgRaw, true);

        $abstract = trim($ddg['AbstractText'] ?? '');
        $answer   = trim($ddg['Answer'] ?? '');
        $infobox  = '';

        // Collect Infobox data if available
        if (!empty($ddg['Infobox']['content'])) {
            $rows = [];
            foreach (array_slice($ddg['Infobox']['content'], 0, 6) as $item) {
                if (!empty($item['label']) && !empty($item['value'])) {
                    $rows[] = "• {$item['label']}: {$item['value']}";
                }
            }
            $infobox = implode("\n", $rows);
        }

        // Related topics as fallback
        $related = '';
        if (empty($abstract) && empty($answer) && !empty($ddg['RelatedTopics'])) {
            $topics = [];
            foreach (array_slice($ddg['RelatedTopics'], 0, 4) as $t) {
                if (!empty($t['Text'])) $topics[] = "• " . $t['Text'];
            }
            $related = implode("\n", $topics);
        }

        if ($answer)   $webContext .= "\n\n=== WEB ANSWER ===\n{$answer}";
        if ($abstract) $webContext .= "\n\n=== WEB RESULT ===\n{$abstract}";
        if ($infobox)  $webContext .= "\n\n=== DETAILS ===\n{$infobox}";
        if ($related && empty($abstract) && empty($answer))
                       $webContext .= "\n\n=== RELATED INFO ===\n{$related}";
        if (!empty($ddg['AbstractSource'])) {
            $webContext .= "\n(Source: {$ddg['AbstractSource']})";
        }
    }
}

// ─────────────────────────────────────────────────────────────
// STEP 3 — Database queries (only when truly relevant)
// ─────────────────────────────────────────────────────────────

// QUERY 1 — Find donors
if ($isDonorQuery) {
    $sql    = "SELECT full_name, blood_group, campus, department, phone, email,
                      eligibility_status, total_donations, days_since_donation
               FROM eligible_donors WHERE 1=1";
    $params = []; $types = '';

    if ($foundGroup) { $sql .= " AND blood_group = ?"; $params[] = $foundGroup; $types .= 's'; }
    if ($foundCampus) { $sql .= " AND LOWER(campus) LIKE ?"; $params[] = '%' . strtolower($foundCampus) . '%'; $types .= 's'; }
    if (preg_match('/\b(eligible|available|can donate)\b/', $msgLower)) {
        $sql .= " AND eligibility_status IN ('Eligible','Never Donated','Optimal')";
    }
    $sql .= " ORDER BY FIELD(eligibility_status,'Never Donated','Optimal','Eligible','Not Eligible'), total_donations DESC LIMIT 10";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $donors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $dbContext .= "\n\n=== DONOR DATABASE RESULTS ===\n";
    if (!empty($donors)) {
        $dbContext .= "Found " . count($donors) . " donor(s)" .
                      ($foundGroup ? " with blood group {$foundGroup}" : "") .
                      ($foundCampus ? " at {$foundCampus}" : "") . ":\n\n";
        foreach ($donors as $i => $d) {
            $dbContext .= ($i+1) . ". **{$d['full_name']}** | {$d['blood_group']} | {$d['campus']} | {$d['department']}\n";
            $dbContext .= "   📞 {$d['phone']} | ✉️ {$d['email']}\n";
            $dbContext .= "   Status: {$d['eligibility_status']} | Donations: {$d['total_donations']}\n";
            if ($d['days_since_donation']) $dbContext .= "   Last donated: {$d['days_since_donation']} days ago\n";
            $dbContext .= "\n";
        }
    } else {
        $dbContext .= "No eligible donors found" .
                      ($foundGroup ? " for {$foundGroup}" : "") .
                      ($foundCampus ? " at {$foundCampus}" : "") . ".\n";
    }
}

// QUERY 2 — Open blood requests
if ($isRequestQuery) {
    $sql    = "SELECT br.patient_name, br.blood_group, br.units_needed,
                      br.hospital_name, br.location, br.contact_phone,
                      br.urgency, br.needed_by, br.notes,
                      d.full_name AS requester_name, d.campus
               FROM blood_requests br
               JOIN donors d ON d.donor_id = br.requester_id
               WHERE br.status = 'Open'";
    $params = []; $types = '';

    if ($foundGroup) { $sql .= " AND br.blood_group = ?"; $params[] = $foundGroup; $types .= 's'; }
    if (str_contains($msgLower, 'critical')) $sql .= " AND br.urgency = 'Critical'";
    elseif (str_contains($msgLower, 'urgent')) $sql .= " AND br.urgency = 'Urgent'";
    $sql .= " ORDER BY FIELD(br.urgency,'Critical','Urgent','Normal'), br.needed_by ASC LIMIT 8";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $dbContext .= "\n\n=== OPEN BLOOD REQUESTS ===\n";
    if (!empty($requests)) {
        $dbContext .= "Found " . count($requests) . " open request(s)" . ($foundGroup ? " for {$foundGroup}" : "") . ":\n\n";
        foreach ($requests as $i => $r) {
            $emoji = $r['urgency'] === 'Critical' ? '🚨' : ($r['urgency'] === 'Urgent' ? '⚠️' : '📋');
            $dbContext .= ($i+1) . ". {$emoji} [{$r['urgency']}] {$r['patient_name']} needs {$r['blood_group']} ({$r['units_needed']} units)\n";
            $dbContext .= "   🏥 {$r['hospital_name']}, {$r['location']}\n";
            $dbContext .= "   📞 {$r['contact_phone']} | By: {$r['needed_by']}\n";
            if ($r['notes']) $dbContext .= "   📝 {$r['notes']}\n";
            $dbContext .= "\n";
        }
    } else {
        $dbContext .= "No open blood requests found" . ($foundGroup ? " for {$foundGroup}" : "") . ".\n";
    }
}

// QUERY 3 — Platform statistics
if ($isStatsQuery) {
    $r  = $conn->query("SELECT COUNT(*) AS total, SUM(total_donations) AS donations FROM donors WHERE is_available=1")->fetch_assoc();
    $r2 = $conn->query("SELECT COUNT(*) AS c FROM eligible_donors WHERE eligibility_status IN ('Eligible','Never Donated','Optimal')")->fetch_assoc();
    $r3 = $conn->query("SELECT COUNT(*) AS c, urgency FROM blood_requests WHERE status='Open' GROUP BY urgency")->fetch_all(MYSQLI_ASSOC);
    $r4 = $conn->query("SELECT blood_group, COUNT(*) AS c FROM donors GROUP BY blood_group ORDER BY c DESC")->fetch_all(MYSQLI_ASSOC);
    $r5 = $conn->query("SELECT campus, COUNT(*) AS c FROM donors GROUP BY campus ORDER BY c DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

    $dbContext .= "\n\n=== PLATFORM STATISTICS ===\n";
    $dbContext .= "Total registered donors: {$r['total']}\n";
    $dbContext .= "Total donations recorded: {$r['donations']}\n";
    $dbContext .= "Currently eligible: {$r2['c']} donors\n";
    $dbContext .= "Open requests: ";
    $parts = [];
    foreach ($r3 as $row) $parts[] = "{$row['urgency']}({$row['c']})";
    $dbContext .= implode(', ', $parts) . "\n";
    $dbContext .= "Blood groups: ";
    $bgs = [];
    foreach ($r4 as $row) $bgs[] = "{$row['blood_group']}:{$row['c']}";
    $dbContext .= implode(', ', $bgs) . "\n";
    $dbContext .= "Top campuses: ";
    $camps = [];
    foreach ($r5 as $row) $camps[] = "{$row['campus']}({$row['c']})";
    $dbContext .= implode(', ', $camps) . "\n";
}

// QUERY 4 — Search by name
if ($isNameSearch && preg_match('/\b(?:find|search|look)\s+(?:donor\s+)?([A-Z][a-z]+(?:\s+[A-Z][a-z]+)?)/i', $userMessage, $nm)) {
    $searchName = $nm[1];
    $stmt = $conn->prepare("SELECT full_name, blood_group, campus, department, phone, email, eligibility_status, total_donations FROM eligible_donors WHERE full_name LIKE ? LIMIT 5");
    $like = '%' . $searchName . '%';
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $byName = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (!empty($byName)) {
        $dbContext .= "\n\n=== SEARCH BY NAME: \"{$searchName}\" ===\n";
        foreach ($byName as $d) {
            $dbContext .= "• **{$d['full_name']}** | {$d['blood_group']} | {$d['campus']}\n";
            $dbContext .= "  📞 {$d['phone']} | Status: {$d['eligibility_status']}\n";
        }
    }
}

$conn->close();

// ─────────────────────────────────────────────────────────────
// EARLY EXIT — FAQ questions answered instantly (no API needed)
// ─────────────────────────────────────────────────────────────
// If there's no DB data and no web data, and the message matches
// a well-known FAQ pattern, answer immediately without calling
// the API. This guarantees a proper response even when all
// external services are down.
if (empty($dbContext) && empty($webContext)) {
    $faqAnswer = smartFallback($msgLower);
    // Only use FAQ answer if it's NOT the generic default message
    if (!str_starts_with($faqAnswer, "I'm here to help!")) {
        echo json_encode(['reply' => $faqAnswer]);
        exit;
    }
}

// ─────────────────────────────────────────────────────────────
// STEP 4 — Build system prompt
// ─────────────────────────────────────────────────────────────
$systemPrompt = "You are RAKTA Assistant — a smart, friendly AI chatbot for RAKTA.bd, a campus-based blood donation network in Bangladesh.

You can help with:
1. **Blood donation** — eligibility (90 days wait, age 18-65, weight ≥50kg), blood type compatibility, donation process
2. **Live donor search** — you have real database results injected below when relevant
3. **Blood requests** — finding and posting emergency blood requests
4. **Platform navigation** — register, dashboard, find donors, campus features
5. **General questions** — you can answer ANY question using your knowledge or web search results provided below

IMPORTANT RULES:
- Answer ALL questions, not just blood-donation ones. For general questions, use the web search results provided.
- Be warm, helpful, and concise (2-4 sentences for simple answers, longer for lists)
- When showing DB data, present it clearly with contact info
- If no DB data found, say so and suggest alternatives
- Never refuse to answer a general knowledge question";

if (!empty($webContext)) {
    $systemPrompt .= "\n\n" . str_repeat("─", 50) . "\nWEB SEARCH RESULTS for \"{$userMessage}\":" . $webContext;
    $systemPrompt .= "\n\nUse the above web search results to answer the user's question accurately.";
}

if (!empty($dbContext)) {
    $systemPrompt .= "\n\n" . str_repeat("─", 50) . "\nLIVE DATABASE DATA:" . $dbContext;
}

// ─────────────────────────────────────────────────────────────
// STEP 5 — Build messages with history
// ─────────────────────────────────────────────────────────────
$messages = [];
if (!empty($history)) {
    foreach (array_slice($history, -6) as $turn) {
        if (isset($turn['role'], $turn['content'])) {
            $messages[] = ['role' => $turn['role'], 'content' => $turn['content']];
        }
    }
}
$messages[] = ['role' => 'user', 'content' => $userMessage];

// ─────────────────────────────────────────────────────────────
// STEP 6 — Call OpenRouter API (tries multiple free models)
// ─────────────────────────────────────────────────────────────
// Set your OpenRouter API key here (get one free at openrouter.ai)
$openRouterKey = getenv('OPENROUTER_API_KEY') ?: 'YOUR_OPENROUTER_API_KEY_HERE';

// Free models to try in order
$models = [
    'meta-llama/llama-3.1-8b-instruct:free',
    'mistralai/mistral-7b-instruct:free',
    'google/gemma-2-9b-it:free',
];

$baseMessages = array_merge(
    [['role' => 'system', 'content' => $systemPrompt]],
    $messages
);

$apiReply = null;
foreach ($models as $model) {
    $payload = [
        'model'       => $model,
        'messages'    => $baseMessages,
        'max_tokens'  => 700,
        'temperature' => 0.6,
    ];

    $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $openRouterKey,
            'HTTP-Referer: http://localhost/blood_donation',
            'X-Title: RAKTA Blood Donation Assistant',
        ],
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response  = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if (!$curlError && $httpCode === 200) {
        $data = json_decode($response, true);
        $apiReply = $data['choices'][0]['message']['content'] ?? null;
        if ($apiReply) break; // success — stop trying
    }
    error_log("RAKTA Chatbot [{$model}] HTTP {$httpCode} | {$curlError} | " . substr($response, 0, 200));
}

if ($apiReply) {
    echo json_encode([
        'reply'       => trim($apiReply),
        'has_db_data' => !empty($dbContext),
        'has_web'     => !empty($webContext),
    ]);
    exit;
}

// ─────────────────────────────────────────────────────────────
// STEP 7 — Smart fallbacks (API completely unavailable)
// ─────────────────────────────────────────────────────────────
if (!empty($webContext)) {
    $clean = strip_tags(preg_replace('/===.*?===/s', '', $webContext));
    echo json_encode(['reply' => trim($clean), 'has_web' => true]);
    exit;
}
if (!empty($dbContext)) {
    $clean = preg_replace('/===.*?===/s', '', $dbContext);
    echo json_encode(['reply' => "Here's what I found in our database:\n" . trim($clean), 'has_db_data' => true]);
    exit;
}

// Comprehensive rule-based fallback for any question
echo json_encode(['reply' => smartFallback($msgLower)]);

// ─────────────────────────────────────────────────────────────
// Smart rule-based answer engine
// ─────────────────────────────────────────────────────────────
function smartFallback(string $msg): string {

    // ── Eligibility ───────────────────────────────────────────
    if (str_contains($msg, 'eligib') || str_contains($msg, 'can i donate') || str_contains($msg, 'qualify') || str_contains($msg, 'am i able') || str_contains($msg, 'allowed to donate'))
        return "To donate blood on RAKTA, you must meet ALL of these criteria:\n\n"
             . "✅ Age: 18–65 years old\n"
             . "✅ Weight: At least 50 kg\n"
             . "✅ Health: No fever, cold, or active infections\n"
             . "✅ Wait time: At least 90 days since your last donation\n\n"
             . "If you meet all the above, you are eligible! Register on RAKTA and your eligibility window will be tracked automatically. 🩸";

    // ── 90-day wait / how often ───────────────────────────────
    if (str_contains($msg, '90 day') || str_contains($msg, 'how often') || str_contains($msg, 'next donat') || str_contains($msg, 'how long') || preg_match('/\bwait\b/', $msg))
        return "You must wait at least **90 days** (about 3 months) between whole blood donations. "
             . "RAKTA tracks this automatically — once you register and log your last donation date, your profile will show exactly when you're next eligible. ⏰";

    // ── Blood type / compatibility ────────────────────────────
    if (str_contains($msg, 'blood type') || str_contains($msg, 'blood group') || str_contains($msg, 'compat') || str_contains($msg, 'who can give') || str_contains($msg, 'who can receive') || str_contains($msg, 'universal donor') || str_contains($msg, 'universal recipient'))
        return "Blood type compatibility chart:\n\n"
             . "🔴 O- → Can donate to: Everyone (Universal Donor)\n"
             . "🔴 O+ → Can donate to: O+, A+, B+, AB+\n"
             . "🔴 A- → Can donate to: A-, A+, AB-, AB+\n"
             . "🔴 A+ → Can donate to: A+, AB+\n"
             . "🔴 B- → Can donate to: B-, B+, AB-, AB+\n"
             . "🔴 B+ → Can donate to: B+, AB+\n"
             . "🔴 AB- → Can donate to: AB-, AB+\n"
             . "🔴 AB+ → Can receive from: Everyone (Universal Recipient)\n\n"
             . "Use the Donors page to filter by blood group and find compatible donors! 🔍";

    // ── Specific blood groups ─────────────────────────────────
    if (str_contains($msg, 'o-') || str_contains($msg, 'o negative'))
        return "O- (O Negative) is the **universal donor** — it can be transfused to patients of ANY blood group in emergencies. "
             . "O- donors are extremely valuable, especially in trauma and newborn care. If you're O-, please register on RAKTA! ❤️";

    if (str_contains($msg, 'ab+') || str_contains($msg, 'ab positive'))
        return "AB+ (AB Positive) is the **universal recipient** — AB+ patients can receive blood from any blood group. "
             . "AB+ donors can also donate plasma to all blood types. 🌟";

    // ── Register ──────────────────────────────────────────────
    if (str_contains($msg, 'register') || str_contains($msg, 'sign up') || str_contains($msg, 'join') || str_contains($msg, 'create account') || str_contains($msg, 'become a donor'))
        return "Registering as a donor on RAKTA is quick and free! Here's how:\n\n"
             . "1️⃣ Click **Register** in the top navigation\n"
             . "2️⃣ Enter your Student ID, name, campus email, and department\n"
             . "3️⃣ Select your blood group\n"
             . "4️⃣ Set your last donation date (if any)\n"
             . "5️⃣ Submit — your 90-day eligibility is tracked automatically!\n\n"
             . "Once registered, you'll appear in search results for donors who need your blood group. 🩸";

    // ── Request blood ─────────────────────────────────────────
    if (str_contains($msg, 'need blood') || str_contains($msg, 'find blood') || str_contains($msg, 'get blood') || str_contains($msg, 'how to request') || str_contains($msg, 'emergency blood'))
        return "To post a blood request on RAKTA:\n\n"
             . "1️⃣ Click **Request Blood** in the navigation (you must be logged in)\n"
             . "2️⃣ Fill in the patient name and blood group needed\n"
             . "3️⃣ Enter the hospital name and location\n"
             . "4️⃣ Set urgency level (Critical / Urgent / Normal)\n"
             . "5️⃣ Submit — eligible donors in your campus network will be notified\n\n"
             . "For emergencies, also contact the hospital blood bank directly. 🚨";

    // ── Find donor ────────────────────────────────────────────
    if (str_contains($msg, 'find donor') || str_contains($msg, 'search donor') || str_contains($msg, 'look for donor'))
        return "To find a blood donor on RAKTA:\n\n"
             . "1️⃣ Go to the **Find Donors** page\n"
             . "2️⃣ Filter by blood group (e.g. O+, B-)\n"
             . "3️⃣ Filter by campus (optional)\n"
             . "4️⃣ Contact eligible donors directly using the phone/email shown\n\n"
             . "You can also ask the AI chatbot — type *'Find O+ donors'* and I'll search the live database! 🔍";

    // ── Benefits ──────────────────────────────────────────────
    if (str_contains($msg, 'benefit') || str_contains($msg, 'why donate') || str_contains($msg, 'advantage') || str_contains($msg, 'health benefit') || str_contains($msg, 'reason to donate'))
        return "Benefits of donating blood:\n\n"
             . "❤️ One donation can save up to **3 lives**\n"
             . "🩺 Free mini health check (blood pressure, hemoglobin, pulse)\n"
             . "💪 Reduces risk of heart disease and stroke\n"
             . "🔄 Stimulates production of new blood cells\n"
             . "😊 Psychological benefit — the satisfaction of saving a life\n\n"
             . "Ready to donate? Register on RAKTA today! 🩸";

    // ── Process / what happens ────────────────────────────────
    if (str_contains($msg, 'process') || str_contains($msg, 'procedure') || str_contains($msg, 'what happen') || str_contains($msg, 'how does') || str_contains($msg, 'how it work') || str_contains($msg, 'steps to donate'))
        return "The blood donation process:\n\n"
             . "1️⃣ Registration & health screening (5–10 min)\n"
             . "2️⃣ Hemoglobin & blood pressure check\n"
             . "3️⃣ Actual donation — takes only **8–10 minutes**\n"
             . "4️⃣ Rest & refreshments (15 min)\n"
             . "5️⃣ Total time: about 45–60 minutes\n\n"
             . "RAKTA connects you with the person who needs your blood — the donation itself happens at the hospital or donation center. 💉";

    // ── Dashboard / account ───────────────────────────────────
    if (str_contains($msg, 'dashboard') || str_contains($msg, 'my account') || str_contains($msg, 'my profile') || str_contains($msg, 'my donation') || str_contains($msg, 'my history'))
        return "Your RAKTA dashboard shows:\n\n"
             . "📊 Your current eligibility status\n"
             . "📅 Your donation history and dates\n"
             . "📋 Blood requests you've posted\n"
             . "✉️ Responses you've received from donors\n\n"
             . "Log in and click **Dashboard** in the navigation to access it.";

    // ── Campus ────────────────────────────────────────────────
    if (str_contains($msg, 'campus') || str_contains($msg, 'university') || str_contains($msg, 'college') || str_contains($msg, 'institution'))
        return "RAKTA currently supports campus networks across Bangladesh including:\n"
             . "🎓 Dhaka University, BUET, NSU, BRAC University, AIUB, and more.\n\n"
             . "Visit the **Campus** page to explore donors from your institution. Each campus has its own donor community for faster emergency response. 🏫";

    // ── Greeting ──────────────────────────────────────────────
    if (preg_match('/^(hi|hello|hey|assalam|salam|good morning|good evening|good afternoon)/', $msg))
        return "Hello! 👋 I'm the RAKTA AI Assistant. I can help you with:\n\n"
             . "🩸 Blood donation eligibility questions\n"
             . "🔍 Finding donors — try *'Find O+ donors'*\n"
             . "🚨 Blood requests — try *'Show urgent requests'*\n"
             . "📊 Platform stats — try *'Platform statistics'*\n"
             . "🌐 General questions — just ask anything!\n\n"
             . "What can I help you with today?";

    // ── Thank you ─────────────────────────────────────────────
    if (str_contains($msg, 'thank') || str_contains($msg, 'shukriya') || str_contains($msg, 'dhonnobad') || str_contains($msg, 'appreciat'))
        return "You're very welcome! 😊 Remember — every blood donation can save up to 3 lives. "
             . "If you haven't already, consider registering as a donor on RAKTA. It only takes 2 minutes! ❤️";

    // ── About RAKTA ───────────────────────────────────────────
    if (str_contains($msg, 'rakta') || str_contains($msg, 'about') || str_contains($msg, 'what is') || str_contains($msg, 'platform') || str_contains($msg, 'the system'))
        return "RAKTA.bd is a campus-based blood donation network built for universities in Bangladesh. 🇧🇩\n\n"
             . "Our platform connects students who want to donate blood with patients in urgent need — "
             . "filtered by blood group, campus, and real-time eligibility. \n\n"
             . "Key features: donor search, emergency blood requests, 90-day eligibility tracking, and an AI assistant powered by real database data.";

    // ── Default ───────────────────────────────────────────────
    return "I'm here to help! 🩸 You can ask me:\n\n"
         . "• *'Am I eligible to donate?'* — eligibility rules\n"
         . "• *'Find O+ donors'* — search our live database\n"
         . "• *'Show urgent blood requests'* — open requests\n"
         . "• *'What is blood type compatibility?'* — compatibility guide\n"
         . "• Any general question — I'll search the web for you!";
}
