<?php
require_once '../includes/config.php';
require_role('manager');
$venue=my_venue();
$pageTitle='Block Hours';
$errors=[];
$reasons=['Maintenance', 'Holiday', 'Other'];

$courts=fetch_all('SELECT court_id, court_name FROM COURTS WHERE venue_id=? ORDER BY court_name', [$venue['venue_id']]);
$courtIds=array_column($courts, 'court_id');

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $action=$_POST['action'] ?? '';

    if($action==='add'){
        //form values
        $court=$_POST['court'] ?? '';
        $date=$_POST['block_date'] ?? '';
        $start=($_POST['start_time'] ?? '').':00';
        $end=($_POST['end_time'] ?? '').':00';
        $reason=$_POST['reason'] ?? 'Maintenance';

        //selected courts
        $targets=$court==='all' ? $courtIds : array_intersect([(int)$court], $courtIds);

        if(!$targets)                                  $errors[]='Choose a court.';
        if(!strtotime($date) || $date<date('Y-m-d'))   $errors[]='Choose today or a future date.';
        if($end<=$start)                               $errors[]='End time must be after start time.';
        if(!in_array($reason, $reasons))               $errors[]='Choose a reason.';

        //booking check
        if(!$errors){
            foreach($targets as $cid){
                $count=fetch_value("SELECT COUNT(*) FROM BOOKINGS
                                    WHERE court_id=? AND booking_date=? AND status='confirmed'
                                      AND start_time<? AND end_time>?",
                                    [$cid, $date, $end, $start]);
                if($count>0){
                    $errors[]='Some of those hours already have bookings. Cancel them first in Manage Courts.';
                    break;
                }
            }
        }

        if(!$errors){
            foreach($targets as $cid){
                run_query('INSERT INTO BLOCKED_HOURS (court_id, block_date, start_time, end_time, reason)
                           VALUES (?, ?, ?, ?, ?)', [$cid, $date, $start, $end, $reason]);
            }
            set_flash('success', 'Hours blocked.');
            redirect('manager/blocked_hours.php');
        }
    }

    if($action==='remove'){
        run_query('DELETE FROM BLOCKED_HOURS
                   WHERE block_id=?
                     AND court_id IN (SELECT court_id FROM COURTS WHERE venue_id=?)',
                  [(int)$_POST['block_id'], $venue['venue_id']]);
        set_flash('success', 'Block removed. Those hours can be booked again.');
        redirect('manager/blocked_hours.php');
    }
}

//blocked hours
$blocks=fetch_all('SELECT bh.*, c.court_name
                   FROM BLOCKED_HOURS bh JOIN COURTS c ON c.court_id=bh.court_id
                   WHERE c.venue_id=? AND bh.block_date>=?
                   ORDER BY bh.block_date, bh.start_time, c.court_name', [$venue['venue_id'], date('Y-m-d')]);

include '../includes/header.php';
?>
<section class="bg-soft py-5">
    <div class="container">
        <p><a href="index.php"><i class="bi bi-arrow-left"></i> Admin Page</a></p>
        <h1 class="page-title">Block hours</h1>
        <p>Close courts for maintenance or holidays. Blocked hours cannot be booked by players.</p>

        <div class="row g-4">
            <div class="col-12 col-lg-5">
                <form method="POST" class="card card-body border-0 bg-soft">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <h2 class="h4 fw-bold">Block Time</h2>
                    <?php foreach($errors as $err): ?>
                        <div class="alert alert-danger py-2"><?= e($err) ?></div>
                    <?php endforeach; ?>
                    <div class="mb-3">
                        <label for="court" class="form-label fw-bold">Court</label>
                        <select class="form-select" id="court" name="court">
                            <option value="all">All courts</option>
                            <?php foreach($courts as $c): ?>
                                <option value="<?= $c['court_id'] ?>" <?= ($_POST['court'] ?? '')==$c['court_id'] ? 'selected' : '' ?>><?= e($c['court_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="block_date" class="form-label fw-bold">Date</label>
                        <input type="date" class="form-control" id="block_date" name="block_date" required min="<?= date('Y-m-d') ?>" value="<?= e($_POST['block_date'] ?? date('Y-m-d')) ?>">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="start_time" class="form-label fw-bold">From</label>
                            <input type="time" class="form-control" id="start_time" name="start_time" step="3600" required value="<?= e($_POST['start_time'] ?? substr($venue['open_time'], 0, 5)) ?>">
                        </div>
                        <div class="col-6 mb-3">
                            <label for="end_time" class="form-label fw-bold">To</label>
                            <input type="time" class="form-control" id="end_time" name="end_time" step="3600" required value="<?= e($_POST['end_time'] ?? substr($venue['close_time'], 0, 5)) ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="reason" class="form-label fw-bold">Reason</label>
                        <select class="form-select" id="reason" name="reason">
                            <?php foreach($reasons as $r): ?>
                                <option <?= ($_POST['reason'] ?? '')===$r ? 'selected' : '' ?>><?= $r ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-brand w-100">Block Hours</button>
                </form>
            </div>

            <div class="col-12 col-lg-7">
                <div class="card card-body border-0 bg-soft">
                    <h2 class="h4 fw-bold">Upcoming Blocked Hours</h2>
                    <?php if($blocks): ?>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead><tr><th>Date</th><th>Time</th><th>Court</th><th>Reason</th><th></th></tr></thead>
                                <tbody>
                                <?php foreach($blocks as $b): ?>
                                    <tr>
                                        <td><?= date('M j, Y', strtotime($b['block_date'])) ?></td>
                                        <td><?= fmt_time($b['start_time']) ?> - <?= fmt_time($b['end_time']) ?></td>
                                        <td><?= e($b['court_name']) ?></td>
                                        <td><span class="badge bg-warning text-dark"><?= e($b['reason']) ?></span></td>
                                        <td class="text-end">
                                            <form method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="block_id" value="<?= $b['block_id'] ?>">
                                                <button type="submit" class="btn btn-link btn-sm text-danger p-0">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">No blocked hours.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include '../includes/footer.php'; ?>
