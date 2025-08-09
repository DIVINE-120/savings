<?php include 'includes/header.php'; ?>
<style>
.feature-card {
  padding: 40px;
  border-radius: 12px;
  background: #f9f9f9;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
  transition: all 0.3s ease;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  height: 100%;
  position: relative;
}

.feature-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
  background: #ffffff;
}

.read-more-btn {
  margin-top: auto;
  align-self: center;
  background: transparent;
  border: none;
  color: #0d6efd;
  cursor: pointer;
  font-weight: 600;
  text-decoration: underline;
  padding: 0;
}

.detailed-text {
  margin-top: 15px;
  display: none;
  color: #555;
  font-size: 0.9rem;
  text-align: left;
}
</style>

<!-- Hero Section -->
<section class="hero-section text-white text-center d-flex align-items-center" 
  style="background: url('assets/images/uu.jpg') center center / cover no-repeat; height: 100vh;">
  <div class="container bg-dark bg-opacity-50 p-5 rounded">
    <h1 class="display-4 fw-bold">Welcome to the Contribution and Loan Management System</h1>
    <p class="lead">Track your savings, request loans, and stay informed – all in one place.</p>
    <a href="register.php" class="btn btn-warning btn-lg mt-3">Join Us</a>
  </div>
</section>

<!-- Features -->
<section class="py-5">
  <div class="container">
    <h2 class="text-center mb-5">Why Choose Our Platform?</h2>
    
    <div class="row g-4">
      <div class="col-md-3 d-flex">
        <div class="feature-card flex-fill">
          <div class="text-center">
            <i class="bi bi-shield-lock display-4 text-primary mb-3"></i>
            <h4>Secure & Reliable</h4>
            <p>Your information is safely stored and accessible only by authorized members.</p>
            <button class="read-more-btn" onclick="toggleDetails(this)">Read More</button>
            <p class="detailed-text">
              We use advanced encryption and security protocols to ensure your data is always protected and only accessible by those with proper authorization.
            </p>
          </div>
        </div>
      </div>
      
      <div class="col-md-3 d-flex">
        <div class="feature-card flex-fill">
          <div class="text-center">
            <i class="bi bi-cash-coin display-4 text-success mb-3"></i>
            <h4>Transparent Finances</h4>
            <p>Track every contribution and loan in real time with full accountability.</p>
            <button class="read-more-btn" onclick="toggleDetails(this)">Read More</button>
            <p class="detailed-text">
              Our platform offers clear and detailed financial reports, so you can always know exactly how funds are managed and utilized within your group.
            </p>
          </div>
        </div>
      </div>
      
      <div class="col-md-3 d-flex">
        <div class="feature-card flex-fill">
          <div class="text-center">
            <i class="bi bi-chat-dots display-4 text-info mb-3"></i>
            <h4>Direct Support</h4>
            <p>Chat with group leaders and administrators anytime through the system.</p>
            <button class="read-more-btn" onclick="toggleDetails(this)">Read More</button>
            <p class="detailed-text">
              Our integrated messaging system allows you to easily communicate with support staff, ask questions, and get help quickly when needed.
            </p>
          </div>
        </div>
      </div>
      
      <div class="col-md-3 d-flex">
        <div class="feature-card flex-fill">
          <div class="text-center">
            <i class="bi bi-eye display-4 text-warning mb-3"></i>
            <h4>Our Vision</h4>
            <p>Empowering communities to achieve financial freedom through digital contribution tools.</p>
            <button class="read-more-btn" onclick="toggleDetails(this)">Read More</button>
            <p class="detailed-text">
              We envision a world where every member can easily save, contribute, and access loans to build a better financial future for themselves and their families.
            </p>
          </div>
        </div>
      </div>
    </div>
    
  </div>
</section>

<script>
function toggleDetails(button) {
  const detailText = button.nextElementSibling;
  if (detailText.style.display === "block") {
    detailText.style.display = "none";
    button.textContent = "Read More";
  } else {
    detailText.style.display = "block";
    button.textContent = "Read Less";
  }
}
</script>

<?php include 'includes/footer.php'; ?>
