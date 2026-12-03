<?php
require_once 'includes/config.php';
$pageTitle='Login';
$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();

    //form values
    $email=trim($_POST['email'] ?? '');
    $password=$_POST['password'] ?? '';

    $row=fetch_one('SELECT user_id, full_name, email, password, role FROM USERS WHERE email=?', [$email]);

    //check password
    if($row && $password===$row['password']){
        session_regenerate_id(true);
        $_SESSION['user']=[
            'id'=>(int)$row['user_id'],
            'name'=>$row['full_name'],
            'role'=>$row['role'],
        ];
        redirect($row['role']==='manager' ? 'manager/index.php' : 'dashboard.php');
    }
    $error='Incorrect email or password.';
}

include 'includes/header.php';
?>
<section class="bg-soft py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-5">
                <h1 class="page-title text-center mb-4">Welcome back</h1>
                <form method="POST" class="card card-body shadow-sm border-0 p-4">
                    <?= csrf_field() ?>
                    <?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-bold">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label fw-bold">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-brand w-100">Login</button>
                    <p class="small text-center mt-3 mb-0">No account yet? <a href="register.php">Register as Player</a> or <a href="venue_register.php">Register a Venue</a></p>
                </form>
            </div>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>
