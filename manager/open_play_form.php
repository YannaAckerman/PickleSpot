<?php
require_once '../includes/config.php';
require_role('manager');
$venue=my_venue();

$id=(int)($_GET['id'] ?? 0);
$errors=[];
$levels=['All Levels', 'Beginner', 'Intermediate', 'Advanced'];

//default values
$op=[
    'title'=>'', 'play_date'=>date('Y-m-d', strtotime('+1 day')), 'start_time'=>'06:00:00',
    'end_time'=>'10:00:00', 'skill_level'=>'All Levels', 'courts_used'=>1,
    'max_slots'=>16, 'price'=>'200.00', 'photo'=>null,
];

//load open play
if($id){
    $op=fetch_one('SELECT * FROM OPEN_PLAYS WHERE open_play_id=? AND venue_id=?', [$id, $venue['venue_id']]);
    if(!$op){
        set_flash('danger', 'Open play not found.');
        redirect('manager/open_plays.php');
    }
}
$pageTitle=$id ? 'Edit Open Play' : 'Create Open Play';

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();

    //form values
    $op['title']=trim($_POST['title'] ?? '');
    $op['play_date']=$_POST['play_date'] ?? '';
    $op['start_time']=($_POST['start_time'] ?? '').':00';
    $op['end_time']=($_POST['end_time'] ?? '').':00';
    $op['skill_level']=$_POST['skill_level'] ?? 'All Levels';
    $op['courts_used']=(int)($_POST['courts_used'] ?? 1);
    $op['max_slots']=(int)($_POST['max_slots'] ?? 0);
    $op['price']=(float)($_POST['price'] ?? 0);

    //validation
    if($op['title']==='')                     $errors[]='Title is required.';
    if(!strtotime($op['play_date']))          $errors[]='Choose a date.';
    if($op['end_time']<=$op['start_time'])    $errors[]='End time must be after start time.';
    if(!in_array($op['skill_level'], $levels)) $errors[]='Choose a skill level.';
    if($op['courts_used']<1)                  $errors[]='Courts used must be at least 1.';
    if($op['price']<0)                        $errors[]='Price cannot be negative.';

    //slots check
    $taken=$id ? slots_taken($id) : 0;
    if($op['max_slots']<max(1, $taken))
        $errors[]='Max slots must be at least '.max(1, $taken).'.';

    $photo=save_upload('photo', 'uploads/venues');
    if($photo) $op['photo']=$photo;

    if(!$errors){
        $values=[$op['title'], $op['play_date'], $op['start_time'], $op['end_time'], $op['skill_level'],
                 $op['courts_used'], $op['max_slots'], $op['price'], $op['photo']];
        if($id){
            run_query('UPDATE OPEN_PLAYS SET title=?, play_date=?, start_time=?, end_time=?,
                       skill_level=?, courts_used=?, max_slots=?, price=?, photo=?
                       WHERE open_play_id=? AND venue_id=?',
                       array_merge($values, [$id, $venue['venue_id']]));
            set_flash('success', 'Open play updated.');
        }else{
            run_query('INSERT INTO OPEN_PLAYS (title, play_date, start_time, end_time, skill_level,
                       courts_used, max_slots, price, photo, venue_id)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                       array_merge($values, [$venue['venue_id']]));
            set_flash('success', 'Open play created.');
        }
        redirect('manager/open_plays.php');
    }
}

include '../includes/header.php';
?>
<section class="bg-soft py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <p><a href="open_plays.php"><i class="bi bi-arrow-left"></i> Manage Open Plays</a></p>
                <h1 class="page-title text-center mb-4"><?= $id ? 'Edit open play' : 'Create open play' ?></h1>

                <form method="POST" enctype="multipart/form-data" class="card card-body border-0 p-4 bg-soft">
                    <?= csrf_field() ?>
                    <?php foreach($errors as $err): ?>
                        <div class="alert alert-danger py-2"><?= e($err) ?></div>
                    <?php endforeach; ?>

                    <div class="mb-3">
                        <label for="title" class="form-label fw-bold">Title*</label>
                        <input type="text" class="form-control" id="title" name="title" maxlength="100" placeholder="ex. Sunrise Open Play" required value="<?= e($op['title']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="play_date" class="form-label fw-bold">Date*</label>
                        <input type="date" class="form-control" id="play_date" name="play_date" required value="<?= e($op['play_date']) ?>">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="start_time" class="form-label fw-bold">Start*</label>
                            <input type="time" class="form-control" id="start_time" name="start_time" required value="<?= substr($op['start_time'], 0, 5) ?>">
                        </div>
                        <div class="col-6 mb-3">
                            <label for="end_time" class="form-label fw-bold">End*</label>
                            <input type="time" class="form-control" id="end_time" name="end_time" required value="<?= substr($op['end_time'], 0, 5) ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="skill_level" class="form-label fw-bold">Skill Level</label>
                            <select class="form-select" id="skill_level" name="skill_level">
                                <?php foreach($levels as $lvl): ?>
                                    <option <?= $op['skill_level']===$lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="courts_used" class="form-label fw-bold">Courts Used</label>
                            <input type="number" class="form-control" id="courts_used" name="courts_used" min="1" max="50" value="<?= (int)$op['courts_used'] ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="max_slots" class="form-label fw-bold">Max Slots (players)</label>
                            <input type="number" class="form-control" id="max_slots" name="max_slots" min="1" max="500" value="<?= (int)$op['max_slots'] ?>">
                        </div>
                        <div class="col-6 mb-3">
                            <label for="price" class="form-label fw-bold">Price per slot (&#8369;)</label>
                            <input type="number" class="form-control" id="price" name="price" min="0" step="0.01" value="<?= e($op['price']) ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="photo" class="form-label fw-bold">Photo</label>
                        <input type="file" class="form-control" id="photo" name="photo" accept=".jpg, .jpeg, .png, .webp">
                    </div>
                    <button type="submit" class="btn btn-brand w-100"><?= $id ? 'Save Changes' : 'Create Open Play' ?></button>
                </form>
            </div>
        </div>
    </div>
</section>
<?php include '../includes/footer.php'; ?>
