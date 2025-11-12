<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';

if (!is_admin_logged_in()) {
    header("Location: login.php");
    exit();
}

$message = '';

// Handle Add/Edit Product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $description = sanitize_input($_POST['description']);
    $price = sanitize_input($_POST['price']);
    $stock = sanitize_input($_POST['stock']);
    $product_id = isset($_POST['product_id']) ? sanitize_input($_POST['product_id']) : null;

    $image_url = null;
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "../uploads/products/";
        $image_name = uniqid() . "_" . basename($_FILES["product_image"]["name"]);
        $target_file = $target_dir . $image_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Check if image file is a actual image or fake image
        $check = getimagesize($_FILES["product_image"]["tmp_name"]);
        if ($check !== false) {
            // Allow certain file formats
            if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
                && $imageFileType != "gif") {
                $message = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
            } else {
                if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {
                    $image_url = "uploads/products/" . $image_name; // Relative path for database
                } else {
                    $message = "Sorry, there was an error uploading your file.";
                }
            }
        } else {
            $message = "File is not an image.";
        }
    }

    if ($product_id) {
        // Update product
        if ($image_url) {
            $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock = ?, image_url = ? WHERE id = ?");
            $stmt->bind_param("ssiisi", $name, $description, $price, $stock, $image_url, $product_id);
        } else {
            $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock = ? WHERE id = ?");
            $stmt->bind_param("ssiii", $name, $description, $price, $stock, $product_id);
        }
        if ($stmt->execute()) {
            $message = "Product updated successfully!";
        } else {
            $message = "Error updating product: " . $conn->error;
        }
    } else {
        // Add new product
        $stmt = $conn->prepare("INSERT INTO products (name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiis", $name, $description, $price, $stock, $image_url);
        if ($stmt->execute()) {
            $message = "Product added successfully!";
        } else {
            $message = "Error adding product: " . $conn->error;
        }
    }
    $stmt->close();
}

// Handle Delete Product
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $product_id = sanitize_input($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    if ($stmt->execute()) {
        $message = "Product deleted successfully!";
    } else {
        $message = "Error deleting product: " . $conn->error;
    }
    $stmt->close();
    header("Location: products.php"); // Redirect to clear GET parameters
    exit();
}

// Fetch all products
$products = $conn->query("SELECT * FROM products ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <div class="admin-wrapper">
        <aside class="sidebar">
            <h3>Admin Panel</h3>
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="products.php" class="active">Products</a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="users.php">Users</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </aside>
        <main class="content">
            <header>
                <h1>Manage Products</h1>
            </header>

            <?php if ($message): ?>
                <p class="status-message"><?php echo $message; ?></p>
            <?php endif; ?>

            <section class="add-edit-product">
                <h2><?php echo isset($_GET['action']) && $_GET['action'] === 'edit' ? 'Edit Product' : 'Add New Product'; ?></h2>
                <form action="products.php" method="POST" enctype="multipart/form-data">
                    <?php
                    $edit_product = null;
                    if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
                        $edit_id = sanitize_input($_GET['id']);
                        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
                        $stmt->bind_param("i", $edit_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $edit_product = $result->fetch_assoc();
                        $stmt->close();
                    }
                    ?>
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="name">Product Name:</label>
                        <input type="text" id="name" name="name" value="<?php echo $edit_product ? $edit_product['name'] : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Description:</label>
                        <textarea id="description" name="description" rows="5"><?php echo $edit_product ? $edit_product['description'] : ''; ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="price">Price:</label>
                        <input type="number" id="price" name="price" step="0.01" value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="stock">Stock:</label>
                        <input type="number" id="stock" name="stock" value="<?php echo $edit_product ? $edit_product['stock'] : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="product_image">Product Image:</label>
                        <input type="file" id="product_image" name="product_image">
                        <?php if ($edit_product && $edit_product['image_url']): ?>
                            <img src="../<?php echo $edit_product['image_url']; ?>" alt="<?php echo $edit_product['name']; ?>" style="width: 100px; margin-top: 10px;">
                        <?php endif; ?>
                    </div>
                    <button type="submit"><?php echo $edit_product ? 'Update Product' : 'Add Product'; ?></button>
                    <?php if ($edit_product): ?>
                        <a href="products.php" class="button-link">Cancel Edit</a>
                    <?php endif; ?>
                </form>
            </section>

            <section class="product-list">
                <h2>All Products</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($products->num_rows > 0): ?>
                            <?php while ($product = $products->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td>
                                        <?php if ($product['image_url']): ?>
                                            <img src="../<?php echo $product['image_url']; ?>" alt="<?php echo $product['name']; ?>" style="width: 50px;">
                                        <?php else: ?>
                                            No Image
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $product['name']; ?></td>
                                    <td>$<?php echo number_format($product['price'], 2); ?></td>
                                    <td><?php echo $product['stock']; ?></td>
                                    <td>
                                        <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" class="action-button edit">Edit</a>
                                        <a href="products.php?action=delete&id=<?php echo $product['id']; ?>" class="action-button delete" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">No products found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>
</body>
</html>