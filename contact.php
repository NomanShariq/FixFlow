<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Contact · FixFlow';
$metaDescription = 'Get in touch with the FixFlow team. Ask a question about the platform, pricing or a property portfolio.';
$activePage = 'contact';
$errors = [];
$form = ['name' => '', 'email' => '', 'subject' => get_str('subject', ''), 'message' => ''];

if (is_post()) {
    require_csrf();
    foreach (array_keys($form) as $field) {
        $form[$field] = post_str($field);
    }
    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 120) {
        $errors['name'] = 'Enter your full name (2–120 characters).';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 190) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (mb_strlen($form['subject']) < 3 || mb_strlen($form['subject']) > 180) {
        $errors['subject'] = 'Add a short subject (3–180 characters).';
    }
    if (mb_strlen($form['message']) < 15 || mb_strlen($form['message']) > 4000) {
        $errors['message'] = 'Tell us a little more (15–4,000 characters).';
    }
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)');
        $stmt->execute([$form['name'], strtolower($form['email']), $form['subject'], $form['message']]);
        log_activity(null, 'contact.received', 'contact', (int) db()->lastInsertId(), 'Contact message from ' . $form['name'] . '.');
        flash('success', 'Thank you. Your message has been received. Our team will reply within one business day.');
        redirect('contact.php');
    }
}
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <ol class="breadcrumb-ff"><li><a href="<?= e(url('index.php')) ?>">Home</a></li><li><i class="bi bi-chevron-right"></i></li><li class="current">Contact</li></ol>
    <p class="eyebrow">Get in touch</p>
    <h1>Let’s talk about your properties.</h1>
    <p>Questions about a plan, a feature or how FixFlow would fit your portfolio? Send a note and we will get back to you.</p>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <?php render_flashes(); ?>
    <div class="row g-4 g-lg-5">
      <div class="col-lg-5">
        <div class="contact-info-card">
          <p class="eyebrow eyebrow-light">Contact details</p>
          <h3>We are here to help.</h3>
          <p>Reach out about the product, a demo walkthrough or a larger portfolio. This demo inbox is stored in the platform database and visible to the administrator.</p>
          <div class="contact-line"><i class="bi bi-envelope"></i><div><strong>Email</strong><span><?= e(setting('support_email', 'support@fixflow.demo')) ?></span></div></div>
          <div class="contact-line"><i class="bi bi-clock"></i><div><strong>Support hours</strong><span>Monday–Friday, 9:00–18:00 (sample)</span></div></div>
          <div class="contact-line"><i class="bi bi-geo-alt"></i><div><strong>Demo office</strong><span>128 Maple Avenue, Portland, OR (sample address)</span></div></div>
          <div class="contact-line"><i class="bi bi-chat-dots"></i><div><strong>Already a member?</strong><span><a href="<?= e(url('login.php')) ?>" class="text-white text-decoration-underline">Sign in to message inside a request</a></span></div></div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="contact-card">
          <p class="eyebrow">Send a message</p>
          <h2 class="serif mb-2" style="font-size:2rem">How can we help?</h2>
          <p class="text-muted-ff mb-4">Fields marked with <span class="required-star">*</span> are required.</p>
          <form method="post" action="<?= e(url('contact.php')) ?>" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="name">Full name <span class="required-star">*</span></label>
                <input type="text" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= e($form['name']) ?>" required minlength="2" maxlength="120" autocomplete="name">
                <?php if (isset($errors['name'])): ?><div class="form-error"><?= e($errors['name']) ?></div><?php endif; ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="email">Email address <span class="required-star">*</span></label>
                <input type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" value="<?= e($form['email']) ?>" required maxlength="190" autocomplete="email">
                <?php if (isset($errors['email'])): ?><div class="form-error"><?= e($errors['email']) ?></div><?php endif; ?>
              </div>
              <div class="col-12">
                <label class="form-label" for="subject">Subject <span class="required-star">*</span></label>
                <input type="text" class="form-control<?= isset($errors['subject']) ? ' is-invalid' : '' ?>" id="subject" name="subject" value="<?= e($form['subject']) ?>" required minlength="3" maxlength="180" placeholder="e.g. Professional plan for 12 units">
                <?php if (isset($errors['subject'])): ?><div class="form-error"><?= e($errors['subject']) ?></div><?php endif; ?>
              </div>
              <div class="col-12">
                <label class="form-label" for="message">Message <span class="required-star">*</span></label>
                <textarea class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>" id="message" name="message" rows="6" required minlength="15" maxlength="4000" placeholder="Tell us about your properties and what you need help with."><?= e($form['message']) ?></textarea>
                <?php if (isset($errors['message'])): ?><div class="form-error"><?= e($errors['message']) ?></div><?php endif; ?>
              </div>
            </div>
            <div class="mt-4 d-flex align-items-center gap-3 flex-wrap">
              <button type="submit" class="btn btn-brand btn-lg">Send message <i class="bi bi-send"></i></button>
              <small class="text-muted-ff">Sample form · stored in MySQL</small>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
