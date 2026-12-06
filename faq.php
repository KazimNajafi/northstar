<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

$pageTitle = 'Frequently Asked Questions | Northstar Guest House';
$currentPage = 'faq.php';

$faqs = [
    [
        'q' => 'How far is Skardu Airport?',
        'a' => 'Skardu Airport is a short drive from Northstar Guest House. Please contact us in advance if you would like assistance arranging a transfer.',
    ],
    [
        'q' => 'Is parking available?',
        'a' => 'Yes, complimentary on-site guest parking is available during your stay.',
    ],
    [
        'q' => 'What time is check-in and check-out?',
        'a' => 'Check-in is from 2:00 PM and check-out is until 11:00 AM. Early check-in or late check-out may be arranged subject to room availability.',
    ],
    [
        'q' => 'What payment methods do you accept?',
        'a' => 'We accept manual verification payments via JazzCash, EasyPaisa, and Bank Transfer (by submitting a transaction reference or receipt screenshot), as well as Cash upon arrival. Online credit card processing is not enabled.',
    ],
    [
        'q' => 'How long does a pending booking hold my room dates?',
        'a' => 'Pending bookings hold room dates for up to 24 hours while payment is submitted and verified by our team.',
    ],
    [
        'q' => 'Can I cancel my booking?',
        'a' => 'Yes, you can cancel an upcoming pending or confirmed booking before your check-in date from your My Bookings dashboard.',
    ],
];

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container-narrow">
        <div class="gs-section-header">
            <h2 class="gs-section-title">Frequently Asked Questions</h2>
            <p class="gs-section-subtitle">
                Everything you need to know about staying at Northstar Guest House in Skardu.
            </p>
            <div class="gs-divider"></div>
        </div>

        <div class="gs-faq-list">
            <?php foreach ($faqs as $faq): ?>
                <details class="gs-faq-item">
                    <summary><?= e($faq['q']) ?></summary>
                    <div class="gs-faq-answer"><?= e($faq['a']) ?></div>
                </details>
            <?php endforeach; ?>
        </div>

        <div style="text-align: center; margin-top: 2.5rem;">
            <a href="contact.php" class="gs-btn-primary">Still Have Questions? Contact Us</a>
        </div>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
