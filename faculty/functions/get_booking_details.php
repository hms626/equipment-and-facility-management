    <?php
    session_start();
    require_once __DIR__ . '/../../includes/db_connect.php';

    // Check if user is logged in
    if (!isset($_SESSION['username'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }

    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        exit();
    }

    $booking_id = intval($_GET['id']);
    $username = $_SESSION['username'];

    // Get user ID
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $userId = $user['id'];
    $stmt->close();

    // Try to fetch from equipment_bookings first
    $sql = "
        SELECT eb.*,
            CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester,
            u.role,
            u.department,
            u.grade_level,
            u.email,
            e.name AS item_name,
            e.description AS item_description,
            e.image AS item_image,
            'Equipment' AS booking_type
        FROM equipment_bookings eb
        JOIN users u ON eb.user_id = u.id
        JOIN equipment e ON eb.equipment_id = e.id
        WHERE eb.id = ? AND eb.user_id = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $booking_id, $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $booking = $result->fetch_assoc();
        $stmt->close();
        
        // Return the booking data
        echo json_encode([
            'success' => true,
            'booking' => $booking
        ]);
        exit();
    }

    $stmt->close();

    // If not found in equipment_bookings, try facility_bookings
    $sql = "
        SELECT fb.*,
            CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester,
            u.role,
            u.department,
            u.grade_level,
            u.email,
            f.name AS item_name,
            f.description AS item_description,
            f.image AS item_image,
            f.capacity,
            f.floor,
            'Facility' AS booking_type
        FROM facility_bookings fb
        JOIN users u ON fb.user_id = u.id
        JOIN facilities f ON fb.facility_id = f.id
        WHERE fb.id = ? AND fb.user_id = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $booking_id, $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $booking = $result->fetch_assoc();
        $stmt->close();
        
        // Return the booking data
        echo json_encode([
            'success' => true,
            'booking' => $booking
        ]);
        exit();
    }

    $stmt->close();

    // If not found in either table
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
    ?>
