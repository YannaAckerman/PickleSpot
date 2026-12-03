<?php
$user=current_user();

//active link
$page=basename($_SERVER['PHP_SELF']);
$inManager=basename(dirname($_SERVER['PHP_SELF']))==='manager';
function nav_active($pages)
{
    global $page, $inManager;
    return (!$inManager && in_array($page, $pages)) ? 'active' : '';
}

//account initial
$initial=$user ? strtoupper(substr($user['name'], 0, 1)) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Home') ?> | PickleSpot</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="<?= url('assets/img/ball.svg') ?>">
    <!-- CSS -->
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-pt sticky-top">
    <div class="container">
        <a class="navbar-brand logo" href="<?= url('index.php') ?>">
            Pickle<b>Spot</b>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <!-- Main Links -->
            <ul class="navbar-nav me-auto ms-lg-4">
                <li class="nav-item"><a class="nav-link <?= nav_active(['index.php']) ?>" href="<?= url('index.php') ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link <?= nav_active(['courts.php', 'court.php', 'book.php']) ?>" href="<?= url('courts.php') ?>">Find a Court</a></li>
                <li class="nav-item"><a class="nav-link <?= nav_active(['open_plays.php', 'open_play.php']) ?>" href="<?= url('open_plays.php') ?>">Game Schedule</a></li>
            </ul>

            <!-- Account -->
            <ul class="navbar-nav align-items-lg-center gap-lg-2">
                <?php if($user): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle account-link" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="account-circle"><?= e($initial) ?></span>
                            <?= e($user['name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if(is_player()): ?>
                                <li><a class="dropdown-item" href="<?= url('dashboard.php') ?>">My Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= url('dashboard.php#upcoming') ?>">My Bookings</a></li>
                                <li><a class="dropdown-item" href="<?= url('dashboard.php#history') ?>">Play History</a></li>
                                <li><a class="dropdown-item" href="<?= url('profile.php') ?>">Edit Profile</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?= url('manager/index.php') ?>">Admin Page</a></li>
                                <li><a class="dropdown-item" href="<?= url('manager/open_plays.php') ?>">Manage Open Plays</a></li>
                                <li><a class="dropdown-item" href="<?= url('manager/courts.php') ?>">Manage Courts</a></li>
                                <li><a class="dropdown-item" href="<?= url('manager/blocked_hours.php') ?>">Block Hours</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= url('logout.php') ?>">Log out</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('login.php') ?>">Log in</a></li>
                    <li class="nav-item"><a class="btn btn-brand btn-sm px-3" href="<?= url('register.php') ?>">Sign up</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main>
<?php show_flash(); ?>
