<?php
require_once 'includes/config.php';

$id=(int)($_GET['id'] ?? 0);

$op=fetch_one('SELECT op.*, v.venue_name, v.location
               FROM OPEN_PLAYS op JOIN VENUES v ON v.venue_id=op.venue_id
               WHERE op.open_play_id=?', [$id]);

if(!$op){
    set_flash('danger', 'Open play not found.');
    redirect('open_plays.php');
}

$isPast=strtotime($op['play_date'].' '.$op['start_time'])<=time();
$remaining=$op['max_slots']-slots_taken($id);

//player registration
$myReg=null;
if(is_player()){
    $myReg=fetch_one('SELECT * FROM OPEN_PLAY_REGISTRATIONS WHERE open_play_id=? AND user_id=?',
                     [$id, current_user()['id']]);
}

//join or leave
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_role('player');
    check_csrf();
    $action=$_POST['action'] ?? '';

    if($isPast){
        set_flash('danger', 'This open play has already started.');
    }elseif($action==='join' && !$myReg){
        $slots=(int)($_POST['slots'] ?? 1);
        if($slots<1 || $slots>$remaining){
            set_flash('danger', 'Only '.$remaining.' slot(s) are left.');
        }else{
            $regId=fetch_value('INSERT INTO OPEN_PLAY_REGISTRATIONS (open_play_id, user_id, slots, total_amount)
                                OUTPUT INSERTED.registration_id
                                VALUES (?, ?, ?, ?)',
                                [$id, current_user()['id'], $slots, $slots*$op['price']]);
            set_flash('success', 'You joined '.$op['title'].'! Here is your receipt.');
            redirect('receipt.php?type=openplay&id='.$regId);
        }
    }elseif($action==='leave' && $myReg){
        run_query('DELETE FROM OPEN_PLAY_REGISTRATIONS WHERE registration_id=? AND user_id=?',
                  [$myReg['registration_id'], current_user()['id']]);
        set_flash('success', 'You left '.$op['title'].'.');
    }
    redirect('open_play.php?id='.$id);
}

//roster
$roster=fetch_all('SELECT u.full_name, u.skill_level, r.slots
                   FROM OPEN_PLAY_REGISTRATIONS r JOIN USERS u ON u.user_id=r.user_id
                   WHERE r.open_play_id=?
                   ORDER BY r.created_at', [$id]);

$pageTitle=$op['title'];
include 'includes/header.php';
?>
<section class="bg-white py-5">
    <div class="container">
        <p><a href="open_plays.php"><i class="bi bi-arrow-left"></i> Game Schedule</a></p>
        <div class="row g-4">
            <div class="col-12 col-md-6">
                <img src="<?= url($op['photo'] ?: 'assets/img/openplay-1.jpg') ?>" class="w-100 detail-img" alt="<?= e($op['title']) ?>">
            </div>

            <div class="col-12 col-md-6">
                <div class="card card-body border-0 p-4 bg-soft h-100">
                    <h1 class="h2 fw-bold"><?= e($op['title']) ?></h1>
                    <p class="text-muted"><?= e($op['venue_name']) ?> &middot; <?= e($op['location']) ?></p>
                    <table class="table">
                        <tr><th>Date</th><td><?= fmt_date($op['play_date']) ?></td></tr>
                        <tr><th>Time</th><td><?= fmt_time($op['start_time']) ?> - <?= fmt_time($op['end_time']) ?></td></tr>
                        <tr><th>Level</th><td><?= e($op['skill_level']) ?> - <?= (int)$op['courts_used'] ?> Courts</td></tr>
                        <tr><th>Price</th><td><?= peso($op['price']) ?> per slot</td></tr>
                        <tr class="fw-bold fs-5"><th>Slots available</th><td><?= max(0, $remaining) ?> of <?= (int)$op['max_slots'] ?></td></tr>
                    </table>

                    <?php if($isPast): ?>
                        <div class="alert alert-secondary mb-0">This open play has already started.</div>
                    <?php elseif($myReg): ?>
                        <div class="alert alert-success">You reserved <?= (int)$myReg['slots'] ?> slot(s) in this game.</div>
                        <form method="POST" onsubmit="return confirm('Leave this open play?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="leave">
                            <button type="submit" class="btn btn-outline-dark w-100">Leave game</button>
                        </form>
                    <?php elseif(is_manager()): ?>
                        <p class="text-muted mb-0">Log in as a player to join.</p>
                    <?php elseif($remaining<=0): ?>
                        <div class="alert alert-warning mb-0">This open play is full.</div>
                    <?php elseif(!is_logged_in()): ?>
                        <a href="login.php" class="btn btn-brand w-100">Log in to join</a>
                    <?php else: ?>
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="join">
                            <div class="row g-2 align-items-end">
                                <div class="col-6">
                                    <label for="slotCount" class="form-label fw-bold">Number of slots</label>
                                    <input type="number" class="form-control" id="slotCount" name="slots" value="1"
                                           min="1" max="<?= $remaining ?>" data-price="<?= (float)$op['price'] ?>">
                                </div>
                                <div class="col-6 text-end">
                                    <p class="mb-2">Total: <strong id="slotTotal" class="fs-5"><?= peso($op['price']) ?></strong></p>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-brand w-100 mt-3">Join game</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-12">
                <div class="card card-body border-0 p-4 bg-soft">
                    <h2 class="h4 fw-bold">Players Registered (<?= count($roster) ?>)</h2>
                    <?php if($roster): ?>
                        <ol class="roster-list mb-0">
                            <?php foreach($roster as $p): ?>
                                <li class="mb-2">
                                    <?= e($p['full_name']) ?>
                                    <span class="small text-muted d-block"><?= e($p['skill_level']) ?><?= $p['slots']>1 ? ' &middot; '.(int)$p['slots'].' slots' : '' ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php else: ?>
                        <p class="text-muted mb-0">No players yet. Be the first to join!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
