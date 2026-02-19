// Lightweight localStorage cart for front-end demo
const CART_KEY = 'bdfeed_cart_items';
const ORDERS_KEY = 'bdfeed_orders';

function readCart() {
  try { return JSON.parse(localStorage.getItem(CART_KEY) || '[]'); } catch { return []; }
}

function writeCart(items) {
  localStorage.setItem(CART_KEY, JSON.stringify(items));
  document.dispatchEvent(new CustomEvent('cart:changed', { detail: { items } }));
}

function addToCart(product) {
  const items = readCart();
  const idx = items.findIndex(i => i.id === product.id);
  if (idx >= 0) {
    items[idx].qty += product.qty || 1;
  } else {
    items.push({ ...product, qty: product.qty || 1 });
  }
  writeCart(items);
}

function removeFromCart(productId) {
  writeCart(readCart().filter(i => i.id !== productId));
}

function updateQty(productId, qty) {
  const items = readCart().map(i => i.id === productId ? { ...i, qty: Math.max(1, qty) } : i);
  writeCart(items);
}

function bindAddToCartButtons() {
  const isLoggedIn = localStorage.getItem('isLoggedIn') === 'true';
  document.querySelectorAll('[data-add-to-cart]')?.forEach(btn => {
    if (!isLoggedIn) {
      btn.classList.add('cta-secondary');
      btn.textContent = 'Login to Buy';
      btn.addEventListener('click', () => { window.location.href = 'login/login.html'; });
      return;
    }
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-id');
      const name = btn.getAttribute('data-name');
      const price = parseFloat(btn.getAttribute('data-price') || '0');
      const image = btn.getAttribute('data-image') || '';
      addToCart({ id, name, price, image, qty: 1 });
      if (window.gsap) gsap.to(btn, { duration: 0.25, scale: 0.96, yoyo: true, repeat: 1 });
    });
  });
}

document.addEventListener('DOMContentLoaded', bindAddToCartButtons);

// Expose for cart page
window.BDCart = { readCart, addToCart, removeFromCart, updateQty };

// ===== Cart Page Renderer =====
function formatCurrency(n) { return `৳${(n || 0).toFixed(2)}`; }

function renderCartPage() {
  const itemsEl = document.getElementById('cartItems');
  const summaryEl = document.getElementById('orderSummary');
  if (!itemsEl || !summaryEl) return;

  const items = readCart();
  if (!items.length) {
    itemsEl.innerHTML = '<p style="color:#aeb7c3">Your cart is empty.</p>';
    summaryEl.querySelectorAll('.summary-line span:last-child, .summary-total span:last-child').forEach(el => el.textContent = '৳0.00');
    return;
  }

  itemsEl.innerHTML = items.map(i => `
    <div class="cart-item" data-id="${i.id}">
      <img src="${i.image}" alt="${i.name}">
      <div>
        <div class="badge">${i.name}</div>
        <div style="color:#aeb7c3">${formatCurrency(i.price)}</div>
      </div>
      <div class="qty-controls">
        <button class="btn" data-qty-dec="${i.id}">-</button>
        <span>${i.qty}</span>
        <button class="btn" data-qty-inc="${i.id}">+</button>
        <button class="btn cta-secondary" data-remove="${i.id}">Remove</button>
      </div>
    </div>
  `).join('');

  const subtotal = items.reduce((s, i) => s + i.price * i.qty, 0);
  const taxRate = 0.07; // placeholder 7%
  const tax = subtotal * taxRate;
  const shipping = subtotal > 60 ? 0 : 4.99; // example rule
  const total = subtotal + tax + shipping;

  const lines = summaryEl.querySelectorAll('.summary-line span:last-child');
  if (lines[0]) lines[0].textContent = formatCurrency(subtotal);
  if (lines[1]) lines[1].textContent = formatCurrency(tax);
  if (lines[2]) lines[2].textContent = formatCurrency(shipping);
  const totalEl = summaryEl.querySelector('.summary-total span:last-child');
  if (totalEl) totalEl.textContent = formatCurrency(total);

  if (window.gsap) {
    gsap.from(itemsEl.children, { duration: 0.25, y: 8, opacity: 0, stagger: 0.05, ease: 'power2.out' });
    gsap.from(summaryEl, { duration: 0.25, y: 6, opacity: 0, ease: 'power2.out' });
  }

  itemsEl.querySelectorAll('[data-remove]')?.forEach(b => b.addEventListener('click', () => {
    removeFromCart(b.getAttribute('data-remove'));
    renderCartPage();
  }));
  itemsEl.querySelectorAll('[data-qty-inc]')?.forEach(b => b.addEventListener('click', () => {
    const id = b.getAttribute('data-qty-inc');
    const it = readCart().find(x => x.id === id);
    updateQty(id, (it?.qty || 1) + 1);
    renderCartPage();
  }));
  itemsEl.querySelectorAll('[data-qty-dec]')?.forEach(b => b.addEventListener('click', () => {
    const id = b.getAttribute('data-qty-dec');
    const it = readCart().find(x => x.id === id);
    updateQty(id, Math.max(1, (it?.qty || 1) - 1));
    renderCartPage();
  }));
}

document.addEventListener('DOMContentLoaded', () => {
  renderCartPage();
  const checkout = document.getElementById('checkoutBtn');
  checkout?.addEventListener('click', (e) => {
    e.preventDefault();
    alert('Checkout placeholder. Configure payment/COD as per Step 1 decisions.');
  });
});

document.addEventListener('cart:changed', renderCartPage);

// Order persistence helper
function saveOrder({ items, subtotal, tax, shipping, total, method }) {
  const orders = JSON.parse(localStorage.getItem(ORDERS_KEY) || '[]');
  const order = {
    id: 'ORD-' + Date.now(),
    at: new Date().toISOString(),
    items,
    subtotal,
    tax,
    shipping,
    total,
    method,
    paymentStatus: 'Paid',
    deliveryStatus: 'Processing'
  };
  orders.unshift(order);
  localStorage.setItem(ORDERS_KEY, JSON.stringify(orders));
  return order;
}
window.BDOrders = { saveOrder, ORDERS_KEY };


