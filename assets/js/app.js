/* Northstar Guest House — Client-side Enhancements */
document.addEventListener('DOMContentLoaded', () => {
  // 1. Floating Pill Navbar hide on scroll down > 100px, show on scroll up
  const navbar = document.getElementById('site-navbar');
  let lastScrollY = window.scrollY;
  if (navbar) {
    window.addEventListener('scroll', () => {
      const currentScrollY = window.scrollY;
      if (currentScrollY > lastScrollY && currentScrollY > 100) {
        navbar.classList.add('is-hidden-nav');
      } else {
        navbar.classList.remove('is-hidden-nav');
      }
      lastScrollY = currentScrollY;
    }, { passive: true });
  }

  // 2. Mobile Menu Toggle
  const toggleBtn = document.getElementById('mobile-menu-toggle');
  const mobileOverlay = document.getElementById('mobile-menu-overlay');
  if (toggleBtn && mobileOverlay) {
    toggleBtn.addEventListener('click', () => {
      const isOpen = mobileOverlay.classList.toggle('is-open');
      toggleBtn.classList.toggle('is-open', isOpen);
      toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      mobileOverlay.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
    });

    mobileOverlay.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        mobileOverlay.classList.remove('is-open');
        toggleBtn.classList.remove('is-open');
      });
    });
  }

  // 3. WhatsApp Widget delayed appearance (3 seconds, matching Gang Sengy)
  const waWidget = document.getElementById('whatsapp-widget');
  if (waWidget) {
    setTimeout(() => {
      waWidget.classList.remove('is-hidden');
    }, 3000);
  }

  // 4. Gallery Lightbox (Open, Next, Previous, Close, Escape key)
  const lightbox = document.getElementById('gs-lightbox');
  const lightboxImg = document.getElementById('gs-lightbox-img');
  const galleryTiles = Array.from(document.querySelectorAll('[data-lightbox-src]'));

  if (lightbox && lightboxImg && galleryTiles.length > 0) {
    let currentIndex = 0;

    const showImage = (idx) => {
      currentIndex = (idx + galleryTiles.length) % galleryTiles.length;
      const tile = galleryTiles[currentIndex];
      lightboxImg.src = tile.getAttribute('data-lightbox-src') || '';
      lightboxImg.alt = tile.getAttribute('data-lightbox-alt') || 'Gallery image';
      lightbox.classList.add('is-open');
      lightbox.setAttribute('aria-hidden', 'false');
    };

    const closeLightbox = () => {
      lightbox.classList.remove('is-open');
      lightbox.setAttribute('aria-hidden', 'true');
    };

    galleryTiles.forEach((tile, index) => {
      tile.addEventListener('click', () => showImage(index));
    });

    const closeBtn = document.getElementById('gs-lightbox-close');
    const prevBtn = document.getElementById('gs-lightbox-prev');
    const nextBtn = document.getElementById('gs-lightbox-next');

    if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
    if (prevBtn) prevBtn.addEventListener('click', (e) => { e.stopPropagation(); showImage(currentIndex - 1); });
    if (nextBtn) nextBtn.addEventListener('click', (e) => { e.stopPropagation(); showImage(currentIndex + 1); });

    lightbox.addEventListener('click', (e) => {
      if (e.target === lightbox) closeLightbox();
    });

    document.addEventListener('keydown', (e) => {
      if (!lightbox.classList.contains('is-open')) return;
      if (e.key === 'Escape') closeLightbox();
      if (e.key === 'ArrowLeft') showImage(currentIndex - 1);
      if (e.key === 'ArrowRight') showImage(currentIndex + 1);
    });
  }

  // 5. Booking Live Price & Nights Calculator
  const checkInInput = document.getElementById('check_in_date');
  const checkOutInput = document.getElementById('check_out_date');
  const pricePerNightEl = document.getElementById('booking-price-per-night');
  const nightsDisplay = document.getElementById('booking-nights-display');
  const totalDisplay = document.getElementById('booking-total-display');

  if (checkInInput && checkOutInput && pricePerNightEl && nightsDisplay && totalDisplay) {
    const nightlyRate = parseFloat(pricePerNightEl.getAttribute('data-price') || '0');
    const updateEstimate = () => {
      if (!checkInInput.value || !checkOutInput.value) return;
      const inDate = new Date(checkInInput.value + 'T00:00:00');
      const outDate = new Date(checkOutInput.value + 'T00:00:00');
      const diffDays = Math.round((outDate - inDate) / (1000 * 60 * 60 * 24));
      if (diffDays > 0 && nightlyRate > 0) {
        nightsDisplay.textContent = diffDays + (diffDays === 1 ? ' Night' : ' Nights');
        totalDisplay.textContent = 'Rs ' + Math.round(diffDays * nightlyRate).toLocaleString();
      } else {
        nightsDisplay.textContent = 'Invalid range';
        totalDisplay.textContent = 'Rs 0';
      }
    };
    checkInInput.addEventListener('change', updateEstimate);
    checkOutInput.addEventListener('change', updateEstimate);
    updateEstimate();
  }

  // 6. Payment Method Selector UI
  const methodInputs = document.querySelectorAll('input[name="method"]');
  const methodCards = document.querySelectorAll('.gs-method-option');
  const instructionPanels = document.querySelectorAll('[data-method-panel]');
  const receiptSection = document.getElementById('receipt-upload-section');
  const receiptInput = document.getElementById('receipt_file');
  const receiptLabel = document.getElementById('receipt-file-name');

  if (methodInputs.length > 0) {
    const syncMethodUI = () => {
      const checked = document.querySelector('input[name="method"]:checked');
      const val = checked ? checked.value : 'jazzcash';
      methodCards.forEach((card) => {
        card.classList.toggle('is-selected', card.getAttribute('data-method') === val);
      });
      instructionPanels.forEach((panel) => {
        panel.style.display = panel.getAttribute('data-method-panel') === val ? 'block' : 'none';
      });
      if (receiptSection) {
        receiptSection.style.display = val === 'cash' ? 'none' : 'block';
      }
    };
    methodInputs.forEach((inp) => inp.addEventListener('change', syncMethodUI));
    syncMethodUI();
  }

  if (receiptInput && receiptLabel) {
    receiptInput.addEventListener('change', () => {
      receiptLabel.textContent = receiptInput.files && receiptInput.files[0]
        ? receiptInput.files[0].name
        : 'Click to upload your payment screenshot';
    });
  }
});
