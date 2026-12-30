<?php
// footer.php - the bottom of every page. Set $useMap = true (before header.php) on pages with a map.
// The footer does not repeat the header links. It shows popular areas, safety tips and a short "about".

// The areas with the most rooms online, as quick search links.
$footerAreas = db_all("SELECT a.id, a.name, COUNT(r.id) AS total FROM areas a
                       JOIN rooms r ON r.area_id = a.id AND r.status = 'approved' " . public_room_sql() . "
                       GROUP BY a.id, a.name ORDER BY total DESC, a.name LIMIT 6");
?>
</main>
<footer class="footer">
    <div class="container footer-grid">
        <div class="footer-col footer-about">
            <div class="footer-brand"><span class="brand-mark">B</span> Basobas</div>
            <p>Verified rooms and flats in Kathmandu valley, ranked by what matters to you.
               Visit first, then pay a deposit that is held safely until the visit is done.</p>
        </div>
        <div class="footer-col">
            <h4>Popular areas</h4>
            <ul>
                <?php foreach ($footerAreas as $area): ?>
                    <li><a href="<?= url('/search.php?area=' . (int) $area['id']) ?>"><?= e($area['name']) ?></a>
                        <span class="muted">(<?= (int) $area['total'] ?>)</span></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Stay safe</h4>
            <ul class="footer-tips">
                <li>See the room before you pay more than the deposit.</li>
                <li>Keep your chat with the landlord on Basobas.</li>
                <li>Something wrong after a visit? Report it from your dashboard.</li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> Basobas</span>
        <span>Kathmandu, Lalitpur and Bhaktapur</span>
    </div>
</footer>
<?php if (!empty($useMap)): ?>
    <script src="<?= url('/assets/vendor/leaflet/leaflet.js') ?>"></script>
<?php endif; ?>
<script src="<?= url('/assets/js/app.js') ?>"></script>
</body>
</html>
