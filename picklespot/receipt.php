<?php
require_once 'includes/config.php';
require_role('player');
$pageTitle='Receipt';

$type=($_GET['type'] ?? '')==='booking' ? 'booking' : 'openplay';
$id=(int)($_GET['id'] ?? 0);
$userId=current_user()['id'];

if($type==='booking'){
    $r=fetch_one('SELECT b.booking_id AS ref, b.booking_date AS play_date, b.start_time, b.end_time,
                         b.total_amount, b.created_at, b.status, 1 AS slots,
                         c.court_name AS item, c.hourly_rate AS rate, v.venue_name, v.location
                  FROM BOOKINGS b
                  JOIN COURTS c ON c.court_id=b.court_id
                  JOIN VENUES v ON v.venue_id=c.venue_id
                  WHERE b.booking_id=? AND b.user_id=?', [$id, $userId]);
    $prefix='CR';
    $label='Court Rental';
}else{
    $r=fetch_one("SELECT r.registration_id AS ref, op.play_date, op.start_time, op.end_time,
                         r.total_amount, r.created_at, 'confirmed' AS status, r.slots,
                         op.title AS item, op.price AS rate, v.venue_name, v.location
                  FROM OPEN_PLAY_REGISTRATIONS r
                  JOIN OPEN_PLAYS op ON op.open_play_id=r.open_play_id
                  JOIN VENUES v ON v.venue_id=op.venue_id
                  WHERE r.registration_id=? AND r.user_id=?", [$id, $userId]);
    $prefix='OP';
    $label='Open Play';
}

if(!$r){
    set_flash('danger', 'Receipt not found.');
    redirect('dashboard.php');
}

include 'includes/header.php';
?>
<section class="section bg-soft">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-9 col-lg-7">
                <div class="card receipt">
                    <div class="receipt-head">
                        <div>
                            <p class="logo mb-0">Pickle<b>Spot</b></p>
                        </div>
                        <div class="text-end">
                            <h1 class="h4 fw-bold mb-0">Receipt</h1>
                            <p class="small mb-0">Ref. <?= $prefix ?>-<?= str_pad($r['ref'], 6, '0', STR_PAD_LEFT) ?></p>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="text-muted small mb-0"><?= $label ?></p>
                                <h2 class="h5 fw-bold mb-0"><?= e($r['item']) ?></h2>
                            </div>
                            <span class="badge <?= $r['status']==='confirmed' ? 'badge-open' : 'bg-secondary' ?>"><?= ucfirst($r['status']) ?></span>
                        </div>
                        <table class="table mb-0">
                            <tr><th>Venue</th><td><?= e($r['venue_name']) ?>, <?= e($r['location']) ?></td></tr>
                            <tr><th>Date</th><td><?= fmt_date($r['play_date']) ?></td></tr>
                            <tr><th>Time</th><td><?= fmt_time($r['start_time']) ?> - <?= fmt_time($r['end_time']) ?></td></tr>
                            <?php if($type==='booking'): ?>
                                <tr><th>Rate</th><td><?= peso($r['rate']) ?> / hour</td></tr>
                            <?php else: ?>
                                <tr><th>Slots</th><td><?= (int)$r['slots'] ?> x <?= peso($r['rate']) ?></td></tr>
                            <?php endif; ?>
                            <tr><th>Booked on</th><td><?= date('M j, Y g:i A', strtotime($r['created_at'])) ?></td></tr>
                            <tr class="receipt-total"><th>Total</th><td><?= peso($r['total_amount']) ?></td></tr>
                        </table>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center no-print">
                        <a href="dashboard.php"><i class="bi bi-arrow-left"></i> Back to dashboard</a>
                        <button onclick="window.print()" class="btn btn-brand px-4"><i class="bi bi-printer"></i> Print receipt</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
