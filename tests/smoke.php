<?php
/**
 * End-to-end smoke test against a running copy WITH demo data.
 *   php tests/smoke.php http://127.0.0.1:8000
 * Run it on a fresh install: it changes the demo admin password (to NewAdminPass1!) and adds sample records.
 */
$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$fails = 0; $passes = 0;

final class Browser
{
    private string $jar;
    public int $status = 0;
    public string $body = '';
    public string $url = '';
    public function __construct(private string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'ck'); }

    public function get(string $path): string { return $this->req('GET', $path); }

    /** The redirect target of a GET, without following it. */
    public function location(string $path): ?string
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_HEADER => true]);
        $res = curl_exec($ch);
        unset($ch);
        return preg_match('/^Location:\s*(\S+)/mi', (string)$res, $m) ? $m[1] : null;
    }

    /** POST with the page's CSRF token (taken from the last page loaded unless given). */
    public function post(string $path, array $data = [], ?string $tokenFrom = null): string
    {
        $src = $tokenFrom === null ? $this->body : $this->get($tokenFrom);
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $src, $m);
        return $this->req('POST', $path, $data + ['_csrf' => $m[1] ?? '']);
    }

    private function req(string $method, string $path, ?array $data = null, int $hops = 0): string
    {
        $url = str_starts_with($path, 'http') ? $path : $this->base . $path;
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_HEADER => true, CURLOPT_CUSTOMREQUEST => $method]);
        if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        $res = curl_exec($ch);
        $this->status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headers = substr($res, 0, $hs);
        $this->body = substr($res, $hs);
        $this->url = $url;
        unset($ch); // writes the cookie jar before the next request

        if (in_array($this->status, [301, 302, 303], true) && preg_match('/^Location:\s*(\S+)/mi', $headers, $m) && $hops < 8) {
            $to = $m[1];
            if (str_starts_with($to, '/')) $to = preg_replace('#^(https?://[^/]+).*$#', '$1', $this->base) . $to; // host-relative Location
            return $this->req('GET', $to, null, $hops + 1);
        }
        return $this->body;
    }
}

function check(bool $ok, string $what): void
{
    global $fails, $passes;
    if ($ok) { $passes++; echo "  ok   $what\n"; } else { $fails++; echo "  FAIL $what\n"; }
}

function page_ok(Browser $b, string $path, ?string $expect = null): void
{
    $html = $b->get($path);
    $clean = $b->status === 200 && !preg_match('/(Warning|Notice|Deprecated|Fatal error|Something went wrong)/', $html);
    check($clean && ($expect === null || str_contains($html, $expect)), "GET $path" . ($clean ? '' : " ({$b->status})") . ($expect && !str_contains($html, $expect) ? " missing '$expect'" : ''));
}

echo "Public site\n";
$g = new Browser($base);
foreach (['/' => 'Connecting Ecuadorian', '/about' => 'Our mission', '/membership' => 'Benefactor', '/events' => 'Networking Night', '/events/networking-night-january' => 'Register',
          '/benefits' => 'Member benefits', '/directory' => 'Andes Coffee', '/news' => 'member portal', '/news/welcome-new-member-portal' => 'excited', '/gallery' => 'Holiday Mixer',
          '/contact' => 'Contact us', '/join' => 'Become a member', '/login' => 'Member log in', '/forgot' => 'Password help'] as $p => $t) page_ok($g, $p, $t);
$g->get('/gallery'); preg_match('#/gallery/(\d+)#', $g->body, $m); page_ok($g, '/gallery/' . $m[1], 'photo 1');
$g->get('/no-such-page'); check($g->status === 404, '404 for unknown page');
$g->get('/app/config.php'); check($g->status !== 200 || !str_contains($g->body, 'password'), 'app/config.php not readable over HTTP');
$g->get('/portal'); check(str_contains($g->url, '/login'), 'portal requires log in');
$g->get('/admin'); check(str_contains($g->url, '/login'), 'admin requires log in');
$g->get('/install'); check(str_contains($g->body, 'already installed'), 'installer is locked');
$g->get('/contact'); $g->post('/contact', ['name' => 'Test Person', 'email' => 'test.person@example.com', 'subject' => 'Hello', 'message' => 'Interested in joining.']);
check(str_contains($g->body, 'Thank you!'), 'contact form');
$g->get('/'); $g->post('/newsletter', ['email' => 'news.reader@example.com']); check(str_contains($g->body, 'Thanks for subscribing'), 'newsletter signup');
$bad = curl_init("$base/contact"); curl_setopt_array($bad, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => 'name=x&email=x@example.com&message=hello']);
curl_exec($bad); check(curl_getinfo($bad, CURLINFO_HTTP_CODE) === 400, 'POST without CSRF token is rejected');

echo "Guest event registration (paid, test checkout)\n";
$g->get('/events/networking-night-january');
$g->post('/events/networking-night-january', ['name' => 'Guest Buyer', 'email' => 'guest.buyer@example.com', 'company' => 'Guest Co', 'tickets' => 2]);
check(str_contains($g->url, '/pay/') && str_contains($g->body, '$70'), 'redirected to test checkout for $70');
$g->post($g->url, ['outcome' => 'pay']);
check(str_contains($g->body, "You're registered!"), 'registration confirmed after payment');

echo "New member signup\n";
$n = new Browser($base);
$n->get('/join?tier=emprendedor');
$n->post('/join', ['tier' => 'emprendedor', 'name' => 'Nueva Socia', 'email' => 'nueva.socia@example.com', 'password' => 'Socia12345', 'company_name' => 'Socia LLC', 'industry' => 'Consulting', 'city' => 'Weston']);
check(str_contains($n->url, '/pay/') && str_contains($n->body, '$150'), 'signup sends to checkout for $150');
$n->post($n->url, ['outcome' => 'pay']);
check(str_contains($n->body, 'Welcome to the chamber!') && str_contains($n->body, 'badge-green'), 'membership active after payment');
page_ok($n, '/portal/benefits', 'ECUALEGAL');
check(!str_contains($n->body, 'CARGO-EC'), 'level 3 benefit code hidden from level 2 member');
page_ok($n, '/portal/directory', 'Socia LLC');

echo "Member portal (demo member)\n";
$mb = new Browser($base);
$mb->get('/login'); $mb->post('/login', ['email' => 'maria@andescoffee.example', 'password' => 'Member123!', 'return' => '/portal']);
check(str_contains($mb->body, 'Welcome, María'), 'member log in');
foreach (['/portal/billing' => 'Payment history', '/portal/benefits' => 'CARGO-EC', '/portal/apps' => 'TradeDocs', '/portal/directory' => 'Ortega Logistics',
          '/portal/board' => 'co-packer', '/portal/events' => 'Networking Night', '/portal/profile' => 'Change password'] as $p => $t) page_ok($mb, $p, $t);
$mb->get('/portal/board');
$mb->post('/portal/board', ['type' => 'offer', 'category' => 'Services', 'title' => 'Bulk coffee for events', 'body' => 'We can supply coffee for chamber events at cost.']);
check(str_contains($mb->body, 'Bulk coffee for events'), 'post to needs & offers board');
$mb->get('/portal/billing'); $mb->post('/portal/billing', ['action' => 'renew', 'tier_id' => 3]);
check(str_contains($mb->url, '/pay/'), 'early renewal goes to checkout');
$mb->get('/portal/admin'); check($mb->status === 404, 'unknown portal page 404');
$mb->get('/admin'); check(!str_contains($mb->url, '/admin'), 'member cannot open admin');

echo "Admin\n";
$a = new Browser($base);
$a->get('/login'); $a->post('/login', ['email' => 'admin@ecuachamber.example', 'password' => 'ChangeMe123!', 'return' => '/admin']);
check(str_contains($a->url, '/portal/profile') && str_contains($a->body, 'Choose a new password'), 'demo admin is forced to change password');
$a->get('/admin'); check(str_contains($a->url, '/portal/profile'), 'admin pages blocked until password changed');
$a->get('/portal/profile'); $a->post('/portal/profile', ['action' => 'password', 'current' => 'ChangeMe123!', 'password' => 'NewAdminPass1!']);
check(str_contains($a->body, 'Password updated'), 'password changed');
foreach (['/admin' => 'Before going live', '/admin/members' => 'Andes Coffee', '/admin/renewals' => 'Expiring', '/admin/payments' => 'Paid total', '/admin/tiers' => 'Benefactor',
          '/admin/events' => 'Networking Night', '/admin/events/edit' => 'New event', '/admin/board' => 'co-packer', '/admin/benefits' => 'ECUA15', '/admin/apps' => 'TradeDocs',
          '/admin/crm/contacts' => 'news.reader@example.com', '/admin/crm/segments' => 'Active members', '/admin/crm/campaigns' => 'January networking',
          '/admin/emails' => 'Receipt', '/admin/news' => 'member portal', '/admin/news/edit' => 'New article', '/admin/gallery' => 'Holiday Mixer',
          '/admin/messages' => 'Interested in joining', '/admin/staff' => 'staff@ecuachamber.example'] as $p => $t) page_ok($a, $p, $t);
$a->get('/admin/members'); preg_match('#/admin/members/(\d+)#', $a->body, $m); page_ok($a, '/admin/members/' . $m[1], 'Record offline payment');
$a->get('/admin/events'); preg_match('#/admin/events/edit/(\d+)#', $a->body, $m); page_ok($a, '/admin/events/edit/' . $m[1], 'Registrations');

$a->get('/admin/events/edit');
$a->post('/admin/events/edit', ['title' => 'Smoke Test Mixer', 'starts' => date('Y-m-d', strtotime('+10 days')) . 'T18:00', 'location' => 'Weston', 'member_price' => '10', 'public_price' => '20', 'capacity' => '50', 'published' => '1', 'summary' => 'Test', 'description' => 'Test event']);
check(str_contains($a->body, 'Event saved'), 'create event');
page_ok($g, '/events/smoke-test-mixer', 'Smoke Test Mixer');

$a->get('/admin/news/edit');
$a->post('/admin/news/edit', ['title' => 'Smoke test news', 'body' => "Para one.\n\nPara two.", 'excerpt' => 'x', 'published' => '1']);
check(str_contains($a->body, 'Article saved'), 'create article');

$a->get('/admin/members');
$a->post('/admin/members', ['name' => 'Check Payer', 'email' => 'check.payer@example.com', 'company_name' => 'Check Co', 'tier_id' => 2, 'activate' => '1']);
check(str_contains($a->body, 'Temporary password') && str_contains($a->body, 'badge-green'), 'add member manually and activate');
$a->post($a->url, ['action' => 'payment', 'kind' => 'membership', 'tier_id' => 2, 'amount' => '', 'method' => 'check']);
check(str_contains($a->body, 'Membership extended one year'), 'record offline payment');

$a->get('/admin/crm/contacts');
$a->post('/admin/crm/contacts', ['action' => 'import', 'csv' => "email,first_name\nimport.one@example.com,Uno,Apellido,Co,,vip;miami\nnot-an-email,x", 'tags' => 'imported']);
check(str_contains($a->body, 'Imported 1 contact'), 'CSV import');
$a->get('/admin/crm/campaigns');
$a->post('/admin/crm/campaigns', ['name' => 'Smoke campaign', 'subject' => 'Hello {{firstName}}', 'body' => "Hi {{firstName}},\n\n**Bold** news.", 'segment_id' => '']);
check(str_contains($a->body, 'Send to'), 'campaign draft created');
$a->post($a->url, ['action' => 'send']);
check(str_contains($a->body, 'Campaign sent to'), 'campaign sent');
$a->post($a->url, ['action' => 'send']);
check(str_contains($a->body, 'already sent'), 'campaign cannot be sent twice');

$a->get('/admin/renewals'); $a->post('/admin/renewals');
check(str_contains($a->body, 'Renewal run complete'), 'renewal job runs');

echo "Members from contacts and imported members\n";
$a->get('/admin/crm/contacts?q=import.one');
preg_match('/\?edit=(\d+)#edit">import\.one@example\.com/', $a->body, $cm);
$a->get('/admin/crm/contacts?edit=' . ($cm[1] ?? 0));
check(str_contains($a->body, 'Mark as member'), 'contact edit offers "Mark as member"');
$a->post('/admin/crm/contacts', ['action' => 'member', 'id' => $cm[1] ?? 0, 'tier_id' => 3, 'joined' => '', 'expires' => date('Y-m-d', strtotime('+5 days'))]);
check(str_contains($a->url, '/admin/members/') && str_contains($a->body, 'badge-green') && str_contains($a->body, 'Uno Apellido'), 'contact becomes an active member');
$a->get('/admin/crm/contacts?q=news.reader');
preg_match('/name="ids\[\]" value="(\d+)"/', $a->body, $bm);
$a->post('/admin/crm/contacts', ['action' => 'bulk_member', 'ids' => [$bm[1] ?? 0], 'tier_id' => 1, 'expires' => date('n/j/Y', strtotime('-400 days'))]);
check(str_contains($a->body, '0 active, 1 expired'), 'ticked contacts become expired members');
$csv = "email,tier,expires,joined,name,company,phone\n"
    . 'lapsed.45@example.com,Empresarial,' . date('Y-m-d', strtotime('-45 days')) . ",,Ana Lapsa,Lapsa SA,\n"
    . 'lapsed.200@example.com,$150,' . date('n/j/Y', strtotime('-200 days')) . ",,Beto Viejo,,\n"
    . 'current.one@example.com,corporativo,' . date('Y-m-d', strtotime('+200 days')) . ',' . date('Y-m-d', strtotime('-165 days')) . ",Cora Actual,Actual Inc,305-555-0199\n"
    . "bad.tier@example.com,Platinum,2027-01-01\nbad.date@example.com,Estudiante,someday\n";
$a->get('/admin/members?import=1'); $a->post('/admin/members', ['action' => 'import', 'csv' => $csv]);
check(str_contains($a->body, 'Imported 3 member(s): 1 active, 2 expired') && str_contains($a->body, 'Skipped 2 row(s)'), 'member CSV import with tiers by name or price, US dates, bad rows reported');
$a->get('/admin/members?q=Cora'); check(str_contains($a->body, 'Actual Inc') && str_contains($a->body, 'Corporativo'), 'imported member listed');
$a->get('/admin/renewals'); $a->post('/admin/renewals');
check(str_contains($a->body, '1 reminder(s) sent') && str_contains($a->body, '2 lapsed member(s) reminded'), 'renewal job reminds the 5-day member and the two recently lapsed members only');
$a->post('/admin/renewals');
check(str_contains($a->body, '0 reminder(s) sent') && str_contains($a->body, '0 lapsed member(s) reminded'), 'reminders are not repeated');
check(str_contains($a->body, '90 days after') && str_contains($a->body, '30 days after'), 'renewals page shows after-expiry reminders');
$a->get('/admin/emails');
preg_match('/\?id=(\d+)">We miss you/', $a->body, $em);
$a->get('/admin/emails?id=' . ($em[1] ?? 0));
$mail = html_entity_decode(html_entity_decode($a->body));
check(preg_match('#/reset\?token=([a-f0-9]{64})&(?:amp;)?return=%2Fportal%2Fbilling#', $mail, $tm) === 1, 'lapsed email to a never-signed-in member has a set-password link');
$lp = new Browser($base);
$lp->get('/reset?token=' . ($tm[1] ?? '') . '&return=%2Fportal%2Fbilling');
$lp->post('/reset', ['token' => $tm[1] ?? '', 'return' => '/portal/billing', 'password' => 'Lapsed12345']);
$lp->post('/login', ['email' => str_contains($mail, 'lapsed.45') ? 'lapsed.45@example.com' : 'lapsed.200@example.com', 'password' => 'Lapsed12345', 'return' => '/portal/billing']);
check(str_contains($lp->url, '/portal/billing') && str_contains($lp->body, 'Renew membership'), 'set password then lands on the renewal page');

$a->get('/admin/export?type=members'); check(str_contains($a->body, 'company,contact,email') && str_contains($a->body, 'Andes Coffee'), 'members CSV export');
$a->get('/admin/export?type=contacts'); check(str_contains($a->body, 'import.one@example.com'), 'contacts CSV export');

$a->get('/admin/gallery');
$a->post('/admin/gallery', ['action' => 'album', 'title' => 'Smoke album', 'date' => date('Y-m-d'), 'cover_color' => '#c8102e']);
check(str_contains($a->body, 'Album created'), 'create album');

echo "Monthly newsletters\n";
$a->get('/admin/crm/newsletters');
check(str_contains($a->body, 'Monthly newsletters'), 'newsletters page');
$api = function (string $method, ?string $key, ?array $json = null, string $query = '') use ($base): array {
    $ch = curl_init($base . '/api/newsletters' . $query);
    $h = ['Content-Type: application/json']; if ($key) $h[] = "Authorization: Bearer $key";
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $h]);
    if ($json !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($json));
    $res = curl_exec($ch);
    return [curl_getinfo($ch, CURLINFO_HTTP_CODE), json_decode((string)$res, true) ?: []];
};
[$code] = $api('POST', 'ecnl_wrong', ['period' => '2030-01']);
check($code === 401, 'newsletter API rejects a wrong key');
$a->post('/admin/crm/newsletters', ['action' => 'key']);
preg_match('/value="(ecnl_[a-f0-9]+)"/', $a->body, $m); $nlKey = $m[1] ?? '';
check($nlKey !== '', 'admin generates a newsletter upload key');
$period = '2031-05';
$nl = ['period' => $period, 'subject' => 'Boletín smoke', 'body' => "Hola {{firstName}},\n\n## Comercio\n\n- Punto **uno** [fuente](https://example.com/a_b)\n\n## Nuevos miembros\n\n{{new_members}}\n\n{{upcoming_events}}", 'sources' => [['title' => 'Example', 'url' => 'https://example.com']]];
[$code, $res] = $api('POST', $nlKey, $nl);
check($code === 201 && ($res['status'] ?? '') === 'draft', 'newsletter uploaded through the API as a draft');
[$code, $res2] = $api('GET', $nlKey, null, "?period=$period");
check(($res2['status'] ?? '') === 'draft', 'newsletter API reports status');
$nlPath = '/admin/crm/campaigns/' . ($res['id'] ?? 0);
$a->get($nlPath);
check(str_contains($a->body, 'needs approval') && str_contains($a->body, 'https://example.com') && !str_contains($a->body, '&lt;li&gt;{{new_members}}'), 'newsletter draft shows sources and needs approval');
check(str_contains($a->body, '&lt;h2') && !str_contains(html_entity_decode($a->body), '{{upcoming_events}}</p>'), 'newsletter preview renders headings and fills the lists');
$a->post($nlPath, ['action' => 'send']);
check(str_contains($a->body, 'must be approved'), 'unapproved newsletter cannot be sent');
$a->post($nlPath, ['action' => 'approve', 'send_at' => date('Y-m-d\TH:i', strtotime('+30 days'))]);
check(str_contains($a->body, 'Approved by'), 'admin approves newsletter with a send time');
[$code] = $api('POST', $nlKey, $nl);
check($code === 409, 'API cannot replace an approved newsletter');
$a->post($nlPath, ['action' => 'unapprove']);
check(str_contains($a->body, 'Approval removed'), 'admin can unapprove');
$a->post($nlPath, ['action' => 'approve', 'send_at' => '']);
$a->post($nlPath, ['action' => 'send']);
check(str_contains($a->body, 'Newsletter sent to'), 'approved newsletter sent');

echo "Vendor app launch\n";
$mb->get('/portal/apps');
preg_match_all('#/portal/apps/launch/(\d+)#', $mb->body, $m);
$locs = array_map(fn($id) => $mb->location("/portal/apps/launch/$id"), $m[1]);
check((bool)array_filter($locs, fn($l) => str_contains((string)$l, 'ec_token=')), 'token app launch carries a signed ec_token');

echo "\n$passes passed, $fails failed\n";
exit($fails ? 1 : 0);
