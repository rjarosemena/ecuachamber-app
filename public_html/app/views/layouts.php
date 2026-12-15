<?php
/** Page chrome: public site, member portal and admin. */

/** First file found in assets/img/ for the given base names (logo.svg, logo.png, ...), or null. */
function brand_file(array $names, array $exts = ['svg', 'png', 'webp', 'jpg', 'jpeg']): ?string
{
    foreach ($names as $n) foreach ($exts as $ext) {
        $f = PUBLIC_DIR . "/assets/img/$n.$ext";
        if (is_file($f)) return u("/assets/img/$n.$ext") . '?v=' . filemtime($f);
    }
    return null;
}

/**
 * The chamber's logo. To use your own, upload assets/img/logo.png (or .svg/.webp/.jpg).
 * Optional: assets/img/logo-light.png for the dark footer.
 */
function logo(bool $light = false): string
{
    $img = brand_file($light ? ['logo-light', 'logo'] : ['logo']);
    if ($img) return '<a href="' . u('/') . '" class="logo logo-custom' . ($light ? ' light' : '') . '"><img src="' . e($img) . '" alt="' . e(site('name')) . '"></a>';
    return '<a href="' . u('/') . '" class="logo' . ($light ? ' light' : '') . '">
    <svg width="38" height="38" viewBox="0 0 40 40" aria-hidden="true">
        <circle cx="20" cy="20" r="19" fill="#0b2a5b" />
        <path d="M5 20a15 15 0 0 1 30 0z" fill="#f2b705" />
        <rect x="5" y="20" width="30" height="7" fill="#1d4e9e" />
        <path d="M5 27h30a15 15 0 0 1-30 0z" fill="#c8102e" />
        <circle cx="20" cy="20" r="19" fill="none" stroke="#fff" stroke-width="1.5" />
    </svg>
    <span><span class="logo-name">' . e(site('short_name')) . '</span><span class="logo-sub">Ecuadorian American Chamber</span></span>
</a>';
}

function head_tags(string $title): string
{
    $css = u('/assets/css/site.css') . '?v=' . @filemtime(PUBLIC_DIR . '/assets/css/site.css');
    return '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . e($title) . '</title>'
        . '<meta name="description" content="Connecting Ecuadorian and American businesses since ' . e(site('founded')) . ': networking, events, member benefits and a business directory.">'
        . '<link rel="icon" href="' . e(brand_file(['favicon']) ?? u('/favicon.ico')) . '"><link rel="stylesheet" href="' . e($css) . '">';
}

function logout_form(): string
{
    return '<form method="post" action="' . u('/logout') . '">' . csrf_field() . '<button class="btn btn-outline btn-sm">Log out</button></form>';
}

/** Highlights a nav link for the current page (exact match for section roots). */
function nav_active(string $href, string $root): string
{
    $href = trim($href, '/');
    return (ROUTE === $href || ($href !== $root && str_starts_with(ROUTE, $href))) ? 'active' : '';
}

function render_layout(string $layout, ?string $title, string $content): void
{
    if ($layout === 'none') { echo $content; return; }
    $user = current_user();
    if ($layout === 'portal' || $layout === 'admin') { render_app_layout($layout, $title ?? '', $content, $user); return; }

    $nav = ['/about' => 'About', '/membership' => 'Membership', '/events' => 'Events', '/benefits' => 'Benefits', '/directory' => 'Directory', '/news' => 'News', '/gallery' => 'Gallery', '/contact' => 'Contact'];
    ?>
<!DOCTYPE html>
<html lang="en">
<head><?= head_tags($title ? "$title · " . site('short_name') : site('name')) ?></head>
<body>
<header class="site-header">
    <div class="flag-bar"></div>
    <div class="container bar">
        <?= logo() ?>
        <nav class="main-nav">
            <?php foreach ($nav as $href => $label): ?><a href="<?= u($href) ?>" class="<?= nav_active($href, '') ?>"><?= $label ?></a><?php endforeach ?>
        </nav>
        <div class="header-actions">
            <?php if ($user): ?>
                <?php if (is_staff()): ?><a href="<?= u('/admin') ?>" class="btn btn-outline btn-sm">Admin</a><?php endif ?>
                <a href="<?= u('/portal') ?>" class="btn btn-primary btn-sm">My portal</a>
            <?php else: ?>
                <a href="<?= u('/login') ?>" class="btn btn-outline btn-sm">Log in</a>
                <a href="<?= u('/membership') ?>" class="btn btn-gold btn-sm">Join the chamber</a>
            <?php endif ?>
        </div>
        <details class="menu-toggle">
            <summary class="btn btn-outline btn-sm">Menu</summary>
            <nav class="mobile-menu">
                <?php foreach ($nav as $href => $label): ?><a href="<?= u($href) ?>"><?= $label ?></a><?php endforeach ?>
                <div class="row mt-2">
                    <?php if ($user): ?><a href="<?= u('/portal') ?>" class="btn btn-primary btn-sm">My portal</a>
                    <?php else: ?><a href="<?= u('/login') ?>" class="btn btn-outline btn-sm">Log in</a> <a href="<?= u('/membership') ?>" class="btn btn-gold btn-sm">Join</a><?php endif ?>
                </div>
            </nav>
        </details>
    </div>
</header>
<main><?= $content ?></main>
<footer class="site-footer">
    <div class="container cols">
        <div>
            <?= logo(true) ?>
            <p class="mt-2" style="max-width:440px">A nonprofit founded in <?= e(site('founded')) ?> by Ecuadorian-American businesses to strengthen commercial ties between Ecuador and the United States.</p>
            <form method="post" action="<?= u('/newsletter') ?>" class="newsletter">
                <?= csrf_field() ?>
                <input name="email" type="email" required placeholder="Your email for our newsletter" class="input" aria-label="Email">
                <button class="btn btn-gold">Subscribe</button>
            </form>
        </div>
        <div>
            <h4>Chamber</h4>
            <ul>
                <li><a href="<?= u('/about') ?>">About us</a></li>
                <li><a href="<?= u('/membership') ?>">Membership tiers</a></li>
                <li><a href="<?= u('/events') ?>">Events</a></li>
                <li><a href="<?= u('/news') ?>">News</a></li>
                <li><a href="<?= u('/gallery') ?>">Gallery</a></li>
                <li><a href="<?= u('/portal') ?>">Member portal</a></li>
            </ul>
        </div>
        <div>
            <h4>Contact</h4>
            <p><?= e(site('address')) ?></p>
            <p><?= e(site('phone')) ?></p>
            <p><?= e(site('hours')) ?></p>
        </div>
    </div>
    <div class="copy">© <?= local_year() ?> <?= e(site('name')) ?>. All rights reserved.</div>
</footer>
</body>
</html>
<?php
}

function render_app_layout(string $layout, string $title, string $content, ?array $user): void
{
    if ($layout === 'portal') {
        $root = 'portal';
        $groups = [['', ['/portal' => 'Dashboard', '/portal/billing' => 'Membership & billing', '/portal/benefits' => 'Exclusive benefits', '/portal/apps' => 'Vendor apps',
            '/portal/directory' => 'Member directory', '/portal/board' => 'Needs & offers board', '/portal/events' => 'My events', '/portal/profile' => 'Profile & settings']]];
    } else {
        $root = 'admin';
        $groups = [
            ['Overview', ['/admin' => 'Dashboard']],
            ['Membership', ['/admin/members' => 'Members', '/admin/renewals' => 'Renewals', '/admin/payments' => 'Payments', '/admin/tiers' => 'Tiers']],
            ['Engagement', ['/admin/events' => 'Events', '/admin/board' => 'Needs & offers', '/admin/benefits' => 'Benefits', '/admin/apps' => 'Vendor apps']],
            ['Mailing CRM', ['/admin/crm/contacts' => 'Contacts', '/admin/crm/segments' => 'Segments', '/admin/crm/campaigns' => 'Campaigns', '/admin/crm/newsletters' => 'Newsletters', '/admin/emails' => 'Email log']],
            ['Website', ['/admin/news' => 'News', '/admin/gallery' => 'Gallery', '/admin/messages' => 'Contact inbox']],
            ['Settings', ['/admin/staff' => 'Staff & roles']],
        ];
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head><?= head_tags($title . ($layout === 'admin' ? ' · Admin' : ' · Member portal')) ?></head>
<body class="app-body">
<div class="flag-bar"></div>
<header class="app-header">
    <div class="bar">
        <div class="row"><?= logo() ?><?php if ($layout === 'admin'): ?><span class="badge badge-navy">Admin</span><?php endif ?></div>
        <div class="row text-sm">
            <?php if ($layout === 'admin'): ?>
                <span class="hide-sm text-muted"><?= e($user['full_name'] ?? '') ?> · <?= is_admin() ? 'admin' : 'staff' ?></span>
                <a href="<?= u('/portal') ?>" class="btn btn-outline btn-sm">Portal</a>
            <?php else: ?>
                <span class="hide-sm"><?= e($user['full_name'] ?? '') ?></span>
                <?php if (!empty($user['member_status'])) echo badge($user['member_status']) ?>
                <?php if (is_staff()): ?><a href="<?= u('/admin') ?>" class="btn btn-outline btn-sm">Admin</a><?php endif ?>
            <?php endif ?>
            <?= logout_form() ?>
        </div>
    </div>
</header>
<div class="app-shell">
    <nav class="app-nav">
        <?php foreach ($groups as [$group, $items]): ?>
            <?php if ($group !== ''): ?><div class="group"><?= e($group) ?></div><?php endif ?>
            <?php foreach ($items as $href => $label): ?><a href="<?= u($href) ?>" class="<?= nav_active($href, $root) ?>"><?= e($label) ?></a><?php endforeach ?>
        <?php endforeach ?>
        <?php if ($layout === 'portal'): ?><a href="<?= u('/') ?>" class="text-muted">← Public site</a><?php endif ?>
    </nav>
    <main class="app-main">
        <?php render_flash() ?>
        <?= $content ?>
    </main>
</div>
</body>
</html>
<?php
}
