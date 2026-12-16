<?php
/**
 * Upload a monthly newsletter as a DRAFT for admin approval. It is never sent from here.
 *
 *   POST <base_url>/api/newsletters
 *   Header: Authorization: Bearer <newsletter API key>   (or X-Api-Key: <key>)
 *   Body (JSON): {"period":"2027-01","subject":"...","body":"...","notes":"...","sources":[{"title":"...","url":"https://..."}]}
 *   Optional: "edition":"special" (one extra issue per month, e.g. a holiday greeting; default "monthly") and "name".
 *   -> 201 {"id":12,"result":"created","review_url":"..."}  or 200 with "result":"replaced"
 *
 *   GET <base_url>/api/newsletters?period=2027-01   (same header) -> status of that month's newsletter
 *
 * The key is generated in Admin > Mailing CRM > Newsletters. body uses the email markup (## headings, - lists,
 * **bold**, [links](https://...)) and may contain {{new_members}}, {{upcoming_events}} and {{firstName}}.
 */
$layout = 'none';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
$key = trim((string)($_SERVER['HTTP_X_API_KEY'] ?? preg_replace('/^Bearer\s+/i', '', (string)$auth)));
if (!nl_check_api_key($key)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized. Generate a key in Admin > Mailing CRM > Newsletters.']);
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $period = g('period') ?: nl_current_period();
    $kind = g('edition') === 'special' ? 'special' : 'newsletter';
    $n = nl_valid_period($period) ? nl_find($period, $kind) : null;
    echo json_encode(['api_version' => 2, 'period' => $period, 'edition' => $kind === 'special' ? 'special' : 'monthly', 'exists' => (bool)$n, 'status' => $n['status'] ?? null, 'origin' => $n['origin'] ?? null,
        'new_members' => count(nl_new_members($period)), 'upcoming_events' => count(nl_upcoming_events())]);
    return;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'Use GET or POST.']); return; }

$data = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($data)) { http_response_code(400); echo json_encode(['error' => 'Send a JSON object.']); return; }
try {
    [$id, $result] = nl_import($data, 'api');
    http_response_code($result === 'created' ? 201 : 200);
    echo json_encode(['id' => $id, 'result' => $result, 'status' => 'draft', 'review_url' => abs_url('/admin/crm/campaigns/' . $id)]);
} catch (RuntimeException $ex) {
    http_response_code(str_contains($ex->getMessage(), 'already') ? 409 : 422);
    echo json_encode(['error' => $ex->getMessage()]);
}
