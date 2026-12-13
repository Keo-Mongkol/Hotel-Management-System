<?php require_once 'config/database.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Registration — Luxury Hotel Cambodia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="css/style.css?v=1797153006" rel="stylesheet">
</head>
<body class="py-5">
    <div class="container" style="max-width: 640px;">
        <div class="mb-3">
            <a href="login.php" class="small text-secondary text-decoration-none">&larr; Back to Sign In</a>
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h4 mb-0">Request Staff Account</h1>
                    <small class="text-secondary">New accounts require administrator approval before sign-in.</small>
                </div>
                <i class="fas fa-hotel fa-lg" style="color: var(--brand-gold);" aria-hidden="true"></i>
            </div>
            <div class="card-body">
                <?php if(isset($_GET['error'])): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php
                        $errors = [
                            'required' => 'Please fill in all required fields.',
                            'username' => 'Username already exists.',
                            'email'    => 'Email is already registered.',
                            'password' => 'Password must be at least 6 characters.',
                            'match'    => 'Passwords do not match.',
                            'general'  => 'Registration failed. Please try again.'
                        ];
                        echo htmlspecialchars($errors[$_GET['error']] ?? 'Registration failed.');
                        ?>
                    </div>
                <?php endif; ?>

                <form action="register_process.php" method="POST" onsubmit="return validateForm()">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="regName">Full Name *</label>
                            <input type="text" id="regName" name="full_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="regUser">Username *</label>
                            <input type="text" id="regUser" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="regEmail">Email *</label>
                            <input type="email" id="regEmail" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="regPhone">Phone Number</label>
                            <input type="tel" id="regPhone" name="phone" class="form-control" placeholder="012345678">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="regAddress">Address</label>
                            <textarea id="regAddress" name="address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="roleSelect">Role *</label>
                            <select name="role" class="form-select" required id="roleSelect">
                                <option value="">Choose role</option>
                                <option value="Receptionist">Receptionist</option>
                                <option value="Cashier">Cashier</option>
                                <option value="Manager">Manager</option>
                                <option value="Admin">Admin</option>
                            </select>
                            <div class="small text-secondary mt-1" id="roleInfo"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password">Password *</label>
                            <input type="password" name="password" id="password" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="confirmPassword">Confirm Password *</label>
                            <input type="password" name="confirm_password" id="confirmPassword" class="form-control" required>
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-primary w-100 py-2">Submit Registration</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function validateForm() {
            const p = document.getElementById('password').value;
            const c = document.getElementById('confirmPassword').value;
            if (p !== c) { alert('Passwords do not match.'); return false; }
            if (p.length < 6) { alert('Password must be at least 6 characters.'); return false; }
            return true;
        }
        document.getElementById('roleSelect').addEventListener('change', function() {
            const info = {
                'Receptionist': 'Manages availability, bookings, customers, and check-in/out.',
                'Cashier': 'Processes payments and prints guest receipts.',
                'Manager': 'Oversees operations, daily reports, and room inventory.',
                'Admin': 'Full system access including staff account approvals.'
            };
            document.getElementById('roleInfo').textContent = info[this.value] || '';
        });
    </script>
</body>
</html>
