<?php
if (!is_post()) redirect('/');
$email = p('email');
if (valid_email($email)) crm_upsert($email, ['tags' => ['newsletter'], 'source' => 'newsletter', 'subscribed' => true]);
redirect('/?subscribed=1');
