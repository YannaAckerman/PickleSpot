<?php
require_once 'includes/config.php';
$pageTitle='Court Rental';

//filters
$search=trim($_GET['q'] ?? '');
$location=trim($_GET['location'] ?? '');
$venueId=(int)($_GET['venue'] ?? 0);

//locations
$locations=fetch_column('SELECT DISTINCT location FROM VENUES ORDER BY location');

//court search
$sql='SELECT c.court_id, c.court_name, c.hourly_rate, v.venue_id, v.venue_name, v.location, v.photo
      FROM COURTS c
      JOIN VENUES v ON v.venue_id=c.venue_id
      WHERE c.is_active=1';
$params=[];

if($search!==''){
    $sql.=' AND (c.court_name LIKE ? OR v.venue_name LIKE ?)';
    $params[]="%$search%";
    $params[]="%$search%";
}
if($location!==''){
    $sql.=' AND v.location=?';
    $params[]=$location;
}
if($venueId>0){
    $sql.=' AND v.venue_id=?';
    $params[]=$venueId;
}
$sql.=' ORDER BY v.venue_name, c.court_name';

$courts=fetch_all($sql, $params);

include 'includes/header.php';
?>
<section class="page-header">
    <div class="container">
        <h1 class="page-title">Find a Court</h1>
        <p class="page-sub">Court rental means you reserve a whole court for your own group and pay per hour.
            Looking for a game with other players? See the <a href="open_plays.php">Game Schedule</a>.</p>
    </div>
</section>

<section class="bg-soft py-5">
    <div class="container">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-12 col-md-5">
                <input type="text" class="form-control" name="q" placeholder="Search court name..." value="<?= e($search) ?>">
            </div>
            <div class="col-12 col-md-4">
                <select class="form-select" name="location">
                    <option value="">All locations</option>
                    <?php foreach($locations as $loc): ?>
                        <option <?= $loc===$location ? 'selected' : '' ?>><?= e($loc) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-brand flex-fill">Search</button>
                <?php if($search || $location || $venueId): ?>
                    <a href="courts.php" class="btn btn-outline-dark">Clear</a>
                <?php endif; ?>
            </div>
        </form>

        <p class="text-muted"><?= count($courts) ?> court(s) found</p>

        <div class="row g-4">
            <?php foreach($courts as $c): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="<?= url($c['photo'] ?: 'assets/img/courts.jpg') ?>" class="card-img-top card-photo" alt="<?= e($c['venue_name']) ?>">
                        <div class="card-body text-center d-flex flex-column">
                            <h5 class="fw-bold"><?= e($c['court_name']) ?></h5>
                            <p class="text-muted small"><?= e($c['venue_name']) ?> &middot; <?= e($c['location']) ?></p>
                            <p class="fw-bold fs-5"><?= peso($c['hourly_rate']) ?> / hour</p>
                            <a href="court.php?id=<?= $c['court_id'] ?>" class="btn btn-accent mt-auto">Choose date</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if(!$courts): ?>
            <p class="text-center">No courts match your search.</p>
        <?php endif; ?>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
