<?php
$q = trim($_GET['q'] ?? '');
$sort = $_GET['sort'] ?? '';
$type = $_GET['type'] ?? '';
$campus = $_GET['campus'] ?? '';

$sql = "SELECT h.*, u.name AS vendor_name, u.status AS vendor_status,
               MIN(r.price_per_semester) AS from_price,
               MIN(r.price_period) AS from_period,
               MIN(r.capacity) AS sample_capacity,
               (SELECT cloud_url FROM hostel_media m WHERE m.hostel_id = h.id AND m.media_type='image' ORDER BY sort_order LIMIT 1) AS cover_image,
               COALESCE((SELECT AVG(rating) FROM reviews rev WHERE rev.hostel_id = h.id), 0) AS avg_rating,
               COALESCE((SELECT COUNT(*) FROM reviews rev WHERE rev.hostel_id = h.id), 0) AS review_count
        FROM hostels h
        JOIN users u ON u.id = h.vendor_id
        JOIN rooms r ON r.hostel_id = h.id AND r.available_units > 0
        WHERE h.status = 'approved' AND u.status = 'active'";
$params = [];

if ($q !== '') {
    $sql .= " AND (h.name LIKE ? OR h.campus_name LIKE ? OR h.address LIKE ? OR h.description LIKE ?)";
    $like = "%$q%";
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
}

if ($type === 'hostel' || $type === 'single_room') {
    $sql .= " AND h.property_type = ?";
    $params[] = $type;
}

if ($campus !== '') {
    $sql .= " AND (h.campus_name LIKE ? OR h.address LIKE ?)";
    $params[] = "%$campus%"; $params[] = "%$campus%";
}

$sql .= " GROUP BY h.id HAVING SUM(r.available_units) > 0";

switch ($sort) {
    case 'nearest':   $sql .= " ORDER BY h.distance_from_campus_km ASC"; break;
    case 'cheapest':  $sql .= " ORDER BY from_price ASC"; break;
    case 'top_rated': $sql .= " ORDER BY avg_rating DESC, review_count DESC"; break;
    case 'newest':    $sql .= " ORDER BY h.created_at DESC"; break;
    default:          $sql .= " ORDER BY h.created_at DESC";
}

$stmt = db()->prepare($sql);
$stmt->execute($params);
$hostels = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
  <h1 class="section-title" style="margin:0;">
    <?php
      if ($type === 'hostel') echo 'Student Hostels in Arusha (Per Semester)';
      elseif ($type === 'single_room') echo 'Independent Single Rooms in Arusha (Per Month)';
      elseif ($q !== '') echo 'Results for "' . e($q) . '"';
      else echo 'Featured Hostels &amp; Rooms in Arusha';
    ?>
  </h1>
  <span class="muted"><?= count($hostels) ?> listing(s) available</span>
</div>

<?php if (empty($hostels)): ?>
  <div style="background:white;padding:40px;text-align:center;border-radius:10px;border:1px solid var(--line);">
    <h3 style="margin-top:0;">No properties found matching your criteria.</h3>
    <p class="muted">Try adjusting your search terms or location filter.</p>
    <a class="btn" href="index.php?page=home">Clear Filters</a>
  </div>
<?php else: ?>
<div class="hostel-grid">
  <?php foreach ($hostels as $h): ?>
    <?php
      $rating = round((float)$h['avg_rating'], 1);
      $revCount = (int)$h['review_count'];
      $isSingleRoom = $h['property_type'] === 'single_room';
    ?>
    <a class="hostel-card" href="index.php?page=hostel_detail&id=<?= (int)$h['id'] ?>">
      <div class="card-img-wrap">
        <img src="<?= e($h['cover_image'] ?: 'assets/img/placeholder-hostel.jpg') ?>" alt="<?= e($h['name']) ?>">
        <span class="badge-property-type type-<?= e($h['property_type']) ?>">
          <?= $isSingleRoom ? '🔑 Single Room' : '🏢 Hostel' ?>
        </span>
        <span class="badge-distance"><?= number_format((float)$h['distance_from_campus_km'], 1) ?> km to center</span>
      </div>

      <div class="hostel-card-body">
        <h3 class="hostel-card-name"><?= e($h['name']) ?></h3>
        <div class="hostel-card-location">📍 <?= e($h['address']) ?></div>

        <div class="hostel-card-tags">
          <?php if (!$isSingleRoom && $h['sample_capacity']): ?>
            <span class="tag-capacity">👥 <?= get_capacity_label($h['sample_capacity'], 'hostel') ?></span>
          <?php elseif ($isSingleRoom): ?>
            <span class="tag-capacity" style="background:#EFF6FF;color:#2563EB;border-color:#BFDBFE;">🔑 Rent per Month</span>
          <?php endif; ?>
          <span class="tag-verified">✓ Verified Vendor</span>
        </div>

        <?php if ($revCount > 0): ?>
          <div class="rating-row">
            <span>★ <?= number_format($rating, 1) ?></span>
            <span class="rating-count">(<?= $revCount ?> review<?= $revCount > 1 ? 's' : '' ?>)</span>
          </div>
        <?php else: ?>
          <div class="rating-row" style="color:var(--gray);font-weight:400;">New listing</div>
        <?php endif; ?>

        <div class="hostel-card-price-wrap">
          <div class="hostel-card-price">
            <?= $h['from_price'] ? format_price($h['from_price'], $h['from_period'] ?: ($isSingleRoom ? 'month' : 'semester')) : 'Contact vendor' ?>
          </div>
        </div>
      </div>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
