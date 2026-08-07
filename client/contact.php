<?php
// Start session and include database
session_start();
include_once 'includes/header.php';

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Contact page translations
$contact_translations = [
    'km' => [
        'page_title' => 'ទំនាក់ទំនង',
        'hero_title' => 'ទំនាក់ទំនងមកកាន់យើង',
        'hero_subtitle' => 'ប្រសិនបើលោកអ្នកមានមតិ ឬបញ្ហាណាមួយ',
        'hero_description' => 'សូមទំនាក់ទំនងមកកាន់ពួកយើងតាមរយៈព័ត៌មានខាងក្រោម។',
        'address_title' => 'អាសយដ្ឋាន',
        'phone_title' => 'ទូរស័ព្ទ',
        'email_title' => 'អ៊ីមែល',
        'social_title' => 'តាមដានយើងតាមបណ្តាញសង្គម',
        'social_description' => 'ភ្ជាប់ទំនាក់ទំនងជាមួយយើងតាមរយៈបណ្តាញសង្គមសម្រាប់ព័ត៌មានថ្មីៗ និងការផ្តល់ជូនពិសេសៗ',
        'hours_title' => 'ម៉ោងបើកបម្រើ',
        'follow_us' => 'តាមដានយើង',
    ],
    'en' => [
        'page_title' => 'Contact Us',
        'hero_title' => 'Contact Us',
        'hero_subtitle' => 'If you have any feedback or issues',
        'hero_description' => 'Please contact us through the information below.',
        'address_title' => 'Address',
        'phone_title' => 'Phone',
        'email_title' => 'Email',
        'social_title' => 'Follow Us on Social Media',
        'social_description' => 'Connect with us on social media for latest news and special offers',
        'hours_title' => 'Opening Hours',
        'follow_us' => 'Follow Us',
    ]
];

// Helper function for contact translation
function ct_contact($key, $lang) {
    global $contact_translations;
    return isset($contact_translations[$lang][$key]) ? $contact_translations[$lang][$key] : $contact_translations['km'][$key];
}

// Get site settings from database
$site_name = 'Foodie Express';
$site_email = 'info@foodieexpress.com';
$site_phone = '+855 96 244 0903';
$site_address = '123 Monivong Blvd, Phnom Penh, Cambodia';
$site_message = '';
$site_telegram = '';
$site_facebook = '';
$site_tiktok = '';
$site_day_open = 'Monday - Sunday';
$site_hour_open = '9:00 AM - 9:00 PM';

// Fetch settings from database
$settings_query = "SELECT site_name, site_email, site_phone, site_address, message, telegram, facebook, tiktok, day_open, hour_open FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($settings_query);
if ($settings_result && $row = $settings_result->fetch_assoc()) {
    $site_name = !empty($row['site_name']) ? $row['site_name'] : $site_name;
    $site_email = !empty($row['site_email']) ? $row['site_email'] : $site_email;
    $site_phone = !empty($row['site_phone']) ? $row['site_phone'] : $site_phone;
    $site_address = !empty($row['site_address']) ? $row['site_address'] : $site_address;
    $site_message = !empty($row['message']) ? $row['message'] : $site_message;
    $site_telegram = !empty($row['telegram']) ? $row['telegram'] : $site_telegram;
    $site_facebook = !empty($row['facebook']) ? $row['facebook'] : $site_facebook;
    $site_tiktok = !empty($row['tiktok']) ? $row['tiktok'] : $site_tiktok;
    $site_day_open = !empty($row['day_open']) ? $row['day_open'] : $site_day_open;
    $site_hour_open = !empty($row['hour_open']) ? $row['hour_open'] : $site_hour_open;
}

// Format social links
$telegram_link = !empty($site_telegram) ? $site_telegram : '#';
if (!empty($site_telegram) && strpos($site_telegram, 'http') !== 0 && strpos($site_telegram, 't.me') !== 0) {
    $telegram_link = 'https://t.me/' . ltrim($site_telegram, '@');
}

$facebook_link = !empty($site_facebook) ? $site_facebook : '#';
if (!empty($site_facebook) && strpos($site_facebook, 'http') !== 0) {
    if (strpos($site_facebook, 'facebook.com') === false && strpos($site_facebook, 'fb.com') === false) {
        $facebook_link = 'https://facebook.com/' . ltrim($site_facebook, '/@');
    }
}

$tiktok_link = !empty($site_tiktok) ? $site_tiktok : '#';
if (!empty($site_tiktok) && strpos($site_tiktok, 'http') !== 0) {
    if (strpos($site_tiktok, 'tiktok.com') === false) {
        $tiktok_link = 'https://tiktok.com/@' . ltrim($site_tiktok, '@');
    }
}

// Get current theme from cookie (set by header)
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
?>

<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= ct_contact('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name) ?></title>
    <meta name="description" content="<?= $current_lang === 'en' ? 'Contact FoodieExpress for any questions, feedback, or technical issues' : 'ទំនាក់ទំនងមកកាន់ FoodieExpress សម្រាប់រាល់សំណួរ មតិយោបល់ ឬបញ្ហាបច្ចេកទេស' ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Khmer:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ===== THEME VARIABLES ===== */
        :root {
            --bg-primary: #f8fafc;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --hero-bg-start: #0a0f1e;
            --hero-bg-mid: #0f172a;
            --hero-bg-end: #0f172a;
            --hero-text: #cbd5e1;
            --social-bg: #f1f5f9;
            --social-color: #64748b;
            --hours-bg: #ffffff;
            --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 20px 30px -12px rgba(13, 148, 136, 0.15);
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --card-bg: #1e293b;
            --hero-bg-mid: #0f172a;
            --card-border: #334155;
            --hero-bg-start: #0f172a;
            --hero-bg-end: #0f172a;
            --hero-text: #94a3b8;
            --social-bg: #334155;
            --social-color: #cbd5e1;
            --hours-bg: #1e293b;
            --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.2);
            --shadow-md: 0 20px 30px -12px rgba(13, 148, 136, 0.25);
        }

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] .info-card h3,
        html[lang="en"] .social-section h2 {
            font-family: 'Plus Jakarta Sans', 'Noto Sans Khmer', sans-serif;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Noto Sans Khmer', 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: background 0.3s ease, color 0.3s ease;
        }

        .main-content {
            flex: 1;
        }

        /* Hero Section */
        .contact-hero {
            background: linear-gradient(135deg, var(--hero-bg-start) 0%, var(--hero-bg-mid) 50%, var(--hero-bg-end) 100%);
            padding: 60px 24px 70px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .contact-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(20, 184, 166, 0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
            pointer-events: none;
        }

        .contact-hero h1 {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 20px;
            background: white;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .contact-hero h3 {
            font-size: 20px;
            font-weight: 500;
            margin-bottom: 12px;
            opacity: 0.9;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .contact-hero p {
            color: var(--hero-text);
            font-size: 18px;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.7;
        }

        /* Container */
        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 60px 24px;
        }

        /* Contact Grid */
        .contact-grid {
            padding-top: 25px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
        }

        /* Contact Info Cards */
        .info-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 32px 24px;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid var(--card-border);
            box-shadow: var(--shadow-sm);
        }

        .info-card:hover {
            transform: translateY(-5px);
            border-color: #14b8a6;
            box-shadow: var(--shadow-md);
        }

        .info-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #e6fffa, #ccfbf1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        [data-theme="dark"] .info-icon {
            background: linear-gradient(135deg, #0f172a, #1e293b);
        }

        .info-icon i {
            font-size: 28px;
            color: #0d9488;
        }

        .info-card h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text-primary);
        }

        .info-card p, .info-card a {
            font-size: 15px;
            color: var(--text-secondary);
            text-decoration: none;
            line-height: 1.6;
            transition: color 0.3s ease;
        }

        .info-card a:hover {
            color: #14b8a6;
        }

        /* Social Section */
        .social-section {
            margin-top: 50px;
            text-align: center;
        }

        .social-section h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--text-primary);
        }

        .social-section p {
            color: var(--text-secondary);
            margin-bottom: 30px;
        }

        .social-icons {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .social-icon {
            width: 60px;
            height: 60px;
            background: var(--social-bg);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--social-color);
            text-decoration: none;
            font-size: 24px;
            transition: all 0.3s ease;
        }

        .social-icon:hover {
            transform: translateY(-5px);
        }

        .social-icon.facebook:hover { background: #1877f2; color: white; }
        .social-icon.tiktok:hover { background: #000000; color: white; }
        .social-icon.telegram:hover { background: #0088cc; color: white; }
        .social-icon.instagram:hover { background: #e4405f; color: white; }

        /* Opening Hours Section */
        .hours-section {
            margin-top: 50px;
            margin-bottom: 50px;
            background: var(--hours-bg);
            border-radius: 24px;
            padding: 32px;
            text-align: center;
            border: 1px solid var(--card-border);
        }

        .hours-section h3 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        .hours-section h3 i {
            color: #14b8a6;
            margin-right: 10px;
        }

        .hours-info {
            display: inline-block;
            text-align: center;
        }

        .hour-item {
            font-size: 18px;
            padding: 10px 20px;
        }

        .hour-day {
            font-weight: 600;
            color: var(--text-primary);
        }

        .hour-time {
            color: #14b8a6;
            font-weight: 600;
            margin-left: 15px;
        }

        /* Language Switcher Button (if needed in page) */
        .lang-switch-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #0d9488;
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 20px;
            cursor: pointer;
            font-family: inherit;
            font-weight: 600;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }

        .lang-switch-btn:hover {
            background: #0f766e;
            transform: scale(1.05);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .contact-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 25px;
            }
            
            .contact-hero h1 {
                font-size: 36px;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 40px 20px;
            }
            
            .contact-hero {
                padding: 60px 20px 80px;
            }
            
            .contact-hero h1 {
                font-size: 28px;
            }
            
            .contact-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .info-card {
                padding: 24px 20px;
            }
            
            .social-icon {
                width: 50px;
                height: 50px;
                font-size: 20px;
            }
            
            .hour-item {
                font-size: 16px;
            }
        }

        @media (max-width: 480px) {
            .hour-item {
                display: flex;
                flex-direction: column;
                gap: 5px;
            }
            
            .hour-time {
                margin-left: 0;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .info-card {
            animation: fadeInUp 0.5s ease forwards;
            opacity: 0;
        }

        .info-card:nth-child(1) { animation-delay: 0.1s; }
        .info-card:nth-child(2) { animation-delay: 0.2s; }
        .info-card:nth-child(3) { animation-delay: 0.3s; }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <!-- Hero Section -->
    <section class="contact-hero">
        <h1><?= ct_contact('hero_title', $current_lang) ?></h1>
        <h3><?= ct_contact('hero_subtitle', $current_lang) ?></h3>
        <p><?= ct_contact('hero_description', $current_lang) ?></p>
    </section>

    <div class="container">
        <!-- Contact Info Cards -->
        <div class="contact-grid">
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h3><?= ct_contact('address_title', $current_lang) ?></h3>
                <p><?= htmlspecialchars($site_address) ?></p>
            </div>
            
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-phone-alt"></i>
                </div>
                <h3><?= ct_contact('phone_title', $current_lang) ?></h3>
                <p><a href="tel:<?= preg_replace('/[^0-9+]/', '', $site_phone) ?>"><?= htmlspecialchars($site_phone) ?></a></p>
            </div>
            
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <h3><?= ct_contact('email_title', $current_lang) ?></h3>
                <p><a href="mailto:<?= htmlspecialchars($site_email) ?>"><?= htmlspecialchars($site_email) ?></a></p>
            </div>
        </div>
        
        <!-- Social Links Section -->
        <div class="social-section">
            <h2><?= ct_contact('social_title', $current_lang) ?></h2>
            <p><?= ct_contact('social_description', $current_lang) ?></p>
            <div class="social-icons">
                <?php if (!empty($site_facebook) && $site_facebook != '#'): ?>
                <a href="<?= htmlspecialchars($facebook_link) ?>" target="_blank" class="social-icon facebook"><i class="fab fa-facebook-f"></i></a>
                <?php endif; ?>
                <?php if (!empty($site_tiktok) && $site_tiktok != '#'): ?>
                <a href="<?= htmlspecialchars($tiktok_link) ?>" target="_blank" class="social-icon tiktok"><i class="fab fa-tiktok"></i></a>
                <?php endif; ?>
                <?php if (!empty($site_telegram) && $site_telegram != '#'): ?>
                <a href="<?= htmlspecialchars($telegram_link) ?>" target="_blank" class="social-icon telegram"><i class="fab fa-telegram-plane"></i></a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Opening Hours -->
        <div class="hours-section">
            <h3><i class="fas fa-clock"></i> <?= ct_contact('hours_title', $current_lang) ?></h3>
            <div class="hours-info">
                <div class="hour-item">
                    <span class="hour-day"><?= htmlspecialchars($site_day_open) ?></span>
                    <span class="hour-time"><?= htmlspecialchars($site_hour_open) ?></span>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once 'includes/footer.php'; ?>

<?php if (!isset($_COOKIE['client_language']) || true): ?>

<script>
function switchLanguage() {
    const currentLang = '<?= $current_lang ?>';
    const newLang = currentLang === 'km' ? 'en' : 'km';
    
    // Set cookie
    document.cookie = "client_language=" + newLang + "; path=/; max-age=" + (30 * 24 * 60 * 60);
    
    // Reload page to apply new language
    location.reload();
}
</script>
<?php endif; ?>

<script>
    // ===== THEME SYNC WITH HEADER =====
    // Listen for theme changes from header and update body attribute
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    // Add fade-in animation for elements
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    // Observe elements
    document.querySelectorAll('.social-section, .hours-section').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(el);
    });
</script>

</body>
</html>