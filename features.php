<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Features · FixFlow';
$metaDescription = 'Explore FixFlow features: AI triage, property management, maintenance workflow, messaging, analytics and security.';
$activePage = 'features';
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <ol class="breadcrumb-ff"><li><a href="<?= e(url('index.php')) ?>">Home</a></li><li><i class="bi bi-chevron-right"></i></li><li class="current">Features</li></ol>
    <p class="eyebrow">Product capabilities</p>
    <h1>Every tool your properties need, in one thoughtful place.</h1>
    <p>FixFlow connects the people, decisions and records that keep a property running well. Explore what each part of the platform does.</p>
    <div class="hero-actions mt-4">
      <a href="<?= e(url('register.php')) ?>" class="btn btn-brand">Create an account <i class="bi bi-arrow-up-right"></i></a>
      <a href="<?= e(url('how-it-works.php')) ?>" class="btn btn-outline-brand">See how it works</a>
    </div>
  </div>
</section>

<section class="section-pad-sm">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-6 col-lg-4"><div class="feature-card h-100"><div class="feature-icon"><i class="bi bi-stars"></i></div><h3>Smart AI triage</h3><p>Category, priority, plain-language summaries and safety warnings from a tenant’s own words.</p></div></div>
      <div class="col-md-6 col-lg-4"><div class="feature-card h-100"><div class="feature-icon navy"><i class="bi bi-buildings"></i></div><h3>Property portfolio</h3><p>Properties, units, tenants and full maintenance histories organised in one place.</p></div></div>
      <div class="col-md-6 col-lg-4"><div class="feature-card h-100"><div class="feature-icon gold"><i class="bi bi-kanban"></i></div><h3>Maintenance workflow</h3><p>Approval, rejection reasons, technician assignment, status updates and completion evidence.</p></div></div>
      <div class="col-md-6 col-lg-4"><div class="feature-card h-100"><div class="feature-icon terra"><i class="bi bi-chat-dots"></i></div><h3>Secure messaging</h3><p>Request-linked conversations with read status and strict participant checks.</p></div></div>
      <div class="col-md-6 col-lg-4"><div class="feature-card h-100"><div class="feature-icon navy"><i class="bi bi-bar-chart-line"></i></div><h3>Analytics &amp; reports</h3><p>Live charts for trends, categories, status and spending, plus CSV report exports.</p></div></div>
      <div class="col-md-6 col-lg-4"><div class="feature-card h-100"><div class="feature-icon"><i class="bi bi-bell"></i></div><h3>Notifications</h3><p>In-app alerts and optional SMTP email for every important hand-off in the workflow.</p></div></div>
    </div>
  </div>
</section>

<section class="section-pad" style="background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div class="feature-row row align-items-center g-5 reveal" id="ai">
      <div class="col-lg-6">
        <p class="eyebrow">AI maintenance assistant</p>
        <h2>Clear requests from the very first message.</h2>
        <p>Tenants do not always know whether a problem is plumbing or structural. FixFlow reads the description and helps everyone start on the same page.</p>
        <div class="mini-feature"><i class="bi bi-tag"></i><div><strong>Smart categorisation</strong><span>“Water is leaking under the kitchen sink” becomes Plumbing in one click.</span></div></div>
        <div class="mini-feature"><i class="bi bi-exclamation-triangle"></i><div><strong>Priority recommendation</strong><span>Sparking sockets, gas smells and flooding are flagged as urgent with a safety warning.</span></div></div>
        <div class="mini-feature"><i class="bi bi-pencil-square"></i><div><strong>Description assistant</strong><span>Short notes such as “Pipe problem kitchen water” become clear, useful repair descriptions.</span></div></div>
        <div class="mini-feature"><i class="bi bi-card-text"></i><div><strong>Request summaries</strong><span>Landlords and technicians get a concise brief before they open the job.</span></div></div>
        <div class="notice-demo mt-4"><i class="bi bi-info-circle"></i> <strong>Honest AI:</strong> add an OpenAI-compatible API key on the server for live AI. With no key, the built-in rule engine runs in clear <strong>demo mode</strong>.</div>
      </div>
      <div class="col-lg-6">
        <div class="ai-panel">
          <div class="ai-panel-head"><strong><i class="bi bi-stars"></i> AI triage preview</strong><span class="ai-mode-badge"><i class="bi bi-cpu"></i> Demo mode</span></div>
          <p class="ai-help">Example input from a tenant</p>
          <div class="ai-result-card mb-3">“There are sparks coming from an electrical socket in the living room and it smells faintly burnt.”</div>
          <div class="ai-result-card">
            <div class="ai-result-row"><span class="status-pill submitted"><i class="bi bi-tag"></i> Electrical</span><span class="priority-pill urgent">Urgent priority</span></div>
            <div class="ai-safety"><i class="bi bi-exclamation-triangle-fill"></i><span><strong>Safety warning:</strong> Keep away from the outlet. Do not touch damaged wiring. Call local emergency services if there is smoke, fire or a gas smell.</span></div>
            <div class="ai-summary-text"><strong>Suggested summary</strong><br>Living room electrical socket sparks when used and smells burnt. Keep the circuit off until a technician inspects it.</div>
          </div>
        </div>
      </div>
    </div>

    <div class="feature-row row align-items-center g-5 reveal" id="properties">
      <div class="col-lg-6 order-lg-2">
        <p class="eyebrow">Property management</p>
        <h2>A tidy home for every property record.</h2>
        <p>Add properties with photography, addresses, types and descriptions. Create units, assign tenants and open a complete maintenance history for each building.</p>
        <div class="mini-feature"><i class="bi bi-images"></i><div><strong>Property profiles</strong><span>Images, descriptions and unit counts in one polished record.</span></div></div>
        <div class="mini-feature"><i class="bi bi-door-open"></i><div><strong>Unit and tenant assignment</strong><span>Assign registered tenants to units and notify them automatically.</span></div></div>
        <div class="mini-feature"><i class="bi bi-clock-history"></i><div><strong>Maintenance history</strong><span>See every request and expense linked to a property.</span></div></div>
      </div>
      <div class="col-lg-6 order-lg-1"><div class="feature-row-img"><img src="<?= e(asset('assets/images/property-apartment.jpg')) ?>" alt="Premium apartment building exterior" loading="lazy"></div></div>
    </div>

    <div class="feature-row row align-items-center g-5 reveal" id="workflow">
      <div class="col-lg-6">
        <p class="eyebrow">Maintenance workflow</p>
        <h2>A status everyone can trust.</h2>
        <p>Seven clear statuses — Submitted, Under Review, Approved, Assigned, In Progress, Completed and Rejected — move a request from report to resolution with a full timeline.</p>
        <div class="mini-feature"><i class="bi bi-check2-circle"></i><div><strong>Approve or reject with context</strong><span>Rejection reasons are stored and shown to the tenant.</span></div></div>
        <div class="mini-feature"><i class="bi bi-person-check"></i><div><strong>Assign the right technician</strong><span>Technicians only see jobs assigned to them, with tenant contact details.</span></div></div>
        <div class="mini-feature"><i class="bi bi-camera"></i><div><strong>Before-and-after evidence</strong><span>Photos are validated, stored securely and visible only to request participants.</span></div></div>
      </div>
      <div class="col-lg-6"><div class="feature-row-img"><img src="<?= e(asset('assets/images/demo-repair.jpg')) ?>" alt="Technician completing a repair under a kitchen sink" loading="lazy"></div></div>
    </div>

    <div class="feature-row row align-items-center g-5 reveal" id="communication">
      <div class="col-lg-6 order-lg-2">
        <p class="eyebrow">Communication</p>
        <h2>Conversations attached to the job, not lost in phones.</h2>
        <p>Every maintenance request has its own secure thread. Tenants can message their landlord, landlords can message technicians, and everyone can follow the same story.</p>
        <div class="mini-feature"><i class="bi bi-chat-square-text"></i><div><strong>Request-linked messages</strong><span>Open the thread from the request or from your inbox.</span></div></div>
        <div class="mini-feature"><i class="bi bi-check2-all"></i><div><strong>Read and unread states</strong><span>Unread counters appear in the sidebar, bell and conversation list.</span></div></div>
        <div class="mini-feature"><i class="bi bi-shield-lock"></i><div><strong>Participant-only access</strong><span>The backend refuses access to unrelated requests and conversations.</span></div></div>
      </div>
      <div class="col-lg-6 order-lg-1"><div class="feature-row-img"><img src="<?= e(asset('assets/images/property-interior.jpg')) ?>" alt="Calm modern apartment interior" loading="lazy"></div></div>
    </div>

    <div class="feature-row row align-items-center g-5 reveal" id="analytics">
      <div class="col-lg-6">
        <p class="eyebrow">Analytics and finance</p>
        <h2>Know where your maintenance money goes.</h2>
        <p>Record repair costs and vendor invoices against properties and requests. Charts use your live database to show requests by month, category, status, property and spend.</p>
        <div class="mini-feature"><i class="bi bi-pie-chart"></i><div><strong>Category and status breakdowns</strong><span>See which problems appear most and where requests get stuck.</span></div></div>
        <div class="mini-feature"><i class="bi bi-graph-up"></i><div><strong>Monthly spending trends</strong><span>Compare repair costs over the last six months.</span></div></div>
        <div class="mini-feature"><i class="bi bi-filetype-csv"></i><div><strong>Downloadable reports</strong><span>Export request and expense reports as CSV.</span></div></div>
      </div>
      <div class="col-lg-6"><div class="feature-row-img"><img src="<?= e(asset('assets/images/property-kitchen.jpg')) ?>" alt="Beautifully finished modern kitchen" loading="lazy"></div></div>
    </div>

    <div class="feature-row row align-items-center g-5 reveal" id="security">
      <div class="col-lg-6 order-lg-2">
        <p class="eyebrow">Security and trust</p>
        <h2>Protected on the server, not just on the screen.</h2>
        <p>FixFlow is built with the habits a commercial product needs. Permissions are checked again on every request, and sensitive files are served through an authorised media endpoint.</p>
        <div class="mini-feature"><i class="bi bi-database-lock"></i><div><strong>PDO prepared statements</strong><span>All user input is bound, never concatenated into SQL.</span></div></div>
        <div class="mini-feature"><i class="bi bi-key"></i><div><strong>Hashed passwords &amp; CSRF tokens</strong><span>Session cookies are HttpOnly and SameSite protected.</span></div></div>
        <div class="mini-feature"><i class="bi bi-file-earmark-lock"></i><div><strong>Validated image uploads</strong><span>MIME and image checks, 5 MB limit, random file names and access control.</span></div></div>
      </div>
      <div class="col-lg-6 order-lg-1">
        <div class="feature-row-img" style="aspect-ratio:16/10;background:linear-gradient(145deg,var(--emerald),#1e5143);display:grid;place-items:center;padding:34px;text-align:center">
          <div>
            <div class="feature-icon mx-auto" style="background:rgba(255,255,255,.12);color:var(--gold-light);width:64px;height:64px;font-size:1.6rem"><i class="bi bi-shield-check"></i></div>
            <h3 class="text-white" style="font-family:var(--font-serif);font-weight:500;font-size:1.8rem;margin-top:18px">Built to be trusted.</h3>
            <p class="mb-0" style="color:rgba(255,255,255,.7);max-width:360px;margin:0 auto">Role-based access, record-level authorisation and secure file handling across every workflow.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container"><div class="cta-band reveal"><div class="row align-items-center g-4"><div class="col-lg-8"><p class="eyebrow eyebrow-light">See it in action</p><h2>Try the complete workflow with a demo account.</h2><p>Follow one request from tenant report to technician completion using real database records.</p></div><div class="col-lg-4 text-lg-end"><a href="<?= e(url('login.php')) ?>" class="btn btn-gold btn-lg">Open demo login <i class="bi bi-arrow-up-right"></i></a></div></div></div></div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
