// Product details come from PHP/MySQL. Only the server session stores the cart.
(() => {
    const byId = id => document.getElementById(id);
    const page = document.body.dataset.page;
    const nav = byId('nav') || document.querySelector('header nav');
    const toggle = byId('toggle');
    if (toggle && nav) {
        toggle.setAttribute('aria-expanded', 'false');
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(open));
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                nav.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    if (page === 'checkout') {
        const form = byId('content');
        form?.addEventListener('submit', () => {
            const button = form.querySelector('[type="submit"]');
            if (button) {
                button.disabled = true;
                button.textContent = 'Placing your order…';
            }
        });
    }
    if (page !== 'cart') return;

    const api = document.body.dataset.cartApi || 'member/cart-data.php';
    const fallbackImage = new URL('assets/coffee.png', document.baseURI).href;
    let cart = null;
    let csrfToken = '';
    let busy = false;
    const money = cents => 'RM ' + (cents / 100).toFixed(2);
    const escapeHtml = value => String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
    const icon = path => `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="${path}"/></svg>`;
    function imageUrl(value) {
        try {
            const url = new URL(value || fallbackImage, document.baseURI);
            return ['http:', 'https:'].includes(url.protocol) ? url.href : fallbackImage;
        } catch { return fallbackImage; }
    }
    function setBusy(value) {
        busy = value;
        document.querySelectorAll('#items button').forEach(button => {
            button.disabled = value || button.dataset.limit === 'true';
        });
        byId('place-order')?.setAttribute('aria-disabled', String(value || !cart?.count));
    }
    function render() {
        byId('badge').textContent = cart.count;
        byId('badge').hidden = !cart.count;
        byId('count').textContent = `(${cart.count} ${cart.count === 1 ? 'item' : 'items'})`;
        byId('empty').hidden = cart.count > 0;
        byId('content').hidden = !cart.count;
        const useMemberPrice = cart.is_member;
        byId('total').textContent = money(useMemberPrice ? cart.member_total_cents : cart.normal_total_cents);
        byId('total-label').innerHTML = `Total (${useMemberPrice ? 'Member' : 'Normal'} Price)<br>Tax included`;
        byId('member-note').textContent = useMemberPrice
            ? 'Your member prices are applied to this order.'
            : `Save ${money(Math.max(0, cart.normal_total_cents - cart.member_total_cents))}! Log in or register to unlock Member Price.`;
        byId('lines').innerHTML = cart.items.map(item =>
            `<div class="line"><span>${escapeHtml(item.name)} × ${item.quantity}</span><b>${money((useMemberPrice ? item.member_cents : item.normal_cents) * item.quantity)}</b></div>`
        ).join('');
        byId('items').innerHTML = cart.items.map(item => `<div class="item">
            <img src="${escapeHtml(imageUrl(item.img_url))}" alt="${escapeHtml(item.name)}">
            <div><p class="cat">${escapeHtml(item.category)}</p><h2>${escapeHtml(item.name)}</h2>
            <p class="np">${useMemberPrice ? 'MP' : 'NP'}: ${money(useMemberPrice ? item.member_cents : item.normal_cents)}</p>
            <div class="controls"><div class="qty">
                <button type="button" data-id="${item.id}" data-quantity="${item.quantity - 1}" aria-label="Decrease ${escapeHtml(item.name)}">${icon('M5 12h14')}</button>
                <span>${item.quantity}</span>
                <button type="button" data-id="${item.id}" data-quantity="${item.quantity + 1}" data-limit="${item.quantity >= 50}" ${item.quantity >= 50 ? 'disabled' : ''} aria-label="Increase ${escapeHtml(item.name)}">${icon('M12 5v14M5 12h14')}</button>
            </div><button type="button" class="remove" data-id="${item.id}" data-quantity="0" aria-label="Remove ${escapeHtml(item.name)}">${icon('M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5')}</button></div>
            </div></div>`).join('');
        byId('items').querySelectorAll('img').forEach(image => image.addEventListener('error', () => {
            image.src = fallbackImage;
        }, {once: true}));
    }
    async function requestCart(update) {
        setBusy(true);
        byId('retry-cart').hidden = true;
        try {
            const options = {credentials: 'same-origin', cache: 'no-store'};
            if (update) {
                options.method = 'POST';
                options.headers = {'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken};
                options.body = JSON.stringify({action: 'update', ...update});
            }
            const response = await fetch(api, options);
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Unable to update your cart.');
            cart = data.cart;
            csrfToken = data.csrf_token;
            render();
            byId('cart-message').textContent = data.message || '';
        } catch (error) {
            byId('cart-message').textContent = error.message || 'Unable to load your cart. Please try again.';
            byId('retry-cart').hidden = false;
        } finally { setBusy(false); }
    }
    byId('items').addEventListener('click', event => {
        const button = event.target.closest('button[data-id]');
        if (button && !busy) requestCart({item_id: Number(button.dataset.id), quantity: Number(button.dataset.quantity)});
    });
    byId('retry-cart').addEventListener('click', () => requestCart());
    byId('place-order').addEventListener('click', event => {
        if (busy || !cart?.count) event.preventDefault();
    });
    requestCart();
})();
