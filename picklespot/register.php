<?php
require_once 'includes/config.php';
$pageTitle='Register as Player';
$errors=[];
$sports=fetch_all('SELECT sport_id, sport_name FROM SPORTS ORDER BY sport_name');
$skillLevels=['Beginner', 'Intermediate', 'Advanced'];

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();

    //form values
    $name=trim($_POST['full_name'] ?? '');
    $email=trim($_POST['email'] ?? '');
    $password=$_POST['password'] ?? '';
    $skill=$_POST['skill_level'] ?? 'Beginner';
    $chosen=array_map('intval', $_POST['sports'] ?? []);

    //validation
    if($name==='')                                $errors[]='Name is required.';
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[]='Enter a valid email.';
    if(strlen($password)<8)                       $errors[]='Password must be at least 8 characters.';
    if(!in_array($skill, $skillLevels))           $errors[]='Choose a skill level.';
    if(fetch_value('SELECT COUNT(*) FROM USERS WHERE email=?', [$email])>0)
        $errors[]='That email is already registered.';

    if(!$errors){
        //insert user
        $userId=fetch_value("INSERT INTO USERS (full_name, email, password, role, skill_level)
                             OUTPUT INSERTED.user_id
                             VALUES (?, ?, ?, 'player', ?)",
                             [$name, $email, $password, $skill]);

        //preferred sports
        foreach($chosen as $sportId){
            run_query('INSERT INTO USER_SPORTS (user_id, sport_id) VALUES (?, ?)', [$userId, $sportId]);
        }

        //login
        $_SESSION['user']=['id'=>(int)$userId, 'name'=>$name, 'role'=>'player'];
        set_flash('success', 'Welcome to PickleSpot, '.$name.'!');
        redirect('dashboard.php');
    }
}

include 'includes/header.php';
?>
<section class="bg-accent-soft py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <h1 class="page-title text-center mb-4">Create a player account</h1>
                <form method="POST" class="card card-body border-0 p-4 bg-soft">
                    <?= csrf_field() ?>
                    <?php foreach($errors as $err): ?>
                        <div class="alert alert-danger py-2"><?= e($err) ?></div>
                    <?php endforeach; ?>

                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-bold">Name*</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" maxlength="100" required value="<?= e($_POST['full_name'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-bold">Email*</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="150" placeholder="you@example.com" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label fw-bold">Password*</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                        <div class="form-text">At least 8 characters</div>
                    </div>
                    <div class="mb-3">
                        <label for="skill_level" class="form-label fw-bold">Skill Level</label>
                        <select class="form-select" id="skill_level" name="skill_level">
                            <?php foreach($skillLevels as $lvl): ?>
                                <option <?= ($_POST['skill_level'] ?? '')===$lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold d-block">Preferred Sports</label>
                        <?php foreach($sports as $s): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="sports[]" id="sport<?= $s['sport_id'] ?>" value="<?= $s['sport_id'] ?>"
                                    <?= in_array($s['sport_id'], $_POST['sports'] ?? []) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="sport<?= $s['sport_id'] ?>"><?= e($s['sport_name']) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn btn-brand w-100">Create Account</button>
                    <p class="small text-center mt-3 mb-0">Already registered? <a href="login.php">Login</a></p>
                </form>
            </div>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
