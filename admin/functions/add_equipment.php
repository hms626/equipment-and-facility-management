<?php
session_start();

require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

if(isset($_POST['add_equipment'])){
    $name = $_POST['name'];
    $description = $_POST['description'];
    $quantity = intval($_POST['quantity']);
    $type = $_POST['type']; // ✅ Capture Equipment Type
    if (!in_array($type, ['Basic','Advanced'], true)) {
        $_SESSION['error'] = 'Invalid equipment type selected.';
        header('Location: ../equipment.php');
        exit();
    }
    $sub_category = isset($_POST['sub_category']) ? $_POST['sub_category'] : null; // ✅ Capture Sub-Category

    // Handle image
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $img_name = $_FILES['image']['name'];
        $tmp_name = $_FILES['image']['tmp_name'];
        $ext = strtolower(pathinfo($img_name, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];

        if(in_array($ext, $allowed)){
            $new_name = uniqid('equip_', true).'.'.$ext;
            $uploadDir = "../uploads/";
            move_uploaded_file($tmp_name, $uploadDir.$new_name);

            // Insert into DB with type and sub_category
            $stmt = $conn->prepare("INSERT INTO equipment (name, description, quantity, equipment_type, sub_category, image) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssisss", $name, $description, $quantity, $type, $sub_category, $new_name);

            if($stmt->execute()){
                $_SESSION['success'] = "Equipment added successfully!";

                // --- Add log for this action ---
                $action = "Added equipment: " . $name;
                $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, 'admin', ?, NOW())");

                // Get user id from username
                $userId = 0;
                $stmtUser = $conn->prepare("SELECT id FROM users WHERE username = ?");
                $stmtUser->bind_param("s", $_SESSION['username']);
                $stmtUser->execute();
                $stmtUser->bind_result($userId);
                $stmtUser->fetch();
                $stmtUser->close();

                $logStmt->bind_param("iss", $userId, $_SESSION['username'], $action);
                $logStmt->execute();
                $logStmt->close();

            } else {
                $_SESSION['error'] = "Error adding equipment.";
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "Invalid image format.";
        }
    } else {
        $_SESSION['error'] = "Please upload an image.";
    }

    $conn->close();
    header("Location: ../equipment.php");
    exit();
}
?>