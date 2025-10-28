<?php
require_once 'config.php';
require_once 'session_manager.php';

// Validate that the user is an employee
validateUserAccess('employee');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

if (!isset($_POST['request_id']) || !is_numeric($_POST['request_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit();
}

$request_id = intval($_POST['request_id']);

try {
    // Get the client's creator information through the request
    $stmt = $conn->prepare("
        SELECT uf.created_by, creator.id as creator_id, creator.name as creator_name, creator.user_type as creator_type
        FROM client_request_form crf
        JOIN user_form uf ON crf.client_id = uf.id
        LEFT JOIN user_form creator ON uf.created_by = creator.id
        WHERE crf.id = ?
    ");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        if ($row['created_by'] && $row['creator_id']) {
            // Check if the creator is an attorney or admin
            if (in_array($row['creator_type'], ['attorney', 'admin'])) {
                echo json_encode([
                    'success' => true,
                    'creator' => [
                        'id' => $row['creator_id'],
                        'name' => $row['creator_name'],
                        'type' => $row['creator_type']
                    ]
                ]);
            } else {
                // Creator is not an attorney or admin, show all attorneys
                $stmt = $conn->prepare("SELECT id, name FROM user_form WHERE user_type IN ('attorney', 'admin') ORDER BY name");
                $stmt->execute();
                $res = $stmt->get_result();
                $attorneys = [];
                while ($attorney_row = $res->fetch_assoc()) {
                    $attorneys[] = $attorney_row;
                }
                
                echo json_encode([
                    'success' => true,
                    'attorneys' => $attorneys,
                    'message' => 'Creator is not an attorney/admin, showing all attorneys'
                ]);
            }
        } else {
            // No creator found, show all attorneys
            $stmt = $conn->prepare("SELECT id, name FROM user_form WHERE user_type IN ('attorney', 'admin') ORDER BY name");
            $stmt->execute();
            $res = $stmt->get_result();
            $attorneys = [];
            while ($attorney_row = $res->fetch_assoc()) {
                $attorneys[] = $attorney_row;
            }
            
            echo json_encode([
                'success' => true,
                'attorneys' => $attorneys,
                'message' => 'No creator found, showing all attorneys'
            ]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Request not found']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
