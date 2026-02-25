<?php
/**
 * GATEKEEPER LOGIC: Must be at the very top
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

// 1. Security Check: Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. Admin Check
$is_admin = isset($_SESSION['is_admin']) ? $_SESSION['is_admin'] : ($_SESSION['user_id'] == 1);

if (!$is_admin) {
    header("Location: dashboard.php");
    exit();
}

// Fetch archived products
$query = "SELECT * FROM archived_products ORDER BY archived_at DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Archived Products - Crumbline Bakery</title>
    <link rel="stylesheet" href="Css/shared.css">
    <link rel="stylesheet" href="Css/admin.css">
    <style>
        /* Modern Table Styling */
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .admin-table th {
            background-color: #f8fafc;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.025em;
            padding: 16px;
            text-align: left;
            border-bottom: 2px solid #edf2f7;
        }

        .admin-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
            color: #334155;
        }

        /* Product Image Style */
        .product-img-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            display: block;
        }

        .product-name-wrapper {
            display: flex;
            flex-direction: column;
        }

        .product-id-hint {
            font-size: 11px;
            color: #94a3b8;
            font-weight: 400;
        }

        /* Restore Button Styling */
        .btn-restore {
            background-color: #dcfce7; /* Light Green background */
            color: #15803d;           /* Dark Green text */
            padding: 8px 20px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-restore:hover {
            background-color: #bbf7d0;
            transform: scale(1.02);
        }

        .actions-cell {
            text-align: right;
        }

        .empty-state {
            text-align: center;
            padding: 60px !important;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <header class="admin-header" style="margin-bottom: 30px;">
            <div class="header-content">
                <div class="header-left" style="display: flex; align-items: center; gap: 15px;">
                    <h1 style="margin: 0; font-size: 1.5rem;">Archives</h1>
                    <span class="admin-badge" style="background: #f1f5f9; color: #475569; padding: 4px 12px; border-radius: 99px; font-size: 12px; font-weight: 600;">Secure Vault</span>
                </div>
                <a href="admin_dashboard.php" class="header-btn btn-outline" style="text-decoration: none; padding: 8px 16px; border: 1px solid #cbd5e1; border-radius: 6px; color: #d46fcf;">Back to Dashboard</a>
            </div>
        </header>

        <main class="admin-main">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>PICTURE</th>
                        <th>NAME</th>
                        <th>PRICE</th>
                        <th>ARCHIVED DATE</th>
                        <th style="text-align: right;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td style="width: 80px;">
                                    <img src="<?php echo htmlspecialchars($row['image_url']); ?>" 
                                         alt="Product" 
                                         class="product-img-thumb"
                                         onerror="this.src='images/placeholder.jpg';">
                                </td>

                                <td>
                                    <div class="product-name-wrapper">
                                        <span class="product-id-hint">#<?php echo htmlspecialchars($row['original_id']); ?></span>
                                        <span style="font-weight: 600; font-size: 15px;"><?php echo htmlspecialchars($row['name']); ?></span>
                                    </div>
                                </td>

                                <td style="font-weight: 500;">$<?php echo number_format($row['price'], 2); ?></td>

                                <td style="color: #64748b; font-size: 14px;">
                                    <?php echo date('M d, Y', strtotime($row['archived_at'])); ?>
                                </td>

                                <td class="actions-cell">
                                    <button type="button" 
                                            class="btn-restore" 
                                            onclick="confirmRestore(<?php echo (int)$row['archive_id']; ?>, '<?php echo addslashes(htmlspecialchars($row['name'])); ?>')">
                                        Restore
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                <i class="fas fa-box-open" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>
                                Your archive vault is currently empty.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>

    <form id="restoreForm" method="POST" action="admin_products.php" style="display: none;">
        <input type="hidden" name="action" value="restore">
        <input type="hidden" name="product_id" id="restore_product_id" value="">
    </form>

    <script>
    function confirmRestore(productId, productName) {
        if (confirm(`Are you sure you want to restore "${productName}" to the active store?`)) {
            document.getElementById('restore_product_id').value = productId;
            document.getElementById('restoreForm').submit();
        }
    }
    </script>
</body>
</html>