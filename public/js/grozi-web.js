/* ==========================================================================
   GROZI WEB STOREFRONT — Modular JavaScript Helpers
   ========================================================================== */

(function () {
  'use strict';

  // Mobile navigation toggle
  const toggleBtn = document.getElementById('mobileMenuToggle');
  const navLinks = document.getElementById('groziNavLinks');
  if (toggleBtn && navLinks) {
    toggleBtn.addEventListener('click', () => {
      navLinks.classList.toggle('open');
    });
  }

  // Toast helper
  window.groziToast = function (message) {
    let el = document.getElementById('groziToast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'groziToast';
      el.className = 'grozi-toast';
      document.body.appendChild(el);
    }
    el.innerHTML = '<i class="fas fa-check-circle" style="color:#4ade80;"></i><span>' + message + '</span>';
    el.classList.add('show');
    clearTimeout(window.__groziToastTimer);
    window.__groziToastTimer = setTimeout(() => {
      el.classList.remove('show');
    }, 2800);
  };

  // Quantity stepper buttons
  document.querySelectorAll('[data-qty-step]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-target');
      const input = document.getElementById(targetId);
      if (!input) return;
      const step = parseInt(btn.getAttribute('data-qty-step') || '1', 10);
      const min = parseInt(input.getAttribute('min') || '1', 10);
      const max = parseInt(input.getAttribute('max') || '999', 10);
      const next = Math.min(max, Math.max(min, (parseInt(input.value, 10) || min) + step));
      input.value = next;
    });
  });

  // Live courier cost calculation on Checkout page
  const courierSelect = document.getElementById('checkoutCourier');
  const citySelect = document.getElementById('checkoutCity');
  const shippingCostInput = document.getElementById('shippingCostInput');
  const shippingCostLabel = document.getElementById('shippingCostLabel');
  const grandTotalLabel = document.getElementById('grandTotalLabel');
  const subtotalInput = document.getElementById('subtotalValue');
  const courierMetaLabel = document.getElementById('courierMetaLabel');

  function formatRupiah(num) {
    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
  }

  async function refreshShippingCost() {
    if (!courierSelect || !citySelect || !shippingCostInput) return;
    const subtotal = parseInt(subtotalInput?.value || '0', 10);
    try {
      const res = await fetch('/api/v1/shipping/cost', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          origin_city_id: '501',
          destination_city_id: citySelect.value,
          weight_gram: parseInt(document.getElementById('totalWeightInput')?.value || '1000', 10),
          courier: courierSelect.value,
        }),
      });
      const data = await res.json();
      const first = data?.data?.services?.[0];
      if (first) {
        shippingCostInput.value = first.cost;
        if (shippingCostLabel) shippingCostLabel.textContent = formatRupiah(first.cost);
        if (grandTotalLabel) grandTotalLabel.textContent = formatRupiah(subtotal + Number(first.cost));
        if (courierMetaLabel) courierMetaLabel.textContent = first.courier_name + ' ' + first.service + ' • Estimasi ' + first.etd;
      }
    } catch (e) {
      // Keep existing estimate
    }
  }

  if (courierSelect && citySelect) {
    courierSelect.addEventListener('change', refreshShippingCost);
    citySelect.addEventListener('change', refreshShippingCost);
  }
})();
