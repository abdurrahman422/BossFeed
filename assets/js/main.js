// Notice Board Data (could be fetched from backend later)
const NOTICE_DATA = [
  { id: 1, title: 'New Premium Feed Line Launched', date: '2025-10-22', tag: 'Update', text: 'Introducing optimized formulas for poultry, cattle and fish with higher FCR efficiency.' },
  { id: 2, title: 'Dealer Summit 2025 Announced', date: '2025-10-15', tag: 'Event', text: 'Join our annual dealer summit with training, incentives and product previews.' },
  { id: 3, title: 'Plant Upgrade Completed', date: '2025-09-30', tag: 'News', text: 'Automation upgrades reduce production variance and improve traceability across batches.' },
  { id: 4, title: 'R&D Whitepaper', date: '2025-09-05', tag: 'R&D', text: 'Latest research on amino acid balance for improved growth and immunity.' }
];

function formatDate(iso) {
  try {
    const d = new Date(iso);
    return d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
  } catch { return iso; }
}

function renderNotices(filter = 'All') {
  const list = document.querySelector('.notice-list');
  if (!list) return;
  const data = filter === 'All' ? NOTICE_DATA : NOTICE_DATA.filter(n => n.tag === filter);
  list.innerHTML = data.map(n => `
    <article class="notice-card">
      <div class="badge">${n.tag} · ${formatDate(n.date)}</div>
      <h3>${n.title}</h3>
      <p>${n.text}</p>
      <div class="notice-actions">
        <a class="btn" href="#">Read</a>
        <a class="btn cta-secondary" href="pages/blog.html">All News</a>
      </div>
    </article>
  `).join('');
}

function attachNoticeFilter() {
  const select = document.querySelector('#noticeFilter');
  if (!select) return;
  select.addEventListener('change', (e) => renderNotices(e.target.value));
}

function handleNewsletter() {
  const form = document.querySelector('#newsletterForm');
  if (!form) return;
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const email = (document.querySelector('#newsletterEmail') || {}).value?.trim();
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      alert('Please enter a valid email address.');
      return;
    }
    const key = 'newsletterSubscribers';
    const current = JSON.parse(localStorage.getItem(key) || '[]');
    if (!current.includes(email)) current.push(email);
    localStorage.setItem(key, JSON.stringify(current));
    form.reset();
    alert('Thanks! You are subscribed.');
  });
}

function smoothNav() {
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', (e) => {
      const href = a.getAttribute('href');
      if (href && href.length > 1) {
        const target = document.querySelector(href);
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }
    });
  });
}

// Mobile Menu Functionality
function initMobileMenu() {
  const menuToggle = document.querySelector('.mobile-menu-toggle');
  const mainNav = document.querySelector('.main-nav');
  const navOverlay = document.createElement('div');
  navOverlay.className = 'mobile-nav-overlay';
  document.body.appendChild(navOverlay);

  const dropdowns = document.querySelectorAll('.dropdown');

  function toggleMenu() {
    const isActive = mainNav.classList.contains('active');
    mainNav.classList.toggle('active');
    menuToggle.classList.toggle('active');
    navOverlay.classList.toggle('active');
    document.body.style.overflow = isActive ? '' : 'hidden';
    menuToggle.setAttribute('aria-expanded', !isActive);
  }

  function closeMenu() {
    mainNav.classList.remove('active');
    menuToggle.classList.remove('active');
    navOverlay.classList.remove('active');
    document.body.style.overflow = '';
    menuToggle.setAttribute('aria-expanded', 'false');
    dropdowns.forEach(dropdown => dropdown.classList.remove('active'));
  }

  if (menuToggle && mainNav) {
    menuToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      toggleMenu();
    });

    navOverlay.addEventListener('click', closeMenu);

    // Close menu when clicking outside
    document.addEventListener('click', (e) => {
      if (mainNav.classList.contains('active') && 
          !mainNav.contains(e.target) && 
          !menuToggle.contains(e.target)) {
        closeMenu();
      }
    });

    // Handle dropdowns on mobile
    dropdowns.forEach(dropdown => {
      const trigger = dropdown.querySelector('a');
      if (trigger) {
        trigger.addEventListener('click', (e) => {
          if (window.innerWidth <= 768) {
            e.preventDefault();
            dropdown.classList.toggle('active');
          }
        });
      }
    });

    // Close menu on window resize if desktop
    window.addEventListener('resize', () => {
      if (window.innerWidth > 768 && mainNav.classList.contains('active')) {
        closeMenu();
      }
    });
  }
}

function init() {
  renderNotices('All');
  attachNoticeFilter();
  handleNewsletter();
  smoothNav();
  initMobileMenu();

  // AOS animations
  if (window.AOS) {
    AOS.init({
      duration: 700,
      easing: 'ease-out-cubic',
      once: true,
      offset: 60,
      disable: window.innerWidth < 768 ? false : false // Keep enabled on mobile
    });
  }

  // Micro-interactions with GSAP (desktop only)
  if (window.gsap && window.innerWidth > 768) {
    const buttons = document.querySelectorAll('.btn, .btn1');
    buttons.forEach((btn) => {
      btn.addEventListener('mouseenter', () => {
        gsap.to(btn, { duration: 0.25, y: -2, boxShadow: '0 12px 28px rgba(0,162,255,0.25)' });
      });
      btn.addEventListener('mouseleave', () => {
        gsap.to(btn, { duration: 0.25, y: 0, boxShadow: '0 0 0 rgba(0,0,0,0)' });
      });
    });

    const cards = document.querySelectorAll('.product-card');
    cards.forEach((card) => {
      card.addEventListener('mouseenter', () => {
        gsap.to(card, { duration: 0.3, y: -4 });
      });
      card.addEventListener('mouseleave', () => {
        gsap.to(card, { duration: 0.3, y: 0 });
      });
    });
  }

  // Touch-friendly interactions for mobile
  if (window.innerWidth <= 768) {
    const touchElements = document.querySelectorAll('.btn, .btn1, .product-card, .notice-card');
    touchElements.forEach(el => {
      el.addEventListener('touchstart', function() {
        this.style.opacity = '0.8';
      });
      el.addEventListener('touchend', function() {
        setTimeout(() => {
          this.style.opacity = '1';
        }, 150);
      });
    });
  }

  // Lazy loading images
  if ('loading' in HTMLImageElement.prototype) {
    const images = document.querySelectorAll('img[loading="lazy"]');
    images.forEach(img => {
      img.src = img.dataset.src || img.src;
      img.addEventListener('load', function() {
        this.classList.add('loaded');
      });
    });
  } else {
    // Fallback for browsers that don't support native lazy loading
    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/lazysizes@5.3.2/lazysizes.min.js';
    document.body.appendChild(script);
  }

  // Close mobile menu when clicking on a link
  const navLinks = document.querySelectorAll('.main-nav a');
  navLinks.forEach(link => {
    link.addEventListener('click', () => {
      if (window.innerWidth <= 768) {
        const menuToggle = document.querySelector('.mobile-menu-toggle');
        const mainNav = document.querySelector('.main-nav');
        const navOverlay = document.querySelector('.mobile-nav-overlay');
        if (mainNav && mainNav.classList.contains('active')) {
          mainNav.classList.remove('active');
          menuToggle?.classList.remove('active');
          navOverlay?.classList.remove('active');
          document.body.style.overflow = '';
        }
      }
    });
  });
}

document.addEventListener('DOMContentLoaded', init);


