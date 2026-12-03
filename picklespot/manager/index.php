<?php
require_once '../includes/config.php';
require_role('manager');
$venue=my_venue();
$pageTitle='Admin Page';
$today=date('Y-m-d');

//venue photo
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $photo=save_upload('photo', 'uploads/venues');
    if($photo){
        run_query('UPDATE VENUES SET photo=? WHERE venue_id=?', [$photo, $venue['venue_id']]);
        set_flash('success', 'Venue photo updated.');
    }else{
        set_flash('danger', 'Please choose a JPG, PNG or WEBP image under 3 MB.');
    }
    redirect('manager/index.php');
}

//tile counts
$upcomingOpenPlays=fetch_value('SELECT COUNT(*) FROM OPEN_PLAYS WHERE venue_id=? AND play_date>=?',
                               [$venue['venue_id'], $today]);
$upcomingBookings=fetch_value("SELECT COUNT(*) FROM BOOKINGS b JOIN COURTS c ON c.court_id=b.court_id
                               WHERE c.venue_id=? AND b.booking_date>=? AND b.status='confirmed'",
                               [$venue['venue_id'], $today]);

include '../includes/header.php';
?>
<section class="page-header">
    <div class="container">
        <p class="crumb">Admin Page</p>
        <h1 class="page-title"><?= e($venue['venue_name']) ?></h1>
        <p class="page-sub mb-0"><?= e($venue['location']) ?> &middot; Open <?= fmt_time($venue['open_time']) ?> - <?= fmt_time($venue['close_time']) ?></p>
    </div>
</section>

<section class="section bg-soft pt-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <a href="open_plays.php" class="tile mb-3">
                    <div class="flex-fill">
                        <h2 class="tile-title">Manage Open Plays</h2>
                        <p class="mb-0">Create and edit open plays</p>
                    </div>
                    <span class="tile-count"><?= $upcomingOpenPlays ?><small>upcoming</small></span>
                </a>
                <a href="courts.php" class="tile mb-3">
                    <div class="flex-fill">
                        <h2 class="tile-title">Manage Courts</h2>
                        <p class="mb-0">Court rentals and bookings</p>
                    </div>
                    <span class="tile-count"><?= $upcomingBookings ?><small>bookings</small></span>
                </a>
                <a href="blocked_hours.php" class="tile">
                    <div class="flex-fill">
                        <h2 class="tile-title">Block Hours</h2>
                        <p class="mb-0">Close courts for maintenance or holidays</p>
                    </div>
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>

            <div class="col-12 col-lg-6">
                <div class="card">
                    <img src="<?= url($venue['photo'] ?: 'assets/img/courts.jpg') ?>" class="card-img-top venue-photo" alt="Venue photo">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Venue photo</span>
                        <form method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <label for="venuePhoto" class="btn btn-outline-brand btn-sm" role="button">Change venue photo</label>
                            <input type="file" id="venuePhoto" name="photo" accept=".jpg, .jpeg, .png, .webp" onchange="this.form.submit()" hidden>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include '../includes/footer.php'; ?>
