<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?login_error=1');
    exit;
}
include 'includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <span class="hero-label">Let's Talk</span>
    <h1>Book a Consultation</h1>
    <p>Fill out the form below and our team will get back to you within 24 hours.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="split-form-layout">

      <!-- Left: Info -->
      <div class="split-form-info">
        <h2>What to Expect</h2>
        <p>Our consultation is completely free. A G4CE specialist will reach out to understand your business needs and recommend the best outsourcing solution for you.</p>

        <div class="split-info-items">
          <div class="split-info-item">
            <div class="split-info-icon">01</div>
            <div>
              <h4>Free Consultation</h4>
              <p>No commitment required. We'll discuss your needs and goals.</p>
            </div>
          </div>
          <div class="split-info-item">
            <div class="split-info-icon">02</div>
            <div>
              <h4>Custom Proposal</h4>
              <p>We'll prepare a tailored plan that fits your budget.</p>
            </div>
          </div>
          <div class="split-info-item">
            <div class="split-info-icon">03</div>
            <div>
              <h4>Quick Response</h4>
              <p>Our team will contact you within 24 hours of your booking.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Form -->
      <div class="split-form-wrap">
        <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
          <div class="alert alert-success">Your booking has been submitted! We'll contact you shortly.</div>
        <?php elseif (isset($_GET['error'])): ?>
          <div class="alert alert-error">Something went wrong. Please try again.</div>
        <?php endif; ?>

        <form action="process/book.php" method="POST" class="form">
          <div class="form-row">
            <div class="form-group">
              <label>Full Name *</label>
              <input type="text" name="full_name" placeholder="Juan dela Cruz" required
                value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>" />
            </div>
            <div class="form-group">
              <label>Company Name *</label>
              <input type="text" name="company" placeholder="Your Company Inc." required />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Email Address *</label>
              <input type="email" name="email" placeholder="you@company.com" required
                value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>" />
            </div>
            <div class="form-group">
              <label>Phone Number *</label>
              <input type="tel" name="phone" placeholder="+63 912 345 6789" required />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Service Interested In *</label>
              <select name="service" required>
                <option value="">-- Select a Service --</option>
                <option value="Customer Support">Customer Support</option>
                <option value="IT & Tech Support">IT & Tech Support</option>
                <option value="Data Entry & Processing">Data Entry & Processing</option>
                <option value="Back Office Support">Back Office Support</option>
                <option value="Digital Marketing">Digital Marketing</option>
                <option value="E-commerce Support">E-commerce Support</option>
              </select>
            </div>
            <div class="form-group">
              <label>Preferred Date *</label>
              <input type="date" name="preferred_date" required min="<?= date('Y-m-d') ?>" />
            </div>
          </div>
          <div class="form-group">
            <label>Preferred Time *</label>
            <select name="preferred_time" required>
              <option value="">-- Select Time Slot --</option>
              <option value="9:00 AM">9:00 AM</option>
              <option value="10:00 AM">10:00 AM</option>
              <option value="11:00 AM">11:00 AM</option>
              <option value="1:00 PM">1:00 PM</option>
              <option value="2:00 PM">2:00 PM</option>
              <option value="3:00 PM">3:00 PM</option>
              <option value="4:00 PM">4:00 PM</option>
            </select>
          </div>
          <div class="form-group">
            <label>Additional Message</label>
            <textarea name="message" rows="4" placeholder="Tell us more about your needs..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-full">Submit Booking</button>
        </form>
      </div>

    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
