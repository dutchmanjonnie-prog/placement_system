<?php
require 'config.php';
$n = function ($sql) use ($pdo) { return (int)$pdo->query($sql)->fetchColumn(); };
$opps     = $n('SELECT COUNT(*) FROM opportunities');
$students = $n('SELECT COUNT(*) FROM students');
$placed   = $n("SELECT COUNT(*) FROM applications WHERE status = 'approved'");
$userRole = $_SESSION['role'] ?? null;
$title = 'Home';
include 'header.php';
?>

<section class="home-hero fade-up">
  <img src="images/logo.jpg" alt="Acacia College logo" class="hero-logo">
  <div class="hero-text">
    <p class="eyebrow">Acacia College, Kitui County</p>
    <h1>Find your attachment. Launch your career.</h1>
    <p class="lead">Students discover placements, companies find fresh talent, and the college tracks every step in one place.</p>
    <div class="hero-buttons">
      <?php if ($userRole): ?>
        <a class="btn btn-light" href="<?= $userRole === 'admin' ? 'admin.php' : ($userRole === 'company' ? 'company.php' : 'student.php') ?>">Go to my dashboard</a>
      <?php else: ?>
        <a class="btn btn-light" href="register.php">Get started</a>
        <a class="btn btn-outline" href="login.php">Log in</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="stats fade-up delay-1">
  <div class="stat"><span class="number" data-count="<?= $opps ?>">0</span><span class="label">Opportunities posted</span></div>
  <div class="stat"><span class="number" data-count="<?= $students ?>">0</span><span class="label">Students registered</span></div>
  <div class="stat"><span class="number" data-count="<?= $placed ?>">0</span><span class="label">Students placed</span></div>
</section>

<h2 class="section-title fade-up delay-2">Built for everyone in the process</h2>
<section class="features fade-up delay-2">
  <div class="feature"><div class="icon">🎓</div><h3>Students</h3><p>Browse opportunities, apply in minutes and follow your application status.</p></div>
  <div class="feature"><div class="icon">🏢</div><h3>Companies</h3><p>Post attachment and internship slots and review applicants easily.</p></div>
  <div class="feature"><div class="icon">🛡️</div><h3>College admin</h3><p>Verify accounts, approve placements and generate reports.</p></div>
</section>

<h2 class="section-title fade-up delay-3">How it works</h2>
<section class="steps fade-up delay-3">
  <div class="step"><span>1</span><p>Create your student or company account</p></div>
  <div class="step"><span>2</span><p>The college verifies your account</p></div>
  <div class="step"><span>3</span><p>Apply for or post opportunities</p></div>
  <div class="step"><span>4</span><p>Get approved and start your placement</p></div>
</section>

<?php if (!$userRole): ?>
<section class="cta fade-up">
  <h2>Ready for your next step?</h2>
  <a class="btn btn-light" href="register.php">Register now</a>
</section>
<?php endif; ?>

<script>
document.querySelectorAll('[data-count]').forEach(function (el) {
  var target = parseInt(el.dataset.count, 10) || 0, current = 0;
  var step = Math.max(1, Math.ceil(target / 40));
  var timer = setInterval(function () {
    current = Math.min(target, current + step);
    el.textContent = current;
    if (current >= target) clearInterval(timer);
  }, 30);
});
</script>

<?php include 'footer.php'; ?>