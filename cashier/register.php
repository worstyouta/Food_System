<?php
session_start();
include("../database/db.php");

// Fetch site settings from database
$settings_query = "SELECT site_name, site_email, site_phone, site_address, logo FROM admin_settings WHERE id = 1 LIMIT 1";
$settings_result = $conn->query($settings_query);

$site_name = "FoodieExpress";
$site_logo = "";

if ($settings_result && $settings_result->num_rows > 0) {
    $settings = $settings_result->fetch_assoc();
    $site_name = !empty($settings['site_name']) ? $settings['site_name'] : "FoodieExpress";
    $site_logo = $settings['logo'] ?? "";
}

// Handle logo path - support both URL and local file paths
$logo_path = '';
if (!empty($site_logo)) {
    if (filter_var($site_logo, FILTER_VALIDATE_URL)) {
        $logo_path = $site_logo;
    } elseif (file_exists("../" . $site_logo)) {
        $logo_path = $site_logo;
    } elseif (file_exists($site_logo)) {
        $logo_path = $site_logo;
    } else {
        $possible_paths = [
            "../uploads/" . basename($site_logo),
            "uploads/" . basename($site_logo),
            "../admin/uploads/" . basename($site_logo),
            "admin/uploads/" . basename($site_logo)
        ];
        foreach ($possible_paths as $path) {
            if (file_exists($path)) {
                $logo_path = $path;
                break;
            }
        }
    }
}

$error = "";
$success = "";

// Handle registration - ONLY for cashier role
if (isset($_POST['register'])) {
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);
    $password  = $_POST['password'];
    $confirm   = $_POST['confirm'];
    $phone     = trim($_POST['phone']);
    $address   = trim($_POST['address']);
    $role      = 'cashier';

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = "សូមបំពេញគ្រប់វាលដែលត្រូវការ។";
    } 
    elseif ($password !== $confirm) {
        $error = "ពាក្យសម្ងាត់មិនត្រូវគ្នា។";
    } 
    elseif (strlen($password) < 6) {
        $error = "ពាក្យសម្ងាត់ត្រូវតែមានយ៉ាងហោចណាស់ 6 តួអក្សរ។";
    }
    else {
        $check = $conn->prepare("SELECT id FROM users_admin WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $error = "អ៊ីមែលមានរួចហើយ។";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users_admin 
                (full_name, email, password, phone, address, role, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("ssssss", $full_name, $email, $hashed_password, $phone, $address, $role);

            if ($stmt->execute()) {
                $_SESSION['registration_success'] = "គណនីអ្នកគិតលុយត្រូវបានបង្កើតដោយជោគជ័យ! សូមចូលប្រព័ន្ធ។";
                header("Location: login.php");
                exit;
            } else {
                $error = "ការចុះឈ្មោះបរាជ័យ។ សូមព្យាយាមម្តងទៀត។";
            }
        }
    }
}

// Get current theme preference - sync with client_theme cookie
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
if (isset($_COOKIE['cashier_theme'])) {
    $current_theme = $_COOKIE['cashier_theme'];
}
?>
<!DOCTYPE html>
<html lang="km" data-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>ចុះឈ្មោះអ្នកគិតលុយ</title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?php if ($site_logo && file_exists('../uploads/' . $site_logo)): ?>../uploads/<?= htmlspecialchars($site_logo) ?><?php else: ?>../assets/images/category-placeholder.png<?php endif; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Khmer:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Theme Variables */
        :root {
            --bg-gradient-start: #fdf2f8;
            --bg-gradient-end: #fce7f3;
            --card-bg: rgba(255, 255, 255, 0.98);
            --text-primary: #1e293b;
            --text-secondary: #9d6b7e;
            --primary-pink: #db2777;
            --primary-pink-light: #ec4899;
            --primary-pink-dark: #831843;
            --border-color: #fce7f3;
            --input-bg: #fefefe;
            --input-border: #fce7f3;
            --success: #10b981;
            --error: #ef4444;
        }

        [data-theme="dark"] {
            --bg-gradient-start: #0f172a;
            --bg-gradient-end: #1e1b4b;
            --card-bg: rgba(30, 27, 75, 0.96);
            --text-primary: #f1f5f9;
            --text-secondary: #c084fc;
            --primary-pink: #ec4899;
            --primary-pink-light: #f472b6;
            --primary-pink-dark: #db2777;
            --border-color: #334155;
            --input-bg: rgba(255,255,255,0.05);
            --input-border: #334155;
        }

        body {
            font-family: 'Noto Sans Khmer', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            background: linear-gradient(145deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
            position: relative;
            overflow-x: hidden;
            transition: background 0.3s ease;
        }

        .gradient-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            z-index: 0;
            pointer-events: none;
        }

        .orb-1 {
            width: 50vw;
            height: 50vw;
            background: radial-gradient(circle, rgba(236,72,153,0.25) 0%, rgba(244,114,182,0.1) 100%);
            top: -20vh;
            right: -15vw;
            animation: floatOrb 18s infinite alternate ease-in-out;
        }

        .orb-2 {
            width: 45vw;
            height: 45vw;
            background: radial-gradient(circle, rgba(219,39,119,0.2) 0%, rgba(236,72,153,0.08) 100%);
            bottom: -15vh;
            left: -20vw;
            animation: floatOrb 22s infinite alternate-reverse ease-in-out;
        }

        .orb-3 {
            width: 35vw;
            height: 35vw;
            background: radial-gradient(circle, rgba(244,114,182,0.15) 0%, rgba(219,39,119,0.05) 100%);
            top: 50%;
            left: 30%;
            animation: floatOrb 25s infinite alternate ease-in-out;
        }

        [data-theme="dark"] .orb-1,
        [data-theme="dark"] .orb-2,
        [data-theme="dark"] .orb-3 {
            opacity: 0.3;
        }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(4%, 6%) scale(1.08); }
        }

        .food-particle {
            position: fixed;
            font-size: 1.2rem;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
            animation: floatParticle 18s infinite linear;
        }

        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% { opacity: 0.1; }
            90% { opacity: 0.1; }
            100% {
                transform: translateY(-20vh) rotate(360deg);
                opacity: 0;
            }
        }

        .register-wrapper {
            position: relative;
            z-index: 10;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        /* Centered registration card */
        .register-card {
            max-width: 550px;
            width: 100%;
            background: var(--card-bg);
            border-radius: 2.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(2px);
            transition: transform 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            border: 1px solid var(--border-color);
            padding: 2.5rem;
        }

        .register-card:hover {
            transform: translateY(-5px);
        }
        
        .cashier-logo {
            text-align: center;
            margin-bottom: 1.8rem;
        }

        .logo-wrapper {
            margin-bottom: 1rem;
        }

        .site-logo {
            max-width: 70px;
            max-height: 70px;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 1.8rem;
            box-shadow: 0 15px 25px -8px rgba(219, 39, 119, 0.35);
            transition: all 0.3s;
        }

        .logo-circle {
            width: 70px;
            height: 70px;
            background: linear-gradient(145deg, var(--primary-pink), var(--primary-pink-light));
            border-radius: 1.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            box-shadow: 0 15px 25px -8px rgba(219, 39, 119, 0.35);
        }

        .logo-circle i {
            font-size: 2rem;
            color: white;
        }

        .cashier-logo h3 {
            font-size: 1.6rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-pink), var(--primary-pink-light));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 0.25rem;
        }

        .cashier-logo p {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .role-hint {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(219,39,119,0.1);
            padding: 0.3rem 1rem;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--primary-pink);
            margin-top: 0.8rem;
        }

        .input-field {
            margin-bottom: 1.2rem;
            position: relative;
        }

        .input-field i:first-child {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 1rem;
            transition: 0.2s;
            z-index: 2;
        }

        .input-field input {
            width: 100%;
            padding: 0.85rem 1rem 0.85rem 2.8rem;
            border: 1.5px solid var(--input-border);
            border-radius: 1.2rem;
            font-size: 0.9rem;
            font-family: inherit;
            transition: all 0.25s;
            background: var(--input-bg);
            color: var(--text-primary);
            font-weight: 500;
        }

        .input-field input:focus {
            border-color: var(--primary-pink);
            outline: none;
            box-shadow: 0 0 0 3px rgba(219, 39, 119, 0.1);
            background: var(--card-bg);
        }

        .input-field input:focus + i:first-child {
            color: var(--primary-pink);
        }

        .toggle-pwd {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-secondary);
            z-index: 2;
            transition: color 0.2s;
        }

        .toggle-pwd:hover {
            color: var(--primary-pink);
        }

        .password-requirements {
            margin-top: 0.5rem;
            margin-bottom: 1rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.7rem;
            color: var(--text-secondary);
            transition: all 0.2s;
        }

        .requirement i {
            font-size: 0.65rem;
        }

        .requirement.valid {
            color: var(--success);
        }

        .register-button {
            width: 100%;
            background: linear-gradient(105deg, var(--primary-pink), var(--primary-pink-light));
            border: none;
            padding: 0.9rem;
            border-radius: 2rem;
            color: white;
            font-weight: 700;
            font-size: 0.95rem;
            font-family: inherit;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 18px -6px rgba(219, 39, 119, 0.4);
            margin-top: 0.5rem;
        }

        .register-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 24px -8px rgba(219, 39, 119, 0.5);
        }

        .register-button:active {
            transform: translateY(1px);
        }

        .register-button.loading {
            opacity: 0.8;
            pointer-events: none;
            transform: scale(0.98);
        }

        .login-redirect {
            text-align: center;
            margin-top: 1.8rem;
            padding-top: 1.2rem;
            border-top: 1px solid var(--border-color);
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .login-redirect a {
            color: var(--primary-pink);
            text-decoration: none;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
        }

        .login-redirect a:hover {
            gap: 10px;
        }

        .alert-message {
            background: rgba(239, 68, 68, 0.1);
            border-left: 4px solid var(--error);
            border-radius: 1rem;
            padding: 0.8rem 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.8rem;
            color: var(--error);
            font-weight: 500;
            animation: slideDown 0.35s ease;
        }

        .success-message {
            background: rgba(16, 185, 129, 0.1);
            border-left-color: var(--success);
            color: var(--success);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .toast-modern {
            position: fixed;
            bottom: 28px;
            right: 28px;
            background: rgba(131,24,67,0.95);
            backdrop-filter: blur(12px);
            color: white;
            padding: 12px 22px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 1000;
            box-shadow: 0 20px 35px -8px rgba(0,0,0,0.2);
            border: 1px solid rgba(255,255,255,0.12);
            font-family: inherit;
            animation: toastSlideUp 0.3s ease forwards;
        }

        [data-theme="dark"] .toast-modern {
            background: rgba(219,39,119,0.95);
        }

        @keyframes toastSlideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .toast-out {
            animation: toastFadeOut 0.25s ease forwards;
        }

        @keyframes toastFadeOut {
            to {
                opacity: 0;
                transform: translateY(20px);
            }
        }

        .register-button {
            position: relative;
            overflow: hidden;
        }

        .ripple-effect {
            position: absolute;
            border-radius: 50%;
            transform: scale(0);
            animation: rippleAnim 0.5s linear forwards;
            background: rgba(255,255,240,0.5);
            pointer-events: none;
        }

        @keyframes rippleAnim {
            0% { transform: scale(0); opacity: 0.5;}
            100% { transform: scale(4); opacity: 0;}
        }

        @media (max-width: 600px) {
            .register-card {
                padding: 1.5rem;
                margin: 1rem;
            }
            .logo-circle, .site-logo {
                width: 55px;
                height: 55px;
            }
            .logo-circle i {
                font-size: 1.6rem;
            }
            .cashier-logo h3 {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">
    <div class="gradient-orb orb-1"></div>
    <div class="gradient-orb orb-2"></div>
    <div class="gradient-orb orb-3"></div>

    <div class="register-wrapper">
        <div class="register-card">
            <div class="cashier-logo">
                <div class="logo-wrapper">
                    <?php if (!empty($logo_path) && file_exists($logo_path)): ?>
                        <img src="<?= htmlspecialchars($logo_path) ?>" alt="<?= htmlspecialchars($site_name) ?>" class="site-logo">
                    <?php else: ?>
                        <div class="logo-circle">
                            <i class="fas fa-user-plus"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <h3><?= htmlspecialchars($site_name) ?> Cashier</h3>
                <p>ចាប់ផ្តើមគ្រប់គ្រងប្រព័ន្ធលក់របស់អ្នក</p>
                <div class="role-hint">
                    <i class="fas fa-id-card"></i> តួនាទី: អ្នកគិតលុយ (Cashier)
                </div>
            </div>

            <?php if(isset($error) && !empty($error)): ?>
                <div class="alert-message">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            <?php if(isset($success) && !empty($success)): ?>
                <div class="alert-message success-message">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="cashierRegisterForm">
                <div class="input-field">
                    <i class="fas fa-user"></i>
                    <input type="text" name="full_name" id="full_name" placeholder="ឈ្មោះពេញ" required autofocus autocomplete="name">
                </div>

                <div class="input-field">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" id="email" placeholder="អាសយដ្ឋានអ៊ីមែល" required autocomplete="email">
                </div>

                <div class="input-field">
                    <i class="fas fa-phone"></i>
                    <input type="tel" name="phone" id="phone" placeholder="លេខទូរស័ព្ទ (ស្រេចចិត្ត)" autocomplete="tel">
                </div>

                <div class="input-field">
                    <i class="fas fa-home"></i>
                    <input type="text" name="address" id="address" placeholder="អាសយដ្ឋាន (ស្រេចចិត្ត)" autocomplete="address-level1">
                </div>

                <div class="input-field">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" placeholder="ពាក្យសម្ងាត់" required autocomplete="new-password">
                    <i class="fas fa-eye-slash toggle-pwd" id="togglePassword"></i>
                </div>

                <div class="password-requirements" id="passwordReqs">
                    <span class="requirement" id="lengthReq"><i class="fas fa-circle"></i> ≥6 តួ</span>
                    <span class="requirement" id="letterReq"><i class="fas fa-circle"></i> អក្សរ A-Z</span>
                    <span class="requirement" id="numberReq"><i class="fas fa-circle"></i> លេខ 0-9</span>
                </div>

                <div class="input-field">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="confirm" id="confirmPassword" placeholder="បញ្ជាក់ពាក្យសម្ងាត់" required autocomplete="new-password">
                    <i class="fas fa-eye-slash toggle-pwd" id="toggleConfirmPassword"></i>
                </div>

                <button type="submit" name="register" class="register-button" id="registerBtn">
                    <i class="fas fa-user-check"></i>
                    <span>ចុះឈ្មោះជាអ្នកគិតលុយ</span>
                </button>

                <div class="login-redirect">
                    <p>មានគណនីរួចហើយ? <a href="login.php"><i class="fas fa-sign-in-alt"></i> ចូលប្រព័ន្ធអ្នកគិតលុយ</a></p>
                    <p style="font-size: 0.65rem; margin-top: 0.5rem;"><i class="fas fa-store"></i> ចុះឈ្មោះសម្រាប់បុគ្គលិកផ្នែកលក់តែប៉ុណ្ណោះ</p>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function() {
            const togglePwd = document.getElementById('togglePassword');
            const pwdField = document.getElementById('password');
            const toggleConfirm = document.getElementById('toggleConfirmPassword');
            const confirmField = document.getElementById('confirmPassword');

            if (togglePwd && pwdField) {
                togglePwd.addEventListener('click', function(e) {
                    e.preventDefault();
                    const type = pwdField.type === 'password' ? 'text' : 'password';
                    pwdField.type = type;
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            }

            if (toggleConfirm && confirmField) {
                toggleConfirm.addEventListener('click', function(e) {
                    e.preventDefault();
                    const type = confirmField.type === 'password' ? 'text' : 'password';
                    confirmField.type = type;
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            }

            const lengthReq = document.getElementById('lengthReq');
            const letterReq = document.getElementById('letterReq');
            const numberReq = document.getElementById('numberReq');

            function checkPasswordStrength() {
                if (!pwdField) return;
                const pwd = pwdField.value;
                
                if (pwd.length >= 6) {
                    lengthReq.classList.add('valid');
                    lengthReq.innerHTML = '<i class="fas fa-check-circle"></i> ≥6 តួ';
                } else {
                    lengthReq.classList.remove('valid');
                    lengthReq.innerHTML = '<i class="fas fa-circle"></i> ≥6 តួ';
                }
                
                if (/[a-zA-Z]/.test(pwd)) {
                    letterReq.classList.add('valid');
                    letterReq.innerHTML = '<i class="fas fa-check-circle"></i> អក្សរ A-Z';
                } else {
                    letterReq.classList.remove('valid');
                    letterReq.innerHTML = '<i class="fas fa-circle"></i> អក្សរ A-Z';
                }
                
                if (/[0-9]/.test(pwd)) {
                    numberReq.classList.add('valid');
                    numberReq.innerHTML = '<i class="fas fa-check-circle"></i> លេខ 0-9';
                } else {
                    numberReq.classList.remove('valid');
                    numberReq.innerHTML = '<i class="fas fa-circle"></i> លេខ 0-9';
                }
            }

            if (pwdField) {
                pwdField.addEventListener('input', checkPasswordStrength);
            }

            const regForm = document.getElementById('cashierRegisterForm');
            const registerBtn = document.getElementById('registerBtn');

            function showModernToast(message, type = 'info') {
                const existingToast = document.querySelector('.toast-modern');
                if (existingToast) existingToast.remove();
                
                const toast = document.createElement('div');
                toast.className = 'toast-modern';
                
                let icon = '<i class="fas fa-circle-info" style="color: #f472b6;"></i>';
                if (type === 'error') {
                    icon = '<i class="fas fa-circle-exclamation" style="color: #ef4444;"></i>';
                } else if (type === 'success') {
                    icon = '<i class="fas fa-circle-check" style="color: #10b981;"></i>';
                }
                
                toast.innerHTML = `${icon} <span style="font-weight: 500;">${message}</span>`;
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    toast.classList.add('toast-out');
                    setTimeout(() => {
                        if (toast && toast.remove) toast.remove();
                    }, 280);
                }, 3800);
            }

            if (regForm && registerBtn) {
                regForm.addEventListener('submit', function(e) {
                    const fullName = document.getElementById('full_name').value.trim();
                    const email = document.getElementById('email').value.trim();
                    const password = pwdField ? pwdField.value : '';
                    const confirm = confirmField ? confirmField.value : '';
                    
                    if (!fullName || !email || !password) {
                        e.preventDefault();
                        showModernToast('សូមបំពេញឈ្មោះ អ៊ីមែល និងពាក្យសម្ងាត់', 'error');
                        return;
                    }
                    
                    if (password !== confirm) {
                        e.preventDefault();
                        showModernToast('ពាក្យសម្ងាត់មិនត្រូវគ្នា', 'error');
                        return;
                    }
                    
                    if (password.length < 6) {
                        e.preventDefault();
                        showModernToast('ពាក្យសម្ងាត់ត្រូវតែមានយ៉ាងហោចណាស់ 6 តួអក្សរ', 'error');
                        return;
                    }
                    
                    registerBtn.classList.add('loading');
                    registerBtn.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> <span>កំពុងបង្កើតគណនី...</span>';
                });
            }

            const card = document.querySelector('.register-card');
            if (card) {
                card.style.opacity = '0';
                card.style.transform = 'scale(0.98)';
                setTimeout(() => {
                    card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'scale(1)';
                }, 50);
            }

            if (registerBtn) {
                registerBtn.addEventListener('mousedown', function(e) {
                    const ripple = document.createElement('span');
                    ripple.classList.add('ripple-effect');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = e.clientX - rect.left - size/2 + 'px';
                    ripple.style.top = e.clientY - rect.top - size/2 + 'px';
                    this.appendChild(ripple);
                    setTimeout(() => ripple.remove(), 600);
                });
            }

            const inputs = document.querySelectorAll('.input-field input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    const icon = this.parentElement.querySelector('i:first-child');
                    if (icon) icon.style.color = '#db2777';
                });
                input.addEventListener('blur', function() {
                    const icon = this.parentElement.querySelector('i:first-child');
                    if (icon && !this.value) icon.style.color = 'var(--text-secondary)';
                    else if (icon) icon.style.color = '#db2777';
                });
                if (input.value) {
                    const icon = input.parentElement.querySelector('i:first-child');
                    if (icon) icon.style.color = '#db2777';
                }
            });

            const alertMessages = document.querySelectorAll('.alert-message');
            alertMessages.forEach(msg => {
                setTimeout(() => {
                    msg.style.opacity = '0';
                    msg.style.transform = 'translateY(-10px)';
                    msg.style.transition = 'all 0.3s ease';
                    setTimeout(() => msg.remove(), 300);
                }, 5000);
            });

            const foodIcons = ['🍕', '🍔', '🍟', '🌮', '🥗', '🍜', '🍣', '🥘', '🍝'];
            for (let i = 0; i < 20; i++) {
                const particle = document.createElement('div');
                particle.className = 'food-particle';
                particle.innerHTML = foodIcons[Math.floor(Math.random() * foodIcons.length)];
                particle.style.left = Math.random() * 100 + '%';
                particle.style.fontSize = (Math.random() * 18 + 12) + 'px';
                particle.style.animationDuration = (Math.random() * 18 + 12) + 's';
                particle.style.animationDelay = (Math.random() * 15) + 's';
                document.body.appendChild(particle);
            }

            // Theme sync with header
            window.addEventListener('themeChanged', function(e) {
                document.documentElement.setAttribute('data-theme', e.detail.theme);
                document.body.setAttribute('data-theme', e.detail.theme);
            });
            
            // Apply initial theme from cookie
            const savedTheme = '<?= $current_theme ?>';
            if (savedTheme) {
                document.documentElement.setAttribute('data-theme', savedTheme);
                document.body.setAttribute('data-theme', savedTheme);
            }
        })();
    </script>
</body>
</html>