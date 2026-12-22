// The totals on this page are only a preview for the cashier.
// The server calculates the real totals again from its own prices.
const $ = (id) => document.getElementById(id);
const rupees = (paise) => '₹' + (paise / 100).toFixed(2);
const paise = (value) => Math.round(Number(value || 0) * 100);
const NOTES = [500, 200, 100, 50, 20, 10, 5, 2, 1];

let products = [];

async function api(url, options = {}) {
    const response = await fetch(url, {
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        ...options,
    });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) throw { status: response.status, body };
    return body;
}

// Always use this for text from the database, to prevent HTML injection (XSS).
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showMessage(text) {
    $('message').textContent = text;
    $('message').hidden = !text;
    if (text) $('message').scrollIntoView({ block: 'nearest' });
}

/* ---------- Products and low stock ---------- */

function optionsHtml(selected) {
    return '<option value="">Choose a product</option>' + products.map((p) =>
        `<option value="${p.id}" ${String(p.id) === String(selected) ? 'selected' : ''} ${p.stock === 0 ? 'disabled' : ''}>` +
        `${escapeHtml(p.name)} (${p.stock} in stock)</option>`).join('');
}

async function loadProducts() {
    products = (await api('/api/products')).data;
    document.querySelectorAll('#lines select').forEach((select) => {
        select.innerHTML = optionsHtml(select.value);
    });
    refreshTotals();
}

async function loadLowStock() {
    const threshold = $('threshold').value;
    if (threshold === '') return;
    const { data } = await api('/api/products/low-stock?threshold=' + encodeURIComponent(threshold));
    $('low-list').innerHTML = data.length
        ? data.map((p) => `<li><span>${escapeHtml(p.name)}</span><strong>${p.stock} left</strong></li>`).join('')
        : '<li>No products below this level.</li>';
}

/* ---------- Order lines ---------- */

function addLine() {
    const row = document.createElement('tr');
    row.innerHTML = `
        <td><select aria-label="Product">${optionsHtml('')}</select></td>
        <td class="num"><input class="qty" type="number" min="1" value="1" aria-label="Quantity"></td>
        <td class="num price"></td><td class="num tax"></td><td class="num total"></td>
        <td><button type="button" class="remove">Remove</button></td>`;
    row.querySelector('.remove').onclick = () => { row.remove(); refreshTotals(); };
    row.addEventListener('input', refreshTotals);
    $('lines').append(row);
}

function refreshTotals() {
    let subtotal = 0;
    let tax = 0;

    document.querySelectorAll('#lines tr').forEach((row) => {
        const product = products.find((p) => String(p.id) === row.querySelector('select').value);
        const quantity = Number(row.querySelector('.qty').value) || 0;
        const lineSubtotal = product ? paise(product.price) * quantity : 0;
        const lineTax = product ? Math.round(lineSubtotal * Number(product.tax_percentage) / 100) : 0;

        row.querySelector('.price').textContent = product ? '₹' + product.price : '';
        row.querySelector('.tax').textContent = product ? Number(product.tax_percentage) + '%' : '';
        row.querySelector('.total').textContent = product ? rupees(lineSubtotal + lineTax) : '';
        row.classList.toggle('short', Boolean(product) && quantity > product.stock);
        subtotal += lineSubtotal;
        tax += lineTax;
    });

    $('subtotal').textContent = rupees(subtotal);
    $('tax').textContent = rupees(tax);
    $('grand').textContent = rupees(subtotal + tax);
    refreshBalance(subtotal + tax);
}

function refreshBalance(grandTotal) {
    const balance = paise($('paid').value) - grandTotal;
    const valid = $('paid').value !== '' && balance >= 0;
    $('balance').textContent = valid ? rupees(balance) : '₹0.00';
    $('notes').textContent = valid
        ? notesText(breakdown(Math.round(balance / 100)))
        : ($('paid').value !== '' ? rupees(-balance) + ' more needed' : '');
}

function breakdown(amount) {
    return NOTES.map((value) => {
        const count = Math.floor(amount / value);
        amount -= count * value;
        return { value, count };
    }).filter((note) => note.count > 0);
}

const notesText = (notes) => notes.map((n) => `${n.count}×₹${n.value}`).join(' + ');

/* ---------- Create the order ---------- */

async function submitOrder(event) {
    event.preventDefault();
    showMessage('');

    const items = [...document.querySelectorAll('#lines tr')]
        .map((row) => ({ product_id: Number(row.querySelector('select').value), quantity: Number(row.querySelector('.qty').value) }))
        .filter((item) => item.product_id);

    $('submit').disabled = true; // stops a double click creating two bills
    try {
        const { data } = await api('/api/orders', {
            method: 'POST',
            body: JSON.stringify({
                email: $('email').value,
                name: $('name').value || null,
                items,
                amount_paid: $('paid').value === '' ? null : $('paid').value,
            }),
        });
        showReceipt(data);
        ['email', 'name', 'paid'].forEach((id) => { $(id).value = ''; });
        $('lines').innerHTML = '';
        addLine();
    } catch (error) {
        showMessage(errorText(error));
    } finally {
        $('submit').disabled = false;
        // Another counter may have sold something, so always show fresh stock.
        loadProducts().catch(() => {});
        loadLowStock().catch(() => {});
    }
}

function errorText({ status, body }) {
    if (status === 409) {
        return body.message + '\n' + body.shortages
            .map((s) => `${s.name}: ${s.requested} requested, ${s.available} available`).join('\n');
    }
    if (status === 422) return Object.values(body.errors).flat().join('\n');
    return 'The bill was not created. Check the connection and order history, then try again.';
}

function itemRows(order) {
    return order.items.map((i) =>
        `<tr><td>${escapeHtml(i.name)} × ${i.quantity}</td><td class="num">₹${i.line_total}</td></tr>`).join('');
}

function showReceipt(order) {
    const change = order.change
        ? `<tr><td>Amount given</td><td class="num">₹${order.amount_paid}</td></tr>
           <tr><td>Balance<br>${notesText(order.change.denominations)}</td><td class="num">₹${order.change.balance}</td></tr>`
        : '';
    $('receipt').innerHTML = `
        <h3>Bill ${order.number}</h3>
        <p>${escapeHtml(order.customer.name)}<br>${escapeHtml(order.customer.email)}</p>
        <table>${itemRows(order)}
            <tr><td>Subtotal</td><td class="num">₹${order.subtotal}</td></tr>
            <tr><td>Tax</td><td class="num">₹${order.tax_total}</td></tr>
            <tr class="grand"><td>Grand total</td><td class="num">₹${order.grand_total}</td></tr>${change}
        </table>
        <a href="${order.invoice_url}" target="_blank" rel="noopener">Open PDF bill</a>`;
    $('receipt').hidden = false;
}

/* ---------- Customer lookup and history ---------- */

async function lookUpCustomer() {
    const email = $('email').value;
    if (!email || !$('email').checkValidity()) return;
    try {
        $('name').value = (await api('/api/customers?email=' + encodeURIComponent(email))).data.name;
    } catch { /* 404 means a new customer: the cashier types the name */ }
}

async function showHistory(event) {
    event?.preventDefault();
    const box = $('history');
    try {
        const { data, meta } = await api('/api/customers/orders?email=' + encodeURIComponent($('history-email').value));
        box.innerHTML = (data.length ? `<p>${meta.total} ${meta.total === 1 ? "order" : "orders"}. Showing the latest ${data.length}.</p>` : '<p>No orders yet.</p>') +
            data.map((order) => `<article class="past">
                <header><strong>${order.number}</strong><span>${new Date(order.created_at).toLocaleString('en-IN')}</span>
                <strong>₹${order.grand_total}</strong><a href="${order.invoice_url}" target="_blank" rel="noopener">Open PDF bill</a></header>
                <table>${itemRows(order)}</table></article>`).join('');
    } catch ({ body }) {
        box.textContent = body?.message ?? 'Orders could not be loaded. Try again.';
    }
}

/* ---------- Start ---------- */

document.querySelectorAll('[data-tab]').forEach((button) => {
    button.onclick = () => {
        document.querySelectorAll('[data-tab]').forEach((b) => b.classList.toggle('active', b === button));
        $('tab-bill').hidden = button.dataset.tab !== 'bill';
        $('tab-history').hidden = button.dataset.tab !== 'history';
    };
});
$('add-line').onclick = addLine;
$('paid').addEventListener('input', refreshTotals);
$('email').addEventListener('change', lookUpCustomer);
$('threshold').addEventListener('input', () => loadLowStock().catch(() => {}));
$('order-form').addEventListener('submit', submitOrder);
$('history-form').addEventListener('submit', showHistory);

addLine();
Promise.all([loadProducts(), loadLowStock()]).catch(() =>
    showMessage('Products could not be loaded. Check that the database is running and seeded.'));
