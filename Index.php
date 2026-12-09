<?php
session_start();
include 'includes/header.php';
?>


<section class="hero">
    <div class="hero-container">

        <div class="hero-content">
            <h1>
                Grocery delivered In
                <span>10 Minutes</span>
            </h1>

            <p>
                Fresh fruits, vegetables, dairy products, snacks
                delivered to your doorstep in 10 minutes!
            </p>

            <button onclick="window.location.href='Products.php'"> Order Now </button>
        </div>

        <div class="hero-image">
            <img src="images/Take Away-pana.png" alt="Hero Image">
        </div>

    </div>
</section>

<?php include 'Includes/footer.php'; ?>
