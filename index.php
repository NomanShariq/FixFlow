<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'FixFlow — Property Maintenance, Simplified.';
$metaDescription = 'FixFlow helps landlords, tenants and technicians manage properties, repair requests, technicians and costs from one intelligent platform.';
$activePage = 'home';
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <p class="eyebrow">Property maintenance, reimagined</p>
        <h1 class="hero-title">Property Maintenance, <em>Without the Chaos.</em></h1>
        <p class="hero-lead">Manage properties, resolve maintenance requests, coordinate technicians, and keep tenants informed through one intelligent platform.</p>
        <div class="hero-actions">
          <a href="<?= e(url('register.php')) ?>" class="btn btn-brand btn-lg">Get Started <i class="bi bi-arrow-up-right"></i></a>
          <a href="<?= e(url('features.php')) ?>" class="btn btn-outline-brand btn-lg">Explore Features <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="hero-trust">
          <div class="trust-avatars" aria-hidden="true"><span>SM</span><span>EC</span><span>MR</span><span>+9</span></div>
          <span>Built for landlords, tenants and technicians who value their time.</span>
        </div>
        <div class="hero-badge-row">
          <span><i class="bi bi-stars text-gold"></i> AI issue triage</span>
          <span><i class="bi bi-shield-check text-emerald"></i> Role-based access</span>
          <span><i class="bi bi-graph-up-arrow text-emerald"></i> Real-time analytics</span>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="hero-visual">
          <div class="hero-accent-frame" aria-hidden="true"></div>
          <div class="hero-image-wrap">
            <img src="<?= e(asset('assets/images/hero-home.jpg')) ?>" alt="A modern townhouse community with landscaped gardens at golden hour" width="1392" height="752" fetchpriority="high">
          </div>
          <div class="hero-float float-card-top">
            <span class="float-icon" style="background:#f8e5df;color:#a13e29"><i class="bi bi-droplet-fill"></i></span>
            <span><strong>Kitchen leak · Urgent</strong><small>AI triage · Technician assigned</small></span>
          </div>
          <div class="hero-float float-card-bottom">
            <span class="float-icon" style="background:#e5f2eb;color:#256047"><i class="bi bi-patch-check-fill"></i></span>
            <span><strong>Request #1 completed</strong><small>Leak fixed · Tenant notified</small></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="trust-strip" aria-label="Who FixFlow is for">
  <div class="container">
    <div class="trust-strip-inner">
      <span class="trust-strip-label">One shared workspace for</span>
      <div class="trust-logos">
        <span><i class="bi bi-buildings"></i> Independent landlords</span>
        <span><i class="bi bi-house-heart"></i> Tenants</span>
        <span><i class="bi bi-tools"></i> Maintenance teams</span>
        <span><i class="bi bi-diagram-3"></i> Property managers</span>
      </div>
    </div>
  </div>
</section>

<section class="section-pad preview-section">
  <div class="container">
    <div class="section-head reveal">
      <p class="eyebrow justify-content-center">A calmer command centre</p>
      <h2 class="section-title">Every property. Every request. One clear view.</h2>
      <p class="section-lead">Stop juggling spreadsheets, missed calls and message threads. FixFlow gives you a live picture of what needs attention and what has been resolved.</p>
    </div>
    <div class="preview-shell reveal" aria-label="Preview of the FixFlow landlord dashboard">
      <div class="preview-bar">
        <span class="preview-dot"></span><span class="preview-dot"></span><span class="preview-dot"></span>
        <span class="preview-url"><i class="bi bi-lock-fill me-1"></i> app.fixflow.demo/landlord/dashboard</span>
      </div>
      <div class="preview-body">
        <div class="preview-side">
          <div class="brand brand-light"><?= brand_mark_svg() ?><span>FixFlow<span class="brand-dot">.</span></span></div>
          <div class="preview-nav">
            <span class="active"><i class="bi bi-grid-1x2"></i> Overview</span>
            <span><i class="bi bi-buildings"></i> Properties</span>
            <span><i class="bi bi-clipboard2-pulse"></i> Maintenance</span>
            <span><i class="bi bi-receipt"></i> Expenses</span>
            <span><i class="bi bi-bar-chart-line"></i> Analytics</span>
            <span><i class="bi bi-chat-dots"></i> Messages</span>
          </div>
        </div>
        <div class="preview-main">
          <div class="preview-head">
            <div><h4>Good morning, Sarah</h4><span>Here is what is happening across your properties today.</span></div>
            <span class="preview-pill"><i class="bi bi-plus-lg"></i> Add property</span>
          </div>
          <div class="preview-stats">
            <div class="preview-stat"><small>Properties</small><strong>2</strong><em>7 total units</em></div>
            <div class="preview-stat"><small>Open requests</small><strong>6</strong><em style="color:#b7791f">2 need review</em></div>
            <div class="preview-stat"><small>Active repairs</small><strong>3</strong><em style="color:#37617d">In progress</em></div>
            <div class="preview-stat"><small>Monthly spend</small><strong>$140</strong><em>Across repairs</em></div>
          </div>
          <div class="preview-grid">
            <div class="preview-panel">
              <h5>Recent maintenance requests</h5>
              <div class="preview-row"><span class="preview-row-icon"><i class="bi bi-lightning-charge"></i></span><div><strong>Living room outlet sparking</strong><small>Maple Court · Unit 1B</small></div><span class="preview-tag urgent">Urgent</span></div>
              <div class="preview-row"><span class="preview-row-icon"><i class="bi bi-droplet"></i></span><div><strong>Bathroom faucet dripping</strong><small>Maple Court · Unit 1A</small></div><span class="preview-tag">Approved</span></div>
              <div class="preview-row"><span class="preview-row-icon"><i class="bi bi-thermometer-half"></i></span><div><strong>Air conditioning not cooling</strong><small>Hartwell · Unit 14</small></div><span class="preview-tag progress">Assigned</span></div>
              <div class="preview-row"><span class="preview-row-icon"><i class="bi bi-plug"></i></span><div><strong>Dishwasher door will not latch</strong><small>Oakline · Unit 7A</small></div><span class="preview-tag">New</span></div>
            </div>
            <div class="preview-panel">
              <h5>Maintenance spend · last 6 months</h5>
              <div class="preview-bars" aria-hidden="true">
                <span style="height:38%"></span><span style="height:57%"></span><span style="height:34%"></span><span style="height:74%"></span><span style="height:52%"></span><span style="height:86%"></span>
              </div>
              <div class="preview-bars-labels" aria-hidden="true"><span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span><span>Nov</span><span>Dec</span></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="section-head reveal">
      <p class="eyebrow justify-content-center">Everything you need</p>
      <h2 class="section-title">Built for the way maintenance really works.</h2>
      <p class="section-lead">From the first report to the final invoice, every step is connected, visible and easy to act on.</p>
    </div>
    <div class="row g-4">
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feature-icon"><i class="bi bi-stars"></i></div>
          <h3>AI-powered triage</h3>
          <p>Turn a short tenant note into a clear category, priority and summary. Urgent safety issues are flagged right away.</p>
          <a href="<?= e(url('features.php#ai')) ?>" class="card-link">Explore AI assistance <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feature-icon navy"><i class="bi bi-buildings"></i></div>
          <h3>Property &amp; unit management</h3>
          <p>Keep every property, unit and tenant in one organised record. Add images, assign residents and see the full maintenance history.</p>
          <a href="<?= e(url('features.php#properties')) ?>" class="card-link">See property tools <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feature-icon gold"><i class="bi bi-arrow-repeat"></i></div>
          <h3>End-to-end request workflow</h3>
          <p>Submitting, approving, assigning, repairing and closing are all tracked with a clear timeline and real notifications.</p>
          <a href="<?= e(url('how-it-works.php')) ?>" class="card-link">See the workflow <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feature-icon terra"><i class="bi bi-chat-square-text"></i></div>
          <h3>Request-linked messaging</h3>
          <p>Tenants, landlords and technicians talk in one secure thread attached to the repair. No lost texts or scattered email chains.</p>
          <a href="<?= e(url('features.php#communication')) ?>" class="card-link">See communication tools <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feature-icon navy"><i class="bi bi-graph-up-arrow"></i></div>
          <h3>Live analytics &amp; reports</h3>
          <p>See request trends, spending by property, category breakdowns and monthly costs — powered by your real database.</p>
          <a href="<?= e(url('features.php#analytics')) ?>" class="card-link">Explore analytics <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feature-icon gold"><i class="bi bi-shield-check"></i></div>
          <h3>Secure by design</h3>
          <p>Hashed passwords, CSRF protection, prepared queries, validated uploads and strict role permissions on every record.</p>
          <a href="<?= e(url('features.php#security')) ?>" class="card-link">How we protect data <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section-pad" style="background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div class="section-head reveal">
      <p class="eyebrow justify-content-center">How it works</p>
      <h2 class="section-title">From “something’s broken” to fully resolved.</h2>
      <p class="section-lead">Four clear steps. Everyone knows what happens next, and nothing gets lost along the way.</p>
    </div>
    <div class="steps-grid">
      <div class="step-card reveal">
        <span class="step-number">1</span>
        <h3>Tenant reports the issue</h3>
        <p>Choose the property, add a description and attach a photo. The AI assistant suggests a category and priority.</p>
      </div>
      <div class="step-card reveal">
        <span class="step-number">2</span>
        <h3>Landlord reviews &amp; assigns</h3>
        <p>Approve the request, add a note and assign the right technician. The tenant and technician are notified instantly.</p>
      </div>
      <div class="step-card reveal">
        <span class="step-number">3</span>
        <h3>Technician completes the work</h3>
        <p>Accept the job, share progress notes, upload before-and-after photos and mark the repair complete.</p>
      </div>
      <div class="step-card reveal">
        <span class="step-number">4</span>
        <h3>Everyone stays informed</h3>
        <p>The tenant sees the resolution, the landlord keeps the full history, and the cost is recorded for reporting.</p>
      </div>
    </div>
    <div class="text-center mt-5 reveal">
      <a href="<?= e(url('how-it-works.php')) ?>" class="btn btn-outline-brand">Walk through the full workflow <i class="bi bi-arrow-right"></i></a>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="section-head reveal">
      <p class="eyebrow justify-content-center">Made for everyone involved</p>
      <h2 class="section-title">One platform. Three experiences that fit.</h2>
      <p class="section-lead">Each person sees exactly what matters to them — nothing more, nothing less.</p>
    </div>
    <div class="row g-4">
      <div class="col-lg-4 reveal">
        <article class="audience-card">
          <div class="audience-image"><img src="<?= e(asset('assets/images/property-townhome.jpg')) ?>" alt="Elegant townhome exterior" loading="lazy"><span class="audience-tag"><i class="bi bi-buildings"></i> Landlords</span></div>
          <div class="audience-body">
            <h3>Run your portfolio with confidence.</h3>
            <p>Know what is happening at every property without chasing updates.</p>
            <ul class="check-list">
              <li><i class="bi bi-check-lg"></i> Approve requests and assign technicians in seconds</li>
              <li><i class="bi bi-check-lg"></i> Track maintenance spend by property and month</li>
              <li><i class="bi bi-check-lg"></i> Keep a complete, searchable repair history</li>
            </ul>
            <a href="<?= e(url('register.php?role=landlord')) ?>" class="btn btn-soft btn-sm">Start as a landlord <i class="bi bi-arrow-up-right"></i></a>
          </div>
        </article>
      </div>
      <div class="col-lg-4 reveal">
        <article class="audience-card">
          <div class="audience-image"><img src="<?= e(asset('assets/images/property-interior.jpg')) ?>" alt="Warm, modern apartment interior" loading="lazy"><span class="audience-tag"><i class="bi bi-house-heart"></i> Tenants</span></div>
          <div class="audience-body">
            <h3>Report a problem without the runaround.</h3>
            <p>Send a clear request from any device and follow every step.</p>
            <ul class="check-list">
              <li><i class="bi bi-check-lg"></i> Report an issue with photos and a few clear details</li>
              <li><i class="bi bi-check-lg"></i> See who is coming and when the repair is underway</li>
              <li><i class="bi bi-check-lg"></i> Message your landlord and technician in one place</li>
            </ul>
            <a href="<?= e(url('register.php?role=tenant')) ?>" class="btn btn-soft btn-sm">Start as a tenant <i class="bi bi-arrow-up-right"></i></a>
          </div>
        </article>
      </div>
      <div class="col-lg-4 reveal">
        <article class="audience-card">
          <div class="audience-image"><img src="<?= e(asset('assets/images/demo-repair.jpg')) ?>" alt="Maintenance technician repairing a kitchen pipe" loading="lazy"><span class="audience-tag"><i class="bi bi-tools"></i> Technicians</span></div>
          <div class="audience-body">
            <h3>Get the job details. Do the work. Move on.</h3>
            <p>Everything you need for each job arrives in one tidy workspace.</p>
            <ul class="check-list">
              <li><i class="bi bi-check-lg"></i> See assigned jobs with priority and property details</li>
              <li><i class="bi bi-check-lg"></i> Accept, start, add notes and upload evidence</li>
              <li><i class="bi bi-check-lg"></i> Keep a professional record of completed work</li>
            </ul>
            <a href="<?= e(url('register.php?role=technician')) ?>" class="btn btn-soft btn-sm">Join as a technician <i class="bi bi-arrow-up-right"></i></a>
          </div>
        </article>
      </div>
    </div>
  </div>
</section>

<section class="stats-band section-pad-sm">
  <div class="container">
    <div class="row g-4">
      <div class="col-6 col-lg-3 reveal"><div class="stat-block"><strong>38<span>%</span></strong><p>Faster issue triage with guided reports</p></div></div>
      <div class="col-6 col-lg-3 reveal"><div class="stat-block"><strong>4.9<span>/5</span></strong><p>Average tenant satisfaction score</p></div></div>
      <div class="col-6 col-lg-3 reveal"><div class="stat-block"><strong>7<span> days</span></strong><p>Average demo request resolution window</p></div></div>
      <div class="col-6 col-lg-3 reveal"><div class="stat-block"><strong>100<span>%</span></strong><p>Maintenance history kept and searchable</p></div></div>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="section-head reveal">
      <p class="eyebrow justify-content-center">Loved by property people</p>
      <h2 class="section-title">Less chasing. More confidence.</h2>
      <p class="section-lead">Here is what a calmer maintenance process feels like in everyday use.</p>
    </div>
    <div class="row g-4">
      <div class="col-lg-4 reveal">
        <div class="testimonial-card">
          <div class="stars" aria-label="5 out of 5 stars">★★★★★</div>
          <blockquote>“I used to lose track of which tenant had which problem. Now I open one dashboard and know exactly what needs my approval.”</blockquote>
          <div class="testimonial-person"><span class="avatar">SM</span><div><strong>Sarah Mitchell</strong><small>Landlord · 2 properties, 7 units</small></div></div>
        </div>
      </div>
      <div class="col-lg-4 reveal">
        <div class="testimonial-card">
          <div class="stars" aria-label="5 out of 5 stars">★★★★★</div>
          <blockquote>“I reported a leaking kitchen pipe with a photo, and I could see when it was approved, who was coming and when it was fixed.”</blockquote>
          <div class="testimonial-person"><span class="avatar" style="background:#f0dcd5;color:#964632">EC</span><div><strong>Emma Collins</strong><small>Tenant · Maple Court Residences</small></div></div>
        </div>
      </div>
      <div class="col-lg-4 reveal">
        <div class="testimonial-card">
          <div class="stars" aria-label="5 out of 5 stars">★★★★★</div>
          <blockquote>“The job notes and before-and-after photos make my workday smoother. I know what to bring before I arrive.”</blockquote>
          <div class="testimonial-person"><span class="avatar" style="background:#e3e9ef;color:#31536b">MR</span><div><strong>Marcus Rivera</strong><small>Maintenance Technician</small></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section-pad" id="pricing-preview" style="background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div class="section-head reveal">
      <p class="eyebrow justify-content-center">Simple sample pricing</p>
      <h2 class="section-title">A plan for every size of portfolio.</h2>
      <p class="section-lead">Start small or manage a growing business. Every plan includes the complete maintenance workflow.</p>
    </div>
    <div class="row g-4 align-items-stretch">
      <div class="col-md-6 col-lg-4 reveal">
        <div class="pricing-card">
          <h3>Starter</h3>
          <p class="pricing-desc">For first-time landlords who want a tidy, reliable process.</p>
          <div class="pricing-price"><strong>$29</strong><span>/ month</span></div>
          <p class="pricing-note">Sample pricing · up to 3 properties</p>
          <ul class="check-list">
            <li><i class="bi bi-check-lg"></i> Up to 3 properties and 10 units</li>
            <li><i class="bi bi-check-lg"></i> Full request workflow and messaging</li>
            <li><i class="bi bi-check-lg"></i> AI triage in demo or connected mode</li>
            <li><i class="bi bi-check-lg"></i> Email notifications</li>
          </ul>
          <a href="<?= e(url('register.php?role=landlord')) ?>" class="btn btn-outline-brand">Start with Starter</a>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="pricing-card featured">
          <span class="pricing-badge">Most popular</span>
          <h3>Professional</h3>
          <p class="pricing-desc">For active landlords and small property teams.</p>
          <div class="pricing-price"><strong>$79</strong><span>/ month</span></div>
          <p class="pricing-note">Sample pricing · up to 15 properties</p>
          <ul class="check-list">
            <li><i class="bi bi-check-lg"></i> Up to 15 properties and 60 units</li>
            <li><i class="bi bi-check-lg"></i> Everything in Starter</li>
            <li><i class="bi bi-check-lg"></i> Expense tracking and property reports</li>
            <li><i class="bi bi-check-lg"></i> Advanced analytics and CSV exports</li>
          </ul>
          <a href="<?= e(url('register.php?role=landlord')) ?>" class="btn btn-gold">Choose Professional</a>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="pricing-card">
          <h3>Business</h3>
          <p class="pricing-desc">For growing portfolios that need room to scale.</p>
          <div class="pricing-price"><strong>$199</strong><span>/ month</span></div>
          <p class="pricing-note">Sample pricing · unlimited properties</p>
          <ul class="check-list">
            <li><i class="bi bi-check-lg"></i> Unlimited properties and units</li>
            <li><i class="bi bi-check-lg"></i> Everything in Professional</li>
            <li><i class="bi bi-check-lg"></i> Priority support and onboarding</li>
            <li><i class="bi bi-check-lg"></i> Custom categories and reporting</li>
          </ul>
          <a href="<?= e(url('register.php?role=landlord')) ?>" class="btn btn-outline-brand">Talk to us about Business</a>
        </div>
      </div>
    </div>
    <p class="pricing-sample-note"><i class="bi bi-info-circle"></i> All prices are sample figures for this demo product. No payment gateway is connected.</p>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-5 align-items-start">
      <div class="col-lg-5 reveal">
        <p class="eyebrow">Questions, answered</p>
        <h2 class="section-title">Everything you might be wondering.</h2>
        <p class="section-lead">Still curious? We are happy to help you explore the platform.</p>
        <a href="<?= e(url('contact.php')) ?>" class="btn btn-outline-brand mt-2">Ask us a question <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="col-lg-7 reveal">
        <div class="accordion faq-accordion" id="homeFaq">
          <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1" aria-expanded="true">What is FixFlow?</button></h3><div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#homeFaq"><div class="accordion-body">FixFlow is a property maintenance management platform. Tenants report issues, landlords approve and assign work, technicians complete jobs, and administrators oversee the platform — all with real database records.</div></div></div>
          <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2" aria-expanded="false">Do the AI features need an API key?</button></h3><div id="faq2" class="accordion-collapse collapse" data-bs-parent="#homeFaq"><div class="accordion-body">The platform works with or without one. Add an OpenAI-compatible key in the server environment to use a live AI provider. Without a key, FixFlow clearly labels the built-in rule engine as demo mode.</div></div></div>
          <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3" aria-expanded="false">Can I try every role?</button></h3><div id="faq3" class="accordion-collapse collapse" data-bs-parent="#homeFaq"><div class="accordion-body">Yes. The login page includes one-click demo accounts for a tenant, landlord, technician and administrator. Each account works with the same live demo database.</div></div></div>
          <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4" aria-expanded="false">Is my data secure?</button></h3><div id="faq4" class="accordion-collapse collapse" data-bs-parent="#homeFaq"><div class="accordion-body">Passwords are hashed with PHP’s secure algorithms, forms are CSRF-protected, queries use prepared statements, uploads are validated, and every record is checked against the signed-in user’s role and relationships.</div></div></div>
          <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5" aria-expanded="false">Can I use it with XAMPP?</button></h3><div id="faq5" class="accordion-collapse collapse" data-bs-parent="#homeFaq"><div class="accordion-body">Yes. Copy the project into your XAMPP web root, import <code>database/fixflow.sql</code> in phpMyAdmin, update <code>.env</code>, and open the site in your browser. Detailed steps are in the README.</div></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="pb-5">
  <div class="container">
    <div class="cta-band reveal">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <p class="eyebrow eyebrow-light">Ready when you are</p>
          <h2>Bring calm to your next maintenance request.</h2>
          <p>Create an account or explore a demo role. The complete tenant-to-technician workflow is ready to try.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <a href="<?= e(url('register.php')) ?>" class="btn btn-gold btn-lg">Get Started Free <i class="bi bi-arrow-up-right"></i></a>
          <div class="mt-3"><a href="<?= e(url('login.php')) ?>" class="text-white small fw-bold">Or try a demo account <i class="bi bi-arrow-right"></i></a></div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
