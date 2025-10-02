<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>RecordX - Smart Lab Record System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
  <style>
    body {
      background: #000;
      color: #f1f5f9;
      font-family: 'Segoe UI', sans-serif;
    }
    html {
      scroll-behavior: smooth;
    }

    /* Hero */
    .hero {
      height: 100vh;
      background: linear-gradient(135deg, rgba(0,0,0,0.8), rgba(15,23,42,0.9)), url('assets/bg.jpg') center/cover no-repeat;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
    }
    .hero h1 {
      font-size: 3.2rem;
      font-weight: 700;
      background: linear-gradient(90deg, #06b6d4, #3b82f6, #9333ea);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      animation: fadeInDown 1.5s;
    }
    .hero p {
      font-size: 1.3rem;
      color: #e2e8f0;
      margin-bottom: 2rem;
      animation: fadeInUp 2s;
    }
    .btn-hero {
      background: linear-gradient(90deg, #38bdf8, #9333ea);
      color: #fff;
      font-weight: 600;
      border-radius: 0.8rem;
      padding: 0.9rem 2.2rem;
      transition: 0.3s;
      box-shadow: 0 0 12px rgba(56,189,248,0.6);
    }
    .btn-hero:hover {
      background: linear-gradient(90deg, #0ea5e9, #7e22ce);
      transform: scale(1.07);
      box-shadow: 0 0 20px rgba(147,51,234,0.8);
    }

    /* About Section */
    #about {
      background: linear-gradient(135deg, #0f172a, #111827);
    }
    .text-gradient {
      background: linear-gradient(90deg, #06b6d4, #3b82f6, #9333ea);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .glow-icon {
      text-shadow: 0 0 10px rgba(34,197,94,0.8);
    }

    /* Features */
    .feature-card {
      background: #111;
      border-radius: 1rem;
      padding: 2rem;
      transition: 0.3s;
      text-align: center;
      border: 1px solid rgba(255,255,255,0.05);
    }
    .feature-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 0 25px rgba(56,189,248,0.6);
    }

    /* Steps */
    .step {
      text-align: center;
      padding: 2rem;
    }
    .step i {
      font-size: 2.8rem;
      color: #38bdf8;
      margin-bottom: 1rem;
      text-shadow: 0 0 15px rgba(56,189,248,0.8);
    }

    /* Quote */
    #quote {
      background: #111;
      padding: 4rem 0;
      text-align: center;
    }
    #quote p {
      font-size: 1.4rem;
      font-style: italic;
      color: #e2e8f0;
    }

    /* Contact */
    #contact {
      background: #000;
      padding: 4rem 0;
    }
    .contact-card {
      background: #111;
      border-radius: 1rem;
      padding: 2rem;
      transition: 0.3s;
      text-align: center;
      border: 1px solid rgba(255,255,255,0.05);
    }
    .contact-card:hover {
      box-shadow: 0 0 20px rgba(147,51,234,0.6);
      transform: translateY(-6px);
    }
    .contact-card i {
      font-size: 3rem;
      color: #38bdf8;
      margin-bottom: 1rem;
      text-shadow: 0 0 15px rgba(59,130,246,0.8);
    }
    .contact-text {
      color: #ccc;
      margin-top: 1rem;
      font-style: italic;
    }
  </style>
</head>
<body>

<!-- Hero Section -->
<section class="hero">
  <div id="particles-bg"></div>
  <div class="container text-center hero-content">
    <h1 class="glow-text">
      Welcome to <span class="brand">RecordX</span>
    </h1>
    <p id="typed-text"></p>
    <a href="login_role.php" 
       class="btn btn-hero animate__animated animate__pulse animate__infinite">
       Login
    </a>

    <!-- Lottie Animation (Record book style) -->
    <lottie-player src="https://assets2.lottiefiles.com/packages/lf20_qp1q7mct.json"  
                   background="transparent"  
                   speed="1"  
                   style="width: 280px; height: 280px; margin: 40px auto;"  
                   loop  
                   autoplay>
    </lottie-player>
  </div>
</section>

<!-- Scripts -->
<script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script>
<script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/typed.js@2.0.12"></script>

<style>
  .hero {
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    text-align: center;
    position: relative;
    background: #000;
    overflow: hidden;
  }

  #particles-bg {
    position: absolute;
    width: 100%;
    height: 100%;
    top: 0; left: 0;
    z-index: 0;
  }

  .hero-content {
    position: relative;
    z-index: 2;
  }

  .glow-text {
    font-size: 3.5rem;
    font-weight: 700;
    color: #ffffffff;
    text-shadow: 0 0 15px rgba(59,130,246,0.8), 0 0 25px rgba(147,51,234,0.8);
  }

  .brand {
    background: linear-gradient(90deg, #06b6d4, #3b82f6, #9333ea);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  #typed-text {
    font-size: 1.3rem;
    color: #e2e8f0;
    margin-bottom: 2rem;
    min-height: 40px;
  }
  .footer-text {
  color: #38bdf8; /* sky blue */
  font-weight: 500;
  text-shadow: 0 0 8px rgba(56,189,248,0.7);
}

</style>

<script>
/* Particles background */
particlesJS("particles-bg", {
  "particles": {
    "number": { "value": 70 },
    "size": { "value": 2 },
    "move": { "speed": 1 },
    "color": { "value": "#38bdf8" },
    "line_linked": { "enable": true, "color": "#9333ea" }
  }
});

/* Typed.js effect */
var typed = new Typed("#typed-text", {
  strings: [
    "Your Smart Lab Record Management System",
    "Submit Assignments with Ease ",
    "Download Verified PDFs Anytime ",
    "Stay Updated with Real-Time Feedback "
  ],
  typeSpeed: 70,
  backSpeed: 30,
  backDelay: 1500,
  loop: true
});
</script>


<!-- About -->
<section id="about" class="py-5">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-md-6 text-center animate__animated animate__fadeInLeft">
        <img src="assets/about.png" alt="About RecordX" 
             class="img-fluid rounded-4 shadow-lg"
             style="max-height: 350px; object-fit: contain;">
      </div>
      <div class="col-md-6 animate__animated animate__fadeInRight">
        <h2 class="fw-bold mb-4 text-gradient">Why <span class="text-primary">RecordX</span>?</h2>
        <p class="lead text-light">
          <strong>RecordX</strong> is your  
          <span class="text-primary fw-semibold">digital lab partner</span> – simplifying assignment & record management.
        </p>
        <ul class="list-unstyled mt-4">
          <li class="mb-3"><i class="bi bi-check2-circle me-2 text-success glow-icon"></i> Easy assignment upload & tracking</li>
          <li class="mb-3"><i class="bi bi-check2-circle me-2 text-success glow-icon"></i> Real-time faculty feedback & status</li>
          <li class="mb-3"><i class="bi bi-check2-circle me-2 text-success glow-icon"></i> Download verified PDFs anytime</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- Features -->
<section id="features" class="py-5 bg-black">
  <div class="container text-center">
    <h2 class="fw-bold mb-5 text-gradient">Features</h2>
    <div class="row g-4">
      <div class="col-md-4 animate__animated animate__fadeInUp">
        <div class="feature-card">
          <i class="bi bi-upload fs-1 text-info"></i>
          <h5 class="mt-3">Assignment Management</h5>
          <p>Upload & track your assignments with ease.</p>
        </div>
      </div>
      <div class="col-md-4 animate__animated animate__fadeInUp animate__delay-1s">
        <div class="feature-card">
          <i class="bi bi-file-earmark-pdf fs-1 text-danger"></i>
          <h5 class="mt-3">PDF Generation</h5>
          <p>Download answers as verified PDFs anytime.</p>
        </div>
      </div>
      <div class="col-md-4 animate__animated animate__fadeInUp animate__delay-2s">
        <div class="feature-card">
          <i class="bi bi-bell fs-1 text-warning"></i>
          <h5 class="mt-3">Notifications</h5>
          <p>Stay updated with real-time alerts.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- How It Works -->
<section id="steps" class="py-5" style="background:#0f0f0f;">
  <div class="container text-center">
    <h2 class="fw-bold mb-5 text-gradient">How It Works</h2>
    <div class="row g-4">
      <div class="col-md-4 step animate__animated animate__fadeInUp">
        <i class="bi bi-person-check"></i>
        <h5>1. Login / Select Course</h5>
      </div>
      <div class="col-md-4 step animate__animated animate__fadeInUp animate__delay-1s">
        <i class="bi bi-cloud-arrow-up"></i>
        <h5>2. Submit Assignment</h5>
      </div>
      <div class="col-md-4 step animate__animated animate__fadeInUp animate__delay-2s">
        <i class="bi bi-file-earmark-check"></i>
        <h5>3. Download Verified PDF</h5>
      </div>
    </div>
  </div>
</section>

<!-- Quote -->
<section id="quote">
  <div class="container text-center">
    <p class="animate__animated animate__fadeIn text-gradient" 
       style="font-size:1.6rem; font-weight:600; 
              background: linear-gradient(90deg, #06b6d4, #3b82f6, #9333ea, #f43f5e); 
              -webkit-background-clip: text; 
              -webkit-text-fill-color: transparent;">
      “Technology is best when it brings people together.”
    </p>
  </div>
</section>

<!-- Contact -->
<section id="contact">
  <div class="container text-center">
    <h2 class="fw-bold mb-3 text-gradient">Get in Touch</h2>
    <p class="contact-text">For edits, suggestions, or issues, reach out to our admins.</p>
    <div class="row g-4 mt-3">

      <!-- Admin 1 -->
      <div class="col-md-4">
        <div class="contact-card">
          <i class="bi bi-person-check"></i>
          <h6 class="fw-bold mt-2">Jithu Siby</h6>
          <p class="mb-1"><i class="bi bi-telephone-fill"></i> +91 95625 74730</p>
          <p class="mb-0"><i class="bi bi-envelope-fill"></i> jithysiby1825@gmail.com</p>
        </div>
      </div>

      <!-- Admin 2 -->
      <div class="col-md-4">
        <div class="contact-card">
           <i class="bi bi-person-check"></i>
          <h6 class="fw-bold mt-2">Bineeth Baby</h6>
          <p class="mb-1"><i class="bi bi-telephone-fill"></i> +91 97474 07035</p>
          <p class="mb-0"><i class="bi bi-envelope-fill"></i> bineethbaby2005@gmail.com</p>
        </div>
      </div>

      <!-- Admin 3 -->
      <div class="col-md-4">
        <div class="contact-card">
           <i class="bi bi-person-check"></i>
          <h6 class="fw-bold mt-2">Sreedhev Babu</h6>
          <p class="mb-1"><i class="bi bi-telephone-fill"></i> +91 95444 97238</p>
          <p class="mb-0"><i class="bi bi-envelope-fill"></i> sreedevbabu2005@gmail.com</p>
        </div>
      </div>

    </div>
    <p class="mt-5 footer-text">© 2025 RecordX. All Rights Reserved.</p>
  </div>
</section>

<style>
  .contact-card {
    background: #111;
    border-radius: 0.8rem;
    padding: 1rem; 
    transition: 0.3s;
    text-align: center;
    border: 1px solid rgba(255,255,255,0.05);
  }
  .contact-card i {
    font-size: 2rem; 
    color: #38bdf8;
    text-shadow: 0 0 10px rgba(59,130,246,0.8);
  }
  .contact-card:hover {
    box-shadow: 0 0 15px rgba(147,51,234,0.6);
    transform: translateY(-4px);
  }
</style>