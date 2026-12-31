<?php /** Public marketing site footer. */ ?>
</main>
<footer class="site-footer">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4">
        <?= brand_html(true, 'index.php') ?>
        <p class="footer-about">FixFlow brings properties, people and repairs together in one calm, intelligent workspace. Property maintenance, simplified.</p>
        <div class="footer-social">
          <a href="<?= e(url('contact.php')) ?>" aria-label="Contact FixFlow"><i class="bi bi-envelope"></i></a>
          <a href="<?= e(url('about.php')) ?>" aria-label="About FixFlow"><i class="bi bi-building"></i></a>
          <a href="<?= e(url('features.php')) ?>" aria-label="FixFlow features"><i class="bi bi-stars"></i></a>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h3 class="footer-heading">Product</h3>
        <ul class="footer-links">
          <li><a href="<?= e(url('features.php')) ?>">Features</a></li>
          <li><a href="<?= e(url('how-it-works.php')) ?>">How It Works</a></li>
          <li><a href="<?= e(url('pricing.php')) ?>">Pricing</a></li>
          <li><a href="<?= e(url('login.php')) ?>">Demo Accounts</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h3 class="footer-heading">Company</h3>
        <ul class="footer-links">
          <li><a href="<?= e(url('about.php')) ?>">About</a></li>
          <li><a href="<?= e(url('contact.php')) ?>">Contact</a></li>
          <li><a href="<?= e(url('register.php')) ?>">Create Account</a></li>
          <li><a href="<?= e(url('docs/architecture.md')) ?>" target="_blank" rel="noopener">Architecture</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h3 class="footer-heading">Start a calmer maintenance day</h3>
        <p class="footer-about mb-3">Create an account as a tenant, landlord or technician and see the complete workflow in action.</p>
        <a class="btn btn-gold" href="<?= e(url('register.php')) ?>">Create your account <i class="bi bi-arrow-up-right"></i></a>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> FixFlow. Property Maintenance, Simplified. Demo product built for portfolio use.</span>
      <span><a href="<?= e(url('features.php')) ?>">Features</a> &nbsp;·&nbsp; <a href="<?= e(url('pricing.php')) ?>">Pricing</a> &nbsp;·&nbsp; <a href="<?= e(url('contact.php')) ?>">Contact</a></span>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('assets/js/main.js')) ?>"></script>
</body>
</html>
