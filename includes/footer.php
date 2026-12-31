</main>

<footer class="clf-footer mt-5 py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="clf-brand-mark"><i class="bi bi-compass"></i></span>
                    <span class="fw-bold text-white fs-5"><?= e(APP_NAME) ?></span>
                </div>
                <p class="mb-2" style="max-width: 390px;">
                    A centralized university lost-and-found portal featuring rule-based smart matching and administrator-verified ownership claims.
                </p>
                <div class="small text-secondary">
                    TICT3153 — Software Engineering &bull; ICT Expo 5.0<br>
                    K.H.M.P.L. Bandara (2022/ICTS/162)
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-white fw-600 mb-3">Portal</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
                    <li><a href="<?= e(url('items.php?type=Lost')) ?>">Lost Items</a></li>
                    <li><a href="<?= e(url('items.php?type=Found')) ?>">Found Items</a></li>
                    <li><a href="<?= e(url('report_item.php')) ?>">Report an Item</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-white fw-600 mb-3">Account</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="<?= e(url('login.php')) ?>">Sign In</a></li>
                    <li><a href="<?= e(url('register.php')) ?>">Create Account</a></li>
                    <li><a href="<?= e(url('matches.php')) ?>">Smart Matches</a></li>
                    <li><a href="<?= e(url('my_claims.php')) ?>">My Claims</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6 class="text-white fw-600 mb-3">Campus Lost &amp; Found Office</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0 small">
                    <li><i class="bi bi-geo-alt me-2 text-info"></i>Main Gate &amp; Security Office</li>
                    <li><i class="bi bi-clock me-2 text-info"></i>Mon – Fri, 8:30 AM – 4:30 PM</li>
                    <li><i class="bi bi-shield-lock me-2 text-info"></i>Bring University ID for item pickup</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary border-opacity-25 my-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small gap-2">
            <div>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Built with PHP, MySQL &amp; Bootstrap 5.</div>
            <div>Three-Layer Architecture &bull; PDO Prepared Statements &bull; Verified Claims</div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
