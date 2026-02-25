<?php
/**
 * GATEKEEPER LOGIC: Must be at the very top
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

// Security & Admin Checks
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$is_admin = isset($_SESSION['is_admin']) ? $_SESSION['is_admin'] : ($_SESSION['user_id'] == 1);
if (!$is_admin) {
    header("Location: dashboard.php");
    exit();
}

// Handle delete action
if (isset($_GET['delete'])) {
    $product_id = intval($_GET['delete']);
    
    $img_stmt = $conn->prepare("SELECT image_url FROM products WHERE id = ?");
    $img_stmt->bind_param("i", $product_id);
    $img_stmt->execute();
    $img_result = $img_stmt->get_result();
    $img_data = $img_result->fetch_assoc(); 
    $img_stmt->close();
    
    $delete_stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $delete_stmt->bind_param("i", $product_id);
    if ($delete_stmt->execute()) {
        if (!empty($img_data['image_url']) && file_exists($img_data['image_url'])) {
            unlink($img_data['image_url']);
        }
        $_SESSION['success_message'] = "Product deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting product.";
    }
    $delete_stmt->close();
    
    header("Location: admin_dashboard.php");
    exit();
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$products_result = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Crumbline Bakery</title>
    <link rel="stylesheet" href="Css/shared.css">
    <link rel="stylesheet" href="Css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        .product-overlay {
            display: flex;
            gap: 12px;
            justify-content: center;
            align-items: center;
            background: rgba(0, 0, 0, 0.5);
        }

        .icon-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 18px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .btn-icon-edit { background-color: #ffffff; color: #4b5563; }
        .btn-icon-edit:hover { background-color: #f3f4f6; transform: scale(1.1); }
        .btn-icon-archive { background-color: #ffffff; color: #4b5563; }
        .btn-icon-archive:hover { background-color: #fef3c7; color: #b45309; transform: scale(1.1); }
        .btn-icon-delete { background-color: #ef4444; color: #ffffff; }
        .btn-icon-delete:hover { background-color: #dc2626; transform: scale(1.1); }

        /* Modal Styles */
        .modal {
            display: none; 
            position: fixed; 
            z-index: 2000; 
            left: 0; 
            top: 0; 
            width: 100%; 
            height: 100%; 
            background-color: rgba(0,0,0,0.6);
            backdrop-filter: blur(3px);
        }

        .modal-content {
            background: linear-gradient(135deg, #f36aca 50%, #b544e2 100%); 
            color: white;
            margin: 5% auto; 
            padding: 25px; 
            width: 40%; 
            min-width: 350px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.4);
            border: none;
        }

        .form-input {
            width: 100%; 
            margin: 10px 0; 
            padding: 10px;
            border: 1px solid #000000;
            border-radius: 4px;
            background: white;
            color: black;
        }

        .btn-add-product {
            background: linear-gradient(to right, #ec4899, #a855f7);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: opacity 0.3s;
        }
        .btn-add-product:hover { opacity: 0.9; }

        .product-quantity-badge {
            font-size: 0.9rem;
            color: #ffffff;
            opacity: 0.9;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 12px;
        }
        
        /* Highlight low stock */
        .out-of-stock {
            background: #ef4444;
            color: white;
            opacity: 1;
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="header-content">
            <div class="header-left">
                <h1 class="logo">Crumbline Bakery</h1>
                <span class="admin-badge">Admin</span>
            </div>
            <div class="header-actions">
                <a href="dashboard.php" class="header-btn btn-outline">Store</a>
                <div class="user-info">
                    <span class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?></span>
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                </div>
                <a href="logout.php" class="header-btn btn-ghost">Logout</a>
            </div>
        </div>
    </header>

    <div class="admin-wrapper">
        <main class="admin-main">
            <div class="page-header">
                <div class="page-header-content">
                    <h2 class="page-title">Products</h2>
                    <p class="page-subtitle"><?php echo $products_result->num_rows; ?> active items</p>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <a href="admin_archives.php" class="btn-outline" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; text-decoration: none; border-radius: 6px; color: #4b5563; border: 1px solid #e5e7eb; background: white; font-weight: 500;">
                        <i class="fas fa-box-archive"></i> View Archives
                    </a>
                    <button class="btn-add-product" onclick="openAddModal()">Add Product</button>
                </div>
            </div>

            <?php if ($success_message): ?>
                <div class="alert alert-success" style="padding: 15px; background: #dcfce7; color: #166534; border-radius: 6px; margin-bottom: 20px;">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <div class="products-grid">
                <?php if ($products_result->num_rows > 0): ?>
                    <?php while ($product = $products_result->fetch_assoc()): 
                        $qty = $product['quantity'] ?? 0;
                        $qtyClass = ($qty <= 0) ? 'out-of-stock' : '';
                    ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="">
                                <div class="product-overlay">
                                    <button class="icon-btn btn-icon-edit" onclick='openEditModal(<?php echo json_encode($product); ?>)' title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button class="icon-btn btn-icon-archive" onclick="confirmArchive(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>')" title="Archive">
                                        <i class="fas fa-archive"></i>
                                    </button>
                                    <button class="icon-btn btn-icon-delete" onclick="confirmDelete(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <p>$<?php echo number_format($product['price'], 2); ?></p>
                                    <span class="product-quantity-badge <?php echo $qtyClass; ?>">
                                        <?php echo ($qty <= 0) ? 'Sold Out' : 'Stock: ' . $qty; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; grid-column: 1/-1; padding: 40px; color: #666;">No active products found.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <div id="addProductModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 15px;">Add New Bakery Item</h3>
            <form action="admin_products.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <input type="text" name="product_name" class="form-input" placeholder="Product Name" required>
                <input type="number" step="0.01" name="product_price" class="form-input" placeholder="Price (e.g. 5.00)" required>
                <input type="number" name="product_quantity" class="form-input" placeholder="Stock Quantity" required>
                <textarea name="product_description" class="form-input" placeholder="Description" style="height: 80px;"></textarea>
                <label style="font-size: 0.8rem; color: #fff;">Product Image:</label>
                <input type="file" name="product_image" required style="width: 100%; margin: 10px 0;">
                <div style="display: flex; gap: 10px; margin-top: 15px;">
                    <button type="submit" class="btn-add-product" style="flex: 2;">Save Product</button>
                    <button type="button" onclick="closeModal('addProductModal')" style="flex: 1; background: #ccc; color: #333; border:none; padding: 10px 15px; border-radius: 4px; cursor: pointer; font-weight: bold;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 15px;">Edit Bakery Item</h3>
            <form action="admin_products.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="product_id" id="edit_product_id">
                <input type="hidden" name="existing_image" id="edit_existing_image">
                <input type="text" name="product_name" id="edit_product_name" class="form-input" placeholder="Product Name" required>
                <input type="number" step="0.01" name="product_price" id="edit_product_price" class="form-input" placeholder="Price" required>
                <input type="number" name="product_quantity" id="edit_product_quantity" class="form-input" placeholder="Stock Quantity" required>
                <textarea name="product_description" id="edit_product_description" class="form-input" placeholder="Description" style="height: 80px;"></textarea>
                <label style="font-size: 0.8rem; color: #fff;">Change Image (Leave blank to keep current):</label>
                <input type="file" name="product_image" style="width: 100%; margin: 10px 0;">
                <div style="display: flex; gap: 10px; margin-top: 15px;">
                    <button type="submit" class="btn-add-product" style="flex: 2;">Update Product</button>
                    <button type="button" onclick="closeModal('editProductModal')" style="flex: 1; background: #ccc; color: #333; border:none; padding: 10px 15px; border-radius: 4px; cursor: pointer; font-weight: bold;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <form id="archiveForm" method="POST" action="admin_products.php" style="display: none;">
        <input type="hidden" name="action" value="archive">
        <input type="hidden" name="product_id" id="archive_product_id" value="">
    </form>

    <script>
        function openAddModal() {
            const modal = document.getElementById('addProductModal');
            modal.querySelector('form').reset();
            modal.style.display = 'block';
        }

        function openEditModal(product) {
            document.getElementById('edit_product_id').value = product.id;
            document.getElementById('edit_product_name').value = product.name;
            document.getElementById('edit_product_price').value = product.price;
            document.getElementById('edit_product_quantity').value = product.quantity;
            document.getElementById('edit_product_description').value = product.description;
            document.getElementById('edit_existing_image').value = product.image_url;
            document.getElementById('editProductModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function confirmArchive(productId, productName) {
            if (confirm(`Move "${productName}" to archives?`)) {
                document.getElementById('archive_product_id').value = productId;
                document.getElementById('archiveForm').submit();
            }
        }

        function confirmDelete(productId, productName) {
            if (confirm(`Permanently delete "${productName}"? This cannot be undone.`)) {
                window.location.href = `admin_dashboard.php?delete=${productId}`;
            }
        }

        // Close when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = "none";
            }
        }

        // Close on ESC key
        document.addEventListener('keydown', function(event) {
            if (event.key === "Escape") {
                document.querySelectorAll('.modal').forEach(m => m.style.display = 'none');
            }
        });
    </script>
</body>
</html>