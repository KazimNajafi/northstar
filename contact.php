<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

$name = '';
$email = '';
$subject = '';
$messageBody = '';
$error = '';
$submitted = ($_GET['sent'] ?? '') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(post_string('name'));
    $email = trim(post_string('email'));
    $subject = trim(post_string('subject'));
    $messageBody = trim(post_string('message'));

    if (!csrf_is_valid()) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } elseif ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $error = 'Please enter your name (2 to 120 characters).';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($subject === '' || mb_strlen($subject) > 180) {
        $error = 'Please enter a subject (up to 180 characters).';
    } elseif ($messageBody === '' || mb_strlen($messageBody) < 5 || mb_strlen($messageBody) > 4000) {
        $error = 'Please enter a message (5 to 4000 characters).';
    } else {
        try {
            $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
            $stmt = $pdo->prepare(
                'INSERT INTO contact_messages (name, email, subject, message) VALUES (:name, :email, :subject, :message)'
            );
            $stmt->execute([
                'name' => $name,
                'email' => $email,
                'subject' => $subject,
                'message' => $messageBody,
            ]);
            header('Location: contact.php?sent=1');
            exit;
        } catch (Throwable $exception) {
            $error = database_error_message($exception);
        }
    }
}

$pageTitle = 'Contact Us | Northstar Guest House';
$currentPage = 'contact.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container-narrow">
        <?php if ($submitted): ?>
            <div class="gs-card" style="text-align: center; padding: 3rem 2rem;">
                <h2 class="gs-section-title">Thank You</h2>
                <p style="color: #475569; max-width: 28rem; margin: 0 auto 1.5rem; font-size: 1.05rem;">
                    We have received your message. Our team at Northstar Guest House will review your inquiry and get back to you shortly.
                </p>
                <div class="gs-divider" style="margin-bottom: 2rem;"></div>
                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <a href="index.php" class="gs-btn-dark">Back to Home</a>
                    <a href="contact.php" class="gs-btn-primary">Send Another Message</a>
                </div>
            </div>
        <?php else: ?>
            <div class="gs-grid-2" style="align-items: center;">
                <div style="space-y: 1.25rem;">
                    <h2 class="gs-section-title" style="text-align: left;">Get in Touch</h2>
                    <p style="color: #475569; margin-bottom: 1.5rem;">
                        Have questions about your stay at Northstar Guest House? Send us a message and our team in Skardu will respond shortly.
                    </p>
                    <div style="display: flex; flex-direction: column; gap: 0.9rem; color: #334155;">
                        <div><strong style="color: #b48a06;">Location:</strong> Skardu, Gilgit-Baltistan, Pakistan</div>
                        <div><strong style="color: #b48a06;">Phone:</strong> +92 300 0000000 (Placeholder)</div>
                        <div><strong style="color: #b48a06;">Email:</strong> info@northstarguesthouse.pk</div>
                    </div>
                </div>

                <form method="post" action="contact.php" class="gs-card" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <?php if ($error !== ''): ?>
                        <div class="gs-alert gs-alert-error" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <div class="gs-form-group">
                        <label for="contact_name" class="gs-label">Name</label>
                        <input id="contact_name" name="name" type="text" class="gs-input" placeholder="Your Name" value="<?= e($name) ?>" required>
                    </div>

                    <div class="gs-form-group">
                        <label for="contact_email" class="gs-label">Email</label>
                        <input id="contact_email" name="email" type="email" class="gs-input" placeholder="your@email.com" value="<?= e($email) ?>" required>
                    </div>

                    <div class="gs-form-group">
                        <label for="contact_subject" class="gs-label">Subject</label>
                        <input id="contact_subject" name="subject" type="text" class="gs-input" placeholder="Room Inquiry / Airport Transfer" value="<?= e($subject) ?>" required>
                    </div>

                    <div class="gs-form-group">
                        <label for="contact_message" class="gs-label">Message</label>
                        <textarea id="contact_message" name="message" class="gs-textarea" rows="4" placeholder="How can we help you?" required><?= e($messageBody) ?></textarea>
                    </div>

                    <button type="submit" class="gs-btn-submit">Send Message</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
