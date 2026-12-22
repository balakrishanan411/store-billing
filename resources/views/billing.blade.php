<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
</head>
<body>
<header class="bar">
    <strong>{{ config('app.name') }}</strong>
    <nav>
        <button type="button" data-tab="bill" class="active">New order</button>
        <button type="button" data-tab="history">Order history</button>
    </nav>
</header>

<main id="tab-bill" class="layout">
    <form id="order-form" novalidate>
        <div id="message" class="message" role="alert" hidden></div>

        <h2>Customer</h2>
        <div class="pair">
            <label>Email
                <input type="email" id="email" placeholder="thomas@example.com" autocomplete="off">
            </label>
            <label>Name
                <input type="text" id="name" placeholder="Filled in if the email is known" autocomplete="off">
            </label>
        </div>

        <h2>Products</h2>
        <div class="scroll">
            <table class="lines">
                <thead>
                    <tr><th>Product</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Tax</th><th class="num">Line total</th><th></th></tr>
                </thead>
                <tbody id="lines"></tbody>
            </table>
        </div>
        <button type="button" id="add-line" class="secondary">Add product</button>

        <h2>Payment</h2>
        <dl class="totals">
            <div><dt>Subtotal</dt><dd id="subtotal">₹0.00</dd></div>
            <div><dt>Tax</dt><dd id="tax">₹0.00</dd></div>
            <div class="grand"><dt>Grand total</dt><dd id="grand">₹0.00</dd></div>
        </dl>
        <div class="pair pay">
            <label>Amount given by customer
                <input type="number" id="paid" min="0" step="0.01" inputmode="decimal" placeholder="Optional">
            </label>
            <p class="change">Balance to return <strong id="balance">₹0.00</strong> <span id="notes"></span></p>
        </div>

        <button type="submit" id="submit" class="primary">Generate bill</button>
    </form>

    <aside>
        <section class="low">
            <h2>Low stock</h2>
            <label>Below
                <input type="number" id="threshold" min="0" value="{{ config('store.low_stock_threshold') }}">
            </label>
            <ul id="low-list"></ul>
        </section>
        <section id="receipt" class="receipt" hidden aria-live="polite"></section>
    </aside>
</main>

<main id="tab-history" hidden>
    <form id="history-form" class="search">
        <label>Customer email
            <input type="email" id="history-email" placeholder="thomas@example.com" required>
        </label>
        <button class="secondary">Show orders</button>
    </form>
    <div id="history"></div>
</main>

<script src="{{ asset('js/billing.js') }}"></script>
</body>
</html>
