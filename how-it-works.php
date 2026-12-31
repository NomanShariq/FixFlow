<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'How It Works · FixFlow';
$metaDescription = 'See how FixFlow moves a maintenance request from a tenant report to a completed repair with clear roles and real data.';
$activePage = 'how-it-works';
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-center">
  <div class="container">
    <ol class="breadcrumb-ff justify-content-center"><li><a href="<?= e(url('index.php')) ?>">Home</a></li><li><i class="bi bi-chevron-right"></i></li><li class="current">How It Works</li></ol>
    <p class="eyebrow">A clear path from report to repair</p>
    <h1>One request. Four people. Zero confusion.</h1>
    <p>Follow a real-world example — a leaking kitchen pipe — through every step of FixFlow.</p>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="steps-grid">
      <div class="step-card reveal"><span class="step-number">01</span><h3>The tenant reports it</h3><p>Emma notices water under the kitchen sink. She opens FixFlow, selects her property, writes a description and uploads a photo. The AI assistant suggests Plumbing and a priority.</p></div>
      <div class="step-card reveal"><span class="step-number">02</span><h3>The landlord reviews it</h3><p>Sarah receives a notification. She reads the summary, checks the photo, approves the request and assigns Marcus, a technician with the right skills.</p></div>
      <div class="step-card reveal"><span class="step-number">03</span><h3>The technician fixes it</h3><p>Marcus accepts the job, starts the repair, adds notes and uploads evidence. When the pipe is sealed and tested, he marks the work complete.</p></div>
      <div class="step-card reveal"><span class="step-number">04</span><h3>The history is kept</h3><p>Emma sees the completed request, the notes and the after photo. Sarah records the cost, and the full timeline stays available for future reference.</p></div>
    </div>
  </div>
</section>

<section class="section-pad" style="background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div class="section-head reveal"><p class="eyebrow justify-content-center">The live demo workflow</p><h2 class="section-title">Try it yourself in five minutes.</h2><p class="section-lead">Every step below creates or updates real MySQL records. Log in as each demo role in turn — or use separate browser windows.</p></div>
    <div class="row g-5 align-items-start">
      <div class="col-lg-6 reveal">
        <ol class="timeline" style="margin-top:6px">
          <li class="timeline-item"><span class="timeline-dot approval"><i class="bi bi-person"></i></span><div class="timeline-body"><strong>1 · Sign in as the tenant</strong><p>Use <code>tenant@fixflow.demo</code> and open <strong>New Request</strong>.</p></div></li>
          <li class="timeline-item"><span class="timeline-dot note"><i class="bi bi-stars"></i></span><div class="timeline-body"><strong>2 · Submit a request with AI help</strong><p>Describe the issue, upload an image, click <strong>Analyze with AI</strong> and optionally <strong>Improve description</strong>. Submit the form.</p></div></li>
          <li class="timeline-item"><span class="timeline-dot assignment"><i class="bi bi-buildings"></i></span><div class="timeline-body"><strong>3 · Sign in as the landlord</strong><p>Use <code>landlord@fixflow.demo</code>. Find the new request, approve it and assign Marcus Rivera.</p></div></li>
          <li class="timeline-item"><span class="timeline-dot"><i class="bi bi-tools"></i></span><div class="timeline-body"><strong>4 · Sign in as the technician</strong><p>Use <code>marcus@fixflow.demo</code>. Open the job, accept it, start the repair, add a note and upload an after photo.</p></div></li>
          <li class="timeline-item"><span class="timeline-dot approval"><i class="bi bi-patch-check"></i></span><div class="timeline-body"><strong>5 · Mark complete and check back</strong><p>Complete the job, then sign in again as the tenant to see the completed status, timeline and evidence.</p></div></li>
        </ol>
      </div>
      <div class="col-lg-6 reveal">
        <div class="ff-card" style="padding:8px">
          <div class="table-wrap">
            <table class="ff-table ff-table-compact">
              <thead><tr><th>Demo role</th><th>Email</th><th>Password</th></tr></thead>
              <tbody>
                <tr><td><span class="role-pill tenant">Tenant</span></td><td><code>tenant@fixflow.demo</code></td><td><code>DemoPass123!</code></td></tr>
                <tr><td><span class="role-pill landlord">Landlord</span></td><td><code>landlord@fixflow.demo</code></td><td><code>DemoPass123!</code></td></tr>
                <tr><td><span class="role-pill technician">Technician</span></td><td><code>marcus@fixflow.demo</code></td><td><code>DemoPass123!</code></td></tr>
                <tr><td><span class="role-pill admin">Admin</span></td><td><code>admin@fixflow.demo</code></td><td><code>DemoPass123!</code></td></tr>
              </tbody>
            </table>
          </div>
          <div class="p-3 pt-2"><div class="notice-demo"><i class="bi bi-info-circle"></i> These are demonstration accounts with sample data. All passwords are still stored as secure hashes.</div></div>
        </div>
        <div class="row g-3 mt-3">
          <div class="col-sm-6"><div class="value-card"><span class="value-num">7</span><h3>Clear statuses</h3><p>Every request has an obvious next step and owner.</p></div></div>
          <div class="col-sm-6"><div class="value-card"><span class="value-num">4</span><h3>Role dashboards</h3><p>Each person gets a workspace built around their tasks.</p></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="section-head reveal"><p class="eyebrow justify-content-center">What happens behind the scenes</p><h2 class="section-title">Built on a real relational database.</h2><p class="section-lead">No fake frontend data. Every status, note, message, notification and expense is stored in MySQL with relationships and integrity constraints.</p></div>
    <div class="row g-4">
      <div class="col-md-4 reveal"><div class="value-card"><span class="value-num">01</span><h3>Request created</h3><p>The request, attachment, timeline entry, activity log and landlord notification are saved in one flow.</p></div></div>
      <div class="col-md-4 reveal"><div class="value-card"><span class="value-num">02</span><h3>Workflow updated</h3><p>Approval, assignment and status changes update the request, timeline, assignment record and notifications together.</p></div></div>
      <div class="col-md-4 reveal"><div class="value-card"><span class="value-num">03</span><h3>Evidence protected</h3><p>Uploaded issue and completion photos are checked and served through an authorised PHP endpoint, not a public folder.</p></div></div>
    </div>
  </div>
</section>

<section class="pb-5">
  <div class="container"><div class="cta-band reveal"><div class="row align-items-center g-4"><div class="col-lg-8"><p class="eyebrow eyebrow-light">Ready to try it?</p><h2>Open a demo account and follow the flow.</h2><p>No setup is needed to explore the demo. All four roles share the same sample database.</p></div><div class="col-lg-4 text-lg-end"><a href="<?= e(url('login.php')) ?>" class="btn btn-gold btn-lg">Go to login <i class="bi bi-arrow-up-right"></i></a></div></div></div></div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
