<?php include 'includes/header.php'; ?>

<section class="page-hero">
  <div class="container">
    <span class="hero-label">Get Started</span>
    <h1>Create an Account</h1>
    <p>Register to book consultations and track your requests.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="form-wrapper" style="max-width:520px;">

      <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
          <?= $_GET['error'] === 'exists' ? 'Email already registered.' : 'Something went wrong. Try again.' ?>
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">Account created! You can now <a href="#" id="openLoginModal" style="color:inherit;font-weight:700;">login here</a>.</div>
      <?php endif; ?>

      <div class="modal-header" style="margin-bottom:28px;">
        <h3>New Client Account</h3>
        <p>Fill in your details to get started.</p>
      </div>

      <form action="process/register.php" method="POST" class="form">
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="name" placeholder="Juan dela Cruz" required />
        </div>
        <div class="form-group">
          <label>Email Address *</label>
          <input type="email" name="email" placeholder="juan@email.com" required />
        </div>
        <div class="form-group">
          <label>Phone Number *</label>
          <input type="tel" name="phone" placeholder="+63 912 345 6789" required />
        </div>
        <div class="form-group">
          <label>Password *</label>
          <input type="password" name="password" placeholder="Min. 8 characters" required minlength="8" />
        </div>
        <div class="form-group">
          <label>Confirm Password *</label>
          <input type="password" name="confirm_password" placeholder="Repeat password" required minlength="8" />
        </div>
        <button type="submit" class="btn btn-primary btn-full">Create Account</button>
        <p class="modal-footer-text" style="text-align:center;margin-top:16px;">Already have an account? <a href="index.php" id="openLoginModal">Login here</a></p>
      </form>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
