<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/functions.php';
$user = current_user();
$activePage = $_GET['page'] ?? 'home';
$currentType = $_GET['type'] ?? '';
$currentCampus = $_GET['campus'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- ===== PRIMARY SEO META TAGS ===== -->
<title>Hostel Hunting Arusha — Verified Hostels & Private Rooms</title>
<meta name="description" content="Find affordable, verified student hostels and private single rooms across Arusha (Njiro, Sakina, Sanawari, Block D). Instant mobile money booking & escrow protection. Hostel Hunting Arusha.">
<meta name="keywords" content="Hostel Hunting Arusha, hostel Arusha, student hostel Arusha, private room Arusha, room for rent Arusha, Njiro hostel, Sakina room, Sanawari hostel, hostel booking Arusha, single room Arusha, tenant rooms Arusha, student accommodation Arusha, HostelHunt Arusha">
<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
<meta name="author" content="Hostel Hunting Arusha">
<meta name="language" content="English">
<meta name="revisit-after" content="7 days">
<meta name="rating" content="General">

<!-- ===== GEO / LOCAL SEO ===== -->
<meta name="geo.region" content="TZ-02">
<meta name="geo.placename" content="Arusha, Tanzania">
<meta name="geo.position" content="-3.3869;36.6830">
<meta name="ICBM" content="-3.3869, 36.6830">

<!-- ===== CANONICAL URL ===== -->
<link rel="canonical" href="http://localhost/Hostell-room-Hunting-main/">

<!-- ===== OPEN GRAPH (Facebook / WhatsApp / LinkedIn) ===== -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="Hostel Hunting Arusha">
<meta property="og:title" content="Hostel Hunting Arusha — Verified Hostels &amp; Private Rooms">
<meta property="og:description" content="Browse &amp; book verified student hostels and private single rooms across Arusha. Secure mobile money escrow payments, instant tenancy receipts, semester &amp; monthly rates.">
<meta property="og:url" content="http://localhost/Hostell-room-Hunting-main/">
<meta property="og:image" content="https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&amp;fit=crop&amp;w=1200&amp;q=80">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Student hostels and private rooms in Arusha">
<meta property="og:locale" content="en_TZ">

<!-- ===== TWITTER CARD ===== -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Hostel Hunting Arusha — Hostels &amp; Rooms">
<meta name="twitter:description" content="Verified hostels &amp; private rooms in Arusha. Book with mobile money, get instant tenancy agreement &amp; receipt.">
<meta name="twitter:image" content="https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&amp;fit=crop&amp;w=1200&amp;q=80">
<meta name="twitter:image:alt" content="Student hostels and rooms in Arusha">

<!-- ===== GOOGLE FONTS & STYLES ===== -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">

<!-- ===== SCHEMA.ORG STRUCTURED DATA (JSON-LD) ===== -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "RealEstateAgent",
  "name": "Hostel Hunting Arusha",
  "description": "Online platform for finding and booking student hostels and private single rooms across Arusha Region (Njiro, Sakina, Block D, Njiro Container, and Sanawari).",
  "url": "http://localhost/Hostell-room-Hunting-main/",
  "telephone": "+255700000000",
  "areaServed": [
    { "@type": "City", "name": "Arusha", "containedInPlace": { "@type": "Country", "name": "Tanzania" } }
  ],
  "address": {
    "@type": "PostalAddress",
    "addressLocality": "Arusha",
    "addressRegion": "Arusha Region",
    "addressCountry": "TZ"
  }
}
</script>
</head>
<body>

<div class="topbar">
  <div class="topbar-inner">
    <div class="topbar-links">
      <?php if ($user): ?>
        <span>Hi, <strong><?= e($user['name']) ?></strong></span>
        <?php if ($user['role'] === 'vendor'): ?>
          <a href="index.php?page=vendor_dashboard">Vendor Dashboard</a>
        <?php elseif ($user['role'] === 'student'): ?>
          <a href="index.php?page=student_dashboard">My Student Dashboard</a>
        <?php elseif ($user['role'] === 'admin'): ?>
          <a href="index.php?page=admin_dashboard">Admin Dashboard</a>
        <?php endif; ?>
        <a href="index.php?page=logout">Logout</a>
      <?php else: ?>
        <a href="index.php?page=login">Sign In</a>
        <a href="index.php?page=register">Join Free</a>
        <a href="index.php?page=register&as=vendor">Become a Vendor</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<header class="mainheader">
  <div class="mainheader-inner">
    <a class="logo" href="index.php">Hostel<span>Hunting</span> <span class="logo-tag">ARUSHA</span></a>
    <form class="searchbar" action="index.php" method="get">
      <input type="hidden" name="page" value="home">
      <select name="campus">
        <option value="">All Arusha Universities &amp; Areas</option>
        <option value="IAA" <?= str_contains($currentCampus, 'IAA')?'selected':'' ?>>IAA (Inst of Accountancy Arusha)</option>
        <option value="NM-AIST" <?= str_contains($currentCampus, 'NM-AIST')?'selected':'' ?>>NM-AIST (Nelson Mandela Inst)</option>
        <option value="ATC" <?= str_contains($currentCampus, 'ATC')?'selected':'' ?>>ATC (Arusha Technical College)</option>
        <option value="MMU" <?= str_contains($currentCampus, 'MMU')?'selected':'' ?>>MMU (Mount Meru University)</option>
        <option value="SAUT" <?= str_contains($currentCampus, 'SAUT')?'selected':'' ?>>SAUT (St. Augustine Arusha)</option>
        <option value="TUMA" <?= str_contains($currentCampus, 'TUMA')||str_contains($currentCampus, 'Makumira')?'selected':'' ?>>TUMA (Tumaini Makumira)</option>
        <option value="TICD" <?= str_contains($currentCampus, 'TICD')||str_contains($currentCampus, 'Tengeru')?'selected':'' ?>>TICD (Tengeru Community Dev)</option>
        <option value="UoA" <?= str_contains($currentCampus, 'UoA')?'selected':'' ?>>UoA (University of Arusha)</option>
        <option value="Njiro" <?= $currentCampus==='Njiro'?'selected':'' ?>>Njiro Suburb</option>
        <option value="Sakina" <?= $currentCampus==='Sakina'?'selected':'' ?>>Sakina Suburb</option>
        <option value="Sanawari" <?= $currentCampus==='Sanawari'?'selected':'' ?>>Sanawari Suburb</option>
      </select>
      <input type="text" name="q" placeholder="Search hostel name, room type, or street in Arusha..." value="<?= e($_GET['q'] ?? '') ?>">
      <button type="submit">Search</button>
    </form>
    <?php if (!$user || $user['role'] === 'vendor'): ?>
      <a class="cta-vendor" href="index.php?page=<?= $user ? 'vendor_hostel_form' : 'register&as=vendor' ?>">+ List Property</a>
    <?php endif; ?>
  </div>
  <nav class="catnav">
    <a href="index.php?page=home" class="<?= $activePage==='home' && !$currentType ? 'active' : '' ?>">All Properties</a>
    <a href="index.php?page=home&type=hostel" class="<?= $currentType==='hostel' ? 'active' : '' ?>">🏢 Hostels (Per Semester)</a>
    <a href="index.php?page=home&type=single_room" class="<?= $currentType==='single_room' ? 'active' : '' ?>">🔑 Single Rooms (Per Month)</a>
    <a href="index.php?page=home&sort=nearest">Nearest Location</a>
    <a href="index.php?page=home&sort=cheapest">Cheapest First</a>
    <a href="index.php?page=home&sort=top_rated">★ Highest Rated</a>
  </nav>
</header>

<main class="page">
<?php
$flashError = flash('error');
$flashSuccess = flash('success');
if ($flashError): ?>
  <div class="alert alert-error"><span>⚠️ <?= e($flashError) ?></span></div>
<?php endif;
if ($flashSuccess): ?>
  <div class="alert alert-success"><span>✓ <?= e($flashSuccess) ?></span></div>
<?php endif; ?>
