<?php
session_start();
if (empty($_SESSION['cart_csrf']) || !is_string($_SESSION['cart_csrf'])) {
    $_SESSION['cart_csrf'] = bin2hex(random_bytes(32));
}
$cartAddMessage = is_string($_SESSION['cart_add_message'] ?? null) ? $_SESSION['cart_add_message'] : '';
unset($_SESSION['cart_add_message']);

$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$category = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : 'All';

$allowedCategories = ['Basic Brew', 'Non-Coffee', 'Artisan Brew', 'Hot Beverages'];
if ($category !== 'All' && !in_array($category, $allowedCategories, true)) {
    $category = 'All';
}

// Load the menu once. JavaScript filters these cards without reloading the page.
// Keeping all rows also lets "All Drinks" restore items after a filtered URL.
$menuItems = [];
$menuError = false;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require_once __DIR__ . '/config/db.php';
    $stmt = $conn->prepare(
        'SELECT item_id, item_name, category, description, price, mem_price, is_available, img_url
         FROM menu_items ORDER BY item_id ASC'
    );
    $stmt->execute();
    $menuItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (mysqli_sql_exception $error) {
    error_log('Menu retrieval failed: ' . $error->getMessage());
    http_response_code(503);
    $menuError = true;
}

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
                <a href="member/orders.php">My Orders</a>
                <a href="account.php?tab=rewards">Rewards</a>
            </nav>

            <div class="nav-actions">
                <a href="cart.html" class="cart-btn">Cart <span class="cart-count" id="cart-count" aria-live="polite"><?= $cartCount ?></span></a>
                <a href="account.php?tab=overview" class="account-btn">My Account</a>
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
                            oninput="filterMenu()"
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

                <p id="cart-add-message" role="status" aria-live="polite" <?= $cartAddMessage === '' ? 'hidden' : '' ?>><?= htmlspecialchars($cartAddMessage, ENT_QUOTES, 'UTF-8') ?></p>
                <div class="menu-grid" id="menuGrid">
                    <?php if ($menuError): ?>
                        <p class="empty-menu" role="alert">The menu is temporarily unavailable. Please try again later.</p>
                    <?php elseif ($menuItems): ?>
                        <?php foreach ($menuItems as $row): ?>
                            <?php
                            $item_id = (int)$row['item_id'];
                            $name = $row['item_name'];
                            $cat = $row['category'];
                            $desc = $row['description'] ?? '';
                            $price = number_format((float)$row['price'], 2);
                            $memPrice = number_format((float)$row['mem_price'], 2);
                            $available = (int)$row['is_available'] === 1;
                            $imgUrl = $row['img_url'] ?? '';
                            ?>
                            <div
                                class="drink-card<?= $available ? '' : ' unavailable' ?>"
                                data-category="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"
                                data-name="<?= htmlspecialchars(mb_strtolower($name, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
                                data-search="<?= htmlspecialchars(mb_strtolower($name . ' ' . $desc, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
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
                                        <form action="member/cart_add.php" method="POST" data-add-to-cart>
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['cart_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="product_id" value="<?= $item_id ?>">
                                            <button type="submit" class="add-cart-btn">Add to Cart</button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="add-cart-btn" disabled>Currently Unavailable</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="empty-menu">No drinks match your current filter.</p>
                    <?php endif; ?>
                </div>
                <?php if (!$menuError && $menuItems): ?>
                    <p class="empty-menu" id="menu-no-results" role="status" hidden>No drinks match your current filter.</p>
                <?php endif; ?>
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
                <a href="account.php?tab=overview" class="member-btn">Become a member</a>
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
                    <li><a href="account.php?tab=rewards">Member rewards</a></li>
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
            var keyword = document.getElementById("searchInput").value.toLowerCase().trim();
            var cards = document.querySelectorAll(".drink-card");
            var visibleCount = 0;

            for (var i = 0; i < cards.length; i++) {
                var cardCategory = cards[i].getAttribute("data-category");
                var cardSearch = cards[i].getAttribute("data-search");

                var matchCategory = (selectedCategory === "All" || cardCategory === selectedCategory);
                var matchSearch = cardSearch.indexOf(keyword) !== -1;

                cards[i].style.display = (matchCategory && matchSearch) ? "flex" : "none";
                if (matchCategory && matchSearch) visibleCount++;
            }

            var noResults = document.getElementById("menu-no-results");
            if (noResults) noResults.hidden = visibleCount > 0;
        }

        filterMenu();

        // Add in the background, keeping the current menu filters and position.
        // Queue separate items so the cart counter updates in request order.
        var cartAddQueue = Promise.resolve();
        document.querySelectorAll('form[data-add-to-cart]').forEach(function(form) {
            var button = form.querySelector('button');
            var label = button.textContent;
            var resetTimer;
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                clearTimeout(resetTimer);
                button.disabled = true;
                button.textContent = 'Adding…';
                button.setAttribute('aria-busy', 'true');
                cartAddQueue = cartAddQueue.then(async function() {
                    var message = document.getElementById('cart-add-message');
                    try {
                        var response = await fetch(form.action, {
                            method: 'POST',
                            body: new FormData(form),
                            headers: {'Accept': 'application/json'},
                            credentials: 'same-origin'
                        });
                        var data = await response.json();
                        if (!response.ok || !data.success) throw new Error(data.message || 'Unable to add this item.');
                        document.getElementById('cart-count').textContent = data.count;
                        button.textContent = 'Added ✓';
                        message.textContent = data.message;
                    } catch (error) {
                        button.textContent = label;
                        message.textContent = error.message || 'Unable to add this item. Please try again.';
                    } finally {
                        message.hidden = false;
                        button.disabled = false;
                        button.removeAttribute('aria-busy');
                        resetTimer = setTimeout(function() { button.textContent = label; }, 1200);
                    }
                });
            });
        });
    </script>

</body>
</html>
