<?php
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT h.*, u.name AS vendor_name, u.phone AS vendor_phone, u.created_at AS vendor_joined FROM hostels h JOIN users u ON u.id = h.vendor_id WHERE h.id = ? AND h.status = 'approved' AND EXISTS (SELECT 1 FROM rooms r WHERE r.hostel_id = h.id AND r.available_units > 0)");
$stmt->execute([$id]);
$hostel = $stmt->fetch();

if (!$hostel) {
    require __DIR__ . '/../includes/header.php';
    echo '<div class="alert alert-error">Hostel or property listing not found.</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$media = get_hostel_media($id);
$roomStmt = db()->prepare('SELECT * FROM rooms WHERE hostel_id = ? AND available_units > 0 ORDER BY price_per_semester ASC');
$roomStmt->execute([$id]);
$rooms = $roomStmt->fetchAll();
$ratingInfo = get_hostel_rating($id);
$reviews = get_hostel_reviews($id);
$firstMedia = $media[0] ?? null;
$isSingleRoom = $hostel['property_type'] === 'single_room';

// Check if current user is a student with a confirmed booking who hasn't submitted a review yet
$user = current_user();
$canReview = false;
$userBookingId = 0;
if ($user && $user['role'] === 'student') {
    $checkB = db()->prepare("SELECT id FROM bookings WHERE student_id = ? AND hostel_id = ? AND status = 'confirmed' AND id NOT IN (SELECT booking_id FROM reviews WHERE student_id = ?) LIMIT 1");
    $checkB->execute([$user['id'], $id, $user['id']]);
    $userBookingId = (int)$checkB->fetchColumn();
    if ($userBookingId) {
        $canReview = true;
    }
}

// Handle Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if ($canReview && $userBookingId) {
        $rating = max(1, min(5, (int)$_POST['rating']));
        $comment = trim($_POST['comment'] ?? '');
        $stmtIns = db()->prepare("INSERT INTO reviews (booking_id, hostel_id, student_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $stmtIns->execute([$userBookingId, $id, $user['id'], $rating, $comment]);
        system_log('review_added', 'Added review for hostel #' . $id, (int)$user['id']);
        flash('success', 'Thank you for your rating and review!');
        redirect('hostel_detail&id=' . $id);
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="detail-layout">
  <div>
    <?php if ($firstMedia && $firstMedia['media_type'] === 'video'): ?>
      <video class="gallery-main" id="mainMedia" src="<?= e($firstMedia['cloud_url']) ?>" controls></video>
    <?php else: ?>
      <img class="gallery-main" id="mainMedia" src="<?= e($firstMedia['cloud_url'] ?? 'assets/img/placeholder-hostel.jpg') ?>" alt="<?= e($hostel['name']) ?>">
    <?php endif; ?>

    <div class="gallery-thumbs">
      <?php foreach ($media as $i => $m): ?>
        <?php if ($m['media_type'] === 'video'): ?>
          <div class="vid-thumb <?= $i===0?'active':'' ?>" style="background:#0F172A;color:white;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;"
               onclick="showMedia(this, '<?= e($m['cloud_url']) ?>', 'video')">▶ Video</div>
        <?php else: ?>
          <img class="<?= $i===0?'active':'' ?>" src="<?= e($m['cloud_url']) ?>" onclick="showMedia(this, '<?= e($m['cloud_url']) ?>', 'image')">
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <div style="margin-top:24px;">
      <div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;">
        <span class="badge-property-type type-<?= e($hostel['property_type']) ?>" style="position:static;">
          <?= $isSingleRoom ? '🔑 Single Room Rental' : '🏢 Hostel Complex' ?>
        </span>
        <span class="tag-capacity">
          📍 <?= number_format((float)$hostel['distance_from_campus_km'],1) ?> km from <?= e($hostel['campus_name']) ?>
        </span>
      </div>

      <h1 style="font-size:26px;font-weight:900;margin:4px 0 8px;"><?= e($hostel['name']) ?></h1>
      <p style="color:var(--gray);font-weight:600;margin:0 0 14px;">📍 <?= e($hostel['address']) ?></p>

      <?php if ($ratingInfo['count'] > 0): ?>
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:16px;">
          <span style="color:#D97706;font-size:18px;font-weight:800;">★ <?= number_format($ratingInfo['avg'], 1) ?></span>
          <span style="color:var(--gray);font-size:13px;">Based on <?= $ratingInfo['count'] ?> student review(s)</span>
        </div>
      <?php endif; ?>

      <h3>Description</h3>
      <p style="line-height:1.6;color:#374151;"><?= nl2br(e($hostel['description'])) ?></p>

      <h3>Amenities & Facilities</h3>
      <div class="amenities-grid">
        <?php
          $amenitiesList = array_map('trim', explode(',', $hostel['amenities'] ?: 'Free WiFi, 24/7 Security, Water Supply'));
          foreach ($amenitiesList as $am):
            if (!$am) continue;
        ?>
          <div class="amenity-item">✓ <?= e($am) ?></div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Reviews Section -->
    <div class="reviews-section">
      <h3 style="margin-top:0;">Student Reviews (<?= $ratingInfo['count'] ?>)</h3>

      <?php if ($canReview): ?>
        <div style="background:#F8FAFC;border:1px solid var(--line);border-radius:8px;padding:18px;margin-bottom:20px;">
          <h4 style="margin-top:0;">Leave a Review for Your Stay</h4>
          <form method="post">
            <input type="hidden" name="submit_review" value="1">
            <div class="form-group">
              <label>Rating</label>
              <select name="rating" required style="max-width:160px;">
                <option value="5">★★★★★ (5 Stars)</option>
                <option value="4">★★★★☆ (4 Stars)</option>
                <option value="3">★★★☆☆ (3 Stars)</option>
                <option value="2">★★☆☆☆ (2 Stars)</option>
                <option value="1">★☆☆☆☆ (1 Star)</option>
              </select>
            </div>
            <div class="form-group">
              <label>Review Comment</label>
              <textarea name="comment" rows="3" placeholder="Share your experience at this hostel..." required></textarea>
            </div>
            <button class="btn btn-sm" type="submit">Submit Review</button>
          </form>
        </div>
      <?php endif; ?>

      <?php if (empty($reviews)): ?>
        <p class="muted">No student reviews yet for this listing.</p>
      <?php else: ?>
        <?php foreach ($reviews as $rev): ?>
          <div class="review-card">
            <div class="review-header">
              <span class="review-student"><?= e($rev['student_name']) ?></span>
              <span class="review-rating"><?= str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']) ?></span>
            </div>
            <div class="review-comment"><?= e($rev['comment']) ?></div>
            <div class="review-date"><?= date('d M Y', strtotime($rev['created_at'])) ?></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Sidebar / Room Selection -->
  <div class="detail-side">
    <!-- Vendor Profile Card -->
    <div class="vendor-profile-box">
      <div class="vendor-avatar"><?= strtoupper(substr($hostel['vendor_name'], 0, 1)) ?></div>
      <div class="vendor-info">
        <div class="vendor-name"><?= e($hostel['vendor_name']) ?></div>
        <div class="vendor-badge">✓ Verified Vendor / Landlord</div>
        <div style="font-size:11.5px;color:var(--gray);margin-top:2px;">📞 <a href="tel:<?= e($hostel['vendor_phone']) ?>" style="color:var(--orange);font-weight:700;"><?= e($hostel['vendor_phone']) ?></a></div>
      </div>
    </div>

    <h3 style="margin-top:0;">Select a Room Option</h3>
    <form method="post" action="index.php?page=booking">
      <input type="hidden" name="hostel_id" value="<?= $id ?>">
      <?php if (empty($rooms)): ?>
        <p class="muted">No rooms currently listed.</p>
      <?php else: ?>
        <?php foreach ($rooms as $i => $r): ?>
          <label class="room-option <?= $i===0?'selected':'' ?>">
            <span style="display:flex;align-items:flex-start;gap:10px;">
              <input type="radio" name="room_id" value="<?= $r['id'] ?>" <?= $i===0?'checked':'' ?> required style="margin-top:3px;">
              <span>
                <strong style="font-size:14.5px;"><?= e($r['room_type']) ?></strong><br>
                <?php if (!$isSingleRoom && $r['capacity']): ?>
                  <span class="tag-capacity" style="display:inline-block;margin:4px 0 2px;font-size:11px;">
                    👥 <?= get_capacity_label($r['capacity'], 'hostel') ?>
                  </span><br>
                <?php endif; ?>
                <small style="color:var(--success);font-weight:600;">
                  <?= $r['available_units'] ?> unit(s) available
                </small>
              </span>
            </span>
            <span style="text-align:right;">
              <div style="font-size:16px;font-weight:900;color:var(--orange-deep);">
                <?= format_price($r['price_per_semester'], $r['price_period'] ?: ($isSingleRoom ? 'month' : 'semester')) ?>
              </div>
            </span>
          </label>
        <?php endforeach; ?>
        <button class="btn btn-block" type="submit" style="margin-top:16px;">
          Book Now via Mobile Money
        </button>
      <?php endif; ?>
    </form>

    <div style="margin-top:20px;background:#F8FAFC;border:1px solid var(--line);border-radius:8px;padding:14px;font-size:12px;color:var(--gray);">
      <div style="font-weight:700;color:var(--ink);margin-bottom:4px;">🛡️ Safe Escrow Payment</div>
      HostelHunt keeps a <?= COMMISSION_RATE ?>% service commission; <?= 100 - COMMISSION_RATE ?>% is disbursed to the vendor upon booking confirmation.
    </div>
  </div>
</div>

<script>
function showMedia(el, url, type) {
  const main = document.getElementById('mainMedia');
  const wrapper = main.parentNode;
  let newEl;
  if (type === 'video') {
    newEl = document.createElement('video');
    newEl.src = url; newEl.controls = true;
  } else {
    newEl = document.createElement('img');
    newEl.src = url;
  }
  newEl.id = 'mainMedia';
  newEl.className = 'gallery-main';
  wrapper.replaceChild(newEl, main);

  document.querySelectorAll('.gallery-thumbs img, .gallery-thumbs .vid-thumb').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
