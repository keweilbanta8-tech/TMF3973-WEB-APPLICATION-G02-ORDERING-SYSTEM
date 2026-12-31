<?php
// Receives the "Add to Cart" forms in index.html.
$id = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 7]]);
if (!$id) {
    header("Location: index.html#menu");
    exit;
}
?>
<script>
const cart = JSON.parse(localStorage.getItem("rrCart")) || {};
cart[<?= $id ?>] = (cart[<?= $id ?>] || 0) + 1;
localStorage.setItem("rrCart", JSON.stringify(cart));
location.replace("cart.html");
</script>
