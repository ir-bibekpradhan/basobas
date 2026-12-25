<?php
// footer.php - the bottom of every page. Set $useMap = true (before header.php) on pages with a map.
?>
</main>
<footer class="footer">
    <div class="container footer-inner">
        <div class="footer-brand"><span class="brand-mark">B</span> Basobas <small>Find a room in Kathmandu valley</small></div>
        <nav class="footer-links">
            <a href="<?= url('/search.php') ?>">Find rooms</a>
            <?php if (!empty($navUser)): ?>
                <a href="<?= url(dashboard_path($navUser['role'])) ?>">Dashboard</a>
                <a href="<?= url('/profile.php') ?>">My profile</a>
            <?php else: ?>
                <a href="<?= url('/login.php') ?>">Log in</a>
                <a href="<?= url('/register.php') ?>">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</footer>
<?php if (!empty($useMap)): ?>
    <script src="<?= url('/assets/vendor/leaflet/leaflet.js') ?>"></script>
<?php endif; ?>
<script src="<?= url('/assets/js/app.js') ?>"></script>
</body>
</html>
