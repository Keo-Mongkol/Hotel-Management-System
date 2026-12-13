<?php
require_once 'config/database.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($username) || empty($password)) {
        redirect('login.php?error=missing&username=' . urlencode($username));
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] != 'active') {
            if ($user['status'] == 'pending') {
                redirect('login.php?error=pending');
            } else {
                redirect('login.php?error=inactive');
            }
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_username'] = $user['username'];

        logActivity($user['id'], 'Login', 'User logged in successfully');
        redirect('dashboard.php');
    }

    logActivity(null, 'Failed Login', "Failed login attempt for: $username");
    redirect('login.php?error=invalid&username=' . urlencode($username));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Sign In — Luxury Hotel Cambodia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="css/style.css?v=1797153006" rel="stylesheet">
    <style>
        .auth-shell { min-height: 100vh; display: grid; grid-template-columns: 1.1fr 1fr; }
        .auth-aside {
            background: linear-gradient(180deg, rgba(24,40,37,0.72), rgba(24,40,37,0.92)),
                        url('images/hero-hotel.jpg') center/cover no-repeat;
            color: #F7F4EE;
            padding: 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .auth-aside h1 { color: #FFFFFF; font-size: 2.3rem; }
        .auth-main { display: flex; align-items: center; justify-content: center; padding: 40px 24px; background: var(--canvas); }
        .auth-box { width: 100%; max-width: 400px; }
        @media (max-width: 900px) { .auth-shell { grid-template-columns: 1fr; } .auth-aside { display: none; } }
    </style>
</head>
<body>
    <div class="auth-shell">
        <aside class="auth-aside">
            <a href="index.php" class="text-decoration-none text-white fw-semibold">
                <i class="fas fa-hotel me-2" style="color: var(--brand-gold);" aria-hidden="true"></i>Luxury Hotel Cambodia
            </a>
            <div>
                <p class="text-uppercase small mb-2" style="letter-spacing: 0.14em; color: #DFC394;">Property Management</p>
                <h1 class="mb-3">Front Desk &amp; Operations Portal</h1>
                <p class="mb-0" style="color: #C4CEC9; max-width: 400px;">Manage arrivals, guest reservations, payments, and daily reports from one workspace.</p>
            </div>
            <small style="color: #9AA8A3;">Phnom Penh, Cambodia</small>
        </aside>

        <main class="auth-main">
            <div class="auth-box">
                <div class="mb-4">
                    <a href="index.php" class="small text-secondary text-decoration-none">&larr; Back to Guest Website</a>
                    <h2 class="mt-3 mb-1">Staff Sign In</h2>
                    <p class="small text-secondary mb-0">Enter your staff username or email to continue.</p>
                </div>

                <?php if(isset($_GET['error'])): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php
                        $errMap = [
                            'pending'  => 'Your account is pending admin approval.',
                            'inactive' => 'Your account has been suspended. Please contact an administrator.',
                            'missing'  => 'Please enter both your username/email and password.',
                            'invalid'  => 'Invalid username or password.'
                        ];
                        echo htmlspecialchars($errMap[$_GET['error']] ?? 'An error occurred. Please try again.');
                        ?>
                    </div>
                <?php endif; ?>

                <?php if(isset($_GET['msg']) && $_GET['msg'] === 'pending'): ?>
                    <div class="alert alert-info">Registration submitted. An administrator must approve your account before you can sign in.</div>
                <?php endif; ?>

                <?php if(isset($_GET['registered'])): ?>
                    <div class="alert alert-success">Registration successful. Please sign in.</div>
                <?php endif; ?>

                <form action="login.php" method="POST" class="d-grid gap-3">
                    <div>
                        <label class="form-label" for="loginUser">Username or Email</label>
                        <input type="text" id="loginUser" name="username" class="form-control" autocomplete="username" value="<?php echo isset($_GET['username']) ? htmlspecialchars($_GET['username']) : ''; ?>" required>
                    </div>
                    <div>
                        <label class="form-label" for="loginPass">Password</label>
                        <input type="password" id="loginPass" name="password" class="form-control" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary py-2 mt-1">Sign In</button>
                </form>

                <hr class="my-4">
                <div class="d-flex justify-content-between align-items-center small">
                    <span class="text-secondary">Need a staff account?</span>
                    <a href="register.php" class="fw-semibold text-decoration-none" style="color: var(--brand-gold);">Request Access</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
