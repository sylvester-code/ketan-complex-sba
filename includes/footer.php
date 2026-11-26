    </div> <!-- /.app-content -->

    <!-- Footer -->
    <footer class="text-center py-3 border-top no-print mt-auto">
        <div class="container-fluid">
            <span style="font-family:'Plus Jakarta Sans',sans-serif; font-size:0.78rem; color:#94a3b8;">
                &copy; <?= date('Y') ?>
                <strong style="color:#4f46e5;"><?= htmlspecialchars(getSetting('school_name', 'KETAN M/A B COMPLEX')) ?></strong>
                &mdash;
                <?= htmlspecialchars(getSetting('school_tagline', 'School-Based Assessment & Performance Management System')) ?>
            </span>
        </div>
    </footer>
</main> <!-- /.app-main -->
</div> <!-- /.app-wrapper -->

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Main App JS -->
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
