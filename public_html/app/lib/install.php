<?php
/**
 * Creates the tables and the starting data.
 * The chamber's real tier structure is always created. With $demo, FICTIONAL sample members, events,
 * partners, posts and CRM data are added too: delete them (or reinstall without demo data) before going live.
 */

const DEMO_ADMIN_EMAIL = 'admin@ecuachamber.example';
const DEMO_ADMIN_PASSWORD = 'ChangeMe123!';
const DEMO_MEMBER_PASSWORD = 'Member123!';

function is_installed(): bool
{
    try { return (bool)db()->query("SHOW TABLES LIKE 'tiers'")->fetch() && (int)val('SELECT COUNT(*) FROM tiers') > 0; }
    catch (Throwable $ex) { return false; }
}

/**
 * Upgrades the tables of an existing install to this version. Runs automatically on the first page view
 * after new files are uploaded (cheap check: the schema_version setting), so no phpMyAdmin step is needed.
 */
const SCHEMA_VERSION = 2;

function migrate_schema(): void
{
    if ((int)setting('schema_version', '1') >= SCHEMA_VERSION) return;
    // v2: monthly newsletters on the campaigns table.
    $cols = array_column(rows('SHOW COLUMNS FROM campaigns'), 'Field');
    $add = [
        'kind' => "VARCHAR(20) NOT NULL DEFAULT 'campaign' AFTER status",
        'period' => 'CHAR(7) NULL AFTER kind',
        'origin' => "VARCHAR(20) NOT NULL DEFAULT 'manual' AFTER period",
        'review_notes' => 'TEXT NULL AFTER origin',
        'scheduled_at' => 'DATETIME NULL AFTER review_notes',
        'approved_by' => 'INT UNSIGNED NULL AFTER scheduled_at',
        'approved_at' => 'DATETIME NULL AFTER approved_by',
        'updated_at' => 'DATETIME NULL AFTER created_at',
    ];
    db()->exec("ALTER TABLE campaigns MODIFY status ENUM('draft','approved','sent') NOT NULL DEFAULT 'draft', MODIFY body MEDIUMTEXT NOT NULL");
    foreach ($add as $col => $def) if (!in_array($col, $cols, true)) db()->exec("ALTER TABLE campaigns ADD COLUMN `$col` $def");
    if (!row("SHOW INDEX FROM campaigns WHERE Key_name = 'newsletter_period'")) db()->exec('ALTER TABLE campaigns ADD UNIQUE KEY newsletter_period (kind, period)');
    set_setting('schema_version', (string)SCHEMA_VERSION);
}

function run_schema(): void
{
    $sql = file_get_contents(APP_DIR . '/sql/schema.sql');
    $sql = preg_replace('/--\s.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) db()->exec($stmt);
}

function seed_data(bool $demo): void
{
    $now = now_utc();
    // Eastern-time wall clock N days from today at HH:MM -> UTC
    $at = fn(int $days, int $hour, int $minute = 30) => to_utc((new DateTimeImmutable('today', tz()))->modify("$days days")->setTime($hour, $minute)->format('Y-m-d H:i:s'));

    // ---- Tiers (prices from the chamber's current site) ----
    $tiers = [
        ['estudiante', 'Estudiante', 1, 50, 0, 'For students building their network', 'For full-time students who want to grow professionally alongside the business community.',
            ['Member pricing on networking events', 'Access to the member portal and directory', 'Needs & offers board', 'Chamber newsletter']],
        ['emprendedor', 'Emprendedor / Individual', 2, 150, 0, 'For entrepreneurs and independent professionals', 'For individuals and early-stage entrepreneurs who want visibility and connections.',
            ['Everything in Estudiante', 'Listing in the business directory', 'Discounted invitations to binational chamber events', 'Partner discounts']],
        ['empresarial', 'Empresarial', 3, 450, 1, 'For small and medium businesses', 'Our most popular option for established small businesses.',
            ['Everything in Emprendedor', 'Company profile in the directory', 'Promotion on chamber channels', 'Access to FEBICHAM member network', 'Member-only vendor apps']],
        ['corporativo', 'Corporativo', 4, 750, 0, 'For companies with larger teams', 'For companies that want to engage several team members with the chamber.',
            ['Everything in Empresarial', 'Up to 3 representatives at events', 'Speaking and sponsorship opportunities', 'Premium vendor apps']],
        ['benefactor', 'Benefactor', 5, 2000, 0, 'Leading supporters of the chamber', "For organizations that champion the chamber's mission and want maximum visibility.",
            ['Everything in Corporativo', 'Logo recognition at all events and on the website', 'Reserved table at the annual awards', 'Board and committee engagement']],
    ];
    $tierIds = [];
    foreach ($tiers as [$slug, $name, $level, $price, $featured, $tagline, $desc, $features]) {
        $tierIds[$slug] = insert('tiers', ['slug' => $slug, 'name' => $name, 'level' => $level, 'price' => $price, 'featured' => $featured,
            'tagline' => $tagline, 'description' => $desc, 'features' => implode("\n", $features), 'active' => 1]);
    }

    // The demo admin must choose a new password at first login.
    create_user(DEMO_ADMIN_EMAIL, 'Chamber Admin', DEMO_ADMIN_PASSWORD, 'admin', true);
    set_setting('renewals_last_run', $now);
    set_setting('schema_version', (string)SCHEMA_VERSION);
    if (!$demo) return;

    create_user('staff@ecuachamber.example', 'Office Staff', DEMO_ADMIN_PASSWORD, 'staff', true);

    // ---- Sample members (fictional) ----
    $sample = [
        ['María Andrade', 'Andes Coffee Imports', 'maria@andescoffee.example', 'Import/Export', 'Miami', 'empresarial', 220],
        ['Carlos Benítez', 'Benítez & Associates Law', 'carlos@benitezlaw.example', 'Legal', 'Weston', 'corporativo', 25],
        ['Lucía Torres', 'Galápagos Travel Co.', 'lucia@galapagostravel.example', 'Travel & Tourism', 'Doral', 'empresarial', 6],
        ['Diego Salazar', 'Salazar Realty Group', 'diego@salazarrealty.example', 'Real Estate', 'Fort Lauderdale', 'benefactor', 300],
        ['Valentina Ruiz', '', 'valentina.ruiz@student.example', 'Student, Business', 'Miami', 'estudiante', 150],
        ['Andrés Mejía', 'Mejía Accounting', 'andres@mejiacpa.example', 'Accounting', 'Coral Springs', 'emprendedor', 90],
        ['Sofía Cárdenas', 'Rosas del Ecuador', 'sofia@rosasec.example', 'Floral Import', 'Miami', 'empresarial', -12],
        ['Javier Ortega', 'Ortega Logistics', 'javier@ortegalogistics.example', 'Logistics', 'Medley', 'corporativo', 180],
        ['Gabriela Paz', 'Paz Marketing Studio', 'gabriela@pazstudio.example', 'Marketing', 'Weston', 'emprendedor', 45],
        ['Fernando Vega', 'Cacao Origen', 'fernando@cacaoorigen.example', 'Food & Beverage', 'Hialeah', 'empresarial', 120],
        ['Isabel Moreno', 'Moreno Insurance', 'isabel@morenoins.example', 'Insurance', 'Pembroke Pines', 'emprendedor', 28],
    ];
    $members = [];
    foreach ($sample as $i => [$name, $company, $email, $industry, $city, $tier, $days]) {
        $uid = create_user($email, $name, DEMO_MEMBER_PASSWORD);
        $expires = utc_plus("$days days");
        $joined = utc_plus('-1 year', $expires);
        $members[] = $mid = insert('members', [
            'user_id' => $uid, 'tier_id' => $tierIds[$tier], 'contact_name' => $name, 'company_name' => $company, 'industry' => $industry, 'city' => $city,
            'phone' => sprintf('(305) 555-0%d', 100 + $i), 'website' => $company === '' ? '' : 'https://' . explode('@', $email)[1],
            'bio' => $company === '' ? 'Business student interested in international trade.' : "$company serves clients across South Florida and Ecuador.",
            'status' => $days < 0 ? 'expired' : 'active', 'joined_at' => $joined, 'expires_at' => $expires, 'last_reminder_days' => $days < 0 ? 0 : null,
            'notes' => '', 'created_at' => $joined,
        ]);
        $t = $tiers[array_search($tier, array_column($tiers, 0))];
        insert('payments', ['user_id' => $uid, 'member_id' => $mid, 'kind' => 'membership', 'description' => "{$t[1]} membership (1 year)", 'amount' => $t[3],
            'status' => 'paid', 'tier_id' => $tierIds[$tier], 'provider' => 'mock', 'created_at' => $joined, 'paid_at' => $joined]);
        insert('contacts', ['email' => $email, 'first_name' => first_name($name), 'last_name' => last_name($name), 'company' => $company,
            'tags' => json_encode(['member', mb_strtolower($industry)], JSON_UNESCAPED_UNICODE), 'source' => 'signup', 'user_id' => $uid,
            'unsubscribe_token' => bin2hex(random_bytes(16)), 'created_at' => $joined]);
    }
    $pid = create_user('pedro@nuevonegocio.example', 'Pedro Castillo', DEMO_MEMBER_PASSWORD);
    $pm = insert('members', ['user_id' => $pid, 'tier_id' => $tierIds['emprendedor'], 'contact_name' => 'Pedro Castillo', 'company_name' => 'Nuevo Negocio LLC',
        'industry' => 'Consulting', 'city' => 'Miramar', 'bio' => '', 'notes' => '', 'created_at' => $now]);
    insert('payments', ['user_id' => $pid, 'member_id' => $pm, 'kind' => 'membership', 'description' => 'Emprendedor / Individual membership (1 year)', 'amount' => 150,
        'tier_id' => $tierIds['emprendedor'], 'provider' => 'mock', 'created_at' => $now]);
    $contacts = [
        ['pedro@nuevonegocio.example', 'Pedro', 'Castillo', 'Nuevo Negocio LLC', ['applicant'], 'signup', $pid],
        ['ana.lopez@example.com', 'Ana', 'López', '', ['newsletter'], 'newsletter', null],
        ['roberto@quitotextiles.example', 'Roberto', 'Guerrero', 'Quito Textiles', ['newsletter', 'prospect', 'import/export'], 'newsletter', null],
        ['consulado@example.gov', 'Consulate', 'Office', 'Consulate partner', ['partner'], 'manual', null],
        ['press@latinbiznews.example', 'Editor', '', 'Latin Biz News', ['press'], 'manual', null],
    ];
    foreach ($contacts as [$email, $fn, $ln, $co, $tags, $src, $uid]) {
        insert('contacts', ['email' => $email, 'first_name' => $fn, 'last_name' => $ln, 'company' => $co, 'tags' => json_encode($tags), 'source' => $src,
            'user_id' => $uid, 'unsubscribe_token' => bin2hex(random_bytes(16)), 'created_at' => $now]);
    }

    // ---- Events ----
    $events = [
        ['networking-night-january', 'Networking Night: New Year, New Connections', 'Kick off the year meeting fellow members and guests over Ecuadorian bites.',
            "Join us for our first networking night of the year.\n\nBring business cards, meet new members and hear quick updates from the board.\n\nAppetizers and one drink included.",
            'Weston Town Center, Weston FL', $at(21, 18), 80, 15, 35, 0],
        ['export-to-ecuador-seminar', 'Seminar: Exporting to Ecuador in 2027', 'Customs, logistics and trade agreement updates with industry experts.',
            "A practical seminar for companies exporting to or importing from Ecuador.\n\nTopics: tariff updates, documentation, logistics partners and financing options.",
            'Chamber office, Suite #210', $at(35, 9), 40, 0, 25, 0],
        ['members-breakfast-q1', 'Members-only Breakfast with the Board', "An informal breakfast to shape the chamber's 2027 agenda.",
            'Members are invited to breakfast with the board of directors to share ideas and priorities for the year.', 'Weston, FL', $at(48, 8), 30, 0, 0, 1],
        ['ecuachamber-awards-2027', 'Ecuachamber Business Awards 2027', 'Our annual gala celebrating outstanding Ecuadorian-American businesses.',
            "An evening celebrating the entrepreneurs and companies who strengthen ties between Ecuador and the United States.\n\nCocktail attire. Dinner, awards ceremony and live music.",
            'Fort Lauderdale, FL', $at(120, 19), 250, 95, 140, 0],
        ['holiday-mixer-2026', 'Holiday Mixer 2026', 'End-of-year celebration with members and friends.', 'Thank you for a great year!', 'Miami, FL', $at(-20, 18), null, 20, 35, 0],
        ['trade-mission-briefing', 'Trade Mission Briefing: Guayaquil', 'Debrief from our delegation to Guayaquil.', 'Highlights and opportunities from the trade mission.', 'Online', $at(-60, 12), null, 0, 0, 0],
    ];
    $ev = [];
    foreach ($events as [$slug, $title, $summary, $desc, $loc, $starts, $cap, $mp, $pp, $mo]) {
        $ev[] = insert('events', ['slug' => $slug, 'title' => $title, 'summary' => $summary, 'description' => $desc, 'location' => $loc, 'starts_at' => $starts,
            'capacity' => $cap, 'member_price' => $mp, 'public_price' => $pp, 'members_only' => $mo, 'published' => 1]);
    }
    $regs = [
        [0, 'María Andrade', 'maria@andescoffee.example', 'Andes Coffee Imports', 2, 30, 0],
        [0, 'Diego Salazar', 'diego@salazarrealty.example', 'Salazar Realty Group', 1, 15, 0],
        [0, 'Roberto Guerrero', 'roberto@quitotextiles.example', 'Quito Textiles', 1, 35, 0],
        [1, 'Javier Ortega', 'javier@ortegalogistics.example', 'Ortega Logistics', 2, 0, 0],
        [3, 'Diego Salazar', 'diego@salazarrealty.example', 'Salazar Realty Group', 8, 760, 0],
        [4, 'Carlos Benítez', 'carlos@benitezlaw.example', 'Benítez & Associates Law', 2, 40, 1],
    ];
    foreach ($regs as [$e, $name, $email, $co, $tickets, $amount, $in]) {
        insert('registrations', ['event_id' => $ev[$e], 'name' => $name, 'email' => $email, 'company' => $co, 'tickets' => $tickets, 'amount' => $amount,
            'status' => 'confirmed', 'checked_in' => $in, 'created_at' => $now]);
    }

    // ---- News ----
    $news = [
        ['welcome-new-member-portal', 'Introducing the new member portal', 'Renew online, find fellow members and unlock exclusive benefits in one place.',
            "We're excited to launch our new member portal.\n\nMembers can now renew online, update their directory profile, post needs and offers to other members, and access exclusive partner benefits and business apps.\n\nLog in with the email you used to join. If you need help, contact the chamber office.", -2],
        ['awards-2027-nominations-open', 'Nominations open for the 2027 Business Awards', 'Recognize the businesses making a difference in our community.',
            "Nominations are now open for the Ecuachamber Business Awards 2027.\n\nCategories include Entrepreneur of the Year, Excellence in Trade, Community Impact and Young Business Leader.", -9],
        ['trade-mission-guayaquil-recap', 'Recap: Trade mission to Guayaquil', "Twelve member companies met with partners in Ecuador's largest port city.",
            "Our delegation of twelve member companies spent four days in Guayaquil meeting with importers, exporters and the local binational chamber.\n\nThank you to everyone who participated.", -40],
    ];
    foreach ($news as [$slug, $title, $excerpt, $body, $days]) {
        insert('news', ['slug' => $slug, 'title' => $title, 'excerpt' => $excerpt, 'body' => $body, 'published' => 1, 'published_at' => utc_plus("$days days")]);
    }

    // ---- Gallery (placeholders until real photos are uploaded) ----
    foreach ([['Holiday Mixer 2026', 'Celebrating the year with members and friends.', -20, '#c8102e'], ['Trade Mission: Guayaquil', 'Our delegation in Ecuador.', -60, '#1d4e9e'],
              ['Business Awards 2026', 'Our annual gala.', -300, '#0b2a5b']] as [$title, $desc, $days, $color]) {
        $aid = insert('albums', ['title' => $title, 'description' => $desc, 'album_date' => utc_plus("$days days"), 'cover_color' => $color]);
        for ($n = 1; $n <= 6; $n++) insert('photos', ['album_id' => $aid, 'url' => '', 'caption' => "$title, photo $n"]);
    }

    // ---- Benefits & vendor apps (fictional partners) ----
    foreach ([
        ['15% off business insurance review', 'Sample Insurance Partner', 'Insurance', 'Free policy review and 15% off a new commercial policy.', 'ECUA15', '', 1],
        ['Free initial legal consultation', 'Sample Law Partner', 'Legal', '45-minute consultation on immigration, contracts or incorporation.', 'ECUALEGAL', '', 2],
        ['Discounted air cargo to Quito & Guayaquil', 'Sample Logistics Partner', 'Logistics', 'Preferred member rates on air cargo shipments.', 'CARGO-EC', '', 3],
        ['Co-working day passes', 'Sample Co-working Space', 'Office', 'Two free day passes per month in Weston.', '', 'https://example.com', 2],
        ['Marketing audit', 'Sample Marketing Studio', 'Marketing', 'Free digital marketing audit for your business.', 'AUDITEC', '', 3],
        ['Executive event table', 'Ecuachamber', 'Events', 'Reserved table at chamber gala events.', '', '', 5],
    ] as [$title, $partner, $cat, $desc, $code, $url, $lvl]) {
        insert('benefits', ['title' => $title, 'partner' => $partner, 'category' => $cat, 'description' => $desc, 'code' => $code, 'url' => $url, 'min_level' => $lvl, 'active' => 1]);
    }
    foreach ([
        ['TradeDocs', 'Sample Vendor A', 'Prepare export/import documentation and track shipments to Ecuador.', 'https://example.com/tradedocs', 'token', 3],
        ['BizBooks Lite', 'Sample Vendor B', 'Simple bookkeeping and invoicing for small businesses, free for members.', 'https://example.com/bizbooks', 'link', 1],
        ['LeadFinder LatAm', 'Sample Vendor C', 'Search verified buyers and suppliers across Latin America.', 'https://example.com/leadfinder', 'token', 4],
    ] as [$name, $vendor, $desc, $url, $type, $lvl]) {
        insert('vendor_apps', ['name' => $name, 'vendor' => $vendor, 'description' => $desc, 'url' => $url, 'access_type' => $type, 'min_level' => $lvl, 'active' => 1]);
    }

    // ---- Needs & offers ----
    foreach ([
        [0, 'need', 'Suppliers', 'Looking for a co-packer for specialty coffee', 'We need a co-packing partner in South Florida for 12oz bags, about 5,000 units/month.', -1],
        [7, 'offer', 'Import/Export', 'Consolidated containers to Guayaquil every 2 weeks', 'Space available on our consolidated ocean shipments. Members get preferred rates.', -3],
        [1, 'offer', 'Services', 'Free webinar: forming an LLC in Florida', 'Happy to host a free webinar for members on business formation and contracts.', -5],
        [3, 'need', 'Hiring', 'Bilingual real estate assistant', 'Looking to hire a bilingual (Spanish/English) assistant, part-time, Fort Lauderdale.', -8],
        [8, 'offer', 'Services', 'Social media packages for members', '10% member discount on monthly social media management.', -12],
    ] as [$m, $type, $cat, $title, $body, $days]) {
        insert('board_posts', ['member_id' => $members[$m], 'type' => $type, 'category' => $cat, 'title' => $title, 'body' => $body, 'status' => 'open', 'created_at' => utc_plus("$days days")]);
    }

    // ---- CRM ----
    foreach ([['Active members', 'Everyone with an active membership', ['active']], ['Lapsed members', 'Win-back audience', ['expired']],
              ['Prospects & newsletter', 'Non-members on the list', ['non-member']]] as [$name, $desc, $statuses]) {
        insert('segments', ['name' => $name, 'description' => $desc, 'rules' => json_encode(['tags' => [], 'statuses' => $statuses, 'tier_ids' => [], 'sources' => []]), 'created_at' => $now]);
    }
    insert('campaigns', ['name' => 'January networking invite', 'subject' => "You're invited: Networking Night, New Year edition",
        'body' => "Hi {{firstName}},\n\nStart the year with new connections! Join us for **Networking Night** at Weston Town Center.\n\nMembers pay \$15, guests \$35. Reserve your spot on our events page.\n\nSee you there,\nThe Ecuachamber team",
        'status' => 'draft', 'created_at' => $now]);
}
