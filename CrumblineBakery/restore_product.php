<?php
session_start();
include 'config.php'; 

if (isset($_POST['restore_product'])) {
    $archive_id = $_POST['archive_id'];

    // 1. Fetch the product details from the archived table
    $fetch_query = "SELECT * FROM archived_products WHERE archive_id = ?";
    $stmt = $conn->prepare($fetch_query);
    $stmt->bind_param("i", $archive_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $archived_item = $result->fetch_assoc();
        
        // 2. Insert back into the active products table
        // Note: We generate a new ID automatically in case the old ID was taken by a new product
        $insert_query = "INSERT INTO products (name, price, image, description) 
                         VALUES (?, ?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param("sdss", 
            $archived_item['name'], 
            $archived_item['price'], 
            $archived_item['image'], 
            $archived_item['description']
        );
        
        if ($insert_stmt->execute()) {
            // 3. Delete the item from the archived_products table
            $delete_query = "DELETE FROM archived_products WHERE archive_id = ?";
            $delete_stmt = $conn->prepare($delete_query);
            $delete_stmt->bind_param("i", $archive_id);
            $delete_stmt->execute();
            
            // Redirect back to archives with success message
            header("Location: admin_archives.php?msg=Product restored successfully");
            exit();
        } else {
            echo "Error restoring product.";
        }
    } else {
        echo "Archived record not found.";
    }
} else {
    header("Location: admin_archives.php");
    exit();
}
?>