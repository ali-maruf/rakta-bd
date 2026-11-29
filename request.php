<?php
require_once 'php/db.php';
requireLogin();

$success = '';
$error = '';

$requester_id = $_SESSION['donor_id'];
$poster = $conn->query("SELECT campus FROM donors WHERE donor_id = $requester_id")->fetch_assoc();
$myCampus = $poster['campus'];
$allCampuses = $conn->query("SELECT DISTINCT campus FROM donors ORDER BY campus");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_name = sanitize($conn, $_POST['patient_name']);
    $blood_group  = sanitize($conn, $_POST['blood_group']);
    $units_needed = (int)$_POST['units_needed'];
    $hospital_name = sanitize($conn, $_POST['hospital_name']);
    $location     = sanitize($conn, $_POST['location']);
    $contact_phone = sanitize($conn, $_POST['contact_phone']);
    $urgency      = sanitize($conn, $_POST['urgency']);
    $notes        = sanitize($conn, $_POST['notes']);
    $needed_by    = !empty($_POST['needed_by']) ? sanitize($conn, $_POST['needed_by']) : null;
    $audience     = sanitize($conn, $_POST['audience']);
    $target_campus = ($audience === 'all') ? null : $audience;

    // Handle prescription upload
    $prescription_file = null;
    if (!empty($_FILES['prescription']['name'])) {
        $file = $_FILES['prescription'];
        $allowed_exts = ['jpg', 'jpeg', 'png', 'pdf'];
        $allowed_mimes = ['image/jpeg', 'image/png', 'application/pdf'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = "File upload failed. Please try again.";
        } elseif (!in_array($ext, $allowed_exts) || !in_array($mime, $allowed_mimes)) {
            $error = "Only JPG, PNG, and PDF files are accepted.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = "Prescription file must be under 5 MB.";
        } else {
            $filename = bin2hex(random_bytes(16)) . '.' . $ext;
            $upload_dir = __DIR__ . '/uploads/prescriptions/';
            if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                $prescription_file = $filename;
            } else {
                $error = "Could not save the file. Please try again.";
            }
        }
    }

    if (!$error) {
        $stmt = $conn->prepare("INSERT INTO blood_requests (requester_id, patient_name, blood_group, units_needed, hospital_name, location, contact_phone, urgency, target_campus, notes, prescription_file, needed_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ississssssss", $requester_id, $patient_name, $blood_group, $units_needed, $hospital_name, $location, $contact_phone, $urgency, $target_campus, $notes, $prescription_file, $needed_by);
        if ($stmt->execute()) {
            $success = "Request posted successfully! Donors will be notified.";
            header("refresh:2;url=requests.php");
        } else {
            $error = "Failed to post request: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Post Request — RAKTA.bd</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .upload-zone {
            border: 2px dashed var(--ink);
            background: var(--cream-warm);
            padding: 24px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }
        .upload-zone:hover, .upload-zone.dragover {
            border-color: var(--crimson);
            background: var(--cream);
            box-shadow: 4px 4px 0 var(--crimson);
            transform: translate(-2px, -2px);
        }
        .upload-zone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }
        .upload-icon {
            font-size: 28px;
            margin-bottom: 8px;
            color: var(--ink-soft);
        }
        .upload-label {
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            color: var(--ink-soft);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .upload-label strong {
            color: var(--crimson);
        }
        .upload-hint {
            font-size: 11px;
            color: var(--ink-soft);
            margin-top: 4px;
            font-family: 'JetBrains Mono', monospace;
        }
        .upload-selected {
            margin-top: 10px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            color: var(--sage);
            display: none;
        }
        .prescription-note {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            background: rgba(185,28,28,0.05);
            border: 1.5px solid rgba(185,28,28,0.2);
            padding: 14px 16px;
            margin-bottom: 20px;
        }
        .prescription-note-icon {
            font-size: 20px;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .prescription-note p {
            font-size: 13px;
            color: var(--ink-soft);
            line-height: 1.5;
            margin: 0;
        }
    </style>
</head>
<body>
    <nav>
        <div class="container">
            <a href="index.php" class="logo">
                <div class="logo-mark"></div>
                <div class="logo-text">RAKTA<span>.bd</span></div>
            </a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="donors.php">Find Donors</a></li>
                <li><a href="requests.php">Requests</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="logout.php" class="btn btn-secondary" style="padding: 10px 20px;">Logout</a></li>
            </ul>
        </div>
    </nav>

    <section class="form-section">
        <div class="container">
            <div class="form-grid">
                <div class="form-side">
                    <span class="section-tag">/ EMERGENCY REQUEST</span>
                    <h1>Post a <em>blood</em> request.</h1>
                    <p>Be as specific as possible. The more accurate the information, the faster a matching donor can respond. Critical requests are surfaced to the top of every donor's feed.</p>
                    <div class="quote">
                        Speed matters. So does clarity. Tell us exactly where, when, and how — and the network will mobilize.
                    </div>
                </div>

                <div class="form-card">
                    <h2>Request Details</h2>
                    <p class="form-sub">Fill in patient and hospital information. All fields are visible to donors.</p>

                    <?php if ($error): ?><div class="alert alert-error">⚠ <?php echo $error; ?></div><?php endif; ?>
                    <?php if ($success): ?><div class="alert alert-success">✓ <?php echo $success; ?></div><?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Patient Name <span style="font-size:10px; text-transform:none; letter-spacing:0; color:var(--ink-soft);">(optional — leave blank to keep private)</span></label>
                                <input type="text" name="patient_name" placeholder="e.g. Abdul Karim">
                            </div>
                            <div class="form-group">
                                <label>Blood Group</label>
                                <select name="blood_group" required>
                                    <option value="">Select</option>
                                    <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g): ?>
                                        <option value="<?php echo $g; ?>"><?php echo $g; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Units Needed</label>
                                <input type="number" name="units_needed" min="1" max="10" value="1" required>
                            </div>
                            <div class="form-group">
                                <label>Urgency</label>
                                <select name="urgency" required>
                                    <option value="Critical">Critical (Within hours)</option>
                                    <option value="Urgent" selected>Urgent (Within 24h)</option>
                                    <option value="Normal">Normal (Scheduled)</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label>Post Visibility</label>
                            <select name="audience" required>
                                <option value="all">All Campuses — visible to everyone</option>
                                <option value="<?php echo htmlspecialchars($myCampus); ?>" selected>My Campus Only — <?php echo htmlspecialchars($myCampus); ?></option>
                                <?php while ($c = $allCampuses->fetch_assoc()): ?>
                                    <?php if ($c['campus'] === $myCampus) continue; ?>
                                    <option value="<?php echo htmlspecialchars($c['campus']); ?>"><?php echo htmlspecialchars($c['campus']); ?> Only</option>
                                <?php endwhile; ?>
                            </select>
                            <div style="font-family: 'JetBrains Mono', monospace; font-size: 11px; color: var(--ink-soft); margin-top: 6px;">
                                Campus-scoped posts are only shown to donors at that campus.
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Hospital Name</label>
                            <input type="text" name="hospital_name" placeholder="e.g. Square Hospital" required>
                        </div>

                        <div class="form-group">
                            <label>Location / Address</label>
                            <input type="text" name="location" placeholder="Area, City" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Contact Phone</label>
                                <input type="tel" name="contact_phone" required>
                            </div>
                            <div class="form-group">
                                <label>Needed By</label>
                                <input type="date" name="needed_by">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Additional Notes</label>
                            <textarea name="notes" rows="3" placeholder="Any other relevant information..."></textarea>
                        </div>

                        <div class="form-group">
                            <label>Doctor's Prescription <span style="color: var(--ink-soft); font-size: 10px; text-transform: none; letter-spacing: 0;">(optional but strongly recommended)</span></label>
                            <div class="prescription-note">
                                <div class="prescription-note-icon">⚕</div>
                                <p>Requests with a prescription attached get a <strong>Verified</strong> badge and build trust with donors. Attach a photo or PDF of the doctor's prescription or hospital document. Max 5 MB — JPG, PNG, or PDF.</p>
                            </div>
                            <div class="upload-zone" id="uploadZone">
                                <input type="file" name="prescription" id="prescriptionInput" accept=".jpg,.jpeg,.png,.pdf">
                                <div class="upload-icon">📎</div>
                                <div class="upload-label">Drop file here or <strong>browse</strong></div>
                                <div class="upload-hint">JPG · PNG · PDF · Max 5 MB</div>
                                <div class="upload-selected" id="uploadSelected"></div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Post Request</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <script>
        const input = document.getElementById('prescriptionInput');
        const zone  = document.getElementById('uploadZone');
        const label = document.getElementById('uploadSelected');

        input.addEventListener('change', () => {
            if (input.files.length) {
                label.textContent = '✓ ' + input.files[0].name;
                label.style.display = 'block';
            }
        });

        zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
        zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
        zone.addEventListener('drop', e => {
            e.preventDefault();
            zone.classList.remove('dragover');
            if (e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                label.textContent = '✓ ' + e.dataTransfer.files[0].name;
                label.style.display = 'block';
            }
        });
    </script>
    <?php include 'php/chatbot_widget.php'; ?>
</body>
</html>
