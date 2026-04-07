// ============================================
// E-BookStore — Main JavaScript
// ============================================

document.addEventListener('DOMContentLoaded', function() {

  // ---- NAVBAR SCROLL EFFECT ----
  const navbar = document.querySelector('.nav-bar');
  if (navbar) {
    window.addEventListener('scroll', () => {
      if (window.scrollY > 50) navbar.classList.add('scrolled');
      else navbar.classList.remove('scrolled');
    });
  }

  // ---- USER DROPDOWN ----
  window.toggleUserMenu = function() {
    const dropdown = document.getElementById('userDropdown');
    if (dropdown) {
      dropdown.classList.toggle('hidden');
    }
  };

  // Close dropdown when clicking outside
  document.addEventListener('click', function(e) {
    const wrapper = document.querySelector('.user-dropdown-wrapper');
    const dropdown = document.getElementById('userDropdown');
    if (wrapper && dropdown && !wrapper.contains(e.target)) {
      dropdown.classList.add('hidden');
    }
  });

  // ---- SEARCH OVERLAY ----
  window.toggleSearch = function() {
    const overlay = document.getElementById('searchOverlay');
    if (overlay) {
      overlay.classList.toggle('hidden');
      overlay.classList.toggle('flex');
      if (!overlay.classList.contains('hidden')) {
        setTimeout(() => overlay.querySelector('input')?.focus(), 100);
      }
    }
  };

  // Close search on Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const searchOverlay = document.getElementById('searchOverlay');
      const addBookModal = document.getElementById('addBookModal');
      if (searchOverlay && !searchOverlay.classList.contains('hidden')) {
        searchOverlay.classList.add('hidden');
        searchOverlay.classList.remove('flex');
      }
      if (addBookModal && !addBookModal.classList.contains('hidden')) {
        addBookModal.classList.add('hidden');
        addBookModal.classList.remove('flex');
      }
    }
  });

  // ---- SMOOTH FADE IN ON SCROLL ----
  const observeElements = document.querySelectorAll('.stat-card, .book-item, .category-card, .dashboard-card, .order-card, .cart-item');

  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.style.animation = 'fadeInUp 0.5s ease forwards';
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });

    observeElements.forEach(el => {
      el.style.opacity = '0';
      observer.observe(el);
    });
  }

  // ---- ADD TO CART FEEDBACK ----
  const addCartBtns = document.querySelectorAll('[name="add_cart"]');
  addCartBtns.forEach(btn => {
    btn.addEventListener('click', function(e) {
      const original = btn.innerHTML;
      btn.innerHTML = '✓ Ditambahkan!';
      btn.style.background = 'linear-gradient(135deg, #10b981, #059669)';
      setTimeout(() => {
        btn.innerHTML = original;
        btn.style.background = '';
      }, 1500);
    });
  });

  // ---- PRICE FORMATTER INPUT ----
  const priceInputs = document.querySelectorAll('input[name="price"]');
  priceInputs.forEach(input => {
    input.addEventListener('input', function() {
      // Remove non-numeric chars for validation
      this.value = this.value.replace(/[^0-9]/g, '');
    });
  });

  // ---- NOTIFICATION TOAST ----
  window.showToast = function(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-6 right-6 z-[300] px-6 py-4 rounded-2xl text-sm font-medium shadow-2xl transition-all transform translate-y-0`;
    if (type === 'success') {
      toast.style.background = 'rgba(16, 185, 129, 0.15)';
      toast.style.border = '1px solid rgba(16, 185, 129, 0.3)';
      toast.style.color = '#6ee7b7';
      toast.innerHTML = '✅ ' + message;
    } else {
      toast.style.background = 'rgba(239, 68, 68, 0.15)';
      toast.style.border = '1px solid rgba(239, 68, 68, 0.3)';
      toast.style.color = '#fca5a5';
      toast.innerHTML = '⚠️ ' + message;
    }
    document.body.appendChild(toast);

    // Animate in
    toast.style.transform = 'translateY(20px)';
    toast.style.opacity = '0';
    setTimeout(() => {
      toast.style.transition = 'all 0.3s ease';
      toast.style.transform = 'translateY(0)';
      toast.style.opacity = '1';
    }, 10);

    // Remove after 3s
    setTimeout(() => {
      toast.style.transform = 'translateY(20px)';
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 300);
    }, 3000);
  };

  // ---- STATS COUNTER ANIMATION ----
  function animateCounter(el, target, duration = 1500) {
    let start = 0;
    const increment = target / (duration / 16);
    const timer = setInterval(() => {
      start += increment;
      if (start >= target) {
        el.textContent = target.toLocaleString('id-ID');
        clearInterval(timer);
      } else {
        el.textContent = Math.floor(start).toLocaleString('id-ID');
      }
    }, 16);
  }

  // ---- MOBILE MENU ---- (for small screens if needed)
  const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
  const mobileMenu = document.querySelector('.mobile-menu');
  if (mobileMenuBtn && mobileMenu) {
    mobileMenuBtn.addEventListener('click', () => {
      mobileMenu.classList.toggle('hidden');
    });
  }

  // ---- LAZY LOAD IMAGES ----
  if ('loading' in HTMLImageElement.prototype) {
    document.querySelectorAll('img[data-src]').forEach(img => {
      img.src = img.dataset.src;
    });
  }

  console.log('%cE-BookStore 📚', 'font-size:20px; font-weight:bold; color:#c8a96e;');
  console.log('%cWelcome to E-BookStore Digital Library', 'font-size:12px; color:#a09880;');
});
