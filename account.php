<?php
require_once 'config/db.php';
require_once 'auth/member_auth.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roast &amp; Run | My Account &amp; Rewards</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/account.css">
</head>
<body>

    <!-- Header Navigation (same as index.php) -->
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
                <a href="index.php">Home</a>
                <a href="index.php#menu">Menu</a>
                <a href="index.php#promotions">Promotions</a>
                <a href="account.html?tab=orders" onclick="showTab('orders'); return false;">My Orders</a>
                <a href="account.html?tab=rewards" onclick="showTab('rewards'); return false;">Rewards</a>
            </nav>

            <div class="nav-actions">
                <a href="cart.html" class="cart-btn">Cart <span class="cart-count">2</span></a>
                <a href="account.html?tab=overview" class="account-btn" onclick="showTab('overview'); return false;">My Account</a>
            </div>
        </div>
    </header>

    <main class="account-page">
        <div class="container">

            <!-- Page Top Header -->
            <div class="page-top">
                <div>
                    <p class="eyebrow">Roast &amp; Run Members</p>
                    <h1>My Account &amp; Rewards</h1>
                    <!-- PHP: echo $member['full_name'] and $member['email'] -->
                    <p class="welcome-msg">Welcome back, <strong>Aina Rahman</strong> · aina@example.com</p>
                </div>
                <a href="auth/logout.php" class="btn-secondary">Log Out</a>
            </div>

            <!-- Membership & Points Summary Cards -->
            <div class="summary-grid">
                <div class="card status-card">
                    <p class="card-label">Membership Status</p>
                    <!-- PHP: echo $member['membership_status'] -->
                    <p class="big-value">Gold Member</p>
                    <p class="card-note">Enjoy Member Price (MP) on every drink.</p>
                </div>

                <div class="card">
                    <p class="card-label">Current Loyalty Balance</p>
                    <!-- PHP: echo $member['loyalty_points'] -->
                    <p class="big-value points-color">175 pts</p>
                    <p class="card-note">Points are added only after an order is marked Completed.</p>
                </div>

                <div class="card">
                    <p class="card-label">Next Reward Milestone</p>
                    <h3 class="milestone-heading">75 pts away from Free Drink &amp; Pastry</h3>
                    <div class="progress-track">
                        <!-- PHP: set width percentage based on ($points / 250) * 100 -->
                        <div class="progress-bar" style="width: 70%;"></div>
                    </div>
                    <p class="card-note">175 / 250 pts collected</p>
                </div>
            </div>

            <!-- Dashboard Tabs -->
            <div class="tab-bar">
                <button type="button" class="tab-btn active" id="btn-overview" onclick="showTab('overview')">Overview</button>
                <button type="button" class="tab-btn" id="btn-rewards" onclick="showTab('rewards')">Rewards &amp; Loyalty</button>
                <button type="button" class="tab-btn" id="btn-orders" onclick="showTab('orders')">My Orders</button>
                <button type="button" class="tab-btn" id="btn-profile" onclick="showTab('profile')">Profile &amp; Settings</button>
            </div>

            <!-- ================= TAB 1: OVERVIEW ================= -->
            <section id="tab-overview" class="tab-content active">
                <div class="overview-grid">

                    <!-- Recent Orders Preview -->
                    <div>
                        <p class="eyebrow">Your Activity</p>
                        <h2 class="section-title">Recent Orders</h2>
                        <p class="section-desc">3 total orders · 2 completed</p>

                        <!-- PHP: Loop latest 3 orders from database -->
                        <div class="card order-card">
                            <div class="order-card-top">
                                <div>
                                    <strong>BG-2026-0018</strong>
                                    <p class="card-note">15 Dec 2026, 10:35 AM</p>
                                </div>
                                <span class="badge badge-ready">Ready for Pickup</span>
                            </div>
                            <div class="order-card-bottom">
                                <span>3 item(s) · RM 31.50</span>
                                <a href="order_details.php?id=BG-2026-0018" class="text-link">View details &rarr;</a>
                            </div>
                        </div>

                        <div class="card order-card">
                            <div class="order-card-top">
                                <div>
                                    <strong>BG-2026-0012</strong>
                                    <p class="card-note">12 Dec 2026, 2:10 PM</p>
                                </div>
                                <span class="badge badge-completed">Completed</span>
                            </div>
                            <div class="order-card-bottom">
                                <span>1 item(s) · RM 7.50</span>
                                <a href="order_details.php?id=BG-2026-0012" class="text-link">View details &rarr;</a>
                            </div>
                        </div>

                        <div style="margin-top: 16px;">
                            <button type="button" class="btn-secondary" onclick="showTab('orders')">View all orders</button>
                        </div>
                    </div>

                    <!-- Loyalty Perks Preview -->
                    <div class="card" style="height: fit-content;">
                        <p class="eyebrow">Loyalty Programme</p>
                        <h2 class="section-title" style="font-size: 24px;">Your points, your perks.</h2>
                        <p class="section-desc">Here is what you can claim right now with your points.</p>

                        <!-- PHP: Loop top 2 rewards where cost <= $points -->
                        <ul class="perk-list">
                            <li><span>RM 5 Off Any Drink</span><strong>80 pts</strong></li>
                            <li><span>Free Basic Brew</span><strong>100 pts</strong></li>
                        </ul>

                        <button type="button" class="btn-primary" onclick="showTab('rewards')">View all rewards</button>
                    </div>

                </div>
            </section>

            <!-- ================= TAB 2: REWARDS & LOYALTY ================= -->
            <section id="tab-rewards" class="tab-content">
                <p class="eyebrow">Redeem Points</p>
                <h2 class="section-title">Available Rewards</h2>
                <p class="section-desc">Claim your points for rewards on your next pickup order.</p>

                <!-- PHP: Loop rewards from database. Add class="locked" and disabled button if $points < $reward['cost'] -->
                <div class="rewards-grid">

                    <!-- Reward 1 -->
                    <div class="card reward-card">
                        <span class="reward-tag">Discount</span>
                        <h3>RM 5 Off Any Drink</h3>
                        <p>Use on your next Roast &amp; Run pickup order.</p>
                        <div class="reward-cost">80 pts</div>
                        <form action="redeem_reward.php" method="POST" onsubmit="return confirm('Redeem RM 5 Off Any Drink for 80 pts?');">
                            <input type="hidden" name="reward_id" value="1">
                            <button type="submit" class="btn-primary">Redeem</button>
                        </form>
                    </div>

                    <!-- Reward 2 -->
                    <div class="card reward-card">
                        <span class="reward-tag">Basic Brew</span>
                        <h3>Free Basic Brew</h3>
                        <p>Redeem one Kopi Cloud or Long Black for free.</p>
                        <div class="reward-cost">100 pts</div>
                        <form action="redeem_reward.php" method="POST" onsubmit="return confirm('Redeem Free Basic Brew for 100 pts?');">
                            <input type="hidden" name="reward_id" value="2">
                            <button type="submit" class="btn-primary">Redeem</button>
                        </form>
                    </div>

                    <!-- Reward 3 -->
                    <div class="card reward-card">
                        <span class="reward-tag">Artisan Brew</span>
                        <h3>Free Artisan Brew</h3>
                        <p>Claim a Gula Apong Latte or Orange Cold Brew.</p>
                        <div class="reward-cost">150 pts</div>
                        <form action="redeem_reward.php" method="POST" onsubmit="return confirm('Redeem Free Artisan Brew for 150 pts?');">
                            <input type="hidden" name="reward_id" value="3">
                            <button type="submit" class="btn-primary">Redeem</button>
                        </form>
                    </div>

                    <!-- Reward 4 (Insufficient Points State) -->
                    <div class="card reward-card locked">
                        <span class="reward-tag">Bundle</span>
                        <h3>Free Drink &amp; Pastry</h3>
                        <p>One signature drink paired with any pastry.</p>
                        <div class="reward-cost">250 pts</div>
                        <button type="button" class="btn-primary" disabled>Need 75 more pts</button>
                    </div>

                </div>

                <!-- Loyalty History Table -->
                <div class="section-spacer">
                    <div class="table-header-row">
                        <div>
                            <h2 class="section-title">Loyalty History</h2>
                            <p class="section-desc">Track points earned from completed orders and redeemed rewards.</p>
                        </div>
                        <div class="filter-buttons">
                            <button type="button" class="filter-btn active" onclick="filterHistory('all', this)">All</button>
                            <button type="button" class="filter-btn" onclick="filterHistory('earned', this)">Earned</button>
                            <button type="button" class="filter-btn" onclick="filterHistory('redeemed', this)">Redeemed</button>
                        </div>
                    </div>

                    <div class="card table-box">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Activity</th>
                                    <th>Order ID</th>
                                    <th>Points</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody">
                                <!-- PHP: Loop loyalty_history rows here -->
                                <tr data-type="earned">
                                    <td>16 Dec 2026</td>
                                    <td>Completed order (2 drinks)</td>
                                    <td>ORD-1042</td>
                                    <td class="pts-earned">+20 pts</td>
                                </tr>
                                <tr data-type="redeemed">
                                    <td>14 Dec 2026</td>
                                    <td>Redeemed: RM 5 Off Any Drink</td>
                                    <td>-</td>
                                    <td class="pts-redeemed">-80 pts</td>
                                </tr>
                                <tr data-type="earned">
                                    <td>11 Dec 2026</td>
                                    <td>Completed order (1 drink)</td>
                                    <td>ORD-1029</td>
                                    <td class="pts-earned">+10 pts</td>
                                </tr>
                                <tr data-type="earned">
                                    <td>08 Dec 2026</td>
                                    <td>Completed order (3 drinks)</td>
                                    <td>ORD-1015</td>
                                    <td class="pts-earned">+30 pts</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ================= TAB 3: MY ORDERS ================= -->
            <section id="tab-orders" class="tab-content">
                <p class="eyebrow">Order History</p>
                <h2 class="section-title">My Orders</h2>
                <p class="section-desc">View your current and past orders, including pickup status. Payment is collected at the counter.</p>

                <div class="card table-box">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date &amp; Time</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- PHP: Loop customer orders here -->
                            <tr>
                                <td><strong>BG-2026-0018</strong></td>
                                <td>15 Dec 2026, 10:35 AM</td>
                                <td>RM 31.50</td>
                                <td><span class="badge badge-ready">Ready for Pickup</span></td>
                                <td><a href="order_details.php?id=BG-2026-0018" class="text-link">View</a></td>
                            </tr>
                            <tr>
                                <td><strong>BG-2026-0012</strong></td>
                                <td>12 Dec 2026, 2:10 PM</td>
                                <td>RM 7.50</td>
                                <td><span class="badge badge-completed">Completed</span></td>
                                <td><a href="order_details.php?id=BG-2026-0012" class="text-link">View</a></td>
                            </tr>
                            <tr>
                                <td><strong>BG-2026-0007</strong></td>
                                <td>08 Dec 2026, 9:20 AM</td>
                                <td>RM 23.50</td>
                                <td><span class="badge badge-completed">Completed</span></td>
                                <td><a href="order_details.php?id=BG-2026-0007" class="text-link">View</a></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ================= TAB 4: PROFILE & SETTINGS ================= -->
            <section id="tab-profile" class="tab-content">
                <p class="eyebrow">Account Settings</p>
                <h2 class="section-title">Profile &amp; Settings</h2>
                <p class="section-desc">Update your name, phone number, or password.</p>

                <!-- PHP: Handle POST request in update_profile.php -->
                <?php
                    $stmt = $conn->prepare("SELECT Full_Name, Email, Phone_Number FROM user_information WHERE userId = ?");
                    if (!$stmt) {
                        die("Prepare failed: " . $conn->error);
                    }

                    $stmt->bind_param("s", $_SESSION['user_id']);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    $stmt->close();                    
                ?>
                <form action="member/update_profile.php" method="POST" class="card profile-box">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo "$row[Full_Name]"?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo "$row[Email]"?>" readonly>
                        <span class="help-text">Email editing is not allowed.</span>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo "$row[Phone_Number]"?>" required>
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Leave blank to keep current password">
                        <span class="help-text">6–8 characters, 1 uppercase, 1 number, 1 special character, no spaces.</span>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password">
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="submit" class="btn-primary">Save Changes</button>
                        <a href="auth/logout.php" class="btn-secondary">Log Out</a>
                    </div>
                </form>
            </section>

        </div>
    </main>

    <!-- Footer (same as index.php) -->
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
                    <li><a href="index.php#menu">Our menu</a></li>
                    <li><a href="account.html?tab=rewards" onclick="showTab('rewards'); return false;">Member rewards</a></li>
                    <li><a href="#kiosk-hours">Pickup information</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; 2026 Roast &amp; Run. Proudly brewed in Kuching.
        </div>
    </footer>

    <!-- Simple JS for Tab Switching & History Filter -->
    <script>
        function showTab(tabName) {
            var contents = document.querySelectorAll(".tab-content");
            var buttons = document.querySelectorAll(".tab-btn");

            for (var i = 0; i < contents.length; i++) {
                contents[i].classList.remove("active");
            }
            for (var j = 0; j < buttons.length; j++) {
                buttons[j].classList.remove("active");
            }

            var targetPanel = document.getElementById("tab-" + tabName);
            var targetBtn = document.getElementById("btn-" + tabName);

            if (targetPanel && targetBtn) {
                targetPanel.classList.add("active");
                targetBtn.classList.add("active");
            }
        }

        function filterHistory(type, clickedBtn) {
            var buttons = document.querySelectorAll(".filter-btn");
            for (var i = 0; i < buttons.length; i++) {
                buttons[i].classList.remove("active");
            }
            clickedBtn.classList.add("active");

            var rows = document.querySelectorAll("#historyTableBody tr");
            for (var j = 0; j < rows.length; j++) {
                var rowType = rows[j].getAttribute("data-type");
                rows[j].style.display = (type === "all" || rowType === type) ? "" : "none";
            }
        }

        // Open the right tab when coming from index.php (?tab=rewards or ?tab=orders)
        var params = new URLSearchParams(window.location.search);
        var openTab = params.get("tab");
        if (openTab) {
            showTab(openTab);
        }
    </script>

</body>
</html>