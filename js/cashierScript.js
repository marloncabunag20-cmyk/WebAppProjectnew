function switchTab(tab) {
    document.querySelectorAll('.tab-btn, .tab-content').forEach(el => el.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    document.getElementById('content-' + tab).classList.add('active');
}

document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-qty');
    if (!btn) return;

    const productId = btn.dataset.id;
    console.log(productId)
    const delta = parseInt(btn.dataset.delta);

    const input = document.getElementById('qty-' + productId);
    if (!input) return;

    let newQty = parseInt(input.value || 0) + delta;
    newQty = Math.max(0, Math.min(parseInt(input.max || 999), newQty));

    input.value = newQty;
    updateWalkin();
});

function updateWalkin() {
    const form = document.getElementById('walkinForm');
    if (!form) return;
    
    const inputsDiv = document.getElementById('walkinFormInputs');
    const totalEl = document.getElementById('barTotal');
    const countEl = document.getElementById('barItemCount');
    const submitBtn = document.getElementById('btnPlaceOrder');
    const paymentSelect = document.getElementById('walkinPayment');
    
    // Clear existing inputs
    inputsDiv.innerHTML = '';
    
    let total = 0;
    let itemCount = 0;
    
// Scan all products - FIXED FORMAT for PHP
    document.querySelectorAll('.kiosk-product').forEach(product => {
        const productId = product.dataset.id;
        const qtyInput = document.getElementById('qty-' + productId);
        const qty = parseInt(qtyInput?.value || 0);
        
        if (qty > 0) {
            const name = product.dataset.name;
            const price = parseFloat(product.dataset.price);
            const subtotal = qty * price;
            
            // Flat arrays matching PHP expectations
            const hiddenPid = document.createElement('input');
            hiddenPid.type = 'hidden';
            hiddenPid.name = 'productId[]';
            hiddenPid.value = productId;
            inputsDiv.appendChild(hiddenPid);
            
            const hiddenQty = document.createElement('input');
            hiddenQty.type = 'hidden';
            hiddenQty.name = 'quantity[]';
            hiddenQty.value = qty;
            inputsDiv.appendChild(hiddenQty);
            
            const hiddenPrice = document.createElement('input');
            hiddenPrice.type = 'hidden';
            hiddenPrice.name = 'price[]';
            hiddenPrice.value = price;
            inputsDiv.appendChild(hiddenPrice);
            
            total += subtotal;
            itemCount += qty;
        }
    });
    
    // Update display
    if (totalEl) totalEl.textContent = '₱' + total.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    if (countEl) countEl.textContent = itemCount;
    
    // Toggle submit button
    if (submitBtn) {
        submitBtn.disabled = (itemCount === 0 || !paymentSelect || !paymentSelect.value);
    }
}

function showWalkinConfirm(event, form) {
    event.preventDefault();
    const total = document.getElementById('barTotal')?.textContent || 'unknown amount';
    if (confirm(`Place walk-in order for ${total}?`)) {
        form.submit();
    }
}

// Initialize on load
document.addEventListener('DOMContentLoaded', function() {
    // Set initial state
    if (typeof updateWalkin === 'function') {
        updateWalkin();
    }
});

