<?php
require_once 'includes/config.php';

$courtId=(int)($_GET['id'] ?? 0);
$today=date('Y-m-d');
$lastDay=date('Y-m-d', strtotime('+60 days'));
$date=$_GET['date'] ?? $today;

//date check
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date<$today || $date>$lastDay)
    $date=$today;

$court=fetch_one('SELECT c.*, v.venue_name, v.location, v.photo, v.open_time, v.close_time
                  FROM COURTS c
                  JOIN VENUES v ON v.venue_id=c.venue_id
                  WHERE c.court_id=? AND c.is_active=1', [$courtId]);

if(!$court){
    set_flash('danger', 'Court not found.');
    redirect('courts.php');
}

$pageTitle=$court['court_name'];
$slots=get_court_slots($court, $date);

//venue courts
$venueCourts=fetch_all('SELECT c.*, v.open_time, v.close_time
                        FROM COURTS c JOIN VENUES v ON v.venue_id=c.venue_id
                        WHERE c.venue_id=? AND c.is_active=1
                        ORDER BY c.court_name', [$court['venue_id']]);

//date buttons
$days=[];
for($i=0; $i<14; $i++){
    $days[]=date('Y-m-d', strtotime("+$i days"));
}

include 'includes/header.php';
?>
<section class="page-header">
    <div class="container">
        <p class="crumb"><a href="courts.php">Find a Court</a> / <?= e($court['venue_name']) ?></p>
        <h1 class="page-title"><?= e($court['court_name']) ?></h1>
        <p class="page-sub"><?= e($court['venue_name'].' · '.$court['location']) ?></p>
    </div>
</section>

<section class="section bg-soft pt-4">
    <div class="container">
        <div class="row g-4">
            <!-- Court Info -->
            <div class="col-12 col-lg-4">
                <div class="card mb-4">
                    <img src="<?= url($court['photo'] ?: 'assets/img/courts.jpg') ?>" class="card-img-top court-photo" alt="<?= e($court['venue_name']) ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Rate</span>
                            <span class="price"><?= peso($court['hourly_rate']) ?> <small>/ hour</small></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Venue hours</span>
                            <span class="fw-semibold"><?= fmt_time($court['open_time']) ?> - <?= fmt_time($court['close_time']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Courts on <?= date('M j', strtotime($date)) ?></h6>
                        <div class="list-group court-list">
                            <?php foreach($venueCourts as $vc):
                                //open slots
                                $open=0;
                                foreach(get_court_slots($vc, $date) as $s){
                                    if($s['status']==='open') $open++;
                                } ?>
                                <a href="court.php?id=<?= $vc['court_id'] ?>&date=<?= $date ?>"
                                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $vc['court_id']==$courtId ? 'active-court' : '' ?>">
                                    <span><?= e($vc['court_name']) ?></span>
                                    <span class="badge <?= $open ? 'badge-open' : 'bg-secondary' ?> rounded-pill"><?= $open ?> open</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Time Slots -->
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <h5 class="fw-bold mb-0"><?= date('l, F j, Y', strtotime($date)) ?></h5>
                            <form method="GET" class="d-flex align-items-center gap-2">
                                <input type="hidden" name="id" value="<?= $courtId ?>">
                                <label for="pickDate" class="small text-muted mb-0">Choose date</label>
                                <input type="date" class="form-control form-control-sm w-auto" id="pickDate" name="date" value="<?= e($date) ?>"
                                       min="<?= $today ?>" max="<?= $lastDay ?>" onchange="this.form.submit()">
                            </form>
                        </div>

                        <div class="date-strip mb-4">
                            <?php foreach($days as $d): ?>
                                <a href="court.php?id=<?= $courtId ?>&date=<?= $d ?>" class="<?= $d===$date ? 'active' : '' ?>">
                                    <span><?= date('D', strtotime($d)) ?></span>
                                    <strong><?= date('j', strtotime($d)) ?></strong>
                                    <span><?= date('M', strtotime($d)) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <div class="slot-legend mb-3">
                            <span><i class="legend open"></i> Open</span>
                            <span><i class="legend selected"></i> Selected</span>
                            <span><i class="legend booked"></i> Booked</span>
                            <span><i class="legend blocked"></i> Blocked</span>
                        </div>

                        <!-- Slot Buttons -->
                        <form action="book.php" method="GET" id="slotForm">
                            <input type="hidden" name="court" value="<?= $courtId ?>">
                            <input type="hidden" name="date" value="<?= e($date) ?>">
                            <input type="hidden" name="start" id="startInput">
                            <input type="hidden" name="end" id="endInput">

                            <div class="row g-2">
                                <?php foreach($slots as $slot): ?>
                                    <div class="col-6 col-sm-4 col-md-3">
                                        <?php if($slot['status']==='open'): ?>
                                            <button type="button" class="slot-pill open" data-start="<?= $slot['start'] ?>" data-end="<?= $slot['end'] ?>">
                                                <?= fmt_time($slot['start']) ?>
                                            </button>
                                        <?php else: ?>
                                            <span class="slot-pill taken <?= $slot['status'] ?>" title="<?= ucfirst($slot['status']) ?>">
                                                <?= fmt_time($slot['start']) ?>
                                                <small><?= ucfirst($slot['status']) ?></small>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="booking-bar mt-4">
                                <p id="slotSummary" class="mb-0" data-rate="<?= (float)$court['hourly_rate'] ?>">
                                    Select an open time. Select the next hours to book longer.
                                </p>
                                <?php if(is_manager()): ?>
                                    <span class="small text-muted">Log in as a player to book.</span>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-brand px-4" id="bookBtn" disabled>Book this court</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
