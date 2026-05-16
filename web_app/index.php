<?php

ini_set('session.save_handler', 'redis');
ini_set('session.save_path', 'tcp://redis:6379');

session_start();

// Fetch settings from environment variables injected by Docker Compose
$host = getenv('DB_HOST') ?: 'db-master';
$db   = getenv('DB_NAME') ?: 'library_db';
$user = getenv('DB_USER') ?: 'user_new';
$pass = getenv('DB_PASSWORD') ?: 'test_password';
$error = null;
$msg = $_GET['msg'] ?? null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) { die("DB Error"); }

$server_ip = $_SERVER['SERVER_ADDR'];
$page = $_GET['page'] ?? 'list';

// --- 1. HANDLE REGISTRATION ---
if (isset($_POST['register'])) {
    $hashed_pw = password_hash($_POST['password'], PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['username'], $hashed_pw, $_POST['email']]);

        // Requirement: Registration confirmation via email
        $to = $_POST['email'];
        $subject = "Confirm Registration";
        $body = "Hello " . htmlspecialchars($_POST['username']) . ",\n\nWelcome to NSA Library! Your account is created.";

        // We add the 5th parameter '-f' to ensure the Envelope-From is set for msmtp
        $headers = "From: noreply@nsaproject.local";
        mail($to, $subject, $body, $headers, "-fnoreply@nsaproject.local");

        header("Location: ?page=login&msg=Registered successfully! Check MailHog.");
        exit;
    } catch (PDOException $e) {
        $error = "Registration failed: Username might already exist.";
    }
}

// --- 2. HANDLE LOGIN ---
if (isset($_POST['login'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$_POST['username']]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($u && password_verify($_POST['password'], $u['password'])) {
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['username'] = $u['username'];
        header("Location: ?page=list");
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: ?page=login");
    exit;
}

// --- 3. ACCESS CONTROL ---
// Web app requires authentication
$public_pages = ['login', 'register'];
if (!isset($_SESSION['user_id']) && !in_array($page, $public_pages)) {
    header("Location: ?page=login");
    exit;
}

// --- 4. CRUD OPERATIONS (Existing Logic) ---
if (isset($_SESSION['user_id'])) {
    if (isset($_POST['add_book'])) {
        $pdo->prepare("INSERT INTO books (title, author) VALUES (?, ?)")->execute([$_POST['title'], $_POST['author']]);
        header("Location: ?page=list");
    }
    if (isset($_GET['delete_id'])) {
        $pdo->prepare("DELETE FROM books WHERE id = ?")->execute([$_GET['delete_id']]);
        header("Location: ?page=list");
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>NSA Project</title>
    <style>
        body { font-family: sans-serif; margin: 30px; background: #f0f2f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        nav { margin-bottom: 20px; }
        .ip-badge { background: #3498db; color: white; padding: 3px 8px; border-radius: 4px; }
        input { display: block; margin: 10px 0; padding: 8px; width: 250px; }
    </style>
</head>
<body>
<div class="container">
    <header>
        <h1>Library System</h1>
        <p>Server IP: <span class="ip-badge"><?= $server_ip ?></span></p>
        <?php if(isset($_SESSION['user_id'])): ?>
            <p>Welcome, <b><?= $_SESSION['username'] ?></b> | <a href="?logout=1">Logout</a></p>
            <nav>
                <a href="?page=list">Books</a> | <a href="?page=add">Add New</a>
            </nav>
        <?php endif; ?>
    </header>

    <?php if ($error): ?> <div class="error"><?= $error ?></div> <?php endif; ?>
    <?php if ($msg): ?> <div class="success"><?= htmlspecialchars($msg) ?></div> <?php endif; ?>

    <?php if ($page == 'login'): ?>
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="success">You are already authenticated. <a href="?page=list">Access Library</a></div>
        <?php else: ?>
            <h2>Login</h2>
            <form method="post">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" name="login">Login</button>
            </form>
            <p>New staff member? <a href="?page=register">Create an account</a></p>
        <?php endif; ?>

    <?php elseif ($page == 'register'): ?>
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="success">You already have an active session.</div>
        <?php else: ?>
            <h2>Staff Registration</h2>
            <form method="post">
                <input type="text" name="username" placeholder="Choose Username" required>
                <input type="email" name="email" placeholder="Official Email" required>
                <input type="password" name="password" placeholder="Choose Password" required>
                <button type="submit" name="register">Register</button>
            </form>
            <p>Already registered? <a href="?page=login">Login here</a></p>
        <?php endif; ?>

    <?php elseif ($page == 'list'): ?>
        <h2>Collection</h2>
        <table border="1" cellpadding="10" style="width:100%; border-collapse:collapse;">
            <tr><th>Title</th><th>Author</th><th>Action</th></tr>
            <?php foreach($pdo->query("SELECT * FROM books") as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= htmlspecialchars($row['author']) ?></td>
                    <td><a href="?page=list&delete_id=<?= $row['id'] ?>">Delete</a></td>
                </tr>
            <?php endforeach; ?>
        </table>

    <?php elseif ($page == 'add'): ?>
        <h2>Add Book</h2>
        <form method="post">
            <input type="text" name="title" placeholder="Title" required>
            <input type="text" name="author" placeholder="Author" required>
            <button type="submit" name="add_book">Save</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
