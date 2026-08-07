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

// Handle logo path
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

// Handle registration
if (isset($_POST['register'])) {
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);
    $password  = $_POST['password'];
    $confirm   = $_POST['confirm'];
    $phone     = trim($_POST['phone']);
    $address   = trim($_POST['address']);
    $role      = isset($_POST['role']) ? trim($_POST['role']) : 'admin';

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
                $_SESSION['registration_success'] = "គណនីអ្នកគ្រប់គ្រងត្រូវបានបង្កើតដោយជោគជ័យ! សូមចូលប្រព័ន្ធ។";
                header("Location: login.php");
                exit;
            } else {
                $error = "ការចុះឈ្មោះបរាជ័យ។ សូមព្យាយាមម្តងទៀត។";
            }
        }
    }
}

// Get current theme preference - sync with admin_theme cookie
$current_theme = isset($_COOKIE['admin_theme']) ? $_COOKIE['admin_theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="km" data-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>ចុះឈ្មោះអ្នកគ្រប់គ្រង</title>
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
            --bg-primary: #1a1a1a;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --card-bg: rgba(20, 20, 30, 0.85);
            --card-border: rgba(255,255,255,0.1);
            --input-bg: rgba(255,255,255,0.05);
            --input-border: rgba(255,255,255,0.1);
            --input-focus: #f97316;
            --primary-gradient: linear-gradient(145deg, #ea580c, #f97316);
            --primary-dark: #c2410c;
            --success: #10b981;
            --error: #ef4444;
        }

        [data-theme="light"] {
            --bg-primary: #f1f5f9;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --card-bg: rgba(255, 255, 255, 0.95);
            --card-border: rgba(0,0,0,0.08);
            --input-bg: rgba(0,0,0,0.03);
            --input-border: rgba(0,0,0,0.1);
        }

        body {
            font-family: 'Noto Sans Khmer', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            background: linear-gradient(145deg, #1a1a1a 0%, #2d2d2d 50%, #1a1a1a 100%);
            position: relative;
            overflow-x: hidden;
            transition: background 0.3s ease;
        }

        [data-theme="light"] body {
            background: linear-gradient(145deg, #e2e8f0 0%, #f1f5f9 50%, #e2e8f0 100%);
        }

        .gradient-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(100px);
            z-index: 0;
            pointer-events: none;
        }

        .orb-1 {
            width: 60vw;
            height: 60vw;
            background: radial-gradient(circle, rgba(249,115,22,0.3) 0%, rgba(234,88,12,0.15) 100%);
            top: -30vh;
            right: -20vw;
            animation: floatOrb 20s infinite alternate ease-in-out;
        }

        .orb-2 {
            width: 50vw;
            height: 50vw;
            background: radial-gradient(circle, rgba(251,146,60,0.25) 0%, rgba(249,115,22,0.1) 100%);
            bottom: -20vh;
            left: -25vw;
            animation: floatOrb 25s infinite alternate-reverse ease-in-out;
        }

        [data-theme="light"] .orb-1,
        [data-theme="light"] .orb-2 {
            opacity: 0.5;
        }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); opacity: 0.5; }
            100% { transform: translate(5%, 8%) scale(1.12); opacity: 0.8; }
        }

        .admin-particle {
            position: fixed;
            font-size: 1rem;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
            animation: floatParticle 20s infinite linear;
        }

        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% { opacity: 0.08; }
            90% { opacity: 0.08; }
            100% {
                transform: translateY(-20vh) rotate(360deg);
                opacity: 0;
            }
        }

        .register-container {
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
            backdrop-filter: blur(16px);
            border-radius: 2.5rem;
            overflow: hidden;
            box-shadow: 0 35px 60px -20px rgba(0, 0, 0, 0.4), 0 0 0 1px var(--card-border);
            transition: transform 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            padding: 2.5rem;
        }

        .register-card:hover {
            transform: translateY(-5px);
        }

        .logo-section {
            text-align: center;
            margin-bottom: 2rem;
        }

        .logo-wrapper {
            margin-bottom: 1rem;
        }

        .site-logo {
            max-width: 80px;
            max-height: 80px;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 1.8rem;
            box-shadow: 0 15px 30px -8px rgba(249,115,22,0.4);
            transition: all 0.3s;
        }

        .logo-icon {
            width: 70px;
            height: 70px;
            background: var(--primary-gradient);
            border-radius: 1.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            box-shadow: 0 15px 30px -8px rgba(249,115,22,0.4);
            transition: all 0.3s;
        }

        .logo-icon i {
            font-size: 2rem;
            color: white;
        }

        .logo-section h1 {
            font-size: 1.6rem;
            font-weight: 800;
            background: linear-gradient(135deg, #fdba74, #f97316);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 0.25rem;
        }

        .logo-section p {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .role-hint {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(249,115,22,0.15);
            padding: 0.3rem 1rem;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #fdba74;
            margin-top: 0.8rem;
        }

        .input-group {
            margin-bottom: 1.2rem;
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 1rem;
            transition: 0.2s;
            z-index: 2;
        }

        .input-group input {
            width: 100%;
            padding: 0.85rem 1rem 0.85rem 2.8rem;
            border: 1.5px solid var(--input-border);
            border-radius: 1rem;
            font-size: 0.9rem;
            font-family: inherit;
            transition: all 0.25s;
            background: var(--input-bg);
            color: var(--text-primary);
            font-weight: 500;
        }

        .input-group input::placeholder {
            color: var(--text-secondary);
        }

        .input-group input:focus {
            border-color: var(--input-focus);
            outline: none;
            box-shadow: 0 0 0 3px rgba(249,115,22,0.2);
            background: rgba(255,255,255,0.08);
        }

        .input-group input:focus + .input-icon {
            color: #fdba74;
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-secondary);
            z-index: 2;
            transition: color 0.2s;
        }

        .password-toggle:hover {
            color: #fdba74;
        }

        .password-requirements {
            margin-top: 0.5rem;
            margin-bottom: 0.8rem;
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

        .register-btn {
            width: 100%;
            background: var(--primary-gradient);
            border: none;
            padding: 0.9rem;
            border-radius: 1rem;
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
            box-shadow: 0 8px 20px -6px rgba(249,115,22,0.4);
            margin-top: 0.5rem;
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px -8px rgba(249,115,22,0.6);
        }

        .register-btn:active {
            transform: translateY(1px);
        }

        .register-btn.loading {
            opacity: 0.8;
            pointer-events: none;
            transform: scale(0.98);
        }

        .login-section {
            text-align: center;
            margin-top: 1.8rem;
            padding-top: 1.2rem;
            border-top: 1px solid var(--card-border);
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .login-section a {
            color: #fdba74;
            text-decoration: none;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
        }

        .login-section a:hover {
            gap: 10px;
            color: #f97316;
        }

        .alert-message {
            background: rgba(239, 68, 68, 0.15);
            border-left: 4px solid var(--error);
            border-radius: 1rem;
            padding: 0.8rem 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.8rem;
            color: #fca5a5;
            font-weight: 500;
            animation: slideDown 0.35s ease;
        }

        .success-message {
            background: rgba(16, 185, 129, 0.15);
            border-left-color: var(--success);
            color: #6ee7b7;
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
            background: rgba(20, 20, 30, 0.95);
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
            box-shadow: 0 20px 35px -8px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.1);
            font-family: inherit;
            animation: toastSlideUp 0.3s ease forwards;
        }

        [data-theme="dark"] .toast-modern {
            background: rgba(249,115,22,0.95);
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

        .ripple-effect {
            position: absolute;
            border-radius: 50%;
            transform: scale(0);
            animation: rippleAnim 0.5s linear forwards;
            background: rgba(255,255,240,0.3);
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
            .logo-icon, .site-logo {
                width: 55px;
                height: 55px;
            }
            .logo-icon i {
                font-size: 1.6rem;
            }
            .logo-section h1 {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">
    <div class="gradient-orb orb-1"></div>
    <div class="gradient-orb orb-2"></div>

    <div class="register-container">
        <div class="register-card">
            <div class="logo-section">
                <div class="logo-wrapper">
                    <?php if (!empty($logo_path) && file_exists($logo_path)): ?>
                        <img src="<?= htmlspecialchars($logo_path) ?>" alt="<?= htmlspecialchars($site_name) ?>" class="site-logo">
                    <?php else: ?>
                        <div class="logo-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <h1><?= htmlspecialchars($site_name) ?> Admin</h1>
                <p>ចាប់ផ្តើមគ្រប់គ្រងអាជីវកម្មរបស់អ្នក</p>
                <div class="role-hint">
                    <i class="fas fa-user-shield"></i> ចុះឈ្មោះជាអ្នកគ្រប់គ្រងប្រព័ន្ធ
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert-message">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert-message success-message">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="registerForm">
                <div class="input-group">
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" name="full_name" id="full_name" placeholder="ឈ្មោះពេញ" required autofocus autocomplete="name">
                </div>

                <div class="input-group">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" name="email" id="email" placeholder="អាសយដ្ឋានអ៊ីមែល" required autocomplete="email">
                </div>

                <div class="input-group">
                    <i class="fas fa-phone input-icon"></i>
                    <input type="tel" name="phone" id="phone" placeholder="លេខទូរស័ព្ទ (ស្រេចចិត្ត)" autocomplete="tel">
                </div>

                <div class="input-group">
                    <i class="fas fa-home input-icon"></i>
                    <input type="text" name="address" id="address" placeholder="អាសយដ្ឋាន (ស្រេចចិត្ត)" autocomplete="address-level1">
                </div>

                <div class="input-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="password" id="password" placeholder="ពាក្យសម្ងាត់" required autocomplete="new-password">
                    <i class="fas fa-eye-slash password-toggle" id="togglePassword"></i>
                </div>

                <div class="password-requirements" id="passwordReqs">
                    <span class="requirement" id="lengthReq"><i class="fas fa-circle"></i> ≥6 តួអក្សរ</span>
                    <span class="requirement" id="letterReq"><i class="fas fa-circle"></i> អក្សរ A-Z</span>
                    <span class="requirement" id="numberReq"><i class="fas fa-circle"></i> លេខ 0-9</span>
                </div>

                <div class="input-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="confirm" id="confirmPassword" placeholder="បញ្ជាក់ពាក្យសម្ងាត់" required autocomplete="new-password">
                    <i class="fas fa-eye-slash password-toggle" id="toggleConfirmPassword"></i>
                </div>

                <button type="submit" name="register" class="register-btn" id="registerBtn">
                    <i class="fas fa-user-plus"></i>
                    <span>បង្កើតគណនី</span>
                </button>

                <div class="login-section">
                    <p>មានគណនីរួចហើយ? <a href="login.php"><i class="fas fa-sign-in-alt"></i> ចូលប្រព័ន្ធនៅទីនេះ</a></p>
                    <p style="font-size: 0.65rem; margin-top: 0.5rem;"><i class="fas fa-store"></i> សម្រាប់ម្ចាស់អាជីវកម្ម និងអ្នកគ្រប់គ្រងប្រព័ន្ធ</p>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function() {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const toggleConfirm = document.getElementById('toggleConfirmPassword');
            const confirmInput = document.getElementById('confirmPassword');

            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function(e) {
                    e.preventDefault();
                    const type = passwordInput.type === 'password' ? 'text' : 'password';
                    passwordInput.type = type;
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            }

            if (toggleConfirm && confirmInput) {
                toggleConfirm.addEventListener('click', function(e) {
                    e.preventDefault();
                    const type = confirmInput.type === 'password' ? 'text' : 'password';
                    confirmInput.type = type;
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            }

            const lengthReq = document.getElementById('lengthReq');
            const letterReq = document.getElementById('letterReq');
            const numberReq = document.getElementById('numberReq');

            function checkPasswordStrength() {
                if (!passwordInput) return;
                const pwd = passwordInput.value;
                
                if (pwd.length >= 6) {
                    lengthReq.classList.add('valid');
                    lengthReq.innerHTML = '<i class="fas fa-check-circle"></i> ≥6 តួអក្សរ';
                } else {
                    lengthReq.classList.remove('valid');
                    lengthReq.innerHTML = '<i class="fas fa-circle"></i> ≥6 តួអក្សរ';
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

            if (passwordInput) {
                passwordInput.addEventListener('input', checkPasswordStrength);
            }

            const registerForm = document.getElementById('registerForm');
            const registerBtn = document.getElementById('registerBtn');

            function showModernToast(message, type = 'info') {
                const existingToast = document.querySelector('.toast-modern');
                if (existingToast) {
                    existingToast.style.animation = 'toastFadeOut 0.25s ease forwards';
                    setTimeout(() => existingToast.remove(), 300);
                }
                
                const toast = document.createElement('div');
                toast.className = 'toast-modern';
                
                let icon = '<i class="fas fa-circle-info"></i>';
                if (type === 'error') {
                    icon = '<i class="fas fa-circle-exclamation"></i>';
                    toast.style.background = '#ef4444';
                } else if (type === 'success') {
                    icon = '<i class="fas fa-circle-check"></i>';
                    toast.style.background = '#10b981';
                } else {
                    toast.style.background = '#f97316';
                }
                
                toast.innerHTML = `${icon} <span style="font-weight: 500;">${message}</span>`;
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    toast.style.animation = 'toastFadeOut 0.25s ease forwards';
                    setTimeout(() => {
                        if (toast && toast.remove) toast.remove();
                    }, 300);
                }, 4000);
            }

            if (registerForm && registerBtn) {
                registerForm.addEventListener('submit', function(e) {
                    const fullName = document.getElementById('full_name').value.trim();
                    const email = document.getElementById('email').value.trim();
                    const password = passwordInput ? passwordInput.value : '';
                    const confirm = confirmInput ? confirmInput.value : '';
                    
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

            const inputs = document.querySelectorAll('.input-group input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    const icon = this.parentElement.querySelector('.input-icon');
                    if (icon) icon.style.color = '#fdba74';
                });
                input.addEventListener('blur', function() {
                    const icon = this.parentElement.querySelector('.input-icon');
                    if (icon && !this.value) icon.style.color = 'var(--text-secondary)';
                    else if (icon) icon.style.color = '#fdba74';
                });
                if (input.value) {
                    const icon = input.parentElement.querySelector('.input-icon');
                    if (icon) icon.style.color = '#fdba74';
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

            const adminIcons = ['⚡', '🔒', '📊', '⚙️', '🔑', '💼', '🎯'];
            for (let i = 0; i < 20; i++) {
                const particle = document.createElement('div');
                particle.className = 'admin-particle';
                particle.innerHTML = adminIcons[Math.floor(Math.random() * adminIcons.length)];
                particle.style.left = Math.random() * 100 + '%';
                particle.style.fontSize = (Math.random() * 18 + 12) + 'px';
                particle.style.animationDuration = (Math.random() * 18 + 12) + 's';
                particle.style.animationDelay = (Math.random() * 15) + 's';
                document.body.appendChild(particle);
            }

            // Theme sync with admin header - listen for theme changes
            window.addEventListener('themeChanged', function(e) {
                document.documentElement.setAttribute('data-theme', e.detail.theme);
                document.body.setAttribute('data-theme', e.detail.theme);
                // Also update cookie to persist
                const expiryDate = new Date();
                expiryDate.setDate(expiryDate.getDate() + 30);
                document.cookie = `admin_theme=${e.detail.theme}; expires=${expiryDate.toUTCString()}; path=/`;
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