function ensureAuth(){ if(localStorage.getItem('isLoggedIn') !== 'true'){ window.location.href = './login/login.html'; } }

function $(sel, root=document){ return root.querySelector(sel); }
function $all(sel, root=document){ return Array.from(root.querySelectorAll(sel)); }

function format(n){ return `৳${(n||0).toFixed(2)}`; }

function getOrders(){ try { return JSON.parse(localStorage.getItem('bdfeed_orders')||'[]'); } catch { return []; } }

function renderProductsVariant(container, variant){
  const isLogged = localStorage.getItem('isLoggedIn') === 'true';
  const cards = `
    <article class="product-card"><div class="product-body"><div class="product-title">Poultry Performance</div><div class="product-meta">Optimized FCR · Growth · Immunity</div><div class="product-actions"><a class="btn btn-glow" href="./poultry.html">Open</a></div></div></article>
    <article class="product-card"><div class="product-body"><div class="product-title">Cattle Nutrition</div><div class="product-meta">Protein Balance · Energy · Minerals</div><div class="product-actions"><a class="btn btn-glow" href="./cattle.html">Open</a></div></div></article>
    <article class="product-card"><div class="product-body"><div class="product-title">Aquaculture Range</div><div class="product-meta">Consistency · Endurance · Superior FCR</div><div class="product-actions"><a class="btn btn-glow" href="./fish.html">Open</a></div></div></article>`;
  if (variant === 'grid') {
    container.innerHTML = `<div class="products">${cards}</div>`;
  } else if (variant === 'list') {
    container.innerHTML = `<div class="list">${cards.replaceAll('product-card', 'list-item')}</div>`;
  } else {
    container.innerHTML = `<div class="pv-grid">${cards.replaceAll('product-card', 'pv-card')}</div>`;
  }
}

function renderOrdersVariant(container, variant){
  const orders = getOrders();
  if (!orders.length) { container.innerHTML = '<p style="color:#aeb7c3">No orders yet.</p>'; return; }
  if (variant === 'timeline') {
    container.innerHTML = orders.map(o => `<div class="pv-card"><div class="pv-row"><span>${o.id}</span><span>${new Date(o.at).toLocaleString()}</span></div><div class="progress"><span style="width:${o.deliveryStatus==='Delivered'? '100%':'45%'}"></span></div><div class="pv-row"><span>${o.deliveryStatus}</span><span>${format(o.total)}</span></div></div>`).join('');
  } else if (variant === 'table') {
    container.innerHTML = `<div class="stack">${orders.map(o => `<div class="list-item"><span>${o.id}</span><span>${o.method}</span><span>${o.deliveryStatus}</span><strong>${format(o.total)}</strong></div>`).join('')}</div>`;
  } else {
    container.innerHTML = orders.map(o => `<article class="notice-card"><div class="badge">${o.id} · ${new Date(o.at).toLocaleString()}</div><h3>${o.method?.toUpperCase()||'Payment'}</h3><p style="margin-top:6px; color:#aeb7c3;">${o.items.length} items · Total: ${format(o.total)} · Status: ${o.deliveryStatus}</p></article>`).join('');
  }
}

function renderBillingVariant(container, variant){
  const orders = getOrders();
  const last = orders[0];
  const subtotal = last?.subtotal||0; const tax = last?.tax||0; const ship = last?.shipping||0; const total = last?.total||0;
  const lines = `
    <div class="line"><span>Subtotal</span><span>${format(subtotal)}</span></div>
    <div class="line"><span>Tax</span><span>${format(tax)}</span></div>
    <div class="line"><span>Shipping</span><span>${format(ship)}</span></div>
    <div class="total"><span>Total</span><span>${format(total)}</span></div>`;
  if (variant === 'card') {
    container.innerHTML = `<div class="pv-card invoice">${lines}</div>`;
  } else if (variant === 'compact') {
    container.innerHTML = `<div class="list">${lines.replaceAll('div', 'div')}</div>`;
  } else {
    container.innerHTML = `<div class="invoice">${lines}</div>`;
  }
}

function renderPaymentVariant(container, variant){
  const orders = getOrders();
  const last = orders[0];
  const method = last?.method || 'bkash';
  const methods = `<div class="list-item"><span>Last Payment</span><strong>${method.toUpperCase()}</strong></div>
  <div class="list-item"><span>Available</span><span>bKash, Card</span></div>
  <div class="product-actions"><a class="btn btn-glow" href="./cart.html">Make Payment</a></div>`;
  if (variant === 'cards') {
    container.innerHTML = `<div class="pv-grid"><div class="pv-card">${methods}</div><div class="pv-card">${methods}</div></div>`;
  } else if (variant === 'stack') {
    container.innerHTML = `<div class="stack">${methods}</div>`;
  } else {
    container.innerHTML = `<div class="list">${methods}</div>`;
  }
}

function renderDeliveryVariant(container, variant){
  const orders = getOrders();
  const last = orders[0];
  const status = last?.deliveryStatus || 'Processing';
  const track = `<div class="pv-row"><span>Status</span><strong>${status}</strong></div>
  <div class="progress"><span style="width:${status==='Delivered'?'100%':'45%'}"></span></div>
  <div class="product-actions"><a class="btn btn-ghost" href="#">Track</a></div>`;
  if (variant === 'wide') {
    container.innerHTML = `<div class="pv-card">${track}</div>`;
  } else if (variant === 'rows') {
    container.innerHTML = `<div class="stack">${track}</div>`;
  } else {
    container.innerHTML = `<div class="list">${track}</div>`;
  }
}

function initProfile(){
  ensureAuth();
  $all('[data-variants]').forEach(section => {
    const type = section.getAttribute('data-variants');
    const select = section.previousElementSibling?.querySelector('select');
    function render(){
      const variant = select?.value || 'default';
      if (type === 'products') renderProductsVariant(section, variant);
      if (type === 'orders') renderOrdersVariant(section, variant);
      if (type === 'billing') renderBillingVariant(section, variant);
      if (type === 'payment') renderPaymentVariant(section, variant);
      if (type === 'delivery') renderDeliveryVariant(section, variant);
      if (window.gsap) gsap.from(section.children, { duration:0.25, y:8, opacity:0, stagger:0.05, ease:'power2.out' });
    }
    select?.addEventListener('change', render);
    render();
  });
}

document.addEventListener('DOMContentLoaded', initProfile);


