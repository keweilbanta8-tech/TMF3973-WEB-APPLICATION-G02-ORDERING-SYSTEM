<?php require "receipt_data.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt | Roast &amp; Run</title>
<link rel="stylesheet" href="css/cart.css">
</head>
<body data-page="receipt">
<header>
  <div class="wrap bar">
    <a class="logo" href="index.html"><b>R&amp;R</b><span>Roast &amp; Run<small>Kuching</small></span></a>
    <nav id="nav">
      <a href="index.html">Home</a>
      <a href="index.html#menu">Menu</a>
      <a href="index.html#promotions">Promotions</a>
      <a href="member/orders.php">My Orders</a>
      <a href="account.html?tab=rewards">Rewards</a>
    </nav>
    <div class="actions">
      <a class="icon" href="cart.html" aria-label="Cart"><svg viewBox="0 0 24 24"><path d="M3 3h2l2.4 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L21 7H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg><i class="badge" id="badge" hidden></i></a>
      <a class="account" href="account.html?tab=overview">My Account</a>
      <button class="icon" id="toggle" aria-label="Toggle menu"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
    </div>
  </div>
</header>
<main>
  <div class="card receipt">
    <h1>Receipt</h1>
    <?php foreach (["Order" => $order["order_id"], "Date and time" => $order["created_at"], "Name" => $user["Full_Name"],
      "Email" => $user["Email"], "Payment" => $order["payment_method"], "Status" => $order["payment_status"]] as $label => $value): ?>
      <div class="line"><span><?= e($label) ?></span><b><?= e($value) ?></b></div>
    <?php endforeach; ?>
    <div class="table"><table><thead><tr><th>Item</th><th>Price</th><th>Qty</th><th>Subtotal</th></tr></thead><tbody>
    <?php foreach ($items as $i): ?>
      <tr><td><?= e($i["product_name"]) ?></td><td>RM <?= number_format($i["unit_price"], 2) ?></td><td><?= e($i["quantity"]) ?></td><td>RM <?= number_format($i["unit_price"] * $i["quantity"], 2) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <div class="total"><span>Total<br>Tax included</span><strong>RM <?= number_format($order["total_amount"], 2) ?></strong></div>
    <button class="primary no-print" onclick="window.print()">Print receipt</button>
  </div>
</main>
<footer>
  <div class="wrap foot">
    <div><a class="logo" href="index.html"><b>R&amp;R</b><span>Roast &amp; Run<small>Kuching</small></span></a><p>Small-batch brews made for Kuching days. Grab a cup, get moving, and make every commute a little warmer.</p></div>
    <div id="hours"><h3>Kiosk hours</h3><p>Mon–Fri · 7:00 AM–8:00 PM<br>Sat–Sun · 8:00 AM–9:00 PM<br>Jalan Song, Kuching, Sarawak</p></div>
    <div><h3>Quick links</h3><a href="index.html#menu">Our menu</a><a href="account.html?tab=rewards">Member rewards</a><a href="#hours">Pickup information</a></div>
  </div>
  <div class="copy">© 2026 Roast &amp; Run. Proudly brewed in Kuching.</div>
</footer>
<?php if (isset($_GET["new"])): ?><script>localStorage.setItem("rrCart", "{}");</script><?php endif; ?>
<script src="js/cart.js"></script>
</body>
</html>
