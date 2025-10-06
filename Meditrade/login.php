<?php
session_start();
require 'config.php';

function setRememberCookie($mysqli, $user_id) {
    $selector = bin2hex(random_bytes(12));         // 24 hex chars
    $validator = bin2hex(random_bytes(32));        // 64 hex chars
    $expires = new DateTime('+7 days');
    $hashedValidator = hash('sha256', $validator);

    $stmt = $mysqli->prepare("INSERT INTO auth_tokens (user_id, selector, token, expires) VALUES (?, ?, ?, ?)");
    $expires_str = $expires->format('Y-m-d H:i:s');
    $stmt->bind_param('isss', $user_id, $selector, $hashedValidator, $expires_str);
    $stmt->execute();

    $cookieValue = $selector . ':' . $validator;
    // NOTE: set secure => true on HTTPS
    setcookie('rememberme', $cookieValue, time() + 60*60*24*7, '/', '', false, true);
}

$error = '';

// Auto-login using rememberme cookie
if (!isset($_SESSION['user_id']) && !empty($_COOKIE['rememberme'])) {
    $parts = explode(':', $_COOKIE['rememberme']);
    if (count($parts) === 2) {
        list($selector, $validator) = $parts;
        if (ctype_xdigit($selector) && ctype_xdigit($validator)) {
            $stmt = $mysqli->prepare("SELECT user_id, token, expires FROM auth_tokens WHERE selector = ?");
            $stmt->bind_param('s', $selector);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows === 1) {
                $stmt->bind_result($user_id, $tokenHash, $expires);
                $stmt->fetch();
                if (new DateTime() < new DateTime($expires) && hash_equals($tokenHash, hash('sha256', $validator))) {
                    // successful auto-login
                    session_regenerate_id(true);
                    // fetch username
                    $u = $mysqli->prepare("SELECT username FROM users WHERE id = ?");
                    $u->bind_param('i', $user_id);
                    $u->execute();
                    $u->bind_result($username);
                    $u->fetch();
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['username'] = $username;
                    header('Location: dashboard.php');
                    exit;
                } else {
                    // invalid token -> delete
                    $d = $mysqli->prepare("DELETE FROM auth_tokens WHERE selector = ?");
                    $d->bind_param('s', $selector);
                    $d->execute();
                    setcookie('rememberme', '', time() - 3600, '/');
                }
            } else {
                setcookie('rememberme', '', time() - 3600, '/');
            }
        } else {
            setcookie('rememberme', '', time() - 3600, '/');
        }
    }
}

// Handle login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    $stmt = $mysqli->prepare("SELECT id, password FROM users WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($user_id, $hashedPassword);
        $stmt->fetch();
        if (password_verify($password, $hashedPassword)) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;

            if ($remember) {
                setRememberCookie($mysqli, $user_id);
            }

            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Login</title></head>
<body>
<h2>Login</h2>
<?php if($error) echo "<p style='color:red;'>$error</p>"; ?>
<form method="post">
  Username: <input name="username" value="<?php echo isset($_COOKIE['rememberme']) ? '' : ''; ?>" required><br>
  Password: <input name="password" type="password" required><br>
  <label><input type="checkbox" name="remember"> Remember Me</label><br><br>
  <button type="submit">Login</button>
</form>
</body>
</html>
