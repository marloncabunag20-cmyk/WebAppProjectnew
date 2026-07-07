let customerCart = {};

// Initialize qty buttons state
function updateQtyButtons(id, qty) {
    const minusBtn = document.querySelector(`[onclick="adjustQty(${id}, -1)"]`);
    const plusBtn = document.querySelector(`[onclick="adjustQty(${id}, 1)"]`);
    const qtyInput = document.getElementById(`qty-${id}`);

    if (qty > 0) {
        minusBtn.className = 'btn-qty minus';
        plusBtn.className = 'btn-qty plus';
    } else {
        minusBtn.className = 'btn-qty minus zero';
        plusBtn.className = 'btn-qty plus zero';
    }
}

function adjustQty(id, delta) {
    const qtyInput = document.getElementById(`qty-${id}`);
    const maxStock = parseInt(qtyInput.max);
    let currentQty = parseInt(qtyInput.value) || 0;
    let newQty = Math.max(0, Math.min(maxStock, currentQty + delta));

    qtyInput.value = newQty;
    updateQtyButtons(id, newQty);
    updateCustomerCart();
}

function updateCustomerCart() {
    customerCart = {};
    let total = 0;
    let itemCount = 0;

    // Gather cart items from quantity inputs
    document.querySelectorAll('input.qty-display').forEach(input => {
        const id = input.id.replace('qty-', '');
        const qty = parseInt(input.value) || 0;
        if (qty > 0) {
            const price = parseFloat(document.getElementById(`price-${id}`).value);
            const name = input.closest('.customer-product').dataset.name;
            customerCart[id] = {
                name,
                qty,
                price
            };
            total += qty * price;
            itemCount++;
        }
    });

    // Update cart summary in sidebar
    document.getElementById('customerItemCount').textContent = itemCount;
    document.getElementById('customerTotal').textContent = '₱' + total.toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    // Enable/disable Place Order button
    const paymentMethod = document.getElementById('paymentMethod').value;
    const placeOrderBtn = document.getElementById('customerPlaceOrderBtn');
    placeOrderBtn.disabled = itemCount === 0 || !paymentMethod;

    // Update form inputs for order submission
    const formInputs = document.getElementById('orderFormInputs');
    let formHtml = '';
    Object.entries(customerCart).forEach(([id, item]) => {
        formHtml += `
            <input type="hidden" name="selected[]" value="${id}">
            <input type="hidden" name="qty[${id}]" value="${item.qty}">
            <input type="hidden" name="price[${id}]" value="${item.price}">
        `;
    });
    // Add payment method if selected
    if (paymentMethod) {
        formHtml += `<input type="hidden" name="payment_method" value="${paymentMethod}">`;
    }
    formInputs.innerHTML = formHtml;

    // Update sidebar cart items list
    updateCartItemsList(customerCart);
}

function updateCartItemsList(cart) {
    const cartItemsList = document.getElementById('cartItemsList');
    const cartEmptyMessage = document.getElementById('cartEmptyMessage');
    const cartItemsContainer = document.getElementById('cartItemsContainer');
    
    if (!cartItemsList) return;
    
    const cartItems = Object.entries(cart);
    
    if (cartItems.length === 0) {
        // Show empty message
        cartEmptyMessage.style.display = 'flex';
        cartItemsList.innerHTML = '';
        return;
    }
    
    // Hide empty message
    cartEmptyMessage.style.display = 'none';
    
    // Build cart items HTML
    let listHtml = '';
    cartItems.forEach(([id, item]) => {
        const itemTotal = (item.qty * item.price).toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        listHtml += `
            <li class="cart-item" data-id="${id}">
                <div class="cart-item-info">
                    <div class="cart-item-name">${item.name}</div>
                    <div class="cart-item-qty">Qty: ${item.qty} × ₱${item.price.toFixed(2)}</div>
                </div>
                <div class="cart-item-price">₱${itemTotal}</div>
            </li>
        `;
    });
    
    cartItemsList.innerHTML = listHtml;
    
    // Make container scrollable when there are items
    if (cartItems.length > 3) {
        cartItemsContainer.style.overflowY = 'auto';
    } else {
        cartItemsContainer.style.overflowY = 'auto';
    }
}

// Initialize on load
document.addEventListener('DOMContentLoaded', function() {
    // Set all qty buttons to zero state initially
    document.querySelectorAll('.btn-qty').forEach(btn => {
        btn.classList.add('zero');
    });

    // Initialize cart display
    updateCustomerCart();
});

// Tab switching functionality
function switchTab(tab) {
    const shopTab = document.getElementById('tab-shop');
    const historyTab = document.getElementById('tab-history');
    const shopSection = document.querySelector('.customer-products');
    const historySection = document.querySelector('.history-table');
    
    if (tab === 'shop') {
        shopTab.classList.add('active');
        historyTab.classList.remove('active');
        shopSection.style.display = 'grid';
        historySection.style.display = 'none';
    } else {
        historyTab.classList.add('active');
        shopTab.classList.remove('active');
        historySection.style.display = 'block';
        shopSection.style.display = 'none';
    }
}
