<?php
/**
 * GATEKEEPER LOGIC: Must be at the very top
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config.php';

$user_name = $_SESSION['user_name'];
$user_id = $_SESSION['user_id'];

// Get cart count
$cart_stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();
$cart_data = $cart_result->fetch_assoc();
$cart_count = $cart_data['total'] ?? 0;
$cart_stmt->close();

// Fetch only in-stock items
$products_query = "SELECT * FROM products WHERE quantity > 0 ORDER BY created_at DESC";
$products_result = $conn->query($products_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crumbline Bakery - Home</title>
    <link rel="stylesheet" href="css/shared.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        /* ALIGNMENT FIXES */
        .pastry-card {
            display: flex;
            flex-direction: column;
            height: 100%; /* Ensures all cards in a row match height */
        }

        .card-content {
            display: flex;
            flex-direction: column;
            flex-grow: 1; /* Makes content fill the available card height */
            padding: 20px;
        }

        .card-description {
            flex-grow: 1; /* PUSHES THE FOOTER DOWN: Takes up all extra space */
            margin-bottom: 20px;
            color: #d1d1d1;
        }

        .card-footer {
            display: flex;
            justify-content: space-between; /* Price left, Button right */
            align-items: center;
            margin-top: auto; /* Final safety anchor to stay at bottom */
            padding-top: 10px;
        }

        .card-price {
            font-size: 1.5rem;
            font-weight: bold;
            color: #e266d8;
        }

        /* Matches your screenshot button style */
        .card-button {
            background-color: #e266d8;
            color: white;
            padding: 10px 18px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }
    </style>
</head>
<body>
    <header class="landing-header">
        <h1 class="logo">Crumbline Bakery</h1>
        <nav class="nav-menu">
            <a href="#menu" class="nav-link">Menu</a>
            <a href="#about" class="nav-link">About</a>
            <a href="#contact" class="nav-link">Contact</a>
        </nav>
        <div class="header-actions">
            <a href="cart.php" class="cart-link">
                🛒 Cart <span class="cart-badge"><?php echo $cart_count; ?></span>
            </a>
            <span class="user-greeting">Hi, <?php echo htmlspecialchars($user_name); ?>!</span>
            <a href="logout.php" class="logout-link">Logout</a>
        </div>
    </header>
    
    <div class="main-content">
        <div class="landing-container">
            <section class="hero-section">
                <h2 class="hero-title">Signature Bakes & Sweets</h2>
                <p class="hero-subtitle">Made with the finest ingredients, served fresh every time.</p>
                <a href="#menu" class="hero-cta">Browse Menu</a>
            </section>
            
            <section class="menu-section" id="menu">
                <h3 class="section-title">Today’s Sweet Highlights</h3>
                <p class="section-subtitle">Our Signature Handcrafted Cheesecakes & Breads.</p>
                
                <?php if ($products_result->num_rows > 0): ?>
                    <div class="pastry-cards" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px;">
                        <?php 
                        $card_index = 0;
                        while ($product = $products_result->fetch_assoc()): 
                            $card_index++;
                            $show_badge = false;
                            $badge_text = '';
                            $badge_class = '';
                            
                            if ($card_index === 1) {
                                $show_badge = true; $badge_text = 'Best Seller';
                            } elseif ($product['quantity'] <= 5) {
                                $show_badge = true; $badge_text = 'Low Stock'; $badge_class = 'low-stock';
                            } elseif ($card_index === 2) {
                                $show_badge = true; $badge_text = 'New'; $badge_class = 'new';
                            }
                            
                            $image_url = (!empty($product['image_url']) && file_exists($product['image_url'])) 
                                         ? htmlspecialchars($product['image_url']) 
                                         : 'images/placeholder.png';
                        ?>
                            <div class="pastry-card">
                                <?php if ($show_badge): ?>
                                    <div class="card-badge <?php echo $badge_class; ?>"><?php echo $badge_text; ?></div>
                                <?php endif; ?>
                                
                                <div class="card-image-wrapper">
                                    <img src="<?php echo $image_url; ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                         class="card-image">
                                </div>
                                
                                <div class="card-content">
                                    <h3 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                                    
                                    <p class="card-description">
                                        <?php echo htmlspecialchars($product['description']); ?>
                                    </p>
                                    
                                    <div class="card-footer">
                                        <span class="card-price">$<?php echo number_format($product['price'], 2); ?></span>
                                        <button class="card-button add-to-cart" 
                                                data-name="<?php echo htmlspecialchars($product['name']); ?>" 
                                                data-price="<?php echo $product['price']; ?>">
                                            Add to Cart
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-products">
                        <div class="empty-icon">🥐</div>
                        <h3>No Bakes Today — But Happiness Returns Tomorrow!</h3>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <footer class="site-footer">
        <p>&copy; 2026 CrumblineBakery. All rights reserved. Stronger Together, Sweeter Forever.❤️.</p>
    </footer>

    <script>
        document.querySelectorAll('.add-to-cart').forEach(button => {
            button.addEventListener('click', function() {
                const itemName = this.getAttribute('data-name');
                const itemPrice = this.getAttribute('data-price');
                this.disabled = true;
                this.textContent = 'Adding...';
                
                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `item_name=${encodeURIComponent(itemName)}&item_price=${itemPrice}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.querySelector('.cart-badge').textContent = data.cart_count;
                        this.textContent = 'Added! ✓';
                        setTimeout(() => {
                            this.textContent = 'Add to Cart';
                            this.disabled = false;
                        }, 2000);
                    }
                });
            });
        });
    </script>
</body>
</html>