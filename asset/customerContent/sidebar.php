<!-- Customer Cart Panel in Aside -->
<div class="cart-panel">
    <div class="cart-panel-header">
        <h4 class="mb-0"><i class="bi bi-cart3 me-2"></i>Your Order</h4>
    </div>
    
    <!-- Scrollable Cart Items List -->
    <div class="cart-items-container" id="cartItemsContainer">
        <div class="cart-empty-message text-center text-white-50 py-4" id="cartEmptyMessage">
            <i class="bi bi-cart-x fs-1 d-block mb-2"></i>
            <p class="mb-0">No items selected</p>
            <small>Select products from the shop</small>
        </div>
        <ul class="cart-items-list list-group" id="cartItemsList">
            <!-- Dynamic cart items will be inserted here -->
        </ul>
    </div>
    
    <!-- Cart Summary -->
    <div class="cart-summary">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span>Items:</span>
            <span class="fw-bold" id="customerItemCount">0</span>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span>Total:</span>
            <span class="fw-bold fs-5 text-light" id="customerTotal">₱0.00</span>
        </div>
        
        <!-- Payment Method -->
        <div class="mb-3">
            <label for="paymentMethod" class="form-label small text-white-50 mb-1">Payment Method:</label>
            <select id="paymentMethod" class="form-select form-select-sm" onchange="updateCustomerCart()">
                <option value="">Select Payment</option>
                <option value="CASH">CASH</option>
                <option value="CASH ON DELIVERY">CASH ON DELIVERY</option>
                <option value="GCASH" disabled>GCASH (coming soon)</option>
                <option value="PAYMAYA" disabled>PAYMAYA (coming soon)</option>
            </select>
        </div>
    </div>
    
    <!-- Place Order Button -->
    <div class="cart-panel-footer">
        <button type="submit" form="customerOrderForm" class="btn btn-place-order w-100" id="customerPlaceOrderBtn" disabled>
            <i class="bi bi-check2-circle me-2"></i>Place Order
        </button>
    </div>
</div>
