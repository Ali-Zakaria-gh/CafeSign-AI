# Prompt Log #002: Interactive Cart, Item Customizer & Simulated Payment

- **Date:** 2026-10-20
- **Requirement IDs:** ORD-01, ORD-02, ORD-03, ORD-04, ORD-05, PAY-01, PAY-02, OPS-04
- **Tool and Model:** Google Antigravity (Gemini 3.8 Flash)
- **Reviewer:** Mohanad Al Shareet / Ali Zakaria Al-Ghadeer

## Prompt Full Text
> Implement Step 2 (Interactive Cart & Order Submission):
> Build client-side cart drawer, item customizer modal (select size, milk, sugar, temperature, extras), order summary with simulated demo balance deduction, order number generation, dine-in/takeaway selector, order notes, and digital receipt confirmation.

## Result Summary
- Created `Order`, `OrderItem`, and `Payment` models executing atomic PDO transactions.
- Implemented simulated payment deduction from customer/guest demo balance with overdraft protection (`PAY-01`).
- Built `CartController` with options price aggregation, quantity stepping (+/-), item removal, and total recalculation (`ORD-01`, `ORD-02`).
- Built accessible `customizer_modal.php` and `cart.js` with dynamic option chips and real-time total price calculation.
- Added `/checkout` page with Dine-in vs Takeaway toggle (`ORD-04`), order notes (`ORD-05`), and demo balance balance comparison (`PAY-01`).
- Added `/order/{order_number}` digital receipt page (`PAY-02`, `OPS-04`) with formatted order number badge, live status, and print action.
- Updated Arabic and English translation dictionaries.
- Created and passed automated test suite `tests/test_orders.php`.

## Problems Found and Fixes
- *Option Grouping:* Different items have different option types (drinks have milk/sugar, food does not). Solved by passing grouped options as JSON attributes in the template and dynamically generating corresponding radio/checkbox chips in the modal.
- *Guest vs Logged In Balance:* Logged in customers have persistent DB records in `users.demo_balance`, while guest customers operate via session balance. Unified the transaction logic in `Order::createOrder()` so both paths check and deduct from the appropriate store atomically.
