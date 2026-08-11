</main>
<!-- End Main Content -->

<!-- ===== Footer ===== -->
<footer class="site-footer text-center py-4 mt-auto">
    <div class="container">
        <p class="mb-1 small">
            &copy; <?= date('Y') ?> SCAN SYS &mdash; COLLEGE QUEST
        </p>
        <p class="mb-0 small">
            PHP + MYSQL + QUAGGA2 &mdash; PIXEL EDITION
        </p>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php if (empty($skipFooterScript)): ?>
<!-- Custom JS -->
<script src="<?= $basePath ?>assets/js/script.js?v=18"></script>
<?php endif; ?>
</body>
</html>
