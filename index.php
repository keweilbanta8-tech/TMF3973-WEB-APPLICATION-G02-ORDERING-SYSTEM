<?php
session_start();
require_once 'config/db.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : 'All';

$allowedCategories = ['Basic Brew', 'Non-Coffee', 'Artisan Brew', 'Hot Beverages'];
if ($category !== 'All' && !in_array($category, $allowedCategories, true)) {
    $category = 'All';
}

$sql = "SELECT item_id, item_name, category, description, price, mem_price, is_available, img_url
        FROM menu_items
        WHERE 1=1";
$params = [];
$types = '';

if ($category !== 'All') {
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= 's';
}

if ($search !== '') {
    $sql .= " AND (item_name LIKE ? OR description LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

$sql .= " ORDER BY item_id ASC";

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int)$qty;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roast &amp; Run | Home &amp; Menu</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- Header Navigation -->
    <header class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">
                <span class="logo-circle">R&amp;R</span>
                <span>
                    <span class="logo-title">Roast &amp; Run</span>
                    <span class="logo-sub">Kuching</span>
                </span>
            </a>

            <nav class="nav-links">
                <a href="index.php" class="active">Home</a>
                <a href="#menu">Menu</a>
                <a href="#promotions">Promotions</a>
                <a href="account.html?tab=orders">My Orders</a>
                <a href="account.html?tab=rewards">Rewards</a>
            </nav>

            <div class="nav-actions">
                <a href="cart.html" class="cart-btn">Cart <span class="cart-count"><?= $cartCount ?></span></a>
                <a href="account.html?tab=overview" class="account-btn">My Account</a>
            </div>
        </div>
    </header>

    <main>
        <!-- Promotions Hero Banner -->
        <section id="promotions" class="hero">
            <div class="container">
                <div class="hero-content">
                    <span class="hero-badge">Grand Opening Special</span>
                    <h1>Buy 1, free 1.<br>Your next brew’s on us.</h1>
                    <p>Meet your new daily ritual. Enjoy a free Signature Brew with every one purchased, this week only.</p>
                    <a href="#menu" class="hero-btn">Explore the menu</a>
                    <p class="hero-note">Valid for dine-in and pickup · Terms apply</p>
                </div>
            </div>
        </section>

        <!-- Menu Section -->
        <section id="menu" class="menu-section">
            <div class="container">
                <div class="menu-header">
                    <div>
                        <p class="eyebrow">Made fresh for you</p>
                        <h2>Find your brew</h2>
                    </div>

                    <form action="index.php" method="GET" class="search-form" onsubmit="filterMenu(); return false;">
                        <?php if ($category !== 'All'): ?>
                            <input type="hidden" name="category" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                        <input
                            type="text"
                            id="searchInput"
                            name="search"
                            class="search-input"
                            placeholder="Search drinks..."
                            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                            onkeyup="filterMenu()"
                        >
                        <button type="submit" class="search-btn">Search</button>
                    </form>
                </div>

                <!-- Category Filter Buttons -->
                <div class="category-tabs">
                    <?php
                    $tabs = [
                        'All' => 'All Drinks',
                        'Basic Brew' => 'Basic Brew',
                        'Non-Coffee' => 'Non-Coffee',
                        'Artisan Brew' => 'Artisan Brew',
                        'Hot Beverages' => 'Hot Beverages',
                    ];
                    foreach ($tabs as $catKey => $catLabel):
                        $isActive = ($category === $catKey) ? ' active' : '';
                    ?>
                        <button
                            type="button"
                            class="cat-btn<?= $isActive ?>"
                            onclick="setCategory('<?= htmlspecialchars($catKey, ENT_QUOTES, 'UTF-8') ?>', this)"
                        ><?= htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8') ?></button>
                    <?php endforeach; ?>
                </div>

                <div class="menu-grid" id="menuGrid">
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php
                            $item_id = (int)$row['item_id'];
                            $name = $row['item_name'];
                            $cat = $row['category'];
                            $desc = $row['description'];
                            $price = number_format((float)$row['price'], 2);
                            $memPrice = number_format((float)$row['mem_price'], 2);
                            $available = (int)$row['is_available'] === 1;
                            $imgUrl = $row['img_url'];
                            ?>
                            <div
                                class="drink-card<?= $available ? '' : ' unavailable' ?>"
                                data-category="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"
                                data-name="<?= htmlspecialchars(mb_strtolower($name, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <div class="drink-img-box">
                                    <img
                                        src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                    <span class="drink-tag"><?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if (!$available): ?>
                                        <span class="unavailable-tag">Unavailable</span>
                                    <?php endif; ?>
                                </div>
                                <div class="drink-info">
                                    <h3><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p class="drink-desc"><?= htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') ?></p>
                                    <div class="price-row">
                                        <div>
                                            <p class="price-label">Normal Price</p>
                                            <p class="normal-price">NP: RM <?= $price ?></p>
                                        </div>
                                        <div class="member-price-box">
                                            <p class="price-label">Member Price</p>
                                            <p class="member-price">MP: RM <?= $memPrice ?></p>
                                        </div>
                                    </div>
                                    <?php if ($available): ?>
                                        <form action="member/cart_add.php" method="POST">
                                            <input type="hidden" name="product_id" value="<?= $item_id ?>">
                                            <button type="submit" class="add-cart-btn">Add to Cart</button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="add-cart-btn" disabled>Currently Unavailable</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="empty-menu">No drinks match your current filter.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Membership Banner -->
        <section class="member-strip">
            <div class="container member-strip-box">
                <div>
                    <p class="eyebrow">Roast &amp; Run Members</p>
                    <h2>Good brews. Better prices.</h2>
                    <p>Join free and save on every cup, from your very first order.</p>
                </div>
                <a href="account.html?tab=overview" class="member-btn">Become a member</a>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container footer-grid">
            <div>
                <a href="index.php" class="logo footer-logo">
                    <span class="logo-circle">R&amp;R</span>
                    <span>
                        <span class="logo-title">Roast &amp; Run</span>
                        <span class="logo-sub">Kuching</span>
                    </span>
                </a>
                <p class="footer-desc">Small-batch brews made for Kuching days. Grab a cup, get moving, and make every commute a little warmer.</p>
            </div>

            <div id="kiosk-hours">
                <h3>Kiosk Hours</h3>
                <p class="footer-text">Mon–Fri · 7:00 AM–8:00 PM</p>
                <p class="footer-text">Sat–Sun · 8:00 AM–9:00 PM</p>
                <p class="footer-text">Jalan Song, Kuching, Sarawak</p>
            </div>

            <div>
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="#menu">Our menu</a></li>
                    <li><a href="account.html?tab=rewards">Member rewards</a></li>
                    <li><a href="#kiosk-hours">Pickup information</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; 2026 Roast &amp; Run. Proudly brewed in Kuching.
        </div>
    </footer>

    <script>
        var selectedCategory = <?= json_encode($category, JSON_UNESCAPED_UNICODE) ?>;

        function setCategory(category, clickedBtn) {
            selectedCategory = category;

            var buttons = document.querySelectorAll(".cat-btn");
            for (var i = 0; i < buttons.length; i++) {
                buttons[i].classList.remove("active");
            }
            clickedBtn.classList.add("active");

            filterMenu();
        }

        function filterMenu() {
            var keyword = document.getElementById("searchInput").value.toLowerCase();
            var cards = document.querySelectorAll(".drink-card");

            for (var i = 0; i < cards.length; i++) {
                var cardCategory = cards[i].getAttribute("data-category");
                var cardName = cards[i].getAttribute("data-name");

                var matchCategory = (selectedCategory === "All" || cardCategory === selectedCategory);
                var matchSearch = cardName.indexOf(keyword) !== -1;

                cards[i].style.display = (matchCategory && matchSearch) ? "flex" : "none";
            }
        }
    </script>

</body>
</html>
<?php
mysqli_stmt_close($stmt);
?>