<?php

require_once '../includes/db.php';

header('Content-Type: application/json');

$action = isset($_POST['action']) ? trim($_POST['action']) : '';

switch ($action) {

    case 'submit':
        submitRating();
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        break;
}

// ---------------------------------------------------------------

function sanitize($value) {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

function submitRating() {
    $errors = [];
    $data   = [];

    // business_id
    if (empty($_POST['business_id']) || !is_numeric($_POST['business_id'])) {
        $errors[] = 'Invalid business ID.';
    } else {
        $data['business_id'] = (int) $_POST['business_id'];
    }

    // name
    if (empty($_POST['name'])) {
        $errors[] = 'Your name is required.';
    } else {
        $data['name'] = sanitize($_POST['name']);
    }

    // email
    if (empty($_POST['email'])) {
        $errors[] = 'Email is required.';
    } else {
        $data['email'] = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email address is invalid.';
        }
    }

    // phone
    if (empty($_POST['phone'])) {
        $errors[] = 'Phone is required.';
    } else {
        $data['phone'] = sanitize($_POST['phone']);
        if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $data['phone'])) {
            $errors[] = 'Phone number format is invalid.';
        }
    }

    // rating
    if (!isset($_POST['rating']) || $_POST['rating'] === '') {
        $errors[] = 'Please select a rating.';
    } else {
        $data['rating'] = (float) $_POST['rating'];
        if ($data['rating'] < 0 || $data['rating'] > 5) {
            $errors[] = 'Rating must be between 0 and 5.';
        }
        // Allow only .0 and .5 increments
        $mod = fmod($data['rating'], 0.5);
        if ($mod != 0) {
            $errors[] = 'Rating must be in 0.5 increments.';
        }
    }

    if (!empty($errors)) {
        echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
        return;
    }

    $conn = getConnection();

    // Confirm business exists
    $chk = $conn->prepare("SELECT id FROM businesses WHERE id = ?");
    $chk->bind_param('i', $data['business_id']);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Business not found.']);
        $chk->close();
        $conn->close();
        return;
    }
    $chk->close();

    // Rule 1: email OR phone already rated this business → UPDATE
    $find = $conn->prepare(
        "SELECT id FROM ratings WHERE business_id = ? AND (email = ? OR phone = ?) LIMIT 1"
    );
    $find->bind_param('iss', $data['business_id'], $data['email'], $data['phone']);
    $find->execute();
    $find->store_result();

    if ($find->num_rows > 0) {
        $find->bind_result($existingId);
        $find->fetch();
        $find->close();

        $upd = $conn->prepare(
            "UPDATE ratings SET name = ?, email = ?, phone = ?, rating = ? WHERE id = ?"
        );
        $upd->bind_param('sssdi', $data['name'], $data['email'], $data['phone'], $data['rating'], $existingId);

        if (!$upd->execute()) {
            echo json_encode(['success' => false, 'message' => 'Failed to update rating.']);
            $upd->close();
            $conn->close();
            return;
        }
        $upd->close();
        $action_done = 'updated';

    } else {
        // Rule 2: new user → INSERT
        $find->close();

        $ins = $conn->prepare(
            "INSERT INTO ratings (business_id, name, email, phone, rating) VALUES (?, ?, ?, ?, ?)"
        );
        $ins->bind_param('isssd', $data['business_id'], $data['name'], $data['email'], $data['phone'], $data['rating']);

        if (!$ins->execute()) {
            echo json_encode(['success' => false, 'message' => 'Failed to save rating.']);
            $ins->close();
            $conn->close();
            return;
        }
        $ins->close();
        $action_done = 'inserted';
    }

    // Recalculate average for this business
    $avg_stmt = $conn->prepare(
        "SELECT ROUND(AVG(rating), 1) AS avg_rating, COUNT(id) AS total FROM ratings WHERE business_id = ?"
    );
    $avg_stmt->bind_param('i', $data['business_id']);
    $avg_stmt->execute();
    $avg_result  = $avg_stmt->get_result();
    $avg_row     = $avg_result->fetch_assoc();
    $avg_stmt->close();
    $conn->close();

    echo json_encode([
        'success'        => true,
        'message'        => 'Thank you! Your rating has been ' . $action_done . '.',
        'action'         => $action_done,
        'business_id'    => $data['business_id'],
        'average_rating' => (float) $avg_row['avg_rating'],
        'rating_count'   => (int)   $avg_row['total']
    ]);
}
