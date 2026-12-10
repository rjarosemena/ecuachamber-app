<?php
/** CSV exports for staff: ?type=members | contacts[&tag=] | attendees&event_id= */
require_staff();
$type = g('type');
if ($type === 'members') {
    $list = rows('SELECT m.*, u.email, t.name AS tier_name FROM members m JOIN users u ON u.id = m.user_id JOIN tiers t ON t.id = m.tier_id ORDER BY m.company_name');
    send_csv('members.csv', ['company', 'contact', 'email', 'phone', 'tier', 'status', 'joined', 'expires', 'industry', 'city'],
        array_map(fn($m) => [$m['company_name'], $m['contact_name'], $m['email'], $m['phone'], $m['tier_name'], $m['status'], input_date($m['joined_at']), input_date($m['expires_at']), $m['industry'], $m['city']], $list));
}
if ($type === 'attendees') {
    $list = rows('SELECT * FROM registrations WHERE event_id = ? ORDER BY name', [(int)g('event_id')]);
    send_csv('attendees.csv', ['name', 'email', 'company', 'tickets', 'amount', 'status', 'checked_in'],
        array_map(fn($r) => [$r['name'], $r['email'], $r['company'], $r['tickets'], $r['amount'], $r['status'], $r['checked_in'] ? 'yes' : 'no'], $list));
}
$tag = g('tag');
$list = array_filter(rows('SELECT * FROM contacts ORDER BY email'), fn($c) => $tag === '' || in_array($tag, json_list($c['tags']), true));
send_csv('contacts.csv', ['email', 'first_name', 'last_name', 'company', 'phone', 'tags', 'source', 'subscribed'],
    array_map(fn($c) => [$c['email'], $c['first_name'], $c['last_name'], $c['company'], $c['phone'], implode(';', json_list($c['tags'])), $c['source'], $c['subscribed'] ? 'yes' : 'no'], $list));
