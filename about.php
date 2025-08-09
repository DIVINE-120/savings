<?php include 'includes/header.php'; ?>

<style>
  .about-header {
    background: url('assets/images/uu.jpg') center center / cover no-repeat;
    height: 200px;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    text-shadow: 1px 1px 6px rgba(0,0,0,0.7);
    position: relative;
  }

  .about-header::after {
    content: "";
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.4); /* dark overlay */
    border-radius: 0;
  }

  .about-header h1 {
    font-weight: 700;
    font-size: 3rem;
    position: relative;
    z-index: 1;
  }

  .info-card {
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border-radius: 12px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
  }

  .info-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
  }

  .info-card img {
    border-top-left-radius: 12px;
    border-top-right-radius: 12px;
    height: 220px;
    object-fit: cover;
  }
</style>

<!-- Header Section -->
<div class="about-header mb-5">
  <h1>About Us</h1>
</div>

<!-- About Content Section -->
<div class="container mb-5">
  <div class="row g-4">
    <!-- Card 1 -->
    <div class="col-md-6 col-lg-3">
      <div class="card info-card">
        <img src="assets/images/technology.PNG" alt="Mission" class="card-img-top" />
        <div class="card-body">
          <h5 class="card-title">Our Mission</h5>
          <p class="card-text">
            To empower members with a secure and transparent platform for managing contributions, savings, and loans efficiently.
          </p>
        </div>
      </div>
    </div>

    <!-- Card 2 -->
    <div class="col-md-6 col-lg-3">
      <div class="card info-card">
        <img src="assets/images/our.JPEG" alt="Technology" class="card-img-top" />
        <div class="card-body">
          <h5 class="card-title">Our Technology</h5>
          <p class="card-text">
            Utilizing the latest web technologies, our system ensures ease of use, security, and reliability for all users.
          </p>
        </div>
      </div>
    </div>

    <!-- Card 3 -->
    <div class="col-md-6 col-lg-3">
      <div class="card info-card">
        <img src="assets/images/ddddd.jpg" alt="Community" class="card-img-top" />
        <div class="card-body">
          <h5 class="card-title">Our Community</h5>
          <p class="card-text">
            Building a strong community focused on financial discipline, trust, and mutual support for sustainable growth.
          </p>
        </div>
      </div>
    </div>

    <!-- Card 4 - Vision -->
    <div class="col-md-6 col-lg-3">
      <div class="card info-card">
        <img src="assets/images/pic.PNG" alt="Vision" class="card-img-top" />
        <div class="card-body">
          <h5 class="card-title">Our Vision</h5>
          <p class="card-text">
            To be the leading platform that empowers communities to achieve financial freedom and sustainable growth through innovative digital solutions.
          </p>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
