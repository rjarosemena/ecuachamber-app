<?php
/** Member-only handoff to a vendor app, with a signed member token for "token" apps. */
$me = require_active_member();
$app = row('SELECT * FROM vendor_apps WHERE id = ? AND active = 1', [(int)$params[0]]);
if (!$app || access_level() < (int)$app['min_level']) redirect('/portal/apps');
insert('app_launches', ['vendor_app_id' => $app['id'], 'user_id' => $me['id'], 'created_at' => now_utc()]);
$url = $app['url'];
if ($app['access_type'] === 'token') $url .= (str_contains($url, '?') ? '&' : '?') . 'ec_token=' . rawurlencode(vendor_token($me, $app));
redirect($url);
