document.addEventListener('hidden.bs.modal', function (event) {
    // Clear modal content and move focus to body
    document.getElementById('modalBody').innerHTML = '';
    document.body.focus();
});

function cancelOrderModal(orderId) {
    console.log('Loading cancel modal for OrderGroupID:', orderId);
    
    const modalBody = document.getElementById('modalBody');
    const modal = new bootstrap.Modal(document.getElementById('cancelOrderModal'));
    
    // Show loading
    modalBody.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 mb-0">Loading order details...</p>
        </div>
    `;
    
    modal.show();
    
    // Validate session first, then fetch with retry logic
    const maxRetries = 2;
    let currentAttempt = 0;
    
    function tryFetch() {
        currentAttempt++;
        const isRetry = currentAttempt > 1;
        
        // Use regular string construction to avoid escaping issues
        const loadingHtml = '<div class="text-center py-5">' +
            '<div class="spinner-border text-primary" role="status">' +
            '<span class="visually-hidden">Loading...</span>' +
            '</div>' +
            '<p class="mt-3 mb-0">' + (isRetry ? 'Retrying (attempt ' + currentAttempt + ')' : 'Loading order details...') + '</p>' +
            (isRetry ? '<small class="text-muted mt-2 d-block">Validating session...</small>' : '') +
            '</div>';
        
        modalBody.innerHTML = loadingHtml;
        
        fetch('../php/session_check.php')
            .then(res => {
                if (!res.ok) throw new Error('Session check failed');
                return res.json();
            })
            .then(sessionData => {
                if (!sessionData.valid) {
                    throw new Error('Session expired');
                }
                return fetch('../asset/modal/cancelOrderModal.php?id=' + orderId);
            })
            .then(res => {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.text();
            })
            .then(data => {
                console.log('Modal content loaded successfully');
                modalBody.innerHTML = data;
                const reasonField = modalBody.querySelector('#cancelReason');
                if (reasonField) {
                    reasonField.focus();
                }
            })
            .catch(error => {
                console.error('Fetch attempt ' + currentAttempt + ' failed:', error);
                if (currentAttempt <= maxRetries) {
                    setTimeout(tryFetch, 1200);
                } else {
                    modalBody.innerHTML = 
                        '<div class="alert alert-danger">' +
                        '<h6><i class="bi bi-exclamation-triangle"></i> Cannot load order details</h6>' +
                        '<p>' + (error.message.includes('Session') ? 'Your session has expired. ' : '') + 
                        'Please refresh the page and try again.</p>' +
                        '<div class="d-flex gap-2 justify-content-center">' +
                        '<button class="btn btn-secondary me-2" onclick="closeModal()"><i class="bi bi-x"></i> Close</button>' +
                        '<button class="btn btn-outline-primary" onclick="location.reload()"><i class="bi bi-arrow-clockwise"></i> Refresh Page</button>' +
                        '</div>' +
                        '</div>';
                }
            });
    }
    
    tryFetch();
}

function submitCancelOrder(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    const messageDiv = document.getElementById('cancelOrderMessage');
    const submitBtn = form.querySelector('button[type="submit"]');
    
    // Disable submit button
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';
    messageDiv.style.display = 'none';
    
    fetch('../php/cancel_order.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            messageDiv.className = 'alert alert-success';
            messageDiv.innerHTML = `
                <i class="bi bi-check-circle me-2"></i>
                ${data.message || 'Order cancelled successfully!'}
            `;
            messageDiv.style.display = 'block';
            
            // Hide modal after 2s and reload history
            setTimeout(() => {
                const modal = bootstrap.Modal.getInstance(document.getElementById('cancelOrderModal'));
                modal.hide();
                // Reload page to refresh order history table
                setTimeout(() => location.reload(), 500);
            }, 2000);
        } else {
            messageDiv.className = 'alert alert-danger';
            messageDiv.innerHTML = `
                <i class="bi bi-x-circle me-2"></i>
                ${data.message || 'Cancellation failed. Please try again.'}
            `;
            messageDiv.style.display = 'block';
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Confirm Cancellation';
        }
    })
    .catch(error => {
        console.error('Submit error:', error);
        messageDiv.className = 'alert alert-danger';
        messageDiv.innerHTML = `
            <i class="bi bi-x-circle me-2"></i>
            Network error. Please check your connection and try again.
        `;
        messageDiv.style.display = 'block';
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Confirm Cancellation';
    });
}

function closeModal() {
    const modal = bootstrap.Modal.getInstance(document.getElementById('cancelOrderModal'));
    if (modal) modal.hide();
}
