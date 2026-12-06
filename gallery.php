<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

$pageTitle = 'Gallery | Northstar Guest House';
$currentPage = 'gallery.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container">
        <div class="gs-section-header">
            <h2 class="gs-section-title">Gallery</h2>
            <p class="gs-section-subtitle">
                Experience the beauty and serenity of Northstar Guest House in Skardu through our lens.
            </p>
            <div class="gs-divider"></div>
        </div>

        <div class="gs-gallery-masonry">
            <?php for ($i = 1; $i <= 8; $i++): ?>
                <?php $imgSrc = "assets/images/Gallery/{$i}.jpeg"; ?>
                <div
                    class="gs-gallery-tile"
                    data-lightbox-src="<?= e($imgSrc) ?>"
                    data-lightbox-alt="Northstar Guest House Skardu photo <?= $i ?>"
                    tabindex="0"
                    role="button"
                    aria-label="Open gallery photo <?= $i ?>"
                >
                    <img src="<?= e($imgSrc) ?>" alt="Northstar Guest House photo <?= $i ?>" loading="lazy">
                    <div class="gs-gallery-hover">
                        <span>VIEW</span>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- Lightbox Modal -->
<div id="gs-lightbox" class="gs-lightbox" aria-hidden="true" role="dialog" aria-label="Image lightbox">
    <button type="button" id="gs-lightbox-close" class="gs-lightbox-close" aria-label="Close lightbox">&times;</button>
    <button type="button" id="gs-lightbox-prev" class="gs-lightbox-prev" aria-label="Previous image">&#8249;</button>
    <img id="gs-lightbox-img" class="gs-lightbox-img" src="" alt="Full screen gallery view">
    <button type="button" id="gs-lightbox-next" class="gs-lightbox-next" aria-label="Next image">&#8250;</button>
</div>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
