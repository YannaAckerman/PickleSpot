<?php
require_once '../includes/config.php';
require_role('manager');
$venue=my_venue();
$pageTitle='Manage Courts';
$errors=[];

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $action=$_POST['action'] ?? '';

    //save court
    if($action==='save_court'){
        $courtId=(int)($_POST['court_id'] ?? 0);
        $name=trim($_POST['court_name'] ?? '');
        $rate=(float)($_POST['hourly_rate'] ?? 0);
        $active=isset($_POST['is_active']) ? 1 : 0;

        if($name==='') $errors[]='Court name is required.';
        if($rate<=0)   $errors[]='Hourly rate must be more than 0.';

        if(!$errors){
            if($courtId){
                run_query('UPDATE COURTS SET court_name=?, hourly_rate=?, is_active=?
                           WHERE court_id=? AND venue_id=?',
                           [$name, $rate, $active, $courtId, $venue['venue_id']]);
                set_flash('success', 'Court updated.');
            }else{
                run_query('INSERT INTO COURTS (venue_id, court_name, hourly_rate, is_active) VALUES (?, ?, ?, ?)',
                          [$venue['venue_id'], $name, $rate, $active]);
                set_flash('success', 'Court added.');
            }
            redirect('manager/courts.php');
        }
    }

    //cancel booking
    if($action==='cancel_booking'){
        run_query("UPDATE BOOKINGS SET status='cancelled'
                   WHERE booking_id=?
                     AND court_id IN (SELECT court_id FROM COURTS WHERE venue_id=?)",
                  [(int)$_POST['booking_id'], $venue['venue_id']]);
        set_flash('success', 'Booking cancelled.');
        redirect('manager/courts.php');
    }
}

//courts
$courts=fetch_all('SELECT * FROM COURTS WHERE venue_id=? ORDER BY court_name', [$venue['venue_id']]);

//edit court
$edit=['court_id'=>0, 'court_name'=>'', 'hourly_rate'=>'', 'is_active'=>1];
foreach($courts as $c){
    if($c['court_id']==($_GET['edit'] ?? 0))
        $edit=$c;
}
if($errors){
    $edit['court_name']=$_POST['court_name'];
    $edit['hourly_rate']=$_POST['hourly_rate'];
}

//bookings
$from=$_GET['from'] ?? date('Y-m-d');
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from=date('Y-m-d');

$bookings=fetch_all('SELECT b.*, c.court_name, u.full_name, u.email
                     FROM BOOKINGS b
                     JOIN COURTS c ON c.court_id=b.court_id
                     JOIN USERS u ON u.user_id=b.user_id
                     WHERE c.venue_id=? AND b.booking_date>=?
                     ORDER BY b.booking_date, b.start_time', [$venue['venue_id'], $from]);

include '../includes/header.php';
?>
<section class="bg-soft py-5">
    <div class="container">
        <p><a href="index.php"><i class="bi bi-arrow-left"></i> Admin Page</a></p>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <h1 class="page-title mb-0">Manage courts</h1>
            <a href="blocked_hours.php" class="btn btn-brand px-4">Block hours</a>
        </div>

        <div class="row g-4 mb-4">
            <!-- Court List -->
            <div class="col-12 col-lg-7">
                <div class="card card-body border-0 bg-soft h-100">
                    <h2 class="h4 fw-bold">Courts</h2>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Court</th><th>Rate / hr</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach($courts as $c): ?>
                                <tr>
                                    <td><?= e($c['court_name']) ?></td>
                                    <td><?= peso($c['hourly_rate']) ?></td>
                                    <td>
                                        <span class="badge <?= $c['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= $c['is_active'] ? 'Available' : 'Hidden' ?>
                                        </span>
                                    </td>
                                    <td class="text-end"><a href="?edit=<?= $c['court_id'] ?>#court-form">Edit</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if(!$courts): ?><p class="text-muted mb-0">No courts yet. Add your first court.</p><?php endif; ?>
                </div>
            </div>

            <!-- Court Form -->
            <div class="col-12 col-lg-5">
                <form method="POST" class="card card-body border-0 bg-soft h-100" id="court-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save_court">
                    <input type="hidden" name="court_id" value="<?= (int)$edit['court_id'] ?>">
                    <h2 class="h4 fw-bold"><?= $edit['court_id'] ? 'Edit Court' : 'Add Court' ?></h2>
                    <?php foreach($errors as $err): ?>
                        <div class="alert alert-danger py-2"><?= e($err) ?></div>
                    <?php endforeach; ?>
                    <div class="mb-3">
                        <label for="court_name" class="form-label fw-bold">Court Name*</label>
                        <input type="text" class="form-control" id="court_name" name="court_name" maxlength="100" required value="<?= e($edit['court_name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="hourly_rate" class="form-label fw-bold">Hourly Rate (&#8369;)*</label>
                        <input type="number" class="form-control" id="hourly_rate" name="hourly_rate" min="1" step="0.01" required value="<?= e($edit['hourly_rate']) ?>">
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= $edit['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Available for rental</label>
                    </div>
                    <button type="submit" class="btn btn-brand w-100"><?= $edit['court_id'] ? 'Save Court' : 'Add Court' ?></button>
                    <?php if($edit['court_id']): ?>
                        <a href="courts.php" class="text-center mt-2">Cancel edit</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Bookings -->
        <div class="card card-body border-0 bg-soft">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h2 class="h4 fw-bold mb-0">Court Bookings</h2>
                <form method="GET" class="d-flex align-items-center gap-2">
                    <label for="from" class="mb-0">From</label>
                    <input type="date" class="form-control w-auto" id="from" name="from" value="<?= e($from) ?>" onchange="this.form.submit()">
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr><th>Date</th><th>Time</th><th>Court</th><th>Player</th><th>Amount</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach($bookings as $b): ?>
                        <tr class="<?= $b['status']==='cancelled' ? 'text-muted' : '' ?>">
                            <td><?= date('M j, Y', strtotime($b['booking_date'])) ?></td>
                            <td><?= fmt_time($b['start_time']) ?> - <?= fmt_time($b['end_time']) ?></td>
                            <td><?= e($b['court_name']) ?></td>
                            <td><?= e($b['full_name']) ?><br><span class="small"><?= e($b['email']) ?></span></td>
                            <td><?= peso($b['total_amount']) ?></td>
                            <td><?= ucfirst($b['status']) ?></td>
                            <td class="text-end">
                                <?php if($b['status']==='confirmed'): ?>
                                    <form method="POST" onsubmit="return confirm('Cancel this booking?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel_booking">
                                        <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                                        <button type="submit" class="btn btn-link btn-sm text-danger p-0">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if(!$bookings): ?><p class="text-muted mt-3 mb-0">No bookings from this date.</p><?php endif; ?>
        </div>
    </div>
</section>
<?php include '../includes/footer.php'; ?>
