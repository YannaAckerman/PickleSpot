<?php
require_once 'includes/config.php';
require_role('player');
$pageTitle='Confirm Booking';

//booking values
$src=$_SERVER['REQUEST_METHOD']==='POST' ? $_POST : $_GET;
$courtId=(int)($src['court'] ?? 0);
$date=$src['date'] ?? '';
$start=$src['start'] ?? '';
$end=$src['end'] ?? '';

$court=fetch_one('SELECT c.*, v.venue_name, v.location, v.open_time, v.close_time
                  FROM COURTS c JOIN VENUES v ON v.venue_id=c.venue_id
                  WHERE c.court_id=? AND c.is_active=1', [$courtId]);

//validation
$validTime='/^\d{2}:00:00$/';
if(!$court || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match($validTime, $start) || !preg_match($validTime, $end)){
    set_flash('danger', 'Please choose a court, date and time.');
    redirect('courts.php');
}

$hours=(strtotime($end)-strtotime($start))/3600;
$total=$hours*$court['hourly_rate'];
$back='court.php?id='.$courtId.'&date='.$date;

//availability check
if(!is_range_available($court, $date, $start, $end)){
    set_flash('danger', 'Sorry, that time is no longer available. Please choose another slot.');
    redirect($back);
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $bookingId=fetch_value('INSERT INTO BOOKINGS (user_id, court_id, booking_date, start_time, end_time, total_amount)
                            OUTPUT INSERTED.booking_id
                            VALUES (?, ?, ?, ?, ?, ?)',
                            [current_user()['id'], $courtId, $date, $start, $end, $total]);

    set_flash('success', 'Court booked! Here is your receipt.');
    redirect('receipt.php?type=booking&id='.$bookingId);
}

include 'includes/header.php';
?>
<section class="bg-accent-soft py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <h1 class="page-title text-center mb-4">Confirm your booking</h1>
                <div class="card card-body border-0 p-4 bg-soft">
                    <table class="table mb-4">
                        <tr><th>Court</th><td><?= e($court['court_name']) ?></td></tr>
                        <tr><th>Venue</th><td><?= e($court['venue_name']) ?>, <?= e($court['location']) ?></td></tr>
                        <tr><th>Date</th><td><?= fmt_date($date) ?></td></tr>
                        <tr><th>Time</th><td><?= fmt_time($start) ?> - <?= fmt_time($end) ?> (<?= $hours ?> hr)</td></tr>
                        <tr><th>Rate</th><td><?= peso($court['hourly_rate']) ?> / hour</td></tr>
                        <tr class="fs-5 fw-bold"><th>Total</th><td><?= peso($total) ?></td></tr>
                    </table>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="court" value="<?= $courtId ?>">
                        <input type="hidden" name="date" value="<?= e($date) ?>">
                        <input type="hidden" name="start" value="<?= e($start) ?>">
                        <input type="hidden" name="end" value="<?= e($end) ?>">
                        <button type="submit" class="btn btn-brand w-100">Confirm booking</button>
                    </form>
                    <a href="<?= e($back) ?>" class="text-center mt-3">Change time</a>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
