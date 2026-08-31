<?php
// Dynamic XML Sitemap Generator for Hostel Hunting Arusha
header('Content-Type: application/xml; charset=utf-8');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/settings.php';

$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . strtok($_SERVER['REQUEST_URI'] ?? '', '?');
$baseUrl = str_replace(['/sitemap.php', '/sitemap.xml'], '', $baseUrl);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd">

  <!-- Core Main Pages -->
  <url>
    <loc><?= htmlspecialchars($baseUrl . '/index.php') ?></loc>
    <lastmod><?= date('c') ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>

  <url>
    <loc><?= htmlspecialchars($baseUrl . '/index.php?page=home') ?></loc>
    <lastmod><?= date('c') ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>

  <!-- Categories -->
  <url>
    <loc><?= htmlspecialchars($baseUrl . '/index.php?page=home&type=hostel', ENT_QUOTES | ENT_XML1) ?></loc>
    <changefreq>daily</changefreq>
    <priority>0.9</priority>
  </url>

  <url>
    <loc><?= htmlspecialchars($baseUrl . '/index.php?page=home&type=single_room', ENT_QUOTES | ENT_XML1) ?></loc>
    <changefreq>daily</changefreq>
    <priority>0.9</priority>
  </url>

  <!-- Arusha University Filter Pages -->
  <?php
  $universities = ['IAA', 'NM-AIST', 'ATC', 'MMU', 'SAUT', 'TUMA', 'TICD', 'UoA', 'Njiro', 'Sakina', 'Sanawari'];
  foreach ($universities as $uni):
  ?>
  <url>
    <loc><?= htmlspecialchars($baseUrl . '/index.php?page=home&campus=' . urlencode($uni), ENT_QUOTES | ENT_XML1) ?></loc>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
  </url>
  <?php endforeach; ?>

  <!-- Authentication Pages -->
  <url>
    <loc><?= htmlspecialchars($baseUrl . '/index.php?page=login', ENT_QUOTES | ENT_XML1) ?></loc>
    <changefreq>monthly</changefreq>
    <priority>0.5</priority>
  </url>
  <url>
    <loc><?= htmlspecialchars($baseUrl . '/index.php?page=register', ENT_QUOTES | ENT_XML1) ?></loc>
    <changefreq>monthly</changefreq>
    <priority>0.5</priority>
  </url>

  <!-- Verified Property & Room Listings (Dynamic from Database) -->
  <?php
  try {
      $pdo = db();
      $stmt = $pdo->query("
          SELECT h.id, h.name, h.created_at
          FROM hostels h
          JOIN users u ON u.id = h.vendor_id
          WHERE h.status = 'approved' AND u.status = 'active'
          ORDER BY h.id DESC
      ");
      $properties = $stmt->fetchAll();

      foreach ($properties as $prop):
          $lastMod = date('c', strtotime($prop['created_at']));
  ?>
  <url>
    <loc><?= htmlspecialchars($baseUrl . '/index.php?page=hostel_detail&id=' . $prop['id'], ENT_QUOTES | ENT_XML1) ?></loc>
    <lastmod><?= $lastMod ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.85</priority>
  </url>
  <?php
      endforeach;
  } catch (Exception $e) {
      // Fallback if table or DB not reachable
  }
  ?>

</urlset>
