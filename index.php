<?php include 'includes/header.php'; ?>

<!-- Hero -->
<section class="hero hero-bg">
  <div class="hero-grid"></div>

  <!-- Background Slideshow -->
  <div class="hero-slide-bg active" style="background-image: url('images/agent1.jpg')"></div>
  <div class="hero-slide-bg" style="background-image: url('images/agent2.webp')"></div>
  <div class="hero-slide-bg" style="background-image: url('images/agent3.jpg')"></div>

  <!-- Overlay -->
  <div class="hero-overlay"></div>

  <!-- Content -->
  <div class="hero-content">
    <span class="hero-label">Business Process Outsourcing</span>
    <h1>Smarter Operations.<br><span class="highlight">Better Results.</span></h1>
    <p>G4CE delivers end-to-end outsourcing solutions that help businesses scale efficiently and reduce operational costs.</p>
    <div class="hero-btns">
      <a href="booking.php" class="btn btn-primary">Book a Consultation</a>
      <a href="services.php" class="btn btn-outline">Our Services</a>
    </div>
    <!-- Dots -->
    <div class="slide-dots">
      <span class="dot active" onclick="goToSlide(0)"></span>
      <span class="dot" onclick="goToSlide(1)"></span>
      <span class="dot" onclick="goToSlide(2)"></span>
    </div>
  </div>
</section>

<script>
  let currentSlide = 0;
  const bgs  = document.querySelectorAll('.hero-slide-bg');
  const dots = document.querySelectorAll('.dot');

  function goToSlide(n) {
    bgs[currentSlide].classList.remove('active');
    dots[currentSlide].classList.remove('active');
    currentSlide = n;
    bgs[currentSlide].classList.add('active');
    dots[currentSlide].classList.add('active');
  }

  setInterval(() => goToSlide((currentSlide + 1) % bgs.length), 4500);
</script>

<!-- Stats Cards -->
<section class="stats-cards-section">
  <div class="container">
    <div class="stats-cards">
      <div class="stats-card">
        <div class="stats-card-num">10<span>+</span></div>
        <div class="stats-card-label">Years of Experience</div>
      </div>
      <div class="stats-card">
        <div class="stats-card-num">500<span>+</span></div>
        <div class="stats-card-label">Clients Served</div>
      </div>
      <div class="stats-card">
        <div class="stats-card-num">60<span>%</span></div>
        <div class="stats-card-label">Cost Reduction</div>
      </div>
      <div class="stats-card">
        <div class="stats-card-num">24<span>/7</span></div>
        <div class="stats-card-label">Support Available</div>
      </div>
    </div>
  </div>
</section>

<!-- Services -->
<section class="section">
  <div class="container">
    <span class="section-label">What We Do</span>
    <h2 class="section-title">Our Services</h2>
    <p class="section-sub">Comprehensive outsourcing solutions designed for modern businesses of all sizes.</p>
    <div class="cards">
      <div class="card">
        <span class="card-num">01</span>
        <h3>Customer Support</h3>
        <p>24/7 inbound and outbound call center services tailored to your brand voice.</p>
      </div>
      <div class="card">
        <span class="card-num">02</span>
        <h3>IT & Tech Support</h3>
        <p>Level 1–3 technical support with certified professionals handling your clients.</p>
      </div>
      <div class="card">
        <span class="card-num">03</span>
        <h3>Data Processing</h3>
        <p>Accurate and fast data management solutions for businesses of any scale.</p>
      </div>
      <div class="card">
        <span class="card-num">04</span>
        <h3>Back Office Support</h3>
        <p>HR, payroll, accounting, and administrative outsourcing done right.</p>
      </div>
      <div class="card">
        <span class="card-num">05</span>
        <h3>Digital Marketing</h3>
        <p>SEO, social media management, and content creation for your brand.</p>
      </div>
      <div class="card">
        <span class="card-num">06</span>
        <h3>E-commerce Support</h3>
        <p>Order management, product listing, and customer service for online stores.</p>
      </div>
    </div>
  </div>
</section>

<!-- How It Works -->
<section class="section bg-light">
  <div class="container">
    <span class="section-label">The Process</span>
    <h2 class="section-title">How It Works</h2>
    <p class="section-sub">Getting started with G4CE is simple. We handle everything from onboarding to delivery.</p>
    <div class="process-steps">
      <div class="process-step">
        <div class="step-num">01</div>
        <div class="step-line"></div>
        <h4>Book a Consultation</h4>
        <p>Schedule a free call with our team to discuss your business needs and goals.</p>
      </div>
      <div class="process-step">
        <div class="step-num">02</div>
        <div class="step-line"></div>
        <h4>Custom Proposal</h4>
        <p>We craft a tailored outsourcing plan that fits your budget and requirements.</p>
      </div>
      <div class="process-step">
        <div class="step-num">03</div>
        <div class="step-line"></div>
        <h4>Team Onboarding</h4>
        <p>Your dedicated team is trained, briefed, and ready to represent your brand.</p>
      </div>
      <div class="process-step">
        <div class="step-num">04</div>
        <div class="step-line"></div>
        <h4>Go Live & Scale</h4>
        <p>We launch operations and continuously optimize for performance and growth.</p>
      </div>
    </div>
  </div>
</section>

<!-- Why Us -->
<section class="section">
  <div class="container">
    <span class="section-label">Why G4CE</span>
    <h2 class="section-title">Built for Growth</h2>
    <p class="section-sub">We combine expertise, technology, and dedication to deliver results that matter.</p>
    <div class="features">
      <div class="feature">
        <span class="feature-tag">01</span>
        <h4>Experienced Team</h4>
        <p>Over 10 years of BPO industry experience across multiple verticals.</p>
      </div>
      <div class="feature">
        <span class="feature-tag">02</span>
        <h4>Cost Effective</h4>
        <p>Save up to 60% on operational costs without sacrificing quality.</p>
      </div>
      <div class="feature">
        <span class="feature-tag">03</span>
        <h4>Scalable Solutions</h4>
        <p>Grow your team on demand as your business expands.</p>
      </div>
      <div class="feature">
        <span class="feature-tag">04</span>
        <h4>Data Security</h4>
        <p>ISO-certified processes and strict data privacy compliance standards.</p>
      </div>
    </div>
  </div>
</section>

<!-- Testimonials -->
<section class="section bg-light">
  <div class="container">
    <span class="section-label">Client Stories</span>
    <h2 class="section-title">What Our Clients Say</h2>
    <p class="section-sub">Trusted by businesses across industries worldwide.</p>
    <div class="testimonials">
      <div class="testimonial-card">
        <div class="testimonial-quote">"G4CE transformed our customer support operations. Response times dropped by 40% within the first month."</div>
        <div class="testimonial-author">
          <div class="author-avatar">JR</div>
          <div>
            <div class="author-name">James Rodriguez</div>
            <div class="author-role">CEO, TechFlow Inc.</div>
          </div>
        </div>
      </div>
      <div class="testimonial-card">
        <div class="testimonial-quote">"The back office team at G4CE handles everything seamlessly. It's like having an in-house team at a fraction of the cost."</div>
        <div class="testimonial-author">
          <div class="author-avatar">SM</div>
          <div>
            <div class="author-name">Sarah Mitchell</div>
            <div class="author-role">COO, Retail Dynamics</div>
          </div>
        </div>
      </div>
      <div class="testimonial-card">
        <div class="testimonial-quote">"Professional, reliable, and always available. G4CE has been a game-changer for our e-commerce operations."</div>
        <div class="testimonial-author">
          <div class="author-avatar">DL</div>
          <div>
            <div class="author-name">David Lim</div>
            <div class="author-role">Founder, ShopEase PH</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="section">
  <div class="container">
    <span class="section-label">FAQ</span>
    <h2 class="section-title">Frequently Asked Questions</h2>
    <p class="section-sub">Everything you need to know before getting started.</p>
    <div class="faq-list">
      <div class="faq-item">
        <button class="faq-question" onclick="toggleFaq(this)">
          How quickly can G4CE set up my team?
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-answer">
          <p>Most teams are fully onboarded and operational within 2–4 weeks depending on the complexity of your requirements and the size of the team needed.</p>
        </div>
      </div>
      <div class="faq-item">
        <button class="faq-question" onclick="toggleFaq(this)">
          What industries do you serve?
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-answer">
          <p>We serve a wide range of industries including e-commerce, healthcare, finance, real estate, technology, and retail. Our teams are trained to adapt to your specific industry needs.</p>
        </div>
      </div>
      <div class="faq-item">
        <button class="faq-question" onclick="toggleFaq(this)">
          Is there a minimum contract period?
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-answer">
          <p>We offer flexible contract terms starting from 3 months. We also offer month-to-month arrangements for smaller engagements.</p>
        </div>
      </div>
      <div class="faq-item">
        <button class="faq-question" onclick="toggleFaq(this)">
          How do you ensure data security?
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-answer">
          <p>We follow ISO-certified data security protocols, use encrypted communication channels, and require all staff to sign strict NDAs. Regular audits are conducted to maintain compliance.</p>
        </div>
      </div>
      <div class="faq-item">
        <button class="faq-question" onclick="toggleFaq(this)">
          Can I scale my team up or down?
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-answer">
          <p>Absolutely. Our solutions are fully scalable. You can add or reduce headcount with as little as 2 weeks notice, giving you full flexibility to match your business demands.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <div class="container">
    <h2>Ready to <span class="highlight">Get Started?</span></h2>
    <p>Book a free consultation or join our growing team today.</p>
    <div class="hero-btns">
      <a href="booking.php" class="btn btn-primary">Book a Consultation</a>
      <a href="careers.php" class="btn btn-outline">View Careers</a>
    </div>
  </div>
</section>

<script>
function toggleFaq(btn) {
  const item = btn.parentElement;
  const isOpen = item.classList.contains('open');
  document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
  if (!isOpen) item.classList.add('open');
}
</script>

<?php include 'includes/footer.php'; ?>
