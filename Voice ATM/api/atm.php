<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration
$host = 'localhost';
$dbname = 'voice_atm';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Get the request data
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

switch($action) {
    case 'register':
        registerUser($pdo, $data['userData']);
        break;
    
    case 'getUser':
        getUser($pdo, $data['username']);
        break;
    
    case 'updateBalance':
        updateBalance($pdo, $data['username'], $data['balance']);
        break;
    
    case 'getAllUsers':
        getAllUsers($pdo);
        break;
    
    case 'clearAll':
        clearAll($pdo);
        break;
    
    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
}

function registerUser($pdo, $userData) {
    try {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$userData['username']]);
        
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Username already exists']);
            return;
        }
        
        // Insert new user
        $stmt = $pdo->prepare("INSERT INTO users (full_name, card_number, pin, username, balance, is_blocked) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $userData['fullName'],
            $userData['cardNumber'],
            $userData['pin'],
            $userData['username'],
            $userData['balance'],
            $userData['isBlocked'] ?? 0
        ]);
        
        echo json_encode(['success' => true, 'message' => 'User registered successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function getUser($pdo, $username) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Convert to JavaScript format
            $userData = [
                'fullName' => $user['full_name'],
                'cardNumber' => $user['card_number'],
                'pin' => $user['pin'],
                'username' => $user['username'],
                'balance' => (int)$user['balance'],
                'isBlocked' => (bool)$user['is_blocked']
            ];
            echo json_encode(['success' => true, 'user' => $userData]);
        } else {
            echo json_encode(['success' => false, 'error' => 'User not found']);
        }
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function updateBalance($pdo, $username, $balance) {
    try {
        $stmt = $pdo->prepare("UPDATE users SET balance = ? WHERE username = ?");
        $stmt->execute([$balance, $username]);
        
        echo json_encode(['success' => true, 'message' => 'Balance updated']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function getAllUsers($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM users");
        $users = [];
        
        while ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $users[] = [
                'fullName' => $user['full_name'],
                'cardNumber' => $user['card_number'],
                'pin' => $user['pin'],
                'username' => $user['username'],
                'balance' => (int)$user['balance'],
                'isBlocked' => (bool)$user['is_blocked']
            ];
        }
        
        echo json_encode(['success' => true, 'users' => $users]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function clearAll($pdo) {
    try {
        $pdo->exec("TRUNCATE TABLE users");
        echo json_encode(['success' => true, 'message' => 'All users deleted']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>