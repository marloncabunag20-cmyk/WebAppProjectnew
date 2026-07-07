# Fix Walk-in Order Submission - Progress Tracker

## Problem: Form fields mismatch between JS and PHP

**Root Cause:**
- JS sends: `items[1][qty]=2&items[1][product]="LPG 11kg"`  
- PHP expects: `productId[]=1&quantity[]=2&price[]=150.00`

## Steps:

### 1. **Create this TODO** ✅ Done

### 2. **Fix js/cashierScript.js - updateWalkin()** ✅ Done
- Changed from nested `items[ID][qty]` → flat `productId[]`, `quantity[]`, `price[]`
- Now sends price from `dataset.price`

### 3. **Fix php/walkin_order.php** ✅ Done
- Clear alert messages for all error cases
- Success: `alert('Walk-in order #ORD123 placed successfully! Total: ₱1,500.00')`
- Fixed silent failures

### 4. **Test complete flow**
- Add qty → Select payment → Submit → Success message + stock update

### 5. **Complete**
