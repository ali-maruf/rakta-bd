<?php
require_once 'php/db.php';
requireLogin();

$donor_id  = $_SESSION['donor_id'];
$me = $conn->query("SELECT full_name, campus, blood_group FROM donors WHERE donor_id = $donor_id")->fetch_assoc();
$myCampus  = $me['campus'];
$safe      = $conn->real_escape_string($myCampus);

// Campus-only open requests (posted specifically for this campus)
$campusRequests = $conn->query(
    "SELECT r.*, d.full_name AS requester_name
     FROM blood_requests r
     JOIN donors d ON r.requester_id = d.donor_id
     WHERE r.target_campus = '$safe' AND r.status = 'Open'
     ORDER BY FIELD(r.urgency,'Critical','Urgent','Normal'), r.created_at DESC"
);

// All donors at this campus (excludes private profiles via the view)
$campusDonors = $conn->query(
    "SELECT * FROM eligible_donors
     WHERE campus = '$safe'
     ORDER BY
         CASE eligibility_status WHEN 'Optimal' THEN 0 WHEN 'Eligible' THEN 1 WHEN 'Never Donated' THEN 2 ELSE 3 END,
         total_donations DESC,
         full_name ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($myCampus); ?> — RAKTA.bd</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .campus-hero {
            background: var(--ink);
            color: var(--cream);
            padding: 48px 0 40px;
            margin-bottom: 0;
            position: relative;
            overflow: hidden;
        }
        .campus-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 80% 50%, rgba(185,28,28,0.25) 0%, transparent 60%);
            pointer-events: none;
        }
        .campus-hero .section-tag { color: var(--gold); opacity: 1; }
        .campus-hero h1 { color: var(--cream); }
        .campus-hero p  { color: rgba(250,247,242,0.7); max-width: 540px; }
        .campus-name-pill {
            display: inline-block;
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            background: rgba(185,28,28,0.3);
            border: 1px solid rgba(185,28,28,0.5);
            color: #FCA5A5;
            padding: 4px 12px;
            margin-bottom: 14px;
        }
        .campus-stats-row {
            display: flex;
            gap: 32px;
            margin-top: 28px;
        }
        .campus-stat {
            font-family: 'JetBrains Mono', monospace;
        }
        .campus-stat .num {
            font-size: 32px;
            font-family: 'Fraunces', serif;
            font-weight: 800;
            color: var(--cream);
            line-height: 1;
        }
        .campus-stat .lbl {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(250,247,242,0.5);
            margin-top: 4px;
        }
        .campus-body { padding: 40px 0 80px; }

        /* donor phone visible since user is logged in */
        .donor-card .donor-phone {
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            color: var(--ink-soft);
            margin-top: 4px;
        }

        /* blood group quick-filter pills */
        .bg-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 24px;
        }
        .bg-pill {
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            padding: 6px 14px;
            border: 1.5px solid var(--ink);
            background: transparent;
            cursor: pointer;
            transition: all 0.15s;
            letter-spacing: 0.05em;
        }
        .bg-pill:hover, .bg-pill.active {
            background: var(--ink);
            color: var(--cream);
        }
        .bg-pill.active { border-color: var(--crimson); background: var(--crimson); }

        .donor-card[data-bg] { transition: opacity 0.2s; }
        .donor-card.hidden   { display: none; }

        .no-results-msg {
            display: none;
            font-family: 'JetBrains Mono', monospace;
            font-size: 13px;
            color: var(--ink-soft);
            padding: 32px 0;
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
                <li><a href="campus.php" class="active">My Campus</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="logout.php" class="btn btn-secondary" style="padding: 10px 20px;">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="campus-hero">
        <div class="container">
            <div class="campus-name-pill">◉ Your Campus Network</div>
            <h1><?php echo htmlspecialchars($myCampus); ?></h1>
            <p>Blood requests posted specifically for your campus, and every registered donor in your network. Respond faster. Help closer.</p>
            <div class="campus-stats-row">
                <div class="campus-stat">
                    <div class="num"><?php echo $campusRequests->num_rows; ?></div>
                    <div class="lbl">Open Requests</div>
                </div>
                <div class="campus-stat">
                    <div class="num"><?php echo $campusDonors->num_rows; ?></div>
                    <div class="lbl">Campus Donors</div>
                </div>
            </div>
        </div>
    </div>

    <div class="campus-body">
        <div class="container">

            <div class="tabs">
                <button class="tab active" data-tab="requests">
                    Campus Requests (<?php echo $campusRequests->num_rows; ?>)
                </button>
                <button class="tab" data-tab="donors">
                    Campus Donors (<?php echo $campusDonors->num_rows; ?>)
                </button>
            </div>

            <!-- CAMPUS REQUESTS TAB -->
            <div class="tab-content" id="requests">
                <?php if ($campusRequests->num_rows === 0): ?>
                    <div class="empty-state">
                        <h3>No open campus requests right now</h3>
                        <p>No one has posted a <?php echo htmlspecialchars($myCampus); ?>-specific request. When they do, it'll appear here first.</p>
                        <a href="requests.php" class="btn btn-secondary">See All Requests</a>
                    </div>
                <?php else: ?>
                    <?php while ($r = $campusRequests->fetch_assoc()): ?>
                        <div class="request-card">
                            <div class="urgency-bar <?php echo strtolower($r['urgency']); ?>"></div>
                            <div class="req-header">
                                <div>
                                    <div class="req-blood">
                                        <div class="req-blood-bubble"><?php echo $r['blood_group']; ?></div>
                                        <div>
                                            <h3><?php echo patientName($r['patient_name']); ?></h3>
                                            <div style="font-family:'JetBrains Mono',monospace; font-size:12px; color:var(--ink-soft);">
                                                REQ#<?php echo str_pad($r['request_id'], 4, '0', STR_PAD_LEFT); ?> · <?php echo strtoupper(htmlspecialchars($r['requester_name'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-start;">
                                    <span class="req-tag <?php echo strtolower($r['urgency']); ?>"><?php echo $r['urgency']; ?></span>
                                    <?php if ($r['prescription_file']): ?>
                                        <span class="req-tag" style="background:#D1FAE5; color:#065F46; border:1px solid #065F46;">⚕ Verified</span>
                                    <?php endif; ?>
                                    <span class="req-tag" style="background:rgba(74,93,79,0.12); color:var(--sage); border:1px solid rgba(74,93,79,0.3);">◉ Campus Only</span>
                                </div>
                            </div>

                            <div class="req-details">
                                <div><strong>Hospital</strong><?php echo htmlspecialchars($r['hospital_name']); ?></div>
                                <div><strong>Location</strong><?php echo htmlspecialchars($r['location']); ?></div>
                                <div><strong>Units</strong><?php echo $r['units_needed']; ?> unit<?php echo $r['units_needed'] > 1 ? 's' : ''; ?></div>
                                <div><strong>Needed By</strong><?php echo $r['needed_by'] ? date('M j, Y', strtotime($r['needed_by'])) : 'ASAP'; ?></div>
                                <?php if ($r['notes']): ?>
                                    <div style="grid-column:1/-1;"><strong>Notes</strong><?php echo htmlspecialchars($r['notes']); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="req-actions">
                                <a href="tel:<?php echo $r['contact_phone']; ?>" class="btn btn-primary">Call <?php echo $r['contact_phone']; ?></a>
                                <a href="respond.php?req=<?php echo $r['request_id']; ?>" class="btn btn-secondary">I Can Donate</a>
                                <?php if ($r['prescription_file']): ?>
                                    <a href="uploads/prescriptions/<?php echo htmlspecialchars($r['prescription_file']); ?>" target="_blank" class="btn btn-secondary" style="font-family:'JetBrains Mono',monospace; font-size:12px;">View Prescription</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>

                <div style="margin-top:32px; padding-top:24px; border-top:2px solid var(--ink);">
                    <a href="requests.php" style="font-family:'JetBrains Mono',monospace; font-size:13px; color:var(--ink-soft); text-decoration:none;">
                        ▸ See all requests across all campuses →
                    </a>
                </div>
            </div>

            <!-- CAMPUS DONORS TAB -->
            <div class="tab-content" id="donors" style="display:none;">
                <?php if ($campusDonors->num_rows === 0): ?>
                    <div class="empty-state">
                        <h3>No donors registered at <?php echo htmlspecialchars($myCampus); ?></h3>
                        <p>Be the first to make your campus count.</p>
                    </div>
                <?php else: ?>
                    <div style="margin-bottom:20px; font-family:'JetBrains Mono',monospace; font-size:13px; color:var(--ink-soft);">
                        ▸ <?php echo $campusDonors->num_rows; ?> DONOR<?php echo $campusDonors->num_rows !== 1 ? 'S' : ''; ?> AT <?php echo strtoupper(htmlspecialchars($myCampus)); ?>
                    </div>

                    <div class="bg-pills">
                        <button class="bg-pill active" data-filter="all">All Groups</button>
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g): ?>
                            <button class="bg-pill" data-filter="<?php echo $g; ?>"><?php echo $g; ?></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="no-results-msg" id="noResultsMsg">▸ No donors with that blood group at your campus.</div>

                    <?php
                    // Store donors in array so we can loop twice if needed — just render directly
                    $campusDonors->data_seek(0);
                    while ($d = $campusDonors->fetch_assoc()):
                        $eligClass = match($d['eligibility_status']) {
                            'Optimal'      => 'optimal',
                            'Eligible'     => 'eligible',
                            'Never Donated'=> 'never',
                            default        => 'not-eligible',
                        };
                    ?>
                        <div class="donor-card" data-bg="<?php echo htmlspecialchars($d['blood_group']); ?>">
                            <div class="donor-blood"><?php echo $d['blood_group']; ?></div>
                            <div class="donor-info">
                                <h3><?php echo htmlspecialchars($d['full_name']); ?></h3>
                                <div class="meta"><?php echo htmlspecialchars($d['student_id']); ?> · <?php echo htmlspecialchars($d['department']); ?></div>
                                <div class="details">
                                    ◐ Total donations: <strong><?php echo $d['total_donations']; ?></strong>
                                    <?php if ($d['last_donation_date']): ?>
                                        · Last: <?php echo date('M j, Y', strtotime($d['last_donation_date'])); ?>
                                        (<?php echo $d['days_since_donation']; ?> days ago)
                                    <?php else: ?>
                                        · No previous donations recorded
                                    <?php endif; ?>
                                </div>
                                <div class="donor-phone"><?php echo htmlspecialchars($d['phone']); ?></div>
                            </div>
                            <div>
                                <span class="eligibility <?php echo $eligClass; ?>">
                                    <?php echo $d['eligibility_status']; ?>
                                </span>
                            </div>
                            <div>
                                <a href="tel:<?php echo $d['phone']; ?>" class="btn btn-primary" style="padding:12px 20px;">Call</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>

                <div style="margin-top:32px; padding-top:24px; border-top:2px solid var(--ink);">
                    <a href="donors.php" style="font-family:'JetBrains Mono',monospace; font-size:13px; color:var(--ink-soft); text-decoration:none;">
                        ▸ Find donors across all campuses →
                    </a>
                </div>
            </div>

        </div>
    </div>

    <footer>
        <div class="container">
            <div class="footer-bottom">
                <div>© 2026 RAKTA.BD — DBMS PROJECT</div>
                <div>BUILT WITH ♥ FOR BANGLADESH</div>
            </div>
        </div>
    </footer>

    <script>
        // Tab switching
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
                tab.classList.add('active');
                document.getElementById(tab.dataset.tab).style.display = 'block';
            });
        });

        // Blood group filter pills
        document.querySelectorAll('.bg-pill').forEach(pill => {
            pill.addEventListener('click', () => {
                document.querySelectorAll('.bg-pill').forEach(p => p.classList.remove('active'));
                pill.classList.add('active');
                const filter = pill.dataset.filter;
                let visible = 0;
                document.querySelectorAll('.donor-card[data-bg]').forEach(card => {
                    const match = filter === 'all' || card.dataset.bg === filter;
                    card.classList.toggle('hidden', !match);
                    if (match) visible++;
                });
                document.getElementById('noResultsMsg').style.display = visible === 0 ? 'block' : 'none';
            });
        });
    </script>
    <?php include 'php/chatbot_widget.php'; ?>
</body>
</html>
