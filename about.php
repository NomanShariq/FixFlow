<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'About · FixFlow';
$metaDescription = 'Learn about FixFlow, the property maintenance platform built to make renting and repairs calmer for everyone involved.';
$activePage = 'about';
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <ol class="breadcrumb-ff"><li><a href="<?= e(url('index.php')) ?>">Home</a></li><li><i class="bi bi-chevron-right"></i></li><li class="current">About</li></ol>
    <p class="eyebrow">About FixFlow</p>
    <h1>We believe a repair should never feel like a mystery.</h1>
    <p>FixFlow was created around a simple idea: when tenants, landlords and technicians share one clear record, properties are cared for faster and everyone feels respected.</p>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 reveal">
        <p class="eyebrow">Our story</p>
        <h2 class="section-title">Built from everyday property headaches.</h2>
        <p class="section-lead mb-3">A leaking tap is small. The chaos around it is not: missed calls, unclear responsibility, lost photos and “I thought someone was coming today.”</p>
        <p class="text-muted-ff">FixFlow replaces that uncertainty with a structured workflow. A tenant reports an issue, AI helps classify it, the landlord decides and assigns, and the technician documents the work. Every action is stored in a real database, so nothing depends on memory or a scattered inbox.</p>
        <p class="text-muted-ff">The brand reflects the product: deep emerald for calm and stability, midnight navy for structure, warm ivory for approachability, and restrained champagne gold for moments that deserve attention.</p>
        <a href="<?= e(url('how-it-works.php')) ?>" class="btn btn-brand mt-2">See how the workflow runs <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="col-lg-6 reveal">
        <div class="row g-3">
          <div class="col-7"><div class="feature-row-img" style="aspect-ratio:3/4"><img src="<?= e(asset('assets/images/hero-home.jpg')) ?>" alt="Townhouse community at golden hour" loading="lazy" style="object-position:60% center"></div></div>
          <div class="col-5">
            <div class="feature-row-img mb-3" style="aspect-ratio:1/1"><img src="<?= e(asset('assets/images/property-interior.jpg')) ?>" alt="Calm modern apartment interior" loading="lazy"></div>
            <div class="feature-row-img" style="aspect-ratio:1/1"><img src="<?= e(asset('assets/images/demo-repair.jpg')) ?>" alt="Technician completing a repair" loading="lazy"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section-pad" style="background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div class="section-head reveal"><p class="eyebrow justify-content-center">What we stand for</p><h2 class="section-title">Principles that shape every screen.</h2></div>
    <div class="row g-4">
      <div class="col-md-6 col-lg-3 reveal"><div class="value-card"><span class="value-num">01</span><h3>Clarity over noise</h3><p>Every page answers three questions: what is happening, who owns it and what comes next.</p></div></div>
      <div class="col-md-6 col-lg-3 reveal"><div class="value-card"><span class="value-num">02</span><h3>Respect for time</h3><p>Tenants report in seconds. Landlords triage from one view. Technicians arrive prepared.</p></div></div>
      <div class="col-md-6 col-lg-3 reveal"><div class="value-card"><span class="value-num">03</span><h3>Honest technology</h3><p>AI is clearly connected or clearly demo mode. We never pretend a service is active when it is not.</p></div></div>
      <div class="col-md-6 col-lg-3 reveal"><div class="value-card"><span class="value-num">04</span><h3>Security by habit</h3><p>Permissions and validation are part of the workflow, not an afterthought added at the end.</p></div></div>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="section-head reveal"><p class="eyebrow justify-content-center">The team behind the demo</p><h2 class="section-title">Small team energy. Big product standards.</h2><p class="section-lead">FixFlow is presented as a commercial product with fictional team profiles for demonstration purposes.</p></div>
    <div class="row g-4 justify-content-center">
      <div class="col-md-6 col-lg-4 reveal"><div class="team-card"><div class="team-card-top"><span class="team-avatar">SM</span></div><div class="team-card-body"><h3>Sarah Mitchell</h3><span>Product &amp; Landlord Experience</span><p>Shapes the landlord workspace around real portfolio decisions and clear reporting.</p></div></div></div>
      <div class="col-md-6 col-lg-4 reveal"><div class="team-card"><div class="team-card-top" style="background:linear-gradient(145deg,#e3e9ef,#eef1f5)"><span class="team-avatar" style="color:var(--navy)">MR</span></div><div class="team-card-body"><h3>Marcus Rivera</h3><span>Field Operations</span><p>Keeps the technician workflow practical, from job acceptance to completion evidence.</p></div></div></div>
      <div class="col-md-6 col-lg-4 reveal"><div class="team-card"><div class="team-card-top" style="background:linear-gradient(145deg,#f1e7d4,#f8f2e8)"><span class="team-avatar" style="color:#80652e">AM</span></div><div class="team-card-body"><h3>Avery Morgan</h3><span>Platform &amp; Security</span><p>Oversees roles, categories, settings and the platform activity log.</p></div></div></div>
    </div>
  </div>
</section>

<section class="stats-band section-pad-sm">
  <div class="container"><div class="row g-4">
    <div class="col-6 col-lg-3 reveal"><div class="stat-block"><strong>4</strong><p>Role-based dashboards</p></div></div>
    <div class="col-6 col-lg-3 reveal"><div class="stat-block"><strong>13<span>+</span></strong><p>Relational database tables</p></div></div>
    <div class="col-6 col-lg-3 reveal"><div class="stat-block"><strong>0</strong><p>External frontend frameworks</p></div></div>
    <div class="col-6 col-lg-3 reveal"><div class="stat-block"><strong>100<span>%</span></strong><p>Server-enforced permissions</p></div></div>
  </div></div>
</section>

<section class="section-pad">
  <div class="container"><div class="cta-band reveal"><div class="row align-items-center g-4"><div class="col-lg-8"><p class="eyebrow eyebrow-light">See the product</p><h2>Explore FixFlow with a demo account.</h2><p>Open the tenant, landlord, technician or admin workspace and follow a real request through the system.</p></div><div class="col-lg-4 text-lg-end"><a href="<?= e(url('login.php')) ?>" class="btn btn-gold btn-lg">Open demo login <i class="bi bi-arrow-up-right"></i></a></div></div></div></div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
