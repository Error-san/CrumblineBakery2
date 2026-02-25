<?php
// Start session to handle success/error messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

/**
 * Resize image to maximum dimensions while maintaining aspect ratio
 */
function resizeImage($file_path, $max_width = 800, $max_height = 600) {
    $image_info = getimagesize($file_path);
    if (!$image_info) return false;
    
    list($width, $height, $type) = $image_info;
    if ($width <= $max_width && $height <= $max_height) return true; 
    
    $ratio = min($max_width / $width, $max_height / $height);
    $new_width = round($width * $ratio);
    $new_height = round($height * $ratio);
    
    switch ($type) {
        case IMAGETYPE_JPEG: $source = imagecreatefromjpeg($file_path); break;
        case IMAGETYPE_PNG: $source = imagecreatefrompng($file_path); break;
        case IMAGETYPE_GIF: $source = imagecreatefromgif($file_path); break;
        default: return false;
    }
    
    $new_image = imagecreatetruecolor($new_width, $new_height);
    if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
    }
    
    imagecopyresampled($new_image, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
    
    $success = false;
    switch ($type) {
        case IMAGETYPE_JPEG: $success = imagejpeg($new_image, $file_path, 85); break;
        case IMAGETYPE_PNG: $success = imagepng($new_image, $file_path, 6); break;
        case IMAGETYPE_GIF: $success = imagegif($new_image, $file_path); break;
    }
    
    imagedestroy($source);
    imagedestroy($new_image);
    return $success;
}

// 1. Security Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$is_admin = isset($_SESSION['is_admin']) ? $_SESSION['is_admin'] : ($_SESSION['user_id'] == 1);
if (!$is_admin) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    // ==========================================
    // 1. ARCHIVE LOGIC (Dashboard -> Archive)
    // ==========================================
    if ($action == 'archive') {
        $product_id = intval($_POST['product_id']);
        
        $conn->begin_transaction();
        try {
            $fetch_query = "SELECT * FROM products WHERE id = ?";
            $stmt = $conn->prepare($fetch_query);
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();
            
            if ($product) {
                $insert_query = "INSERT INTO archived_products (original_id, name, description, price, quantity, image_url) 
                                 VALUES (?, ?, ?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bind_param("issdis", 
                    $product['id'], $product['name'], $product['description'], 
                    $product['price'], $product['quantity'], $product['image_url']
                );
                $insert_stmt->execute();
                
                $delete_stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
                $delete_stmt->bind_param("i", $product_id);
                $delete_stmt->execute();
                
                $conn->commit();
                $_SESSION['success_message'] = "Product moved to archives!";
            }
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error_message'] = "Failed to archive product.";
        }
        header("Location: admin_dashboard.php");
        exit();
    }

    // ==========================================
    // 2. RESTORE LOGIC (Archive -> Dashboard)
    // ==========================================
    if ($action == 'restore') {
        $archive_id = intval($_POST['product_id']); 
        
        $conn->begin_transaction();
        try {
            $fetch_query = "SELECT * FROM archived_products WHERE archive_id = ?";
            $stmt = $conn->prepare($fetch_query);
            $stmt->bind_param("i", $archive_id);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();
            
            if ($product) {
                $insert_query = "INSERT INTO products (name, description, price, quantity, image_url) VALUES (?, ?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bind_param("ssdis", 
                    $product['name'], $product['description'], $product['price'], 
                    $product['quantity'], $product['image_url']
                );
                $insert_stmt->execute();
                
                $delete_stmt = $conn->prepare("DELETE FROM archived_products WHERE archive_id = ?");
                $delete_stmt->bind_param("i", $archive_id);
                $delete_stmt->execute();
                
                $conn->commit();
                $_SESSION['success_message'] = "Product restored to shop!";
            }
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error_message'] = "Could not restore product.";
        }
        header("Location: admin_archives.php"); 
        exit();
    }

    // ==========================================
    // 3. ADD / EDIT LOGIC
    // ==========================================
    if ($action == 'add' || $action == 'edit') {
        $product_name = trim($_POST['product_name']);
        $product_description = trim($_POST['product_description'] ?? '');
        $product_price = floatval($_POST['product_price']);
        $product_quantity = intval($_POST['product_quantity'] ?? 0);
        $existing_image = $_POST['existing_image'] ?? '';
        $image_path = $existing_image;

        // Handle Image Upload if a new one is provided
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
            $upload_dir = 'uploads/products/';
            if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $file_ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
            $new_filename = uniqid('product_') . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_path)) {
                // If editing and we have an old image, delete the old file to save space
                if ($action == 'edit' && !empty($existing_image) && file_exists($existing_image)) {
                    unlink($existing_image);
                }
                $image_path = $upload_path;
                resizeImage($image_path);
            }
        }

        if ($action == 'add') {
            $stmt = $conn->prepare("INSERT INTO products (name, description, price, quantity, image_url) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdis", $product_name, $product_description, $product_price, $product_quantity, $image_path);
            $stmt->execute();
            $_SESSION['success_message'] = "New product '{$product_name}' added!";
        } else {
            $product_id = intval($_POST['product_id']);
            $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, quantity=?, image_url=? WHERE id=?");
            $stmt->bind_param("ssdisi", $product_name, $product_description, $product_price, $product_quantity, $image_path, $product_id);
            $stmt->execute();
            $_SESSION['success_message'] = "Product '{$product_name}' updated successfully!";
        }
        
        header("Location: admin_dashboard.php");
        exit();
    }
}

// Fallback redirect
header("Location: admin_dashboard.php");
exit();