<?php
require_once '../includes/config.php';
require_role('manager');
$venue=my_venue();
$pageTitle='Manage Open Plays';

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $action=$_POST['action'] ?? '';

    //delete open play
    if($action==='delete'){
        run_query('DELETE FROM OPEN_PLAYS WHERE open_play_id=? AND venue_id=?',
                  [(int)$_POST['id'], $venue['venue_id']]);
        set_flash('success', 'Open play deleted.');
    }

    //remove player
    if($action==='remove_player'){
        run_query('DELETE FROM OPEN_PLAY_REGISTRATIONS
                   WHERE registration_id=?
                     AND open_play_id IN (SELECT open_play_id FROM OPEN_PLAYS WHERE venue_id=?)',
                  [(int)$_POST['reg_id'], $venue['venue_id']]);
        set_flash('success', 'Player removed from the session.');
    }
    redirect('manager/open_plays.php');
}

//open plays list
$show=($_GET['show'] ?? 'upcoming')==='past' ? 'past' : 'upcoming';
$sql='SELECT op.*,
             (SELECT COALESCE(SUM(r.slots), 0) FROM OPEN_PLAY_REGISTRATIONS r WHERE r.open_play_id=op.open_play_id) AS taken
      FROM OPEN_PLAYS op
      WHERE op.venue_id=? AND op.play_date '.($show==='past' ? '<' : '>=').' ?
      ORDER BY op.play_date '.($show==='past' ? 'DESC' : 'ASC').', op.start_time';
$sessions=fetch_all($sql, [$venue['venue_id'], date('Y-m-d')]);

include '../includes/header.php';
?>
<section class="bg-soft py-5">
    <div class="container">
        <p><a href="index.php"><i class="bi bi-arrow-left"></i> Admin Page</a></p>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h1 class="page-title mb-0">Manage open plays</h1>
            <a href="open_play_form.php" class="btn btn-brand px-4">Create open play</a>
        </div>

        <ul class="nav nav-pills mb-4">
            <li class="nav-item"><a href="?show=upcoming" class="nav-link <?= $show==='upcoming' ? 'active' : '' ?>">Upcoming</a></li>
            <li class="nav-item"><a href="?show=past" class="nav-link <?= $show==='past' ? 'active' : '' ?>">Past</a></li>
        </ul>

        <?php foreach($sessions as $s):
            //roster
            $roster=fetch_all('SELECT r.registration_id, r.slots, u.full_name, u.email
                               FROM OPEN_PLAY_REGISTRATIONS r JOIN USERS u ON u.user_id=r.user_id
                               WHERE r.open_play_id=? ORDER BY r.created_at', [$s['open_play_id']]); ?>
            <div class="card border-0 mb-3 bg-soft">
                <div class="card-body">
                    <div class="d-flex justify-content-between flex-wrap gap-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1"><?= e($s['title']) ?></h3>
                            <p class="mb-1"><?= fmt_date($s['play_date']) ?> &middot; <?= fmt_time($s['start_time']) ?> - <?= fmt_time($s['end_time']) ?></p>
                            <p class="small mb-0"><?= e($s['skill_level']) ?> &middot; <?= (int)$s['courts_used'] ?> courts &middot; <?= peso($s['price']) ?> &middot;
                                <strong><?= (int)$s['taken'] ?>/<?= (int)$s['max_slots'] ?> slots taken</strong></p>
                        </div>
                        <div class="d-flex gap-2 align-items-center flex-wrap">
                            <button class="btn btn-outline-dark btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#roster<?= $s['open_play_id'] ?>">
                                Roster (<?= count($roster) ?>)
                            </button>
                            <a href="open_play_form.php?id=<?= $s['open_play_id'] ?>" class="btn btn-accent btn-sm">Edit</a>
                            <form method="POST" onsubmit="return confirm('Delete this open play? All registrations will be removed.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $s['open_play_id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </div>

                    <!-- Roster -->
                    <div class="collapse mt-3" id="roster<?= $s['open_play_id'] ?>">
                        <?php if($roster): ?>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th>#</th><th>Player</th><th>Email</th><th>Slots</th><th></th></tr></thead>
                                    <tbody>
                                    <?php foreach($roster as $i=>$p): ?>
                                        <tr>
                                            <td><?= $i+1 ?></td>
                                            <td><?= e($p['full_name']) ?></td>
                                            <td><?= e($p['email']) ?></td>
                                            <td><?= (int)$p['slots'] ?></td>
                                            <td class="text-end">
                                                <form method="POST" onsubmit="return confirm('Remove this player?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="remove_player">
                                                    <input type="hidden" name="reg_id" value="<?= $p['registration_id'] ?>">
                                                    <button type="submit" class="btn btn-link btn-sm text-danger p-0">Remove</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-0">No players registered yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if(!$sessions): ?>
            <p>No <?= $show ?> open plays.</p>
        <?php endif; ?>
    </div>
</section>
<?php include '../includes/footer.php'; ?>
