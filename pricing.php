<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Pricing · FixFlow';
$metaDescription = 'Explore sample FixFlow pricing plans for landlords and property teams: Starter, Professional and Business.';
$activePage = 'pricing';
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-center">
  <div class="container">
    <ol class="breadcrumb-ff justify-content-center"><li><a href="<?= e(url('index.php')) ?>">Home</a></li><li><i class="bi bi-chevron-right"></i></li><li class="current">Pricing</li></ol>
    <p class="eyebrow">Sample pricing</p>
    <h1>Simple plans that grow with your portfolio.</h1>
    <p>Every plan includes the full maintenance workflow, secure messaging and role-based dashboards. Prices below are sample figures for this demonstration product.</p>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4 align-items-stretch">
      <div class="col-md-6 col-lg-4 reveal">
        <div class="pricing-card">
          <h3>Starter</h3>
          <p class="pricing-desc">For first-time landlords who want one tidy place for every repair.</p>
          <div class="pricing-price"><strong>$29</strong><span>/ month</span></div>
          <p class="pricing-note">Sample price · up to 3 properties</p>
          <ul class="check-list">
            <li><i class="bi bi-check-lg"></i> Up to 3 properties and 10 units</li>
            <li><i class="bi bi-check-lg"></i> Tenant, landlord and technician roles</li>
            <li><i class="bi bi-check-lg"></i> Complete maintenance request workflow</li>
            <li><i class="bi bi-check-lg"></i> AI triage (connected or demo mode)</li>
            <li><i class="bi bi-check-lg"></i> In-app and email notifications</li>
            <li><i class="bi bi-check-lg"></i> Basic expense recording</li>
          </ul>
          <a href="<?= e(url('register.php?role=landlord')) ?>" class="btn btn-outline-brand">Start with Starter <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="pricing-card featured">
          <span class="pricing-badge">Most popular</span>
          <h3>Professional</h3>
          <p class="pricing-desc">For active landlords and small teams managing a growing portfolio.</p>
          <div class="pricing-price"><strong>$79</strong><span>/ month</span></div>
          <p class="pricing-note">Sample price · up to 15 properties</p>
          <ul class="check-list">
            <li><i class="bi bi-check-lg"></i> Up to 15 properties and 60 units</li>
            <li><i class="bi bi-check-lg"></i> Everything in Starter</li>
            <li><i class="bi bi-check-lg"></i> Full expense tracking by property</li>
            <li><i class="bi bi-check-lg"></i> Advanced charts and analytics</li>
            <li><i class="bi bi-check-lg"></i> CSV reports for requests and costs</li>
            <li><i class="bi bi-check-lg"></i> Priority email support</li>
          </ul>
          <a href="<?= e(url('register.php?role=landlord')) ?>" class="btn btn-gold">Choose Professional <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="pricing-card">
          <h3>Business</h3>
          <p class="pricing-desc">For property businesses that need room to scale without friction.</p>
          <div class="pricing-price"><strong>$199</strong><span>/ month</span></div>
          <p class="pricing-note">Sample price · unlimited properties</p>
          <ul class="check-list">
            <li><i class="bi bi-check-lg"></i> Unlimited properties and units</li>
            <li><i class="bi bi-check-lg"></i> Everything in Professional</li>
            <li><i class="bi bi-check-lg"></i> Custom maintenance categories</li>
            <li><i class="bi bi-check-lg"></i> Platform settings and controls</li>
            <li><i class="bi bi-check-lg"></i> Guided onboarding session</li>
            <li><i class="bi bi-check-lg"></i> Priority support</li>
          </ul>
          <a href="<?= e(url('contact.php?subject=Business%20plan')) ?>" class="btn btn-outline-brand">Discuss Business <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
    </div>
    <p class="pricing-sample-note"><i class="bi bi-info-circle"></i> Sample pricing only. FixFlow does not process payments in this demo. No card details are requested or stored.</p>
  </div>
</section>

<section class="section-pad" style="background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div class="section-head reveal"><p class="eyebrow justify-content-center">Compare plans</p><h2 class="section-title">The details, side by side.</h2></div>
    <div class="ff-card reveal" style="overflow:hidden">
      <div class="table-wrap">
        <table class="ff-table">
          <thead><tr><th>Feature</th><th>Starter</th><th>Professional</th><th>Business</th></tr></thead>
          <tbody>
            <tr><td class="cell-title">Properties</td><td>Up to 3</td><td>Up to 15</td><td>Unlimited</td></tr>
            <tr><td class="cell-title">Units</td><td>Up to 10</td><td>Up to 60</td><td>Unlimited</td></tr>
            <tr><td class="cell-title">Maintenance workflow</td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td></tr>
            <tr><td class="cell-title">AI triage (demo or live AI)</td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td></tr>
            <tr><td class="cell-title">Request messages</td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td></tr>
            <tr><td class="cell-title">Expense tracking</td><td>Basic</td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td></tr>
            <tr><td class="cell-title">Advanced analytics</td><td>—</td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td></tr>
            <tr><td class="cell-title">CSV reports</td><td>—</td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td></tr>
            <tr><td class="cell-title">Custom categories</td><td>—</td><td>—</td><td><i class="bi bi-check-circle-fill text-success"></i></td></tr>
            <tr><td class="cell-title">Support</td><td>Email</td><td>Priority email</td><td>Priority + onboarding</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-5 align-items-start">
      <div class="col-lg-5 reveal"><p class="eyebrow">Pricing questions</p><h2 class="section-title">Good to know before you choose.</h2><p class="section-lead">This is a portfolio demonstration, so the focus is on the product experience rather than billing.</p></div>
      <div class="col-lg-7 reveal">
        <div class="accordion faq-accordion" id="pricingFaq">
          <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#pf1" aria-expanded="true">Can I change plans later?</button></h3><div id="pf1" class="accordion-collapse collapse show" data-bs-parent="#pricingFaq"><div class="accordion-body">In a commercial version, yes — plans would be changed at any time and the new limits would apply from the next billing cycle. This demo does not enforce plan limits or process payments.</div></div></div>
          <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pf2" aria-expanded="false">Are there setup fees?</button></h3><div id="pf2" class="accordion-collapse collapse" data-bs-parent="#pricingFaq"><div class="accordion-body">No. The sample prices are straightforward monthly figures. Business onboarding is included in the sample Business plan.</div></div></div>
          <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pf3" aria-expanded="false">Do tenants and technicians pay?</button></h3><div id="pf3" class="accordion-collapse collapse" data-bs-parent="#pricingFaq"><div class="accordion-body">No. Tenants and technicians use FixFlow through the landlord’s workspace at no cost to them. Only the landlord or property business chooses a plan.</div></div></div>
          <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pf4" aria-expanded="false">How do I pay?</button></h3><div id="pf4" class="accordion-collapse collapse" data-bs-parent="#pricingFaq"><div class="accordion-body">There is no payment gateway in this project, so no payment is collected. In production, a provider such as Stripe could be connected to the plan records without changing the maintenance workflow.</div></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="pb-5"><div class="container"><div class="cta-band reveal"><div class="row align-items-center g-4"><div class="col-lg-8"><p class="eyebrow eyebrow-light">Start today</p><h2>Try FixFlow with the Professional workflow.</h2><p>Every demo account includes all workflow features, so you can explore before deciding on a plan.</p></div><div class="col-lg-4 text-lg-end"><a href="<?= e(url('register.php')) ?>" class="btn btn-gold btn-lg">Create an account <i class="bi bi-arrow-up-right"></i></a></div></div></div></div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
