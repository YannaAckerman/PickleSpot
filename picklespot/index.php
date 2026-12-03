<?php
require_once 'includes/config.php';
$pageTitle='Home';
$today=date('Y-m-d');

//featured courts
$venues=array_slice(fetch_all('SELECT v.venue_id, v.venue_name, v.location, v.photo,
                                      (SELECT COUNT(*) FROM COURTS c WHERE c.venue_id=v.venue_id AND c.is_active=1) AS court_count
                               FROM VENUES v ORDER BY v.venue_id'), 0, 3);

//upcoming open plays
$openPlays=array_slice(fetch_all('SELECT op.*, v.venue_name, v.location
                                  FROM OPEN_PLAYS op
                                  JOIN VENUES v ON v.venue_id=op.venue_id
                                  WHERE op.play_date>=?
                                  ORDER BY op.play_date, op.start_time', [$today]), 0, 3);

//court rental preview
$court=fetch_one('SELECT c.*, v.venue_name, v.location, v.photo, v.open_time, v.close_time
                  FROM COURTS c
                  JOIN VENUES v ON v.venue_id=c.venue_id
                  WHERE c.is_active=1
                  ORDER BY c.court_id');

//today slots
$previewSlots=[];
if($court){
    foreach(get_court_slots($court, $today) as $slot){
        if($slot['status']!=='past')
            $previewSlots[]=$slot;
    }
    $previewSlots=array_slice($previewSlots, 0, 6);
}

include 'includes/header.php';
?>

<!-- Hero -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-12 col-lg-6">
                <h1 class="hero-title">Book a pickleball court or join an open play</h1>
                <p class="hero-sub">PickleSpot is a sports hub and community for pickleball players. See the schedules of local venues, check who's already playing, and reserve your spot.</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="open_plays.php" class="btn btn-brand btn-lg px-4">Open Play</a>
                    <a href="courts.php" class="btn btn-outline-brand btn-lg px-4">Court Rental</a>
                </div>
                <?php if(!is_logged_in()): ?>
                    <p class="hero-links mt-4 mb-0">
                        <a href="login.php">Log in</a> &middot;
                        <a href="register.php">Register as Player</a> &middot;
                        <a href="venue_register.php">Venue Registration</a>
                    </p>
                <?php endif; ?>
            </div>
            <div class="col-12 col-lg-6">
                <img src="assets/img/hero-2.jpg" class="hero-img" alt="Pickleball paddle and ball by the net">
            </div>
        </div>
    </div>
</section>

<!-- Featured Courts -->
<section class="section bg-soft">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Featured Courts</h2>
            <a href="courts.php" class="link-more">View all courts &rarr;</a>
        </div>
        <div class="row g-4">
            <?php foreach($venues as $v): ?>
                <div class="col-12 col-md-4">
                    <a href="courts.php?venue=<?= $v['venue_id'] ?>" class="card venue-card h-100 text-decoration-none">
                        <img src="<?= url($v['photo'] ?: 'assets/img/courts.jpg') ?>" class="card-img-top" alt="<?= e($v['venue_name']) ?>">
                        <div class="card-body">
                            <h3 class="h5 mb-1"><?= e($v['venue_name']) ?></h3>
                            <p class="text-muted small mb-0"><?= e($v['location']) ?> &middot; <?= (int)$v['court_count'] ?> court(s)</p>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <figure class="quote-block mt-5 mb-0">
            <blockquote class="mb-0">&ldquo;Pickleball: The only time it's acceptable to yell 'Nice dink!' in public.&rdquo;</blockquote>
        </figure>
    </div>
</section>

<!-- Open Plays -->
<section class="section bg-white">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Upcoming Open Plays</h2>
            <a href="open_plays.php" class="link-more">Full game schedule &rarr;</a>
        </div>
        <div class="row g-4">
            <?php foreach($openPlays as $op): ?>
                <?php include 'includes/open_play_card.php'; ?>
            <?php endforeach; ?>
        </div>
        <?php if(!$openPlays): ?>
            <p class="text-muted">No upcoming open plays yet.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Court Rental -->
<?php if($court): ?>
<section class="section bg-soft">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Court Rental</h2>
            <a href="court.php?id=<?= $court['court_id'] ?>" class="link-more">Choose another date &rarr;</a>
        </div>
        <div class="card rental-card">
            <div class="row g-0">
                <div class="col-12 col-md-5">
                    <img src="<?= url($court['photo'] ?: 'assets/img/courts.jpg') ?>" class="rental-img" alt="<?= e($court['court_name']) ?>">
                </div>
                <div class="col-12 col-md-7">
                    <div class="card-body p-4 p-lg-5">
                        <h3 class="fw-bold mb-1"><?= e($court['court_name']) ?></h3>
                        <p class="text-muted mb-4"><?= e($court['location']) ?> &middot; <?= peso($court['hourly_rate']) ?> / hour</p>
                        <p class="fw-semibold mb-2">Open times today, <?= date('F j') ?></p>
                        <div class="row g-2">
                            <?php foreach($previewSlots as $slot): ?>
                                <div class="col-6 col-sm-4">
                                    <?php if($slot['status']==='open'): ?>
                                        <a href="court.php?id=<?= $court['court_id'] ?>&date=<?= $today ?>" class="slot-pill open"><?= fmt_time($slot['start']) ?></a>
                                    <?php else: ?>
                                        <span class="slot-pill taken <?= $slot['status'] ?>"><?= fmt_time($slot['start']) ?> &middot; <?= ucfirst($slot['status']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if(!$previewSlots): ?>
                            <p class="text-muted">No more slots today. <a href="court.php?id=<?= $court['court_id'] ?>">Choose another date</a></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Register Now -->
<?php if(!is_logged_in()): ?>
<section class="section bg-accent-soft">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-12 col-lg-6">
                <h2 class="section-title">Register now</h2>
                <p class="mt-3 mb-2">With a player account you can:</p>
                <ul class="check-list">
                    <li>book courts at venues near you</li>
                    <li>join open play games for your level</li>
                    <li>keep track of your bookings and receipts</li>
                </ul>
            </div>
            <div class="col-12 col-lg-6">
                <form action="register.php" method="POST" class="card card-body p-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="skill_level" value="Beginner">
                    <h3 class="h5 mb-3">Create a player account</h3>
                    <div class="mb-3">
                        <label for="qName" class="form-label">Name</label>
                        <input type="text" class="form-control" id="qName" name="full_name" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label for="qEmail" class="form-label">Email</label>
                        <input type="email" class="form-control" id="qEmail" name="email" maxlength="150" placeholder="you@example.com" required>
                    </div>
                    <div class="mb-3">
                        <label for="qPass" class="form-label">Password</label>
                        <input type="password" class="form-control" id="qPass" name="password" minlength="8" required>
                        <div class="form-text">At least 8 characters</div>
                    </div>
                    <button type="submit" class="btn btn-brand w-100">Create account</button>
                    <p class="small text-center text-muted mt-3 mb-0">Managing a venue? <a href="venue_register.php">Venue Registration</a></p>
                </form>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
