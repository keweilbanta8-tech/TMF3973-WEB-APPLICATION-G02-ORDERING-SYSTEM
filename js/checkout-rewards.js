const rewardSelect = document.getElementById('checkout-reward');
if (rewardSelect) {
    rewardSelect.addEventListener('change', () => {
        const choice = rewardSelect.selectedOptions[0];
        const subtotal = Number(rewardSelect.dataset.subtotal);
        const discount = Math.floor((subtotal * Number(choice.dataset.percent) + 50) / 100);
        const total = subtotal - discount;
        const money = (cents) => 'RM ' + (cents / 100).toFixed(2);
        document.getElementById('reward-discount').textContent = '−' + money(discount);
        document.getElementById('reward-points').textContent = choice.dataset.points + ' pts';
        document.getElementById('total').textContent = money(total);
        document.getElementById('reward-estimate').textContent = 'After payment: ' + Math.floor(total / 100) + ' points earned.';
    });
}
