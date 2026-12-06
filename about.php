<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

$pageTitle = 'About Us | Northstar Guest House';
$currentPage = 'about.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container">
        <div class="gs-section-header">
            <h2 class="gs-section-title">About Us</h2>
            <p class="gs-section-subtitle">
                Welcome to Northstar Guest House in Skardu — a cozy and comfortable stay with friendly service where every guest is welcomed like family.
            </p>
            <div class="gs-divider"></div>
        </div>

        <div class="gs-grid-3">
            <div class="gs-card">
                <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.75rem;">Comfort</h3>
                <p style="font-size: 0.92rem; color: #475569; line-height: 1.7;">
                    At Northstar Guest House, comfort is a core promise. Each of our rooms is furnished and thoughtfully arranged to provide a warm, relaxing, and homelike atmosphere for every guest. From the moment you step inside, you experience a balance of calm interiors and mountain hospitality.
                    <br><br>
                    We focus on cleanliness, peaceful surroundings, comfortable bedding, climate control, Wi-Fi, and well-arranged spaces so you can rest and unwind after exploring Skardu.
                </p>
            </div>

            <div class="gs-card">
                <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.75rem;">Service</h3>
                <p style="font-size: 0.92rem; color: #475569; line-height: 1.7;">
                    Attentive hospitality is at the heart of everything we do. Our team is available to assist you and ensure that your stay is smooth, comfortable, and well-organized from check-in to check-out.
                    <br><br>
                    Whether you need help with booking arrangements, local guidance around Skardu, or special requests, we respond promptly so you can focus on enjoying your mountain journey.
                </p>
            </div>

            <div class="gs-card">
                <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.75rem;">Location</h3>
                <p style="font-size: 0.92rem; color: #475569; line-height: 1.7;">
                    Northstar Guest House is situated in Skardu, Gilgit-Baltistan, offering convenient access for both travelers and tourists. With practical connections to local transport, dining, markets, and nearby valleys, you can explore Skardu without long commutes.
                    <br><br>
                    Whether you are arriving by air or road, our location keeps you close to Skardu's highlights while preserving a peaceful and restful environment.
                </p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
