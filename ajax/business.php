<?php

require_once '../includes/db.php';

header('Content-Type: application/json');

$action = isset($_POST['action']) ? trim($_POST['action']) : '';

switch ($action) {

    case 'add':
        addBusiness();
        break;

    case 'update':
        updateBusiness();
        break;

    case 'delete':
        deleteBusiness();
        break;

    case 'get':
        getBusiness();
        break;

    case 'list':
        listBusinesses();
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        break;
}

// ---------------------------------------------------------------

function sanitize($value) {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

function validateBusinessInput(&$data, $requireId = false) {
    $errors = [];

    if ($requireId) {
        if (empty($_POST['id']) || !is_numeric($_POST['id'])) {
            $errors[] = 'Invalid business ID.';
        } else {
            $data['id'] = (int) $_POST['id'];
        }
    }

    if (empty($_POST['name'])) {
        $errors[] = 'Business name is required.';
    } else {
        $data['name'] = sanitize($_POST['name']);
        if (strlen($data['name']) > 150) {
            $errors[] = 'Business name must not exceed 150 characters.';
        }
    }

    if (empty($_POST['address'])) {
        $errors[] = 'Address is required.';
    } else {
        $data['address'] = sanitize($_POST['address']);
    }

    if (empty($_POST['phone'])) {
        $errors[] = 'Phone is required.';
    } else {
        $data['phone'] = sanitize($_POST['phone']);
        if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $data['phone'])) {
            $errors[] = 'Phone number format is invalid.';
        }
    }

    if (empty($_POST['email'])) {
        $errors[] = 'Email is required.';
    } else {
        $data['email'] = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email address is invalid.';
        }
    }

    return $errors;
}

// ---------------------------------------------------------------

function addBusiness() {
    $data   = [];
    $errors = validateBusinessInput($data);

    if (!empty($errors)) {
        echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
        return;
    }

    $conn = getConnection();
    $stmt = $conn->prepare(
        "INSERT INTO businesses (name, address, phone, email) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param('ssss', $data['name'], $data['address'], $data['phone'], $data['email']);

    if ($stmt->execute()) {
        $id = $conn->insert_id;
        $stmt->close();
        $conn->close();

        echo json_encode([
            'success'  => true,
            'message'  => 'Business added successfully.',
            'business' => [
                'id'             => $id,
                'name'           => $data['name'],
                'address'        => $data['address'],
                'phone'          => $data['phone'],
                'email'          => $data['email'],
                'average_rating' => 0,
                'rating_count'   => 0
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add business.']);
        $stmt->close();
        $conn->close();
    }
}

// ---------------------------------------------------------------

function updateBusiness() {
    $data   = [];
    $errors = validateBusinessInput($data, true);

    if (!empty($errors)) {
        echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
        return;
    }

    $conn = getConnection();
    $stmt = $conn->prepare(
        "UPDATE businesses SET name = ?, address = ?, phone = ?, email = ? WHERE id = ?"
    );
    $stmt->bind_param('ssssi', $data['name'], $data['address'], $data['phone'], $data['email'], $data['id']);

    if ($stmt->execute()) {
        if ($stmt->affected_rows === 0) {
            // Check if record exists
            $check = $conn->prepare("SELECT id FROM businesses WHERE id = ?");
            $check->bind_param('i', $data['id']);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                echo json_encode(['success' => false, 'message' => 'Business not found.']);
                $check->close();
                $stmt->close();
                $conn->close();
                return;
            }
            $check->close();
        }

        $stmt->close();
        $conn->close();

        echo json_encode([
            'success'  => true,
            'message'  => 'Business updated successfully.',
            'business' => [
                'id'      => $data['id'],
                'name'    => $data['name'],
                'address' => $data['address'],
                'phone'   => $data['phone'],
                'email'   => $data['email']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update business.']);
        $stmt->close();
        $conn->close();
    }
}

// ---------------------------------------------------------------

function deleteBusiness() {
    if (empty($_POST['id']) || !is_numeric($_POST['id'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid business ID.']);
        return;
    }

    $id   = (int) $_POST['id'];
    $conn = getConnection();
    $stmt = $conn->prepare("DELETE FROM businesses WHERE id = ?");
    $stmt->bind_param('i', $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Business not found.']);
        } else {
            echo json_encode(['success' => true, 'message' => 'Business deleted successfully.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete business.']);
    }

    $stmt->close();
    $conn->close();
}

// ---------------------------------------------------------------

function getBusiness() {
    if (empty($_POST['id']) || !is_numeric($_POST['id'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid business ID.']);
        return;
    }

    $id   = (int) $_POST['id'];
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT id, name, address, phone, email FROM businesses WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();

    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'business' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Business not found.']);
    }

    $stmt->close();
    $conn->close();
}

// ---------------------------------------------------------------

function listBusinesses() {
    $conn = getConnection();

    $sql = "SELECT
                b.id,
                b.name,
                b.address,
                b.phone,
                b.email,
                COALESCE(ROUND(AVG(r.rating), 1), 0) AS average_rating,
                COUNT(r.id) AS rating_count
            FROM businesses b
            LEFT JOIN ratings r ON r.business_id = b.id
            GROUP BY b.id
            ORDER BY b.id DESC";

    $result     = $conn->query($sql);
    $businesses = [];

    while ($row = $result->fetch_assoc()) {
        $businesses[] = $row;
    }

    echo json_encode(['success' => true, 'businesses' => $businesses]);
    $conn->close();
}
