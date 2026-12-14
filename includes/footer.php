<?php
// footer.php - the bottom of every page. Set $useMap = true (before header.php) on pages with a map.
?>
</main>
<footer class="footer">
    <div class="container">
        <strong>Basobas</strong> - find a room in Kathmandu valley. Final year project, BCA, Tribhuvan University.
        <br><small>Payments run in eSewa test mode. No real money is used.</small>
    </div>
</footer>
<?php if (!empty($useMap)): ?>
    <script src="<?= url('/assets/vendor/leaflet/leaflet.js') ?>"></script>
<?php endif; ?>
<script src="<?= url('/assets/js/app.js') ?>"></script>
</body>
</html>
