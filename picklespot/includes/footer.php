</main>

<footer class="site-footer">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-12 col-md-5">
                <p class="logo mb-3">Pickle<b>Spot</b></p>
                <p class="mb-0 footer-muted">Sports hub and community. Book pickleball courts and join open play games near you.</p>
            </div>
            <div class="col-6 col-md-3 offset-md-1">
                <h6 class="footer-head">Play</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= url('courts.php') ?>">Find a Court</a></li>
                    <li><a href="<?= url('open_plays.php') ?>">Game Schedule</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-3">
                <h6 class="footer-head">Account</h6>
                <ul class="list-unstyled footer-links">
                    <?php if(is_logged_in()): ?>
                        <li><a href="<?= url(is_manager() ? 'manager/index.php' : 'dashboard.php') ?>"><?= is_manager() ? 'Admin Page' : 'My Dashboard' ?></a></li>
                        <li><a href="<?= url('logout.php') ?>">Log out</a></li>
                    <?php else: ?>
                        <li><a href="<?= url('login.php') ?>">Log in</a></li>
                        <li><a href="<?= url('register.php') ?>">Register as Player</a></li>
                        <li><a href="<?= url('venue_register.php') ?>">Venue Registration</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <hr class="footer-line">
        <p class="small footer-muted mb-0">&copy; <?= date('Y') ?> PickleSpot. All rights reserved.</p>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
<!-- JavaScript -->
<script src="<?= asset('assets/js/main.js') ?>"></script>
</body>
</html>
