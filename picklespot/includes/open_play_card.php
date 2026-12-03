<?php
$taken=slots_taken($op['open_play_id']);
$remaining=max(0, $op['max_slots']-$taken);
$percent=min(100, round($taken/$op['max_slots']*100));
?>
<div class="col-12 col-md-6 col-lg-4">
    <div class="card op-card h-100">
        <div class="position-relative">
            <img src="<?= url($op['photo'] ?: 'assets/img/openplay-1.jpg') ?>" class="card-img-top" alt="<?= e($op['title']) ?>">
            <span class="date-chip">
                <strong><?= date('j', strtotime($op['play_date'])) ?></strong>
                <?= strtoupper(date('M', strtotime($op['play_date']))) ?>
            </span>
        </div>
        <div class="card-body d-flex flex-column">
            <p class="card-venue mb-1"><strong><?= e($op['venue_name']) ?></strong> &middot; <?= e($op['location']) ?></p>
            <h3 class="h5 card-title mb-3"><?= e($op['title']) ?></h3>

            <ul class="list-unstyled card-facts mb-3">
                <li><?= date('l, F j', strtotime($op['play_date'])) ?></li>
                <li><?= fmt_time($op['start_time']) ?> - <?= fmt_time($op['end_time']) ?></li>
                <li><?= e($op['skill_level']) ?> &middot; <?= (int)$op['courts_used'] ?> <?= $op['courts_used']==1 ? 'Court' : 'Courts' ?></li>
            </ul>

            <!-- Slots -->
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted"><?= $remaining ?> of <?= (int)$op['max_slots'] ?> slots available</span>
                <span class="fw-semibold"><?= $percent ?>% full</span>
            </div>
            <div class="progress mb-3">
                <div role="progressbar" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100" class="progress-bar <?= $remaining==0 ? 'bg-danger' : '' ?>" style="width: <?= $percent ?>%"></div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-auto">
                <span class="price"><?= peso($op['price']) ?> <small>/ slot</small></span>
                <a href="<?= url('open_play.php?id='.$op['open_play_id']) ?>" class="btn btn-brand px-4">
                    <?= $remaining==0 ? 'View' : 'Join game' ?>
                </a>
            </div>
        </div>
    </div>
</div>
