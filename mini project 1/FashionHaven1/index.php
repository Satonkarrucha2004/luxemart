<?php
// Session start must be the very first line to handle user login state.
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'fashionhaven1');

// Create database connection
try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Define the structure of the homepage sections and subsections
$sections = [
    'women' => [
        'title' => "Women's Collection",
        'subsections' => [ 'saree' => 'Sarees', 'suit' => 'Suits', 'accessories' => 'Accessories' ],
        'products' => []
    ],
    'men' => [
        'title' => "Men's Collection",
        'subsections' => [ 'shirt' => 'Shirts', 'jeans' => 'Jeans', 'watch' => 'Watches' ],
        'products' => []
    ],
    'kids' => [
        'title' => "Kids' Collection",
        'subsections' => [ 'tshirt' => 'T-Shirts', 'toys' => 'Toys', 'footwear' => 'Footwear' ],
        'products' => []
    ]
];

// Fetch products for each section, ordering by the newest first.
foreach ($sections as $category => &$section_data) {
    foreach ($section_data['subsections'] as $subcategory => $subcategory_title) {
        // The ORDER BY date_added DESC clause is important here
        $stmt = $pdo->prepare("SELECT * FROM products WHERE category = :category AND subcategory = :subcategory ORDER BY date_added DESC LIMIT 4");
        $stmt->execute(['category' => $category, 'subcategory' => $subcategory]);
        $section_data['products'][$subcategory] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
unset($section_data); 

// Helper function to assign fallback images
function assign_product_images(&$products_array) {
    foreach ($products_array as &$product) {
        if (empty($product['image'])) {
            $product['image'] = 'https://placehold.co/600x900?text='.urlencode($product['name']).'&font=montserrat';
        }
    }
    unset($product);
}

// Apply the image assignment to all fetched products
foreach ($sections as &$section_data) {
    foreach($section_data['products'] as &$product_list) {
         assign_product_images($product_list);
    }
}
unset($section_data);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fashion Haven - Style for Everyone</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #333;
            --secondary-color: #e63946;
            --light-color: #f8f9fa;
            --dark-color: #212529;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        html { scroll-behavior: smooth; }
        body { background-color: var(--light-color); color: var(--dark-color); line-height: 1.6; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        
        header { background-color: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 100; }
        .header-container { display: flex; justify-content: space-between; align-items: center; padding: 20px 0; }
        .logo { font-size: 24px; font-weight: 700; color: var(--primary-color); text-decoration: none; }
        .logo span { color: var(--secondary-color); }
        nav ul { display: flex; align-items: center; list-style: none; }
        nav ul li { margin-left: 25px; }
        nav ul li a { text-decoration: none; color: var(--dark-color); font-weight: 500; transition: color 0.3s ease; }
        nav ul li a:hover { color: var(--secondary-color); }

        .hero { min-height: 500px; background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('https://plus.unsplash.com/premium_photo-1673977134085-a14d9a36b87e?q=80&w=688&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D') center/cover; display: flex; align-items: center; text-align: center; color: white; }
        .hero-content { width: 100%;}
        .hero-content h1 { font-size: 48px; margin-bottom: 10px; }
        .hero-content p { font-size: 18px; }
        
        .homepage-section { padding: 50px 0; border-bottom: 1px solid #e0e0e0; }
        .section-title { text-align: center; margin-bottom: 40px; }
        .section-title h2 { font-size: 32px; margin-bottom: 10px; }
        
        .subsection { margin-bottom: 50px; }
        .subsection-title { font-size: 24px; font-weight: 600; margin-bottom: 25px; border-bottom: 2px solid var(--secondary-color); padding-bottom: 10px; display: inline-block; }

        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 30px; }
        .product-card { background-color: white; border-radius: 8px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.08); transition: all 0.3s ease; position: relative; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.12); }
        .product-img { width: 100%; height: 280px; object-fit: cover; display: block; }
        .product-info { padding: 20px; text-align: center;}
        .product-info h3 { margin-bottom: 10px; font-size: 18px; color: var(--primary-color); }
        .product-price { font-weight: 700; color: var(--secondary-color); margin-bottom: 15px; font-size: 16px; }
        .add-to-cart { width: 100%; background-color: var(--primary-color); color: white; border: none; padding: 12px; border-radius: 4px; cursor: pointer; transition: background-color 0.3s ease; font-weight: 600; }
        .add-to-cart:hover { background-color: var(--dark-color); }
        
        /* --- THIS IS THE CSS FOR THE NEW ARRIVAL BADGE --- */
        .new-arrival-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background-color: var(--secondary-color);
            color: white;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 700;
            border-radius: 4px;
            z-index: 10;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* --- Footer, Cart, and other styles remain the same --- */
        footer { background-color: var(--dark-color); color: white; padding: 50px 0 20px; }
        .copyright { text-align: center; padding-top: 20px; font-size: 14px; }
        .cart-modal { position: fixed; top: 0; right: -100%; width: 400px; height: 100%; background-color: white; box-shadow: -5px 0 15px rgba(0,0,0,0.1); z-index: 1000; transition: all 0.3s ease; display: flex; flex-direction: column; }
        .cart-modal.active { right: 0; }
        .cart-header { display: flex; justify-content: space-between; align-items: center; padding: 20px; border-bottom: 1px solid #e9ecef; }
        .close-cart { background: none; border: none; font-size: 24px; cursor: pointer; color: #6c757d; }
        .cart-items { padding: 20px; flex-grow: 1; overflow-y: auto; }
        .cart-footer { padding: 20px; border-top: 1px solid #e9ecef; }
        .cart-total { text-align: right; font-size: 18px; font-weight: 700; margin-bottom: 15px; }
        .checkout-btn { width: 100%; }
        .overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 999; opacity: 0; visibility: hidden; transition: all 0.3s ease; }
        .overlay.active { opacity: 1; visibility: visible; }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <a href="index.php" class="logo">Fashion<span>Haven</span></a>
            <nav>
                <ul>
                    <li><a href="#women-section">Women</a></li>
                    <li><a href="#men-section">Men</a></li>
                    <li><a href="#kids-section">Kids</a></li>
                    <li><a href="#" class="cart-icon" id="cart-icon"><i class="fas fa-shopping-cart"></i><span class="cart-count">0</span></a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="#" style="font-weight: 600;"><i class="fas fa-user"></i> <?= htmlspecialchars($_SESSION['username']) ?></a></li>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php"><i class="fas fa-user"></i> Login</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Hero Banner -->
    <div class="hero">
        <div class="hero-content">
            <h1>Your Style, Your Story</h1>
            <p>Discover curated collections for every occasion.</p>
        </div>
    </div>

    <!-- Main Content Area -->
    <main>
        <?php foreach ($sections as $category => $section_data): ?>
            <section id="<?= $category ?>-section" class="homepage-section">
                <div class="container">
                    <div class="section-title">
                        <h2><?= htmlspecialchars($section_data['title']) ?></h2>
                    </div>
                    <?php foreach ($section_data['subsections'] as $subcategory => $subcategory_title): ?>
                        <?php if (!empty($section_data['products'][$subcategory])): ?>
                            <div class="subsection">
                                <h3 class="subsection-title"><?= htmlspecialchars($subcategory_title) ?></h3>
                                <div class="product-grid">
                                    <?php foreach ($section_data['products'][$subcategory] as $product): ?>
                                        <div class="product-card">
                                            
                                            <!-- THIS IS THE PHP LOGIC THAT ADDS THE "NEW" BADGE -->
                                            <?php
                                                // Check if the product has a date_added and if it's within the last 7 days
                                                if (!empty($product['date_added'])) {
                                                    $product_date = strtotime($product['date_added']);
                                                    // This gets the timestamp for exactly 7 days ago
                                                    $seven_days_ago = strtotime('-7 days');
                                                    if ($product_date > $seven_days_ago) {
                                                        echo '<span class="new-arrival-badge">New</span>';
                                                    }
                                                }
                                            ?>
                                            <!-- END OF BADGE LOGIC -->

                                            <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-img">
                                            <div class="product-info">
                                                <h3><?= htmlspecialchars($product['name']) ?></h3>
                                                <div class="product-price">₹<?= number_format($product['price']) ?></div>
                                                <button class="add-to-cart" data-id="<?= $product['id'] ?>" data-name="<?= htmlspecialchars($product['name']) ?>" data-price="<?= $product['price'] ?>" data-image="<?= htmlspecialchars($product['image']) ?>">Add to Cart</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </main>

    <!-- Footer -->
    <footer id="footer-contact">
        <div class="container">
            <div class="copyright">
                <p>© <?php echo date('Y'); ?> FashionHaven. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Cart Modal, Overlay, and JavaScript remain the same -->
    <div class="cart-modal" id="cart-modal">
        <div class="cart-header"><h3>Your Cart</h3><button class="close-cart" id="close-cart-btn">×</button></div>
        <div class="cart-items" id="cart-items"></div>
        <div class="cart-footer">
            <div class="cart-total">Total: ₹<span id="cart-total">0.00</span></div>
            <button class="btn checkout-btn" id="checkout-btn">Proceed to Checkout</button>
        </div>
    </div>
    <div class="overlay" id="overlay"></div>

    <script>
        // The JavaScript for the cart functionality remains unchanged.
        document.addEventListener('DOMContentLoaded', function() {
            const cartIcon = document.getElementById('cart-icon');
            const cartModal = document.getElementById('cart-modal');
            const closeCartBtn = document.getElementById('close-cart-btn');
            const overlay = document.getElementById('overlay');
            const cartItemsContainer = document.getElementById('cart-items');
            const cartTotalEl = document.getElementById('cart-total');
            const cartCountEl = document.querySelector('.cart-count');
            const addToCartBtns = document.querySelectorAll('.add-to-cart');
            const checkoutBtn = document.getElementById('checkout-btn');
            const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            const openCart = (e) => { if (e) e.preventDefault(); cartModal.classList.add('active'); overlay.classList.add('active'); document.body.style.overflow = 'hidden'; };
            const closeCart = () => { cartModal.classList.remove('active'); overlay.classList.remove('active'); document.body.style.overflow = 'auto'; };
            cartIcon.addEventListener('click', openCart);
            closeCartBtn.addEventListener('click', closeCart);
            overlay.addEventListener('click', closeCart);
            addToCartBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id, name = this.dataset.name, price = parseFloat(this.dataset.price), image = this.dataset.image;
                    const existingItem = cart.find(item => item.id === id);
                    if (existingItem) { existingItem.quantity += 1; } else { cart.push({ id, name, price, image, quantity: 1 }); }
                    updateCart(); openCart();
                });
            });
            function updateCart() { renderCartItems(); renderTotal(); saveCartToLocalStorage(); }
            function renderCartItems() {
                cartItemsContainer.innerHTML = '';
                if (cart.length === 0) { cartItemsContainer.innerHTML = '<p style="text-align: center; color: #6c757d;">Your cart is empty</p>'; return; }
                cart.forEach(item => {
                    const cartItemEl = document.createElement('div');
                    cartItemEl.innerHTML = `<div style="display:flex;align-items:center;margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e9ecef;"><img src="${item.image}" alt="${item.name}" style="width:80px;height:80px;object-fit:cover;margin-right:15px;border-radius:4px;"><div style="flex:1;"><h4>${item.name}</h4><div style="color:var(--secondary-color);font-weight:700;">₹${item.price.toFixed(2)}</div><div><button class="quantity-btn decrease" data-id="${item.id}" style="border:1px solid #ddd;width:25px;height:25px;cursor:pointer;">-</button><span style="margin:0 10px;">${item.quantity}</span><button class="quantity-btn increase" data-id="${item.id}" style="border:1px solid #ddd;width:25px;height:25px;cursor:pointer;">+</button></div></div><button class="remove-item" data-id="${item.id}" title="Remove item" style="background:none;border:none;color:var(--secondary-color);font-size:20px;cursor:pointer;">×</button></div>`;
                    cartItemsContainer.appendChild(cartItemEl);
                });
                addCartItemEventListeners();
            }
            function addCartItemEventListeners() {
                document.querySelectorAll('.decrease').forEach(btn => btn.addEventListener('click', () => changeQuantity(btn.dataset.id, 'decrease')));
                document.querySelectorAll('.increase').forEach(btn => btn.addEventListener('click', () => changeQuantity(btn.dataset.id, 'increase')));
                document.querySelectorAll('.remove-item').forEach(btn => { btn.addEventListener('click', () => { cart = cart.filter(item => item.id !== btn.dataset.id); updateCart(); }); });
            }
            function changeQuantity(id, action) {
                const item = cart.find(item => item.id === id);
                if (!item) return;
                if (action === 'increase') { item.quantity++; } else if (action === 'decrease') { if (item.quantity > 1) item.quantity--; else cart = cart.filter(cartItem => cartItem.id !== id); }
                updateCart();
            }
            function renderTotal() {
                const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
                const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
                cartTotalEl.textContent = total.toFixed(2);
                cartCountEl.textContent = totalItems;
            }
            function saveCartToLocalStorage() { localStorage.setItem('cart', JSON.stringify(cart)); }
            checkoutBtn.addEventListener('click', () => {
                if (cart.length === 0) { alert('Your cart is empty!'); return; }
                if (!isLoggedIn) { alert('Please login to proceed to checkout.'); window.location.href = 'login.php'; return; }
                fetch('update_cart_session.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(cart) })
                .then(response => response.json()).then(data => { if (data.success) window.location.href = 'checkout.php'; else alert('Could not proceed. Please try again.'); });
            });
            updateCart();
        });
    </script>
</body>
</html>