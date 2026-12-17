  </main>

<?php
$footerCities = [];
if (isset($pdo)) {
    try {
        $footerCities = $pdo->query("SELECT name FROM cities WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        $footerCities = [];
    }
}
if (!$footerCities) {
    $footerCities = ['Delhi', 'Mumbai', 'Bengaluru', 'Hyderabad', 'Pune'];
}
?>
  <footer class="bg-dark text-light py-4 mt-5">
    <div class="container">
      <div class="row gy-3 align-items-center">
        <div class="col-md-5">
          <div class="fw-bold fs-5 mb-1"><i class="bi bi-houses-fill text-primary me-2"></i>PGLife</div>
          <p class="text-secondary small mb-0">Verified student Paying Guest accommodations across India's top university cities.</p>
        </div>
        <div class="col-md-7 text-md-end">
          <div class="d-flex flex-wrap justify-content-md-end gap-3 small">
            <?php foreach ($footerCities as $fc): ?>
              <a href="property_list.php?city=<?= urlencode($fc) ?>" class="text-decoration-none text-light-emphasis">PG in <?= htmlspecialchars($fc) ?></a>
            <?php endforeach; ?>
          </div>
          <div class="text-secondary small mt-2">&copy; <?= date('Y') ?> PG Life Student Accommodation Project</div>
        </div>
      </div>
    </div>
  </footer>

  <?php require_once __DIR__ . '/auth_modals.php'; ?>

  <!-- Bootstrap 5 JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- Common AJAX Auth & Toast Utilities -->
  <script src="js/common.js?v=4"></script>
</body>
</html>
