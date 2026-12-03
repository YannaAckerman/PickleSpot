<?php
require_once 'includes/config.php';
require_role('player');
$pageTitle='My Dashboard';

$userId=current_user()['id'];
$today=date('Y-m-d');

$me=fetch_one('SELECT full_name, avatar, skill_level FROM USERS WHERE user_id=?', [$userId]);
$firstName=explode(' ', $me['full_name'])[0];

//preferred sports
$mySports=fetch_column('SELECT s.sport_name FROM USER_SPORTS us JOIN SPORTS s ON s.sport_id=us.sport_id
                        WHERE us.user_id=? ORDER BY s.sport_name', [$userId]);

//upcoming open plays
$upcomingPlays=fetch_all('SELECT r.slots, op.open_play_id, op.title, op.play_date, op.start_time, op.end_time, v.venue_name, v.location
                          FROM OPEN_PLAY_REGISTRATIONS r
                          JOIN OPEN_PLAYS op ON op.open_play_id=r.open_play_id
                          JOIN VENUES v ON v.venue_id=op.venue_id
                          WHERE r.user_id=? AND op.play_date>=?
                          ORDER BY op.play_date, op.start_time', [$userId, $today]);

//upcoming court bookings
$upcomingBookings=fetch_all("SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.total_amount, c.court_name, v.venue_name, v.location
                             FROM BOOKINGS b
                             JOIN COURTS c ON c.court_id=b.court_id
                             JOIN VENUES v ON v.venue_id=c.venue_id
                             WHERE b.user_id=? AND b.booking_date>=? AND b.status='confirmed'
                             ORDER BY b.booking_date, b.start_time", [$userId, $today]);

//play history
$history=fetch_all("SELECT 'booking' AS type, b.booking_id AS id, c.court_name AS name, v.venue_name,
                           b.booking_date AS play_date, b.start_time, b.end_time, b.total_amount, b.status
                    FROM BOOKINGS b
                    JOIN COURTS c ON c.court_id=b.court_id
                    JOIN VENUES v ON v.venue_id=c.venue_id
                    WHERE b.user_id=? AND b.booking_date<?
                    UNION ALL
                    SELECT 'openplay', r.registration_id, op.title, v.venue_name,
                           op.play_date, op.start_time, op.end_time, r.total_amount, 'confirmed'
                    FROM OPEN_PLAY_REGISTRATIONS r
                    JOIN OPEN_PLAYS op ON op.open_play_id=r.open_play_id
                    JOIN VENUES v ON v.venue_id=op.venue_id
                    WHERE r.user_id=? AND op.play_date<?
                    ORDER BY play_date DESC, start_time DESC", [$userId, $today, $userId, $today]);

//summary counts
$totalGames=fetch_value('SELECT COUNT(*) FROM OPEN_PLAY_REGISTRATIONS WHERE user_id=?', [$userId]);
$totalBookings=fetch_value("SELECT COUNT(*) FROM BOOKINGS WHERE user_id=? AND status='confirmed'", [$userId]);

include 'includes/header.php';
?>
<section class="page-header">
    <div class="container">
        <div class="d-flex align-items-center gap-4 flex-wrap">
            <img src="<?= avatar_url($me['avatar']) ?>" class="avatar" alt="Profile photo">
            <div class="flex-fill">
                <h1 class="page-title mb-1">Hello, <?= e($firstName) ?>!</h1>
                <p class="page-sub mb-2"><?= e($me['full_name']) ?></p>
                <span class="badge badge-level"><?= e($me['skill_level']) ?></span>
                <?php foreach($mySports as $sport): ?>
                    <span class="badge badge-soft"><?= e($sport) ?></span>
                <?php endforeach; ?>
            </div>
            <a href="profile.php" class="btn btn-outline-brand px-4">Edit profile</a>
        </div>
    </div>
</section>

<section class="section bg-soft pt-4">
    <div class="container">
        <!-- Summary -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card stat-card"><div class="card-body">
                    <strong><?= count($upcomingPlays) ?></strong><span>Upcoming games</span>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card stat-card"><div class="card-body">
                    <strong><?= count($upcomingBookings) ?></strong><span>Upcoming court bookings</span>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card stat-card"><div class="card-body">
                    <strong><?= (int)$totalGames ?></strong><span>Open plays joined</span>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card stat-card"><div class="card-body">
                    <strong><?= (int)$totalBookings ?></strong><span>Courts booked</span>
                </div></div>
            </div>
        </div>

        <!-- Upcoming -->
        <div class="card" id="upcoming">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h2 class="h4 fw-bold mb-0">My upcoming plays</h2>
                    <a href="#history" class="link-more">Play history &rarr;</a>
                </div>
                <ul class="nav nav-pills mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="plays-tab" data-bs-toggle="pill" data-bs-target="#plays" type="button" role="tab">
                            Open Play games <span class="badge rounded-pill bg-light text-dark ms-1"><?= count($upcomingPlays) ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="courts-tab" data-bs-toggle="pill" data-bs-target="#courts" type="button" role="tab">
                            Reserved courts <span class="badge rounded-pill bg-light text-dark ms-1"><?= count($upcomingBookings) ?></span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="plays" role="tabpanel">
                        <?php foreach($upcomingPlays as $p): ?>
                            <a href="open_play.php?id=<?= $p['open_play_id'] ?>" class="upcoming-card">
                                <div class="date-box">
                                    <strong><?= date('j', strtotime($p['play_date'])) ?></strong>
                                    <span><?= strtoupper(date('M', strtotime($p['play_date']))) ?></span>
                                </div>
                                <div class="flex-fill">
                                    <h3 class="h6 fw-bold mb-1"><?= e($p['title']) ?></h3>
                                    <p class="mb-0 small text-muted"><?= fmt_time($p['start_time']) ?> - <?= fmt_time($p['end_time']) ?> &middot; <?= e($p['venue_name']) ?>, <?= e($p['location']) ?></p>
                                </div>
                                <span class="badge badge-soft"><?= (int)$p['slots'] ?> slot(s)</span>
                            </a>
                        <?php endforeach; ?>
                        <?php if(!$upcomingPlays): ?>
                            <p class="text-muted mb-0">No open plays joined yet. <a href="open_plays.php">Find a game</a></p>
                        <?php endif; ?>
                    </div>

                    <div class="tab-pane fade" id="courts" role="tabpanel">
                        <?php foreach($upcomingBookings as $b): ?>
                            <a href="receipt.php?type=booking&id=<?= $b['booking_id'] ?>" class="upcoming-card">
                                <div class="date-box accent">
                                    <strong><?= date('j', strtotime($b['booking_date'])) ?></strong>
                                    <span><?= strtoupper(date('M', strtotime($b['booking_date']))) ?></span>
                                </div>
                                <div class="flex-fill">
                                    <h3 class="h6 fw-bold mb-1"><?= e($b['court_name']) ?></h3>
                                    <p class="mb-0 small text-muted"><?= fmt_time($b['start_time']) ?> - <?= fmt_time($b['end_time']) ?> &middot; <?= e($b['venue_name']) ?>, <?= e($b['location']) ?></p>
                                </div>
                                <span class="fw-semibold"><?= peso($b['total_amount']) ?></span>
                            </a>
                        <?php endforeach; ?>
                        <?php if(!$upcomingBookings): ?>
                            <p class="text-muted mb-0">No court reservations yet. <a href="courts.php">Book a court</a></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section bg-white" id="history">
    <div class="container">
        <h2 class="section-title mb-3">Play history</h2>
        <?php if($history): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr><th>Date</th><th>Type</th><th>Court / Session</th><th>Venue</th><th>Time</th><th>Amount</th><th>Receipt</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($history as $h): ?>
                            <tr class="<?= $h['status']==='cancelled' ? 'text-muted' : '' ?>">
                                <td><?= date('M j, Y', strtotime($h['play_date'])) ?></td>
                                <td><?= $h['type']==='booking' ? 'Court Rental' : 'Open Play' ?><?= $h['status']==='cancelled' ? ' (Cancelled)' : '' ?></td>
                                <td><?= e($h['name']) ?></td>
                                <td><?= e($h['venue_name']) ?></td>
                                <td><?= fmt_time($h['start_time']) ?> - <?= fmt_time($h['end_time']) ?></td>
                                <td><?= peso($h['total_amount']) ?></td>
                                <td><a href="receipt.php?type=<?= $h['type'] ?>&id=<?= $h['id'] ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No past activity yet.</p>
        <?php endif; ?>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
