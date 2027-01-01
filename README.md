# TMF3973-WEB-APPLICATION-G02-ROAST&RUN_ORDERING-SYSTEM

## Database Connection
Database connection is inside the config folder, db.php

## Authentication
In your php file, require member_auth.php or staff_auth.php to check whether a user is a member role or an admin role

## Database
SQL database are all inside the sql database folder

## How to use (for local)
Put this in your xampp/htdocs/your_folder_name, start Apache and MySQL, then open http://localhost/your_folder_name/index.php.

The root index.php is the merged home page and reads products from menu_items. Import the menu table and initial products from sql database/database.sql before using it.

The old index.html forwards to index.php and preserves its query string and section anchor. The file index/index.php is the teammate's original reference copy; the active home page is the root index.php.

See HOME-MERGE-LOG.md for the merge details and validation.

## Cart, Checkout and Receipt

Add products from index.php, open cart.html, then use member/checkout.php to place an order with a member account. Cart quantities are held in the PHP session; product details and prices are read from menu_items. Successful checkout saves orders, order_items and receipts together.

The old checkout.html and receipt.html addresses forward to the PHP pages. Quantity updates use JavaScript requests without reloading the cart page. The current payment method is Pay at Counter.

Add to Cart submits in the background and updates the homepage cart count while keeping the visitor on the menu. The cart opens when the visitor clicks Cart.

## My Account and Authentication

Use account.php after logging in with a member account. It displays the member's SQL profile and recent orders. Profile & Settings saves name, phone and an optional new password. Log Out uses the account page buttons and clears the session cart while retaining SQL orders and receipts.

The old account.html address forwards to account.php. My Orders continues to open member/orders.php. Existing cart, checkout and receipt logic is retained.

See ACCOUNT-AUTH-MERGE-LOG.md for the selected teammate changes, validation and beginner test steps. Keep using this outer project directory; the same-named subfolder is the original teammate update source.

See ANDREAN-SQL-LOG.md for the changed files, database notes, beginner testing steps and known integration issues.
