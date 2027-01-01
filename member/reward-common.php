<?php
// Rewards are percentage discounts. Money calculations use integer cents.
function rewardReadAvailable(mysqli $conn): array {
    return $conn->query('SELECT reward_id,reward_name,description,points_required,discount_value FROM loyalty_rewards WHERE is_active=1 AND points_required>0 AND discount_value BETWEEN 1 AND 100 ORDER BY points_required,reward_id')->fetch_all(MYSQLI_ASSOC);
}

function rewardDiscountCents(int $subtotal, int $percent): int {
    if ($percent < 0 || $percent > 100) throw new DomainException('Invalid discount percentage.');
    return intdiv($subtotal * $percent + 50, 100);
}
