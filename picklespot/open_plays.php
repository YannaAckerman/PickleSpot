<?php
require_once 'includes/config.php';
$pageTitle='Game Schedule';
$today=date('Y-m-d');

//filters
$date=$_GET['date'] ?? '';
$venueId=(int)($_GET['venue'] ?? 0);
$group=($_GET['group'] ?? 'date')==='venue' ? 'venue' : 'date';

//date check
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date<$today)
    $date='';

//venues
$venues=fetch_all('SELECT venue_id, venue_name, location FROM VENUES ORDER BY venue_name');

//game search
$sql='SELECT op.*, v.venue_name, v.location
      FROM OPEN_PLAYS op
      JOIN VENUES v ON v.venue_id=op.venue_id
      WHERE op.play_date>=?';
$params=[$today];

if($date!==''){
    $sql.=' AND op.play_date=?';
    $params[]=$date;
}
if($venueId>0){
    $sql.=' AND v.venue_id=?';
    $params[]=$venueId;
}
$sql.=$group==='venue'
    ? ' ORDER BY v.venue_name, op.play_date, op.start_time'
    : ' ORDER BY op.play_date, op.start_time';

$rows=fetch_all($sql, $params);

//grouping
$groups=[];
foreach($rows as $row){
    $key=$group==='venue'
        ? $row['venue_name'].' — '.$row['location']
        : date('l, F j', strtotime($row['play_date']));
    $groups[$key][]=$row;
}

//games per day
$countSql='SELECT play_date, COUNT(*) AS total FROM OPEN_PLAYS WHERE play_date>=? AND play_date<=?';
$countParams=[$today, date('Y-m-d', strtotime('+13 days'))];
if($venueId>0){
    $countSql.=' AND venue_id=?';
    $countParams[]=$venueId;
}
$countSql.=' GROUP BY play_date';
$gamesPerDay=[];
foreach(fetch_all($countSql, $countParams) as $c){
    $gamesPerDay[$c['play_date']]=(int)$c['total'];
}

//filter link
function schedule_link($changes)
{
    global $date, $venueId, $group;
    $q=array_merge(['date'=>$date, 'venue'=>$venueId ?: '', 'group'=>$group], $changes);
    return 'open_plays.php?'.http_build_query(array_filter($q, 'strlen'));
}

include 'includes/header.php';
?>
<section class="page-header">
    <div class="container">
        <h1 class="page-title">Game Schedule</h1>
        <p class="page-sub">Open play is a public game hosted by a venue. Join other players and pay per slot.
            Want a whole court for your own group? <a href="courts.php">Rent a court</a> instead.</p>
    </div>
</section>

<section class="section bg-soft pt-4">
    <div class="container">
        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="date-strip mb-3">
                    <a href="<?= schedule_link(['date'=>'']) ?>" class="<?= $date==='' ? 'active' : '' ?>">
                        <span>All</span>
                        <strong>&nbsp;</strong>
                        <span>dates</span>
                    </a>
                    <?php for($i=0; $i<14; $i++):
                        $d=date('Y-m-d', strtotime("+$i days"));
                        $count=$gamesPerDay[$d] ?? 0; ?>
                        <a href="<?= schedule_link(['date'=>$d]) ?>" class="<?= $d===$date ? 'active' : '' ?> <?= $count ? '' : 'no-games' ?>">
                            <span><?= $i===0 ? 'Today' : date('D', strtotime($d)) ?></span>
                            <strong><?= date('j', strtotime($d)) ?></strong>
                            <span><?= $count ? $count.' game'.($count>1 ? 's' : '') : '—' ?></span>
                        </a>
                    <?php endfor; ?>
                </div>

                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-md-4">
                        <label for="date" class="form-label small mb-1">Date</label>
                        <input type="date" class="form-control" id="date" name="date" min="<?= $today ?>" value="<?= e($date) ?>">
                    </div>
                    <div class="col-12 col-md-5">
                        <label for="venue" class="form-label small mb-1">Venue</label>
                        <select class="form-select" id="venue" name="venue">
                            <option value="">All venues</option>
                            <?php foreach($venues as $v): ?>
                                <option value="<?= $v['venue_id'] ?>" <?= $v['venue_id']==$venueId ? 'selected' : '' ?>>
                                    <?= e($v['venue_name']) ?> — <?= e($v['location']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <input type="hidden" name="group" value="<?= $group ?>">
                    <div class="col-12 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-brand flex-fill">Show games</button>
                        <?php if($date || $venueId): ?>
                            <a href="open_plays.php?group=<?= $group ?>" class="btn btn-outline-dark">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Results -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <p class="mb-0 text-muted">
                <?= count($rows) ?> game(s)
                <?= $date ? 'on '.date('l, F j', strtotime($date)) : 'coming up' ?>
            </p>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted">Group by</span>
                <div class="btn-group">
                    <a href="<?= schedule_link(['group'=>'date']) ?>" class="btn btn-sm <?= $group==='date' ? 'btn-brand' : 'btn-outline-dark' ?>">Date</a>
                    <a href="<?= schedule_link(['group'=>'venue']) ?>" class="btn btn-sm <?= $group==='venue' ? 'btn-brand' : 'btn-outline-dark' ?>">Venue</a>
                </div>
            </div>
        </div>

        <!-- Schedule -->
        <?php foreach($groups as $heading=>$items): ?>
            <h2 class="schedule-heading"><?= e($heading) ?></h2>
            <?php foreach($items as $op):
                $taken=slots_taken($op['open_play_id']);
                $remaining=max(0, $op['max_slots']-$taken); ?>
                <div class="schedule-row">
                    <div class="schedule-time">
                        <?php if($group==='venue'): ?>
                            <strong><?= date('M j', strtotime($op['play_date'])) ?></strong>
                            <span><?= date('D', strtotime($op['play_date'])) ?> &middot; <?= fmt_time($op['start_time']) ?></span>
                        <?php else: ?>
                            <strong><?= fmt_time($op['start_time']) ?></strong>
                            <span>to <?= fmt_time($op['end_time']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="schedule-info">
                        <h3 class="h5 mb-1"><a href="open_play.php?id=<?= $op['open_play_id'] ?>"><?= e($op['title']) ?></a></h3>
                        <p class="schedule-place mb-1">
                            <strong><?= e($op['venue_name']) ?></strong> &middot; <?= e($op['location']) ?>
                        </p>
                        <p class="small text-muted mb-0">
                            <?php if($group==='venue'): ?><?= fmt_time($op['start_time']) ?> - <?= fmt_time($op['end_time']) ?> &middot; <?php endif; ?>
                            <?= e($op['skill_level']) ?> &middot; <?= (int)$op['courts_used'] ?> <?= $op['courts_used']==1 ? 'court' : 'courts' ?>
                        </p>
                    </div>

                    <div class="schedule-slots">
                        <span class="<?= $remaining==0 ? 'text-danger' : ($remaining<=5 ? 'text-warning-dark' : '') ?>">
                            <?= $remaining==0 ? 'Full' : $remaining.' of '.(int)$op['max_slots'].' slots left' ?>
                        </span>
                        <div class="progress mt-1">
                            <div role="progressbar" class="progress-bar <?= $remaining==0 ? 'bg-danger' : '' ?>"
                                 style="width: <?= min(100, round($taken/$op['max_slots']*100)) ?>%"></div>
                        </div>
                    </div>

                    <div class="schedule-action">
                        <span class="price"><?= peso($op['price']) ?> <small>/ slot</small></span>
                        <a href="open_play.php?id=<?= $op['open_play_id'] ?>" class="btn btn-sm <?= $remaining==0 ? 'btn-outline-dark' : 'btn-brand' ?>">
                            <?= $remaining==0 ? 'View' : 'Join' ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <?php if(!$groups): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <p class="mb-2">No open play games found<?= $date ? ' on '.date('F j', strtotime($date)) : '' ?>.</p>
                    <a href="open_plays.php">See all upcoming games</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
