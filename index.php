<?php
declare(strict_types=1);

$p = require __DIR__ . '/includes/content.php';

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
$path    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$baseUrl = $scheme . '://' . $host . $path . '/';

/* Link-preview tags (WhatsApp, LinkedIn, Facebook, X…). Bump ?v= when og-image.jpg changes. */
$ogTitle = $p['name'] . ': ' . $p['title'];
$ogDesc  = 'I turn search traffic into B2B leads. 3+ years in B2B & export marketing: SEO, Google & Meta Ads, IndiaMART, Alibaba.com. +200% organic traffic, $11K/month Meta Ads budget.';
$ogImage = $baseUrl . 'assets/img/og-image.jpg?v=4';
$ogTags  = '<meta property="og:type" content="website">'
    . '<meta property="og:site_name" content="' . e($p['name']) . '">'
    . '<meta property="og:title" content="' . e($ogTitle) . '">'
    . '<meta property="og:description" content="' . e($ogDesc) . '">'
    . '<meta property="og:url" content="' . e($baseUrl) . '">'
    . '<meta property="og:image" content="' . e($ogImage) . '">'
    . '<meta property="og:image:secure_url" content="' . e($ogImage) . '">'
    . '<meta property="og:image:type" content="image/jpeg">'
    . '<meta property="og:image:width" content="1200">'
    . '<meta property="og:image:height" content="630">'
    . '<meta property="og:image:alt" content="' . e($p['name'] . ', ' . $p['title']) . '">'
    . '<meta name="twitter:card" content="summary_large_image">'
    . '<meta name="twitter:title" content="' . e($ogTitle) . '">'
    . '<meta name="twitter:image" content="' . e($ogImage) . '">';

// Link-preview bots only read the <head>: answer them with a ~1.5 KB page so the
// preview appears quickly even on slow mobile data (search engines get the full page).
if (preg_match('/WhatsApp|facebookexternalhit|Facebot|LinkedInBot|Twitterbot|TelegramBot|Slackbot|Discordbot|SkypeUriPreview|Pinterest|redditbot/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: public, max-age=3600');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
        . '<title>' . e($p['name'] . ' — ' . $p['title']) . '</title>'
        . '<meta name="description" content="' . e($ogDesc) . '">' . $ogTags
        . '</head><body><a href="' . e($baseUrl) . '">' . e($ogTitle) . '</a></body></html>';
    exit;
}

session_start();

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$_SESSION['form_time'] = time();

$hasResume = is_file(__DIR__ . '/' . $p['resume']);
$photo     = is_file(__DIR__ . '/assets/img/photo.jpg') ? 'assets/img/photo.jpg' : '';
$waText    = rawurlencode("Hi Vikas, I came across your portfolio and would like to discuss an opportunity.");

/** "06/2023 — 11/2025" or "08/2026 — Present" → "2 yrs 6 mos" (months counted inclusively, like LinkedIn). */
function duration(string $period): string {
    if (!preg_match('#(\d{2})/(\d{4})\s*[—–-]\s*(?:(\d{2})/(\d{4})|Present)#u', $period, $m)) { return ''; }
    $endY = isset($m[4]) && $m[4] !== '' ? (int)$m[4] : (int)date('Y');
    $endM = isset($m[3]) && $m[3] !== '' ? (int)$m[3] : (int)date('n');
    $months = ($endY - (int)$m[2]) * 12 + ($endM - (int)$m[1]) + 1;
    if ($months < 1) { return ''; }
    $y = intdiv($months, 12); $mo = $months % 12;
    return trim(($y ? $y . ' yr' . ($y > 1 ? 's' : '') : '') . ' ' . ($mo ? $mo . ' mo' . ($mo > 1 ? 's' : '') : ''));
}

/** The VG monogram (vector rebuild of assets/img/logo/vg-mark.svg): V + rising arrow + G. */
const VG_A = 'M386 861H511L790 1328L985 1024A338 338 0 0 1 1518 955L1442 1031A230 230 0 0 0 1083 1067L789 1532Z';
const VG_ARROW = 'M726 1095L971 708L914 672L1125 568L1120 805L1062 768L788 1197Z';
const VG_G = 'M1051 1237A230 230 0 0 0 1277 1422H1438V1263H1277V1155H1546V1531H1277A338 338 0 0 1 978 1351Z';
function logo_mark(string $class = 'mark'): string {
    return '<svg class="' . $class . '" viewBox="386 568 1160 964" fill="currentColor" aria-hidden="true">'
        . '<path class="mark__vg" d="' . VG_A . '"/><path class="mark__arrow" d="' . VG_ARROW . '"/><path class="mark__g" d="' . VG_G . '"/>'
        . '</svg>';
}
/** Hero version: wipes in, the G swings into place, the arrow shoots up with a trail and a spark, then a light sweep repeats. */
function logo_hero(): string {
    return '<svg class="mark mark--hero" viewBox="300 480 1340 1140" aria-hidden="true">'
        . '<defs>'
        . '<linearGradient id="vg-fill" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#3D6BFF"/><stop offset=".55" stop-color="#5B86FF"/><stop offset="1" stop-color="#A9C0FF"/></linearGradient>'
        . '<linearGradient id="vg-shine" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".85"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'
        . '<linearGradient id="vg-trail" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#5B86FF" stop-opacity="0"/><stop offset="1" stop-color="#C9D7FF"/></linearGradient>'
        . '<clipPath id="vg-clip"><path d="' . VG_A . '"/><path d="' . VG_ARROW . '"/><path d="' . VG_G . '"/></clipPath>'
        . '<clipPath id="vg-wipe"><rect class="mark__wipe" x="386" y="568" width="1160" height="964"/></clipPath>'
        . '</defs>'
        . '<path class="mark__trail" pathLength="1" d="M640 1330 1110 600" stroke="url(#vg-trail)" stroke-width="46" stroke-linecap="round" fill="none"/>'
        . '<g fill="url(#vg-fill)">'
        . '<path class="mark__vg" clip-path="url(#vg-wipe)" d="' . VG_A . '"/>'
        . '<path class="mark__g" d="' . VG_G . '"/>'
        . '<path class="mark__arrow" d="' . VG_ARROW . '"/>'
        . '</g>'
        . '<circle class="mark__spark" cx="1110" cy="590" r="110" fill="none" stroke="#C9D7FF" stroke-width="14"/>'
        . '<g clip-path="url(#vg-clip)"><rect class="mark__shine" x="0" y="480" width="260" height="1140" fill="url(#vg-shine)"/></g>'
        . '</svg>';
}

/* Floating tool badges in the hero: [label, glyph, x%, y%, parallax speed, depth class] */
$glyphs = [
    'gads'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.2 4.6 3.4 14.7" stroke="#FBBC04" stroke-width="4.4" stroke-linecap="round"/><path d="M9.2 4.6l6.6 11.5" stroke="#4285F4" stroke-width="4.4" stroke-linecap="round"/><circle cx="4.4" cy="17.6" r="2.6" fill="#34A853"/></svg>',
    'meta'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 15.5c0-4 2-8 4.6-8 3.6 0 5.6 9.2 9.2 9.2 1.9 0 3.2-1.6 3.2-4.2 0-3.4-1.7-5-3.4-5-3 0-5.4 7.8-8.8 7.8C4.7 15.3 3 15.6 3 15.5z" stroke="#0866FF" stroke-width="2.2" fill="none" stroke-linejoin="round"/></svg>',
    'ga'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="14.5" y="3" width="5.5" height="18" rx="2.75" fill="#F9AB00"/><rect x="8.2" y="9" width="5.5" height="12" rx="2.75" fill="#E37400"/><circle cx="5" cy="18.3" r="2.75" fill="#E37400"/></svg>',
    'gsc'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6" stroke="#4285F4" stroke-width="2.4" fill="none"/><path d="m15 15 5 5" stroke="#34A853" stroke-width="2.6" stroke-linecap="round"/><path d="M8 11.5l1.8 1.6 3.2-3.6" stroke="#4285F4" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    'ali'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="6" fill="#FF6A00"/><text x="12" y="16.6" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="13" font-weight="700" fill="#fff">a</text></svg>',
    'im'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="6" fill="#2E3192"/><text x="12" y="15.6" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="9" font-weight="700" fill="#fff">IM</text></svg>',
    'wp'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9.5" stroke="#21759B" stroke-width="2" fill="none"/><path d="M6.5 8.5l3 8 2.5-6 2.5 6 3-8" stroke="#21759B" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    'crm'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="9" r="3" stroke="#7B5CFF" stroke-width="2" fill="none"/><path d="M2.8 19c.8-3 2.8-4.4 5.2-4.4s4.4 1.4 5.2 4.4" stroke="#7B5CFF" stroke-width="2" fill="none" stroke-linecap="round"/><path d="M15 8h6M15 12h6M17 16h4" stroke="#22C55E" stroke-width="2" stroke-linecap="round"/></svg>',
];
$floaters = [
    ['Google Ads',     'gads', 7,  21, .35, 'near'],
    ['Meta Ads',       'meta', 82, 17, .55, 'near'],
    ['Google Analytics', 'ga', 3,  62, .2,  'far'],
    ['Alibaba.com',    'ali',  86, 47, .3,  'far'],
    ['IndiaMART',      'im',   12, 83, .6,  'near'],
    ['WordPress',      'wp',   78, 83, .45, 'mid'],
    ['Search Console', 'gsc',  22, 9,  .15, 'far'],
    ['CRM',            'crm',  68, 6,  .25, 'mid'],
];

/* Companies, matched to experience entries by name */
$companies = [
    ['AI', 'Arizone International', 'Export & international trade', 'from-blue'],
    ['DG', 'DG Knitting, Surat',    'Textiles',                     'from-violet'],
    ['PP', 'Panchal Plastic Machinery Pvt. Ltd.', 'Industrial machinery', 'from-teal'],
    ['SS', 'Shelvin Snacks Pvt. Ltd.', 'FMCG & food',               'from-amber'],
];
$expBy = [];
foreach ($p['experience'] as $x) { $expBy[$x['company']] = $x; }
$companyWins = [
    'Arizone International'               => '$11K/month Meta Ads budget · WP → PHP migration',
    'DG Knitting, Surat'                  => 'Landing pages + Google & Meta Ads funnel',
    'Panchal Plastic Machinery Pvt. Ltd.' => '+200% organic traffic',
    'Shelvin Snacks Pvt. Ltd.'            => 'Market research for product launches',
];

$tools = ['Google Ads', 'Meta Ads', 'Google Analytics 4', 'Search Console', 'Meta Business Suite', 'IndiaMART', 'Alibaba.com', 'WordPress', 'PHP', 'HTML · CSS · JS', 'Bootstrap', 'Firebase Hosting', 'Google Maps API', 'CRM'];

$serviceIcons = [
    '<path d="M4 19h16"/><circle cx="10.5" cy="10" r="5.5"/><path d="m14.5 14 4 4"/>',
    '<path d="M4 16l5-5 4 4 7-7"/><path d="M15 8h5v5"/>',
    '<path d="M4 6h16l-6 7v5l-4 2v-7z"/>',
    '<path d="M3.5 12h4l2.5-6 4 12 2.5-6h4"/>',
];

$termData = [
    'call' => [
        'slots'   => $p['call_slots'] ?? [],
        'days'    => (int)($p['call_days'] ?? 10),
        'notice'  => (int)($p['call_notice_hours'] ?? 2),
        'minutes' => (int)($p['call_minutes'] ?? 30),
    ],
];
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= e($p['name']) ?> — <?= e($p['title']) ?></title>
  <meta name="description" content="<?= e($p['name']) ?> is a Digital Marketing Specialist &amp; SEO Expert with 3+ years in B2B and export marketing: SEO, Google Ads, Meta Ads, IndiaMART, Alibaba.com and lead generation.">
  <meta name="author" content="<?= e($p['name']) ?>">
  <meta name="robots" content="index, follow, max-image-preview:large">
  <link rel="canonical" href="<?= e($baseUrl) ?>">
  <meta name="theme-color" content="#05070F">

  <?= $ogTags ?>

  <link rel="icon" href="assets/img/favicon.svg?v=5" type="image/svg+xml">
  <link rel="icon" href="favicon.ico?v=5" sizes="any">
  <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png?v=5">
  <link rel="manifest" href="site.webmanifest">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Mona+Sans:wdth,wght@75..125,400..900&family=Inter:opsz,wght@14..32,400..700&family=Geist+Mono:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css?v=103">
  <script>document.documentElement.classList.add('js');</script>

  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@graph' => [
          [
              '@type' => 'Person',
              '@id' => $baseUrl . '#person',
              'name' => $p['name'],
              'jobTitle' => $p['title'],
              'url' => $baseUrl,
              'image' => $baseUrl . ($photo ?: 'assets/img/og-image.jpg?v=4'),
              'email' => 'mailto:' . $p['email'],
              'telephone' => '+' . $p['phone_raw'],
              'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Umbergaon, Valsad', 'addressRegion' => 'Gujarat', 'postalCode' => '396165', 'addressCountry' => 'IN'],
              'alumniOf' => ['@type' => 'CollegeOrUniversity', 'name' => 'University of Mumbai'],
              'worksFor' => ['@type' => 'Organization', 'name' => 'Arizone International'],
              'knowsAbout' => array_column($p['skills'], 0),
              'sameAs' => array_values(array_filter([$p['linkedin']])),
          ],
          ['@type' => 'ProfilePage', '@id' => $baseUrl . '#webpage', 'url' => $baseUrl, 'name' => $p['name'] . ' — ' . $p['title'], 'mainEntity' => ['@id' => $baseUrl . '#person'], 'inLanguage' => 'en'],
      ],
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>
  </script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="progress" aria-hidden="true"><i data-progress></i></div>

<!-- ================= NAV ================= -->
<header class="nav" data-nav>
  <div class="nav__in">
    <a class="brand" href="#top" aria-label="<?= e($p['name']) ?>, back to top">
      <span class="brand__tile"><?= logo_mark('mark mark--nav') ?></span>
      <span class="brand__name">Vikas Giri</span>
    </a>
    <nav class="nav__links" aria-label="Sections" data-menu>
      <a href="#work">Work</a>
      <a href="#services">Services</a>
      <a href="#experience">Experience</a>
      <a href="#fit">Fit check</a>
      <a href="#contact">Contact</a>
      <?php if ($hasResume): ?><a class="nav__cv-m" href="<?= e($p['resume']) ?>" download>Download CV</a><?php endif; ?>
    </nav>
    <div class="nav__cta">
      <?php if ($hasResume): ?><a class="btn btn--ghost btn--sm nav__cv" href="<?= e($p['resume']) ?>" download>Download CV</a><?php endif; ?>
      <a class="btn btn--primary btn--sm" href="#contact" data-tab-link="call">Book a call</a>
      <button type="button" class="nav__burger" aria-label="Open menu" aria-expanded="false" data-burger><i></i><i></i></button>
    </div>
  </div>
</header>

<main id="main">

<!-- ================= HERO ================= -->
<section class="hero s-dark" id="top" data-hero>
  <div class="hero__bg" aria-hidden="true">
    <div class="glow glow--a" data-speed="-.25"></div>
    <div class="glow glow--b" data-speed="-.1"></div>
    <div class="hero__grid"></div>
  </div>

  <div class="floaters" aria-hidden="true" data-floaters>
    <?php foreach ($floaters as $i => $f): ?>
      <div class="floater floater--<?= e($f[5]) ?>" style="--x:<?= $f[2] ?>%;--y:<?= $f[3] ?>%;--i:<?= $i ?>" data-speed="<?= $f[4] ?>" data-spread="<?= $f[2] < 50 ? -1 : 1 ?>">
        <div class="floater__bob"><div class="floater__card" data-tilt>
          <span class="floater__ico"><?= $glyphs[$f[1]] ?></span><span><?= e($f[0]) ?></span>
        </div></div>
      </div>
    <?php endforeach; ?>
    <div class="floater floater--chip" style="--x:85%;--y:64%;--i:9" data-speed=".7" data-spread="1">
      <div class="floater__bob"><div class="floater__card floater__card--metric" data-tilt><strong>+200%</strong><span>organic traffic</span></div></div>
    </div>
    <div class="floater floater--chip" style="--x:5%;--y:40%;--i:10" data-speed=".5" data-spread="-1">
      <div class="floater__bob"><div class="floater__card floater__card--metric" data-tilt><strong>$11K/mo</strong><span>Meta Ads budget</span></div></div>
    </div>
  </div>

  <div class="hero__in">
    <p class="eyebrow eyebrow--live"><i class="dot"></i>Open to work · <?= e($p['city']) ?>, India</p>
    <div class="hero__logo"><span class="hero__halo" aria-hidden="true"></span><?= logo_hero() ?></div>
    <h1 class="hero__title" data-stretch>
      <span class="line"><span>I turn search traffic</span></span>
      <span class="line"><span>into <em class="grad">B2B leads.</em></span></span>
    </h1>
    <p class="hero__sub"><?= e($p['name']) ?>. <?= e($p['title']) ?> with 3+ years in B2B &amp; export marketing: SEO, Google &amp; Meta Ads, IndiaMART and Alibaba.com.</p>
    <div class="hero__cta">
      <a class="btn btn--primary btn--lg" href="#contact" data-tab-link="call">Book a call <span aria-hidden="true">→</span></a>
      <a class="btn btn--glass btn--lg" href="#work">See my work</a>
    </div>
  </div>
  <a class="scrollcue" href="#numbers" aria-label="Scroll to numbers"><span></span></a>
</section>

<!-- ================= NUMBERS ================= -->
<section class="numbers s-dark" id="numbers" aria-label="Key numbers">
  <div class="wrap numbers__grid">
    <?php foreach ($p['kpis'] as $i => $k): ?>
      <div class="stat reveal" style="--d:<?= $i * 80 ?>ms">
        <p class="stat__num"><?= e($k['prefix']) ?><span data-count="<?= (int)$k['value'] ?>"><?= (int)$k['value'] ?></span><?= e($k['suffix']) ?></p>
        <p class="stat__label"><?= e($k['label']) ?></p>
        <p class="stat__note"><?= e($k['note']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ================= COMPANIES ================= -->
<section class="companies s-dark" aria-labelledby="companies-h">
  <div class="wrap">
    <p class="kicker reveal">Track record</p>
    <h2 class="h2 reveal" id="companies-h">Brands I've helped grow</h2>
    <p class="lead reveal">Industrial machinery, textiles, export and FMCG. Hover or tap a card to see what I did there.</p>
  </div>
  <div class="wrap co-grid">
    <?php foreach ($companies as $i => $c): $x = $expBy[$c[1]] ?? null; ?>
      <div class="co" data-speed="<?= [.08, -.06, .12, -.03][$i] ?>">
        <button type="button" class="co__card <?= e($c[3]) ?> reveal" style="--d:<?= $i * 90 ?>ms" data-flip aria-pressed="false">
          <span class="co__face co__face--front">
            <span class="co__mono"><?= e($c[0]) ?></span>
            <span class="co__name"><?= e($c[1]) ?></span>
            <span class="co__ind"><?= e($c[2]) ?></span>
            <span class="co__hint" aria-hidden="true">↻</span>
          </span>
          <span class="co__face co__face--back">
            <?php if ($x): ?>
              <span class="co__role"><?= e($x['role']) ?></span>
              <span class="co__period"><?= e(str_replace('—', '–', $x['period'])) ?></span>
            <?php endif; ?>
            <span class="co__win"><?= e($companyWins[$c[1]] ?? '') ?></span>
          </span>
        </button>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ================= SERVICES (stacking cards) ================= -->
<section class="services s-dark" id="services" aria-labelledby="services-h">
  <div class="wrap services__layout">
    <div class="services__intro">
      <p class="kicker reveal">What I do</p>
      <h2 class="h2 reveal" id="services-h">One funnel, from search to sale</h2>
      <p class="lead reveal">SEO, ads, B2B portals and landing pages working together, so each click has a clear path to an inquiry.</p>
    </div>
    <div class="stack" data-stack>
      <?php foreach ($p['funnel'] as $i => $f): ?>
        <article class="stack__card" style="--i:<?= $i ?>" data-stack-card>
          <div class="stack__top">
            <span class="stack__ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $serviceIcons[$i] ?></svg></span>
            <span class="stack__step">0<?= $i + 1 ?> · <?= e($f['kpi']) ?></span>
          </div>
          <h3><?= e($f['stage']) ?></h3>
          <p><?= e($f['desc']) ?></p>
          <ul class="chips"><?php foreach ($f['skills'] as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= CASE STUDIES ================= -->
<section class="cases s-light" id="work" aria-labelledby="work-h">
  <div class="wrap">
    <p class="kicker reveal">Selected work</p>
    <h2 class="h2 reveal" id="work-h">Results, not just activity</h2>
  </div>
  <div class="wrap cases__list">
    <?php foreach ($p['cases'] as $i => $c): ?>
      <article class="case <?= $i % 2 ? 'case--flip' : '' ?>" data-case>
        <div class="case__text reveal">
          <p class="case__meta"><?= e($c['client']) ?> · <?= e(str_replace('—', '–', $c['period'])) ?></p>
          <h3><?= e($c['title']) ?></h3>
          <p class="case__challenge"><?= e($c['challenge']) ?></p>
          <ul class="case__actions"><?php foreach ($c['actions'] as $a): ?><li><?= e($a) ?></li><?php endforeach; ?></ul>
          <ul class="chips chips--light"><?php foreach ($c['tags'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
        </div>
        <div class="case__visual vis--<?= e($c['visual']) ?>" data-speed="-.06">
          <div class="vis__panel reveal">
            <p class="vis__metric"><strong><?= e($c['metric'][0]) ?></strong><span><?= e($c['metric'][1]) ?></span></p>
            <?php if ($c['visual'] === 'chart'): ?>
              <svg class="vis__chart" viewBox="0 0 320 150" aria-hidden="true" data-draw>
                <defs><linearGradient id="area" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4F7CFF" stop-opacity=".35"/><stop offset="1" stop-color="#4F7CFF" stop-opacity="0"/></linearGradient></defs>
                <g class="vis__gridlines"><path d="M0 30H320M0 70H320M0 110H320"/></g>
                <path class="vis__area" d="M0 132 C40 128 70 124 100 118 S160 100 190 84 S250 44 320 14 V150 H0Z" fill="url(#area)"/>
                <path class="vis__line" pathLength="1" d="M0 132 C40 128 70 124 100 118 S160 100 190 84 S250 44 320 14"/>
                <circle class="vis__dot" cx="320" cy="14" r="5"/>
              </svg>
              <p class="vis__axis"><span>Start</span><span>Organic sessions</span><span>3×</span></p>
            <?php elseif ($c['visual'] === 'migration'): ?>
              <div class="mig" aria-hidden="true">
                <div class="mig__col mig__col--old"><p>WordPress</p><span class="bad">/?p=spam-1</span><span class="bad">/cheap-pills</span><span>/products</span><span class="bad">/casino-bonus</span><span>/contact</span></div>
                <div class="mig__arrow"><svg viewBox="0 0 40 16"><path d="M2 8h34m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
                <div class="mig__col mig__col--new"><p>PHP</p><span>/products</span><span>/contact</span><span>/about</span><span class="ok">Spam de-indexed ✓</span></div>
              </div>
            <?php elseif ($c['visual'] === 'portals'): ?>
              <div class="portals" aria-hidden="true">
                <div class="portal"><span class="portal__ico"><?= $glyphs['ali'] ?></span><span>Alibaba.com<small>Gold Supplier Plus</small></span><i style="--w:86%"></i></div>
                <div class="portal"><span class="portal__ico"><?= $glyphs['im'] ?></span><span>IndiaMART<small>Lead management</small></span><i style="--w:72%"></i></div>
                <div class="portal"><span class="portal__ico"><?= $glyphs['crm'] ?></span><span>CRM<small>Every inquiry tracked</small></span><i style="--w:94%"></i></div>
              </div>
            <?php else: ?>
              <div class="funnelvis" aria-hidden="true">
                <span style="--w:100%">Ads &amp; search</span><span style="--w:78%">Landing page</span><span style="--w:56%">Inquiry</span><span style="--w:38%">Customer</span>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<!-- ================= EXPERIENCE ================= -->
<section class="experience s-light" id="experience" aria-labelledby="exp-h">
  <div class="wrap">
    <p class="kicker reveal">Experience</p>
    <h2 class="h2 reveal" id="exp-h">3+ years, four companies</h2>
  </div>
  <div class="wrap timeline" data-timeline>
    <div class="timeline__rail" aria-hidden="true"><i data-rail></i></div>
    <?php foreach ($p['experience'] as $i => $x): ?>
      <article class="tl reveal <?= $x['current'] ? 'tl--now' : '' ?>">
        <span class="tl__dot" aria-hidden="true"></span>
        <div class="tl__card">
          <p class="tl__period"><?= e(str_replace('—', '–', $x['period'])) ?> <span>· <?= e(duration($x['period'])) ?> · <?= e($x['type']) ?></span></p>
          <h3><?= e($x['role']) ?></h3>
          <p class="tl__co"><?= e($x['company']) ?></p>
          <ul><?php foreach ($x['points'] as $pt): ?><li><?= e($pt) ?></li><?php endforeach; ?></ul>
        </div>
      </article>
    <?php endforeach; ?>
    <article class="tl reveal tl--edu">
      <span class="tl__dot" aria-hidden="true"></span>
      <div class="tl__card">
        <p class="tl__period"><?= e($p['education']['period']) ?> <span>· Education</span></p>
        <h3><?= e($p['education']['degree']) ?></h3>
        <p class="tl__co"><?= e($p['education']['school']) ?></p>
      </div>
    </article>
  </div>
</section>

<!-- ================= TOOLS MARQUEE ================= -->
<section class="tools s-light" aria-label="Tools I use">
  <div class="marquee" aria-hidden="true">
    <div class="marquee__track"><?php for ($r = 0; $r < 2; $r++): foreach ($tools as $t): ?><span><?= e($t) ?></span><?php endforeach; endfor; ?></div>
  </div>
  <div class="marquee marquee--rev" aria-hidden="true">
    <div class="marquee__track"><?php for ($r = 0; $r < 2; $r++): foreach (array_reverse(array_column($p['skills'], 0)) as $t): ?><span><?= e($t) ?></span><?php endforeach; endfor; ?></div>
  </div>
  <p class="sr-only">Tools: <?= e(implode(', ', $tools)) ?>.</p>
</section>

<!-- ================= FIT CHECK ================= -->
<section class="fit s-light" id="fit" aria-labelledby="fit-h">
  <div class="wrap fit__layout">
    <div>
      <p class="kicker reveal">For recruiters</p>
      <h2 class="h2 reveal" id="fit-h">Do I fit your role?</h2>
      <p class="lead reveal">Paste a job description or pick an example. You'll see what matches, with evidence, and what's honestly new to me. It runs in your browser; nothing is sent.</p>
    </div>
    <div class="matcher panel reveal" data-matcher>
      <div class="presets" role="group" aria-label="Example roles">
        <button type="button" data-preset="seo">SEO Executive</button>
        <button type="button" data-preset="perf">Performance Marketer</button>
        <button type="button" data-preset="b2b">B2B / Export</button>
        <button type="button" data-preset="dm">Marketing Manager</button>
      </div>
      <label class="sr-only" for="jd">Job description</label>
      <textarea id="jd" rows="6" placeholder="Paste the job description here…" data-jd></textarea>
      <div class="matcher__bar">
        <span class="small muted">Ctrl + Enter to check</span>
        <button type="button" class="btn btn--primary" data-analyze>Check the fit</button>
      </div>
      <div class="result" data-result hidden>
        <div class="result__score">
          <div class="ring">
            <svg viewBox="0 0 120 120" aria-hidden="true">
              <defs><linearGradient id="ring-g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#22C55E"/><stop offset="1" stop-color="#4F7CFF"/></linearGradient></defs>
              <circle cx="60" cy="60" r="52" class="ring__bg"/>
              <circle cx="60" cy="60" r="52" class="ring__fg" data-ring/>
            </svg>
            <div class="ring__num"><strong data-score>0</strong><span>% fit</span></div>
          </div>
          <div><p class="result__verdict" data-verdict></p><p class="small muted" data-summary></p></div>
        </div>
        <div class="result__lists">
          <div><p class="result__label result__label--ok">Matches, with evidence</p><ul class="hits" data-hits></ul></div>
          <div><p class="result__label result__label--gap">New to me (happy to learn)</p><ul class="gaps" data-gaps></ul></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= CONTACT ================= -->
<section class="contact s-dark" id="contact" aria-labelledby="contact-h">
  <div class="hero__bg" aria-hidden="true"><div class="glow glow--c"></div><div class="hero__grid"></div></div>
  <div class="wrap contact__layout">
    <div class="contact__intro">
      <p class="kicker reveal">Contact</p>
      <h2 class="h2 h2--xl reveal" id="contact-h">Let's grow your <em class="grad">leads.</em></h2>
      <p class="lead reveal">Hiring for SEO, performance or B2B marketing? Book a 30-minute call or send a message. I reply within one working day.</p>
      <ul class="direct reveal">
        <li><span>Email</span><button type="button" data-copy="<?= e($p['email']) ?>"><?= e($p['email']) ?></button></li>
        <li><span>Phone</span><a href="tel:+<?= e($p['phone_raw']) ?>"><?= e($p['phone']) ?></a></li>
        <li><span>WhatsApp</span><a href="https://wa.me/<?= e($p['phone_raw']) ?>?text=<?= $waText ?>" target="_blank" rel="noopener">Message me ↗</a></li>
        <li><span>Location</span><em><?= e($p['location']) ?></em></li>
      </ul>
    </div>

    <div class="panel panel--dark reveal">
      <div class="tabs" role="tablist" aria-label="How to reach me">
        <button type="button" role="tab" id="tab-call" aria-controls="pane-call" aria-selected="true" data-tab="call">Book a call</button>
        <button type="button" role="tab" id="tab-mail" aria-controls="pane-mail" aria-selected="false" data-tab="mail" tabindex="-1">Send a message</button>
      </div>

      <!-- Book a Call -->
      <div class="pane" id="pane-call" role="tabpanel" aria-labelledby="tab-call" data-pane="call">
        <?php if (!empty($p['booking_url'])): ?>
          <div class="call__modes" role="tablist" aria-label="Booking method">
            <button type="button" role="tab" aria-selected="true" data-callmode="request">Request a slot</button>
            <button type="button" role="tab" aria-selected="false" data-callmode="instant">Instant booking</button>
          </div>
          <div class="call__instant" data-callpane="instant" hidden>
            <iframe title="Book a call with Vikas" data-src="<?= e($p['booking_url']) ?>" loading="lazy"></iframe>
            <a class="btn btn--ghost btn--sm" href="<?= e($p['booking_url']) ?>" target="_blank" rel="noopener">Open booking page in a new tab ↗</a>
          </div>
        <?php endif; ?>
        <form class="callform" action="contact.php" method="post" data-callform data-callpane="request" novalidate>
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <input type="hidden" name="type" value="Interview call">
          <input type="hidden" name="slot" value="" data-slot-input>
          <input type="hidden" name="slot_start" value="" data-slot-start>
          <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

          <p class="call__step"><span>1</span>Choose a day</p>
          <div class="call__days" data-days role="radiogroup" aria-label="Day"></div>

          <p class="call__step"><span>2</span>Choose a time <small data-tz-note></small></p>
          <div class="call__times" data-times role="radiogroup" aria-label="Time"></div>

          <p class="call__step"><span>3</span>Your details</p>
          <div class="call__fields">
            <label class="cfield"><span>Name *</span><input type="text" name="name" required maxlength="80" autocomplete="name" placeholder="Priya Sharma"></label>
            <label class="cfield"><span>Work email *</span><input type="email" name="email" required maxlength="120" autocomplete="email" placeholder="priya@company.com"></label>
            <label class="cfield"><span>Phone (optional)</span><input type="tel" name="phone" maxlength="30" autocomplete="tel" placeholder="+91 98765 43210"></label>
            <label class="cfield"><span>Company</span><input type="text" name="company" maxlength="120" autocomplete="organization" placeholder="Company name"></label>
            <label class="cfield cfield--wide"><span>Role / agenda (optional)</span><textarea name="message" rows="3" maxlength="1500" placeholder="e.g. SEO Executive role, 30-minute intro call"></textarea></label>
          </div>

          <div class="call__summary" data-call-summary>Choose a day and time above.</div>
          <div class="formfoot">
            <p class="form__status" data-call-status role="status" aria-live="polite"></p>
            <button class="btn btn--primary" type="submit" data-call-submit><span data-call-submit-text>Request this call</span></button>
          </div>

          <div class="form__success" data-call-success hidden>
            <span class="form__check" aria-hidden="true">✓</span>
            <p class="form__done">Call requested</p>
            <p class="muted" data-call-done-text>I'll confirm by email within one working day.</p>
            <button type="button" class="btn btn--ghost" data-call-reset>Book another time</button>
          </div>
        </form>
      </div>

      <!-- Message -->
      <div class="pane" id="pane-mail" role="tabpanel" aria-labelledby="tab-mail" data-pane="mail" hidden>
        <form class="form" action="contact.php" method="post" data-form novalidate>
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="call__fields">
            <label class="cfield field"><span>Name *</span><input type="text" name="name" required maxlength="80" autocomplete="name" placeholder="Your name"><em class="field__error">Please enter your name.</em></label>
            <label class="cfield field"><span>Email *</span><input type="email" name="email" required maxlength="120" autocomplete="email" placeholder="you@company.com"><em class="field__error">Please enter a valid email.</em></label>
            <label class="cfield cfield--wide"><span>Company</span><input type="text" name="company" maxlength="120" autocomplete="organization" placeholder="Optional"></label>
          </div>
          <div class="seg" role="radiogroup" aria-label="Subject">
            <label><input type="radio" name="type" value="Full-time role" checked><span>Full-time role</span></label>
            <label><input type="radio" name="type" value="Freelance project"><span>Project</span></label>
            <label><input type="radio" name="type" value="Something else"><span>Other</span></label>
          </div>
          <label class="cfield cfield--wide field"><span>Message *</span><textarea name="message" rows="6" required minlength="10" maxlength="3000" placeholder="Hi Vikas, we're hiring for…"></textarea><em class="field__error">Please write at least 10 characters.</em></label>
          <div class="formfoot">
            <p class="form__status" data-form-status role="status" aria-live="polite"></p>
            <button class="btn btn--primary" type="submit" data-submit><span data-submit-text>Send message</span></button>
          </div>
          <div class="form__success" data-form-success hidden>
            <span class="form__check" aria-hidden="true">✓</span>
            <p class="form__done">Message sent</p>
            <p class="muted">A confirmation is on its way to your inbox. I reply within one working day.</p>
            <button type="button" class="btn btn--ghost" data-form-reset>New message</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>
</main>

<footer class="footer s-dark">
  <div class="wrap footer__in">
    <a class="brand" href="#top"><span class="brand__tile"><?= logo_mark('mark mark--nav') ?></span><span class="brand__name">Vikas Giri</span></a>
    <p>© <?= date('Y') ?> <?= e($p['name']) ?> · <?= e($p['title']) ?></p>
    <p class="footer__links"><?php if ($hasResume): ?><a href="<?= e($p['resume']) ?>" download>CV (PDF)</a> · <?php endif; ?><a href="#top">Back to top ↑</a></p>
  </div>
</footer>

<div class="toast" role="status" aria-live="polite" data-toast></div>

<script>window.VIKAS = <?= json_encode($termData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<script src="assets/js/main.js?v=103" defer></script>
</body>
</html>
