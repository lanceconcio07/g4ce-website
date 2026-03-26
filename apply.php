<?php include 'includes/header.php'; ?>

<section class="page-hero">
  <div class="container">
    <span class="hero-label">Join Our Team</span>
    <h1>Apply Now</h1>
    <p>Submit your application and we'll get back to you within 3–5 business days.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="split-form-layout">

      <!-- Left: Info -->
      <div class="split-form-info">
        <h2>Why Join G4CE?</h2>
        <p>Be part of a growing BPO company that values talent, growth, and excellence. We offer competitive salaries, HMO, and a great work culture.</p>

        <div class="split-info-items">
          <div class="split-info-item">
            <div class="split-info-icon">01</div>
            <div>
              <h4>Submit Application</h4>
              <p>Fill out the form and attach your resume. We review every application.</p>
            </div>
          </div>
          <div class="split-info-item">
            <div class="split-info-icon">02</div>
            <div>
              <h4>Initial Screening</h4>
              <p>Our HR team will reach out within 3–5 business days.</p>
            </div>
          </div>
          <div class="split-info-item">
            <div class="split-info-icon">03</div>
            <div>
              <h4>Interview & Offer</h4>
              <p>One-on-one interview followed by a job offer within 2 days.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Form -->
      <div class="split-form-wrap">
        <?php if (isset($_GET['success'])): ?>
          <div class="alert alert-success">Application submitted! We'll review it and reach out soon.</div>
        <?php elseif (isset($_GET['error'])): ?>
          <div class="alert alert-error">Something went wrong. Please try again.</div>
        <?php endif; ?>

        <form action="process/apply.php" method="POST" enctype="multipart/form-data" class="form">
          <div class="form-row">
            <div class="form-group">
              <label>First Name *</label>
              <input type="text" name="first_name" placeholder="Juan" required />
            </div>
            <div class="form-group">
              <label>Last Name *</label>
              <input type="text" name="last_name" placeholder="dela Cruz" required />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Email Address *</label>
              <input type="email" name="email" placeholder="juan@email.com" required />
            </div>
            <div class="form-group">
              <label>Phone Number *</label>
              <input type="tel" name="phone" placeholder="+63 912 345 6789" required />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Position Applying For *</label>
              <select name="position" required>
                <option value="">-- Select Position --</option>
                <option value="Customer Service Representative">Customer Service Representative</option>
                <option value="Technical Support Specialist">Technical Support Specialist</option>
                <option value="Data Entry Specialist">Data Entry Specialist</option>
                <option value="Digital Marketing Associate">Digital Marketing Associate</option>
              </select>
            </div>
            <div class="form-group">
              <label>Years of Experience *</label>
              <select name="experience" required>
                <option value="">-- Select --</option>
                <option value="No experience (Fresh Graduate)">No experience (Fresh Graduate)</option>
                <option value="Less than 1 year">Less than 1 year</option>
                <option value="1-2 years">1-2 years</option>
                <option value="3-5 years">3-5 years</option>
                <option value="5+ years">5+ years</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label>Upload Resume (PDF/DOC, max 5MB) *</label>
            <div class="file-upload-wrap" id="resumeWrap">
              <input type="file" name="resume" id="resumeInput" accept=".pdf,.doc,.docx" required
                onchange="updateFileLabel(this)" />
              <div class="file-upload-label">
                <div class="file-upload-icon">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                  </svg>
                </div>
                <div class="file-upload-text">
                  <div class="file-upload-title" id="fileLabel">Choose your resume</div>
                  <div class="file-upload-sub">PDF, DOC, DOCX — max 5MB</div>
                </div>
                <span class="file-upload-btn">Browse</span>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label>Cover Letter / Message</label>
            <textarea name="cover_letter" rows="5" placeholder="Tell us why you want to join G4CE BPO Services..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-full">Submit Application</button>
        </form>
      </div>

    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>

<script>
function updateFileLabel(input) {
  const label = document.getElementById('fileLabel');
  const wrap  = document.getElementById('resumeWrap');
  if (input.files && input.files[0]) {
    label.textContent = input.files[0].name;
    wrap.classList.add('has-file');
  } else {
    label.textContent = 'Choose your resume';
    wrap.classList.remove('has-file');
  }
}
</script>
