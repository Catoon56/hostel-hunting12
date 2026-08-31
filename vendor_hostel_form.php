<?php
require_role('vendor');
require_once __DIR__ . '/../includes/upload.php';
ensure_hostel_gender_column();

$vendorId = current_user()['id'];
$hostelId = (int)($_GET['id'] ?? 0);
$hostel = null;
$existingRooms = [];
$existingMedia = [];

if ($hostelId) {
    $stmt = db()->prepare('SELECT * FROM hostels WHERE id = ? AND vendor_id = ?');
    $stmt->execute([$hostelId, $vendorId]);
    $hostel = $stmt->fetch();
    if (!$hostel) redirect('vendor_dashboard');

    $existingRooms = get_hostel_rooms($hostelId);
    $existingMedia = get_hostel_media($hostelId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $name         = trim($_POST['name']);
        $propType     = $_POST['property_type'] === 'single_room' ? 'single_room' : 'hostel';
        $genderPolicy = in_array($_POST['gender_policy'] ?? 'mixed', ['boys', 'girls', 'mixed'], true) ? $_POST['gender_policy'] : 'mixed';
        $description  = trim($_POST['description']);
        $address      = trim($_POST['address']);
        $campus       = trim($_POST['campus_name']);
        $distance     = (float)$_POST['distance_from_campus_km'];

        // Amenities
        $amenitiesArr = $_POST['amenities'] ?? [];
        if (!empty($_POST['custom_amenity'])) {
            $amenitiesArr[] = trim($_POST['custom_amenity']);
        }
        $amenitiesStr = implode(', ', array_filter(array_map('trim', $amenitiesArr)));

        if ($hostel) {
            $stmt = $pdo->prepare(
                'UPDATE hostels SET name=?, property_type=?, gender_policy=?, description=?, address=?, campus_name=?, distance_from_campus_km=?, amenities=?, status="pending" WHERE id=?'
            );
            $stmt->execute([$name, $propType, $genderPolicy, $description, $address, $campus, $distance, $amenitiesStr, $hostel['id']]);
            $hostelIdToUse = $hostel['id'];

            // Clear old rooms & media to replace cleanly
            $pdo->prepare('DELETE FROM rooms WHERE hostel_id = ?')->execute([$hostelIdToUse]);
            $pdo->prepare('DELETE FROM hostel_media WHERE hostel_id = ?')->execute([$hostelIdToUse]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO hostels (vendor_id, name, property_type, gender_policy, description, address, campus_name, distance_from_campus_km, amenities, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
            );
            $stmt->execute([$vendorId, $name, $propType, $genderPolicy, $description, $address, $campus, $distance, $amenitiesStr]);
            $hostelIdToUse = $pdo->lastInsertId();
        }

        // Price Period: semester for hostel, month for single_room
        $pricePeriod = $propType === 'single_room' ? 'month' : 'semester';

        // Rooms: submitted as parallel arrays room_type[], price[], capacity[], units[]
        if (!empty($_POST['room_type'])) {
            foreach ($_POST['room_type'] as $i => $type) {
                if (trim($type) === '') continue;
                $price = (float)$_POST['price'][$i];
                $units = max(1, (int)$_POST['units'][$i]);
                $cap   = $propType === 'single_room' ? 1 : max(1, (int)($_POST['capacity'][$i] ?? 1));

                $stmt = $pdo->prepare(
                    'INSERT INTO rooms (hostel_id, room_type, capacity, price_per_semester, price_period, total_units, available_units)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$hostelIdToUse, trim($type), $cap, $price, $pricePeriod, $units, $units]);
            }
        }

        // Direct File Uploads (images & short videos)
        if (!empty($_FILES['media_files'])) {
            $uploadedFiles = handle_media_uploads($_FILES['media_files']);
            foreach ($uploadedFiles as $sortIdx => $fileData) {
                $stmt = $pdo->prepare(
                    'INSERT INTO hostel_media (hostel_id, media_type, cloud_url, sort_order) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$hostelIdToUse, $fileData['type'], $fileData['url'], $sortIdx]);
            }
        }

        // Pasted Media URLs
        if (!empty($_POST['media_url'])) {
            foreach ($_POST['media_url'] as $i => $url) {
                $url = trim($url);
                if ($url === '') continue;
                $type = $_POST['media_type'][$i] ?? 'image';
                $stmt = $pdo->prepare(
                    'INSERT INTO hostel_media (hostel_id, media_type, cloud_url, sort_order) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$hostelIdToUse, $type, $url, $i + 10]);
            }
        }

        $pdo->commit();
        system_log($hostel ? 'hostel_updated' : 'hostel_submitted', ($hostel ? 'Updated: ' : 'Submitted: ') . $name, $vendorId);
        flash('success', $hostel ? 'Listing updated — pending re-approval.' : 'Property submitted for admin approval.');
        redirect('vendor_dashboard');
    } catch (Exception $e) {
        $pdo->rollBack();
        flash('error', 'Could not save property listing: ' . $e->getMessage());
    }
}

require __DIR__ . '/../includes/header.php';
$propTypeVal = $hostel['property_type'] ?? 'hostel';
?>

<h1 class="section-title"><?= $hostel ? 'Edit Property Listing' : 'Add New Property Listing' ?></h1>

<div class="form-card" style="max-width:680px;">
  <form method="post" enctype="multipart/form-data">
    <div class="form-group">
      <label>Property Category</label>
      <div class="role-toggle">
        <label>
          <input type="radio" name="property_type" value="hostel" <?= $propTypeVal==='hostel'?'checked':'' ?> onchange="togglePropType('hostel')">
          <span>🏢 Hostel Complex (Per Semester)</span>
        </label>
        <label>
          <input type="radio" name="property_type" value="single_room" <?= $propTypeVal==='single_room'?'checked':'' ?> onchange="togglePropType('single_room')">
          <span>🔑 Single Room Rental (Per Month)</span>
        </label>
      </div>
    </div>

    <div class="form-group">
      <label>Hostel / Listing Name</label>
      <input type="text" name="name" value="<?= e($hostel['name'] ?? '') ?>" placeholder="e.g. Silver Hall Hostel" required>
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea name="description" rows="4" placeholder="Describe the hostel, environment, distance to lecture halls, and security..." required><?= e($hostel['description'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
      <label>Full Address / Location Street</label>
      <input type="text" name="address" value="<?= e($hostel['address'] ?? '') ?>" placeholder="e.g. Njiro Block D, Near University Gate, Arusha" required>
    </div>

    <div class="form-group">
      <label>Nearest Arusha University / Location Area</label>
      <select name="campus_name" required>
        <option value="IAA Main Campus Njiro" <?= ($hostel['campus_name']??'')==='IAA Main Campus Njiro'?'selected':'' ?>>IAA Main Campus (Njiro)</option>
        <option value="IAA City Campus Sakina" <?= ($hostel['campus_name']??'')==='IAA City Campus Sakina'?'selected':'' ?>>IAA City Campus (Sakina)</option>
        <option value="NM-AIST Tengeru" <?= ($hostel['campus_name']??'')==='NM-AIST Tengeru'?'selected':'' ?>>Nelson Mandela African Inst (NM-AIST Tengeru)</option>
        <option value="ATC Arusha City" <?= ($hostel['campus_name']??'')==='ATC Arusha City'?'selected':'' ?>>Arusha Technical College (ATC City)</option>
        <option value="MMU Njiro" <?= ($hostel['campus_name']??'')==='MMU Njiro'?'selected':'' ?>>Mount Meru University (MMU Njiro)</option>
        <option value="SAUT Arusha" <?= ($hostel['campus_name']??'')==='SAUT Arusha'?'selected':'' ?>>St. Augustine University (SAUT Arusha)</option>
        <option value="TUMA Makumira" <?= ($hostel['campus_name']??'')==='TUMA Makumira'?'selected':'' ?>>Tumaini University Makumira (TUMA)</option>
        <option value="TICD Tengeru" <?= ($hostel['campus_name']??'')==='TICD Tengeru'?'selected':'' ?>>Tengeru Inst of Community Dev (TICD)</option>
        <option value="University of Arusha UoA" <?= ($hostel['campus_name']??'')==='University of Arusha UoA'?'selected':'' ?>>University of Arusha (UoA)</option>
        <option value="Njiro Suburb" <?= ($hostel['campus_name']??'')==='Njiro Suburb'?'selected':'' ?>>Njiro Suburb</option>
        <option value="Sakina Suburb" <?= ($hostel['campus_name']??'')==='Sakina Suburb'?'selected':'' ?>>Sakina Suburb</option>
        <option value="Sanawari Suburb" <?= ($hostel['campus_name']??'')==='Sanawari Suburb'?'selected':'' ?>>Sanawari Suburb</option>
      </select>
    </div>

    <div class="form-group">
      <label>Distance to Nearest University / City Center (km)</label>
      <input type="number" step="0.1" name="distance_from_campus_km" value="<?= e((string)($hostel['distance_from_campus_km'] ?? '0.4')) ?>" required>
    </div>

    <hr style="margin:22px 0;border:none;border-top:1px solid var(--line);">

    <h3>Amenities & Facilities</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
      <?php
        $currentAm = array_map('trim', explode(',', $hostel['amenities'] ?? 'Free WiFi, 24/7 Security, Water Supply'));
        $standardAm = ['Free WiFi', '24/7 Security', 'Solar Water Heater', 'Study Room', 'Standby Generator', 'Laundry Service', 'Shared Kitchen', 'Private Bathroom', 'Water Tanks'];
        foreach ($standardAm as $am):
          $checked = in_array($am, $currentAm, true) ? 'checked' : '';
      ?>
        <label style="font-size:13px;cursor:pointer;"><input type="checkbox" name="amenities[]" value="<?= e($am) ?>" <?= $checked ?>> <?= e($am) ?></label>
      <?php endforeach; ?>
    </div>

    <hr style="margin:22px 0;border:none;border-top:1px solid var(--line);">

    <div style="display:flex;justify-content:space-between;align-items:center;">
      <h3 style="margin:0;">Room Types & Pricing</h3>
      <span id="pricePeriodNote" style="font-size:12px;color:var(--orange-deep);font-weight:700;">
        <?= $propTypeVal==='single_room' ? 'Rent is PER MONTH' : 'Price is PER SEMESTER' ?>
      </span>
    </div>
    <p style="font-size:12px;color:var(--gray);margin-bottom:12px;">
      <span id="capHelpNote">
        <?= $propTypeVal==='single_room' ? 'Single rooms are private rentals.' : 'Specify the number of students per room for each room type.' ?>
      </span>
    </p>

    <div id="roomRows">
      <?php if (!empty($existingRooms)): ?>
        <?php foreach ($existingRooms as $r): ?>
          <div class="room-row" style="display:flex;gap:8px;margin-bottom:8px;align-items:center;">
            <input type="text" name="room_type[]" value="<?= e($r['room_type']) ?>" placeholder="e.g. Single Self-Contained" style="flex:2;padding:8px;" required>
            <div class="cap-col" style="flex:1.2;display:<?= $propTypeVal==='single_room'?'none':'block' ?>;">
              <select name="capacity[]" style="width:100%;padding:8px;">
                <option value="1" <?= $r['capacity']==1?'selected':'' ?>>1 Student/Room</option>
                <option value="2" <?= $r['capacity']==2?'selected':'' ?>>2 Students/Room</option>
                <option value="4" <?= $r['capacity']==4?'selected':'' ?>>4 Students/Room</option>
                <option value="6" <?= $r['capacity']==6?'selected':'' ?>>6 Students/Room</option>
              </select>
            </div>
            <input type="number" name="price[]" value="<?= e((string)$r['price_per_semester']) ?>" placeholder="Price TZS" style="flex:1.5;padding:8px;" required>
            <input type="number" name="units[]" value="<?= e((string)$r['total_units']) ?>" placeholder="Units" style="flex:1;padding:8px;" required>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="room-row" style="display:flex;gap:8px;margin-bottom:8px;align-items:center;">
          <input type="text" name="room_type[]" placeholder="Room type (e.g. Single Self-Contained)" style="flex:2;padding:8px;" required>
          <div class="cap-col" style="flex:1.2;">
            <select name="capacity[]" style="width:100%;padding:8px;">
              <option value="1">1 Student/Room</option>
              <option value="2">2 Students/Room</option>
              <option value="4">4 Students/Room</option>
              <option value="6">6 Students/Room</option>
            </select>
          </div>
          <input type="number" name="price[]" placeholder="Price (TZS)" style="flex:1.5;padding:8px;" required>
          <input type="number" name="units[]" placeholder="Units" style="flex:1;padding:8px;" required>
        </div>
      <?php endif; ?>
    </div>
    <button type="button" onclick="addRoomRow()" class="btn-outline btn" style="padding:6px 12px;font-size:12px;margin-top:6px;">+ Add another room type</button>

    <hr style="margin:22px 0;border:none;border-top:1px solid var(--line);">

    <h3>Photos & Short Videos</h3>
    <div class="form-group">
      <label>Upload photos/video from your device (JPG, PNG, WEBP, MP4)</label>
      <input type="file" name="media_files[]" multiple accept="image/*,video/*" style="padding:6px;">
    </div>

    <div class="form-group">
      <label style="margin-top:10px;">Or paste media URLs below:</label>
      <div id="mediaRows">
        <?php if (!empty($existingMedia)): ?>
          <?php foreach ($existingMedia as $m): ?>
            <div class="media-row" style="display:flex;gap:8px;margin-bottom:8px;">
              <select name="media_type[]" style="padding:8px;">
                <option value="image" <?= $m['media_type']==='image'?'selected':'' ?>>Image</option>
                <option value="video" <?= $m['media_type']==='video'?'selected':'' ?>>Video</option>
              </select>
              <input type="text" name="media_url[]" value="<?= e($m['cloud_url']) ?>" placeholder="https://..." style="flex:1;padding:8px;">
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="media-row" style="display:flex;gap:8px;margin-bottom:8px;">
            <select name="media_type[]" style="padding:8px;">
              <option value="image">Image</option>
              <option value="video">Video</option>
            </select>
            <input type="text" name="media_url[]" placeholder="Image/Video URL" style="flex:1;padding:8px;">
          </div>
        <?php endif; ?>
      </div>
      <button type="button" onclick="addMediaRow()" class="btn-outline btn" style="padding:6px 12px;font-size:12px;margin-top:4px;">+ Add URL line</button>
    </div>

    <div style="margin-top:28px;">
      <button class="btn btn-block" type="submit"><?= $hostel ? 'Save Property Changes' : 'Submit for Admin Approval' ?></button>
    </div>
  </form>
</div>

<script>
function togglePropType(type) {
  const isSingle = type === 'single_room';
  document.getElementById('pricePeriodNote').innerText = isSingle ? 'Rent is PER MONTH' : 'Price is PER SEMESTER';
  document.getElementById('capHelpNote').innerText = isSingle ? 'Single rooms are private rentals.' : 'Specify the number of students per room for each room type.';
  document.querySelectorAll('.cap-col').forEach(col => {
    col.style.display = isSingle ? 'none' : 'block';
  });
}

function addRoomRow() {
  const container = document.getElementById('roomRows');
  const isSingle = document.querySelector('input[name="property_type"]:checked').value === 'single_room';
  const row = document.createElement('div');
  row.className = 'room-row';
  row.style.display = 'flex';
  row.style.gap = '8px';
  row.style.marginBottom = '8px';
  row.style.alignItems = 'center';
  row.innerHTML = `
    <input type="text" name="room_type[]" placeholder="Room type" style="flex:2;padding:8px;" required>
    <div class="cap-col" style="flex:1.2;display:${isSingle?'none':'block'};">
      <select name="capacity[]" style="width:100%;padding:8px;">
        <option value="1">1 Student/Room</option>
        <option value="2">2 Students/Room</option>
        <option value="4">4 Students/Room</option>
        <option value="6">6 Students/Room</option>
      </select>
    </div>
    <input type="number" name="price[]" placeholder="Price TZS" style="flex:1.5;padding:8px;" required>
    <input type="number" name="units[]" placeholder="Units" style="flex:1;padding:8px;" required>
  `;
  container.appendChild(row);
}

function addMediaRow() {
  const container = document.getElementById('mediaRows');
  const row = document.createElement('div');
  row.style.display = 'flex';
  row.style.gap = '8px';
  row.style.marginBottom = '8px';
  row.innerHTML = `
    <select name="media_type[]" style="padding:8px;"><option value="image">Image</option><option value="video">Video</option></select>
    <input type="text" name="media_url[]" placeholder="Image/Video URL" style="flex:1;padding:8px;">
  `;
  container.appendChild(row);
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
