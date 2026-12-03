<?php
require_once 'includes/config.php';
require_role('player');
$pageTitle='Edit Profile';

$userId=current_user()['id'];
$skillLevels=['Beginner', 'Intermediate', 'Advanced'];
$sports=fetch_all('SELECT sport_id, sport_name FROM SPORTS ORDER BY sport_name');
$errors=[];

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();

    //form values
    $name=trim($_POST['full_name'] ?? '');
    $skill=$_POST['skill_level'] ?? '';
    $chosen=array_map('intval', $_POST['sports'] ?? []);

    if($name==='')                     $errors[]='Name is required.';
    if(!in_array($skill, $skillLevels)) $errors[]='Choose a skill level.';

    //avatar upload
    $avatar=null;
    if(!empty($_FILES['avatar']['name'])){
        $avatar=save_upload('avatar', 'uploads/avatars');
        if(!$avatar) $errors[]='Avatar must be a JPG, PNG or WEBP image under 3 MB.';
    }

    if(!$errors){
        run_query('UPDATE USERS SET full_name=?, skill_level=? WHERE user_id=?', [$name, $skill, $userId]);

        if($avatar)
            run_query('UPDATE USERS SET avatar=? WHERE user_id=?', [$avatar, $userId]);

        //preferred sports
        run_query('DELETE FROM USER_SPORTS WHERE user_id=?', [$userId]);
        foreach($chosen as $sportId){
            run_query('INSERT INTO USER_SPORTS (user_id, sport_id) VALUES (?, ?)', [$userId, $sportId]);
        }

        $_SESSION['user']['name']=$name;
        set_flash('success', 'Profile updated.');
        redirect('dashboard.php');
    }
}

$me=fetch_one('SELECT full_name, email, avatar, skill_level FROM USERS WHERE user_id=?', [$userId]);
$mySports=fetch_column('SELECT sport_id FROM USER_SPORTS WHERE user_id=?', [$userId]);

include 'includes/header.php';
?>
<section class="bg-tint py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <h1 class="page-title text-center mb-4">Edit profile</h1>
                <form method="POST" enctype="multipart/form-data" class="card card-body border-0 p-4 bg-soft">
                    <?= csrf_field() ?>
                    <?php foreach($errors as $err): ?>
                        <div class="alert alert-danger py-2"><?= e($err) ?></div>
                    <?php endforeach; ?>

                    <div class="d-flex align-items-center gap-3 mb-3 flex-wrap">
                        <img src="<?= avatar_url($me['avatar']) ?>" class="avatar avatar-sm" id="avatarPreview" alt="Current avatar">
                        <div class="flex-fill">
                            <label for="avatarInput" class="form-label fw-bold">Avatar</label>
                            <input type="file" class="form-control" id="avatarInput" name="avatar" accept=".jpg, .jpeg, .png, .webp">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-bold">Name*</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" maxlength="100" required value="<?= e($me['full_name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-bold">Email</label>
                        <input type="email" class="form-control" id="email" value="<?= e($me['email']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label for="skill_level" class="form-label fw-bold">Skill Level</label>
                        <select class="form-select" id="skill_level" name="skill_level">
                            <?php foreach($skillLevels as $lvl): ?>
                                <option <?= $me['skill_level']===$lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold d-block">Preferred Sports</label>
                        <?php foreach($sports as $s): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="sports[]" id="sport<?= $s['sport_id'] ?>" value="<?= $s['sport_id'] ?>"
                                    <?= in_array($s['sport_id'], $mySports) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="sport<?= $s['sport_id'] ?>"><?= e($s['sport_name']) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn btn-brand w-100">Save Profile</button>
                    <a href="dashboard.php" class="text-center mt-3">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
