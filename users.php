<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';

if (!is_admin_logged_in()) {
    header("Location: login.php");
    exit();
}

$message = '';

// Handle Delete User (optional, be careful with this)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $user_id = sanitize_input($_GET['id']);
    // Before deleting user, consider deleting their orders, or setting user_id to NULL in orders table
    // For simplicity, directly deleting here.
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'user'"); // Only delete 'user' role
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        $message = "User deleted successfully!";
    } else {
        $message = "Error deleting user: " . $conn->error;
    }
    $stmt->close();
    header("Location: users.php");
    exit();
}

// Fetch all users (excluding admins, or show all based on preference)
$users_result = $conn->query("SELECT id, username, email, role, created_at FROM users WHERE role = 'user' ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <div class="admin-wrapper">
        <aside class="sidebar">
            <h3>Admin Panel</h3>
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="users.php" class="active">Users</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </aside>
        <main class="content">
            <header>
                <h1>Manage Users</h1>
            </header>

            <?php if ($message): ?>
                <p class="status-message"><?php echo $message; ?></p>
            <?php endif; ?>

            <section class="user-list">
                <h2>Customer Users</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Registered On</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($users_result->num_rows > 0): ?>
                            <?php while ($user = $users_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo $user['username']; ?></td>
                                    <td><?php echo $user['email']; ?></td>
                                    <td><?php echo $user['role']; ?></td>
                                    <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <a href="users.php?action=delete&id=<?php echo $user['id']; ?>" class="action-button delete" onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">No customer users found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>
</body>
</html>