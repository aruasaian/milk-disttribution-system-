// Milk Collection Management System - UI scripts
document.addEventListener('DOMContentLoaded', function () {
  // Sidebar toggle (mobile)
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('appSidebar');
  const overlay = document.getElementById('sidebarOverlay');

  function openSidebar() {
    if (sidebar) sidebar.classList.add('show');
    if (overlay) overlay.classList.add('show');
  }
  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('show');
    if (overlay) overlay.classList.remove('show');
  }
  if (toggle) {
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      if (sidebar && sidebar.classList.contains('show')) closeSidebar(); else openSidebar();
    });
  }
  if (overlay) overlay.addEventListener('click', closeSidebar);

  // Auto-dismiss alerts after 5 seconds
  document.querySelectorAll('.alert.alert-dismissible').forEach(function (el) {
    setTimeout(function () {
      try {
        const alert = bootstrap.Alert.getOrCreateInstance(el);
        alert.close();
      } catch (e) { /* ignore */ }
    }, 5000);
  });

  // Confirm delete links/buttons
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      const msg = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      if (!confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Auto-calc total amount on collection form
  const qtyInput = document.getElementById('quantity_litres');
  const priceInput = document.getElementById('price_per_litre');
  const totalInput = document.getElementById('total_amount');
  function calcTotal() {
    if (!qtyInput || !priceInput || !totalInput) return;
    const qty = parseFloat(qtyInput.value) || 0;
    const price = parseFloat(priceInput.value) || 0;
    const total = qty * price;
    totalInput.value = total > 0 ? total.toFixed(2) : '';
  }
  if (qtyInput) qtyInput.addEventListener('input', calcTotal);
  if (priceInput) priceInput.addEventListener('input', calcTotal);

  // Auto-calc outstanding balance on payment form
  const payableInput = document.getElementById('amount_payable');
  const paidInput = document.getElementById('amount_paid');
  const balanceInput = document.getElementById('outstanding_balance');
  const statusSelect = document.getElementById('payment_status');
  function calcBalance() {
    if (!payableInput || !paidInput || !balanceInput) return;
    const payable = parseFloat(payableInput.value) || 0;
    const paid = parseFloat(paidInput.value) || 0;
    const balance = Math.max(0, payable - paid);
    balanceInput.value = balance.toFixed(2);
    if (statusSelect) {
      if (paid <= 0) statusSelect.value = 'pending';
      else if (paid < payable) statusSelect.value = 'partial';
      else statusSelect.value = 'paid';
    }
  }
  if (payableInput) payableInput.addEventListener('input', calcBalance);
  if (paidInput) paidInput.addEventListener('input', calcBalance);

  // Print button
  document.querySelectorAll('[data-print]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      window.print();
    });
  });
});
