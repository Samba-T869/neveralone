<?php
// chat_server.php - Workerman WebSocket Server
use Workerman\Worker;
use Workerman\Connection\TcpConnection;
require_once __DIR__ . '/vendor/autoload.php';

// Load database functions
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Create a Websocket server
$ws_worker = new Worker("websocket://0.0.0.0:8080");

// 4 processes
$ws_worker->count = 4;

// Store connections
$connections = [];

// When a client connects
$ws_worker->onConnect = function(TcpConnection $connection) {
    echo "New connection from {$connection->getRemoteIp()}\n";
};

// When a client sends data
$ws_worker->onMessage = function(TcpConnection $connection, $data) use (&$connections) {
    $message = json_decode($data, true);
    
    if (!$message) {
        $connection->send(json_encode(['error' => 'Invalid message format']));
        return;
    }
    
    $type = $message['type'] ?? 'unknown';
    $username = $message['username'] ?? '';
    $sessionId = $message['session_id'] ?? '';
    
    // Store connection with username
    if ($username && $sessionId) {
        $connections[$username] = [
            'connection' => $connection,
            'session_id' => $sessionId
        ];
    }
    
    switch ($type) {
        case 'public_message':
            handlePublicMessage($message, $connections);
            break;
            
        case 'private_message':
            handlePrivateMessage($message, $connections);
            break;
            
        case 'typing':
            handleTyping($message, $connections);
            break;
            
        case 'get_online_users':
            handleGetOnlineUsers($connection, $connections);
            break;
            
        case 'load_messages':
            handleLoadMessages($connection, $message);
            break;
            
        default:
            $connection->send(json_encode(['error' => 'Unknown message type']));
    }
};

// When a client disconnects
$ws_worker->onClose = function(TcpConnection $connection) use (&$connections) {
    // Remove from connections
    foreach ($connections as $username => $data) {
        if ($data['connection'] === $connection) {
            unset($connections[$username]);
            // Broadcast user left
            broadcastOnlineUsers($connections);
            break;
        }
    }
    echo "Connection closed\n";
};

function handlePublicMessage($message, &$connections) {
    $username = $message['username'] ?? '';
    $text = $message['text'] ?? '';
    $filePath = $message['file_path'] ?? null;
    $fileType = $message['file_type'] ?? null;
    
    if (empty($username) || empty($text)) {
        return;
    }
    
    // Save to database
    savePublicMessage($username, $text, $filePath, $fileType);
    
    // Broadcast to all connected clients
    $response = json_encode([
        'type' => 'public_message',
        'username' => $username,
        'text' => $text,
        'time' => date('H:i'),
        'file_path' => $filePath,
        'file_type' => $fileType
    ]);
    
    foreach ($connections as $userData) {
        $userData['connection']->send($response);
    }
}

function handlePrivateMessage($message, &$connections) {
    $sender = $message['sender'] ?? '';
    $recipient = $message['recipient'] ?? '';
    $text = $message['text'] ?? '';
    $filePath = $message['file_path'] ?? null;
    $fileType = $message['file_type'] ?? null;
    
    if (empty($sender) || empty($recipient) || empty($text)) {
        return;
    }
    
    // Save to database
    savePrivateMessage($sender, $recipient, $text, $filePath, $fileType);
    
    $response = json_encode([
        'type' => 'private_message',
        'sender' => $sender,
        'text' => $text,
        'time' => date('H:i'),
        'file_path' => $filePath,
        'file_type' => $fileType
    ]);
    
    // Send to recipient if online
    if (isset($connections[$recipient])) {
        $connections[$recipient]['connection']->send($response);
    }
    
    // Also send to sender for confirmation
    if (isset($connections[$sender])) {
        $connections[$sender]['connection']->send(json_encode([
            'type' => 'private_message_sent',
            'recipient' => $recipient,
            'text' => $text,
            'time' => date('H:i')
        ]));
    }
}

function handleTyping($message, &$connections) {
    $sender = $message['sender'] ?? '';
    $recipient = $message['recipient'] ?? '';
    $isTyping = $message['is_typing'] ?? false;
    
    if (empty($sender) || empty($recipient)) {
        return;
    }
    
    if (isset($connections[$recipient])) {
        $connections[$recipient]['connection']->send(json_encode([
            'type' => 'typing',
            'sender' => $sender,
            'is_typing' => $isTyping
        ]));
    }
}

function handleGetOnlineUsers($connection, &$connections) {
    $onlineUsers = array_keys($connections);
    $connection->send(json_encode([
        'type' => 'online_users',
        'users' => $onlineUsers
    ]));
}

function handleLoadMessages($connection, $message) {
    $type = $message['message_type'] ?? 'public';
    $limit = $message['limit'] ?? 50;
    
    if ($type === 'public') {
        $messages = getPublicMessages($limit);
        $connection->send(json_encode([
            'type' => 'messages_history',
            'messages' => $messages
        ]));
    } elseif ($type === 'private') {
        $user1 = $message['user1'] ?? '';
        $user2 = $message['user2'] ?? '';
        if ($user1 && $user2) {
            $messages = getPrivateMessages($user1, $user2);
            $connection->send(json_encode([
                'type' => 'messages_history',
                'messages' => $messages
            ]));
        }
    }
}

function broadcastOnlineUsers(&$connections) {
    $onlineUsers = array_keys($connections);
    $response = json_encode([
        'type' => 'online_users',
        'users' => $onlineUsers
    ]);
    
    foreach ($connections as $userData) {
        $userData['connection']->send($response);
    }
}

// Run worker
Worker::runAll();