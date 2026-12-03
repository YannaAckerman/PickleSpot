<?php
require_once 'includes/config.php';
$pageTitle='Venue Registration';
$errors=[];

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();

    //form values
    $name=trim($_POST['full_name'] ?? '');
    $email=trim($_POST['email'] ?? '');
    $password=$_POST['password'] ?? '';
    $venueName=trim($_POST['venue_name'] ?? '');
    $location=trim($_POST['location'] ?? '');
    $openTime=$_POST['open_time'] ?? '06:00';
    $closeTime=$_POST['close_time'] ?? '22:00';

    //validation
    if($name==='')                                $errors[]='Manager name is required.';
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[]='Enter a valid email.';
    if(strlen($password)<8)                       $errors[]='Password must be at least 8 characters.';
    if($venueName==='' || $location==='')         $errors[]='Venue name and location are required.';
    if($openTime>=$closeTime)                     $errors[]='Closing time must be after opening time.';
    if(fetch_value('SELECT COUNT(*) FROM USERS WHERE email=?', [$email])>0)
        $errors[]='That email is already registered.';

    if(!$errors){
        //manager account
        $userId=fetch_value("INSERT INTO USERS (full_name, email, password, role)
                             OUTPUT INSERTED.user_id
                             VALUES (?, ?, ?, 'manager')",
                             [$name, $email, $password]);

        //venue
        $photo=save_upload('photo', 'uploads/venues');
        run_query('INSERT INTO VENUES (manager_id, venue_name, location, photo, open_time, close_time)
                   VALUES (?, ?, ?, ?, ?, ?)',
                   [$userId, $venueName, $location, $photo, $openTime.':00', $closeTime.':00']);

        $_SESSION['user']=['id'=>(int)$userId, 'name'=>$name, 'role'=>'manager'];
        set_flash('success', 'Venue registered! Add your courts to start taking bookings.');
        redirect('manager/courts.php');
    }
}

include 'includes/header.php';
?>
<section class="bg-soft py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <h1 class="page-title text-center mb-4">Register your venue</h1>
                <form method="POST" enctype="multipart/form-data" class="card card-body border-0 p-4 bg-soft">
                    <?= csrf_field() ?>
                    <?php foreach($errors as $err): ?>
                        <div class="alert alert-danger py-2"><?= e($err) ?></div>
                    <?php endforeach; ?>

                    <fieldset class="mb-3">
                        <legend class="fs-5 fw-bold">1 Manager Account</legend>
                        <div class="mb-3">
                            <label for="full_name" class="form-label fw-bold">Name*</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label fw-bold">Email*</label>
                            <input type="email" class="form-control" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold">Password*</label>
                            <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                        </div>
                    </fieldset>

                    <fieldset class="mb-3">
                        <legend class="fs-5 fw-bold">2 Venue Details</legend>
                        <div class="mb-3">
                            <label for="venue_name" class="form-label fw-bold">Venue Name*</label>
                            <input type="text" class="form-control" id="venue_name" name="venue_name" required value="<?= e($_POST['venue_name'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="location" class="form-label fw-bold">Location*</label>
                            <input type="text" class="form-control" id="location" name="location" placeholder="ex. Imus, Cavite" required value="<?= e($_POST['location'] ?? '') ?>">
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label for="open_time" class="form-label fw-bold">Opens</label>
                                <input type="time" class="form-control" id="open_time" name="open_time" step="3600" value="<?= e($_POST['open_time'] ?? '06:00') ?>">
                            </div>
                            <div class="col-6 mb-3">
                                <label for="close_time" class="form-label fw-bold">Closes</label>
                                <input type="time" class="form-control" id="close_time" name="close_time" step="3600" value="<?= e($_POST['close_time'] ?? '22:00') ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="photo" class="form-label fw-bold">Venue Photo</label>
                            <input type="file" class="form-control" id="photo" name="photo" accept=".jpg, .jpeg, .png, .webp">
                        </div>
                    </fieldset>
                    <button type="submit" class="btn btn-brand w-100">Register Venue</button>
                </form>
            </div>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
