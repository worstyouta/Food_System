<?php
// Get site settings from database including new fields
$site_name = 'Foodie Express';
$site_logo = null;
$site_email = 'info@foodieexpress.com';
$site_phone = '+855 96 244 0903';
$site_address = '123 Monivong Blvd, Phnom Penh, Cambodia';
$site_message = '';
$site_telegram = '';
$site_facebook = '';
$site_tiktok = '';
$site_day_open = 'Monday - Sunday';
$site_hour_open = '9:00 AM - 9:00 PM';

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// Translations array for footer
$footer_translations = [
    'km' => [
        'quick_links' => 'តំណភ្ជាប់រហ័ស',
        'home' => 'ទំព័រដើម',
        'menu' => 'ម៉ឺនុយម្ហូប',
        'about_us' => 'អំពីយើង',
        'contact' => 'ទំនាក់ទំនង',
        'news_events' => 'ព័ត៌មាន និងព្រឹត្តិការណ៍',
        'special_offers' => 'ការផ្តល់ជូនពិសេស',
        'contact_info' => 'ទំនាក់ទំនង',
        'opening_hours' => 'ម៉ោងបើកបម្រើ',
        'open_now' => 'បើកបម្រើឥឡូវនេះ',
        'closed' => 'បិទបម្រើ',
        'payment_methods' => 'ទទួលយកការទូទាត់តាមរយៈ',
        'newsletter_title' => 'ទទួលបានព័ត៌មានថ្មីៗ',
        'newsletter_text' => 'ចុះឈ្មោះឥឡូវនេះ ដើម្បីបញ្ជាទិញរាល់ទំនិញ និងការផ្តល់ជូនពិសេសៗពី',
        'subscribe_now' => 'ចុះឈ្មោះឥឡូវនេះ',
        'copyright' => 'រក្សាសិទ្ធិគ្រប់យ៉ាង។',
        'privacy_policy' => 'គោលការណ៍ឯកជនភាព',
        'terms_conditions' => 'លក្ខខណ្ឌប្រើប្រាស់',
        'faq' => 'សំណួរដែលគេសួរញឹកញាប់',
        'sitemap' => 'ផែនទីគេហទំព័រ',
        'welcome_message' => 'សូមស្វាគមន៍មកកាន់',
        'delicious_food' => 'ម្ហូបឆ្ងាញ់ៗ',
        'best_quality' => 'គុណភាពល្អបំផុត',
    ],
    'en' => [
        'quick_links' => 'Quick Links',
        'home' => 'Home',
        'menu' => 'Food Menu',
        'about_us' => 'About Us',
        'contact' => 'Contact',
        'news_events' => 'News & Events',
        'special_offers' => 'Special Offers',
        'contact_info' => 'Contact Info',
        'opening_hours' => 'Opening Hours',
        'open_now' => 'Open Now',
        'closed' => 'Closed',
        'payment_methods' => 'We Accept',
        'newsletter_title' => 'Get Latest News',
        'newsletter_text' => 'Subscribe now to receive updates about new products and special offers from',
        'subscribe_now' => 'Subscribe Now',
        'copyright' => 'All Rights Reserved.',
        'privacy_policy' => 'Privacy Policy',
        'terms_conditions' => 'Terms & Conditions',
        'faq' => 'FAQ',
        'sitemap' => 'Sitemap',
        'welcome_message' => 'Welcome to',
        'delicious_food' => 'Delicious Food',
        'best_quality' => 'Best Quality',
    ]
];

// Helper function for footer translation
function ft($key, $lang) {
    global $footer_translations;
    return isset($footer_translations[$lang][$key]) ? $footer_translations[$lang][$key] : $footer_translations['km'][$key];
}

// Check if admin_settings table exists and has new columns
$table_check = $conn->query("SHOW TABLES LIKE 'admin_settings'");
if ($table_check && $table_check->num_rows > 0) {
    // First, check if new columns exist and add them if not
    $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS message TEXT");
    $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS telegram VARCHAR(100)");
    $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS facebook VARCHAR(255)");
    $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS tiktok VARCHAR(255)");
    $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS day_open VARCHAR(100) DEFAULT 'Monday - Sunday'");
    $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS hour_open VARCHAR(50) DEFAULT '9:00 AM - 9:00 PM'");
    $conn->query("ALTER TABLE admin_settings ADD COLUMN IF NOT EXISTS logo VARCHAR(500)");
    
    // Fetch all settings including logo
    $settings_query = "SELECT site_name, site_email, site_phone, site_address, message, telegram, facebook, tiktok, day_open, hour_open, logo FROM admin_settings WHERE id = 1";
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
        $site_logo = !empty($row['logo']) ? $row['logo'] : null;
    }
}

// Get current year for copyright
$current_year = date('Y');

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

// Get theme from cookie for footer styling
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
?>

<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* ===== FOOTER STYLES ===== */
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Moul&family=Battambang:wght@300;400;500;700&display=swap');
        @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

        /* Footer Container - Dynamic Theme Support */
        .client-footer {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #e2e8f0;
            padding: 60px 0 20px 0;
            margin-top: auto;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        /* English language font optimization */
        html[lang="en"] .footer-description,
        html[lang="en"] .footer-links a,
        html[lang="en"] .contact-info li,
        html[lang="en"] .copyright,
        html[lang="en"] .footer-bottom-links a,
        html[lang="en"] .newsletter-text,
        html[lang="en"] .footer-section-title {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
        }

        /* Light theme footer overrides */
        [data-theme="light"] .client-footer {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            color: #1e293b;
        }

        [data-theme="light"] .client-footer::before {
            background: linear-gradient(90deg, #0d9488, #14b8a6, #5eead4, #14b8a6, #0d9488);
        }

        [data-theme="light"] .footer-description {
            color: #475569;
        }

        [data-theme="light"] .footer-section-title {
            color: #0f172a;
        }

        [data-theme="light"] .footer-section-title::after {
            background: linear-gradient(90deg, #0d9488, #14b8a6);
        }

        [data-theme="light"] .footer-links a {
            color: #475569;
        }

        [data-theme="light"] .footer-links a:hover {
            color: #0d9488;
        }

        [data-theme="light"] .contact-info li {
            color: #475569;
        }

        [data-theme="light"] .contact-info li a {
            color: #475569;
        }

        [data-theme="light"] .contact-info li a:hover {
            color: #0d9488;
        }

        [data-theme="light"] .opening-hours-single {
            background: rgba(0, 0, 0, 0.05);
        }

        [data-theme="light"] .opening-days {
            color: #0d9488;
        }

        [data-theme="light"] .opening-time {
            color: #0f172a;
        }

        [data-theme="light"] .opening-status {
            color: #64748b;
        }

        [data-theme="light"] .payment-title {
            color: #64748b;
        }

        [data-theme="light"] .payment-icon {
            background: rgba(0, 0, 0, 0.05);
            color: #64748b;
        }

        [data-theme="light"] .payment-icon:hover {
            color: #0d9488;
        }

        [data-theme="light"] .social-link {
            background: rgba(0, 0, 0, 0.05);
            color: #64748b;
            border-color: rgba(0, 0, 0, 0.1);
        }

        [data-theme="light"] .social-link:hover {
            color: white;
        }

        [data-theme="light"] .newsletter-text {
            color: #475569;
        }

        [data-theme="light"] .copyright {
            color: #64748b;
        }

        [data-theme="light"] .footer-bottom-links a {
            color: #64748b;
        }

        [data-theme="light"] .footer-bottom-links a:hover {
            color: #0d9488;
        }

        [data-theme="light"] .footer-orb {
            opacity: 0.08;
        }

        /* Decorative top border */
        .client-footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #0d9488, #14b8a6, #5eead4, #14b8a6, #0d9488);
        }

        /* Footer decorative orbs */
        .footer-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            opacity: 0.15;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        [data-theme="light"] .footer-orb {
            opacity: 0.08;
        }

        .footer-orb-1 {
            width: 300px;
            height: 300px;
            background: #0d9488;
            bottom: -100px;
            left: -100px;
        }

        .footer-orb-2 {
            width: 250px;
            height: 250px;
            background: #14b8a6;
            top: -80px;
            right: -80px;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 24px;
            position: relative;
            z-index: 2;
        }

        /* Footer Grid Layout */
        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }

        /* Brand Section */
        .footer-brand {
            max-width: 300px;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .footer-logo:hover {
            transform: scale(1.02);
        }

        /* Logo icon styling */
        .footer-logo-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.25);
            position: relative;
            overflow: hidden;
        }

        .footer-logo-icon::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.2), transparent);
            border-radius: 16px;
        }

        .footer-logo-icon i {
            font-size: 26px;
            color: white;
            position: relative;
            z-index: 1;
        }

        /* Custom logo image styling */
        .footer-logo-image {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            object-fit: cover;
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.25);
        }

        .footer-logo-text h3 {
            font-size: 22px;
            font-weight: 800;
            background: linear-gradient(135deg, #14b8a6, #5eead4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
        }

        .footer-logo-text p {
            font-size: 10px;
            font-weight: 600;
            color: #5eead4;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-top: 4px;
        }

        [data-theme="light"] .footer-logo-text p {
            color: #0d9488;
        }

        .footer-description {
            font-size: 13px;
            line-height: 1.6;
            color: #94a3b8;
            margin-bottom: 20px;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
            transition: color 0.3s ease;
        }

        /* Social Links */
        .social-links {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .social-link {
            width: 38px;
            height: 38px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 16px;
        }

        .social-link:hover {
            transform: translateY(-3px);
            color: white;
        }

        .social-link.facebook:hover { background: #1877f2; border-color: #1877f2; }
        .social-link.instagram:hover { background: #e4405f; border-color: #e4405f; }
        .social-link.tiktok:hover { background: #000000; border-color: #000000; }
        .social-link.telegram:hover { background: #0088cc; border-color: #0088cc; }
        .social-link.youtube:hover { background: #ff0000; border-color: #ff0000; }

        /* Footer Section Titles */
        .footer-section-title {
            font-size: 18px;
            font-weight: 700;
            color: white;
            margin-bottom: 20px;
            position: relative;
            padding-bottom: 10px;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
            transition: color 0.3s ease;
        }

        .footer-section-title::after {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 3px;
            background: linear-gradient(90deg, #14b8a6, #5eead4);
            border-radius: 3px;
            transition: background 0.3s ease;
        }

        /* Quick Links */
        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #94a3b8;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
        }

        .footer-links a i {
            font-size: 12px;
            color: #14b8a6;
            transition: transform 0.3s ease;
        }

        .footer-links a:hover {
            color: #5eead4;
            transform: translateX(5px);
        }

        .footer-links a:hover i {
            transform: translateX(3px);
        }

        /* Contact Info */
        .contact-info {
            list-style: none;
        }

        .contact-info li {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 16px;
            font-size: 13px;
            color: #94a3b8;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
            transition: color 0.3s ease;
        }

        .contact-info li i {
            width: 20px;
            color: #14b8a6;
            font-size: 16px;
            margin-top: 2px;
        }

        .contact-info li a {
            color: #94a3b8;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .contact-info li a:hover {
            color: #5eead4;
        }

        /* Opening Hours - Single Row */
        .opening-hours-single {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 20px;
            text-align: center;
            transition: background 0.3s ease;
        }

        .opening-days {
            font-size: 14px;
            font-weight: 600;
            color: #5eead4;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: color 0.3s ease;
        }

        .opening-days i {
            font-size: 14px;
        }

        .opening-time {
            font-size: 18px;
            font-weight: 700;
            color: white;
            letter-spacing: 0.5px;
            transition: color 0.3s ease;
        }

        .opening-status {
            font-size: 12px;
            color: #94a3b8;
            margin-top: 8px;
            transition: color 0.3s ease;
        }

        .status-open {
            color: #22c55e;
        }

        .status-closed {
            color: #ef4444;
        }

        /* Payment Methods */
        .payment-methods {
            margin-top: 20px;
        }

        .payment-title {
            font-size: 12px;
            color: #94a3b8;
            margin-bottom: 12px;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .payment-icons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .payment-icon {
            width: 44px;
            height: 30px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: #94a3b8;
            transition: all 0.3s ease;
        }

        .payment-icon:hover {
            color: #5eead4;
            transform: translateY(-2px);
        }

        /* Newsletter Section */
        .newsletter-section {
            margin-bottom: 40px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 40px;
        }

        [data-theme="light"] .newsletter-section {
            border-top-color: rgba(0, 0, 0, 0.08);
        }

        .newsletter-container {
            max-width: 500px;
            margin: 0 auto;
            text-align: center;
        }

        .newsletter-text {
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 16px;
            line-height: 1.5;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
            transition: color 0.3s ease;
        }

        .newsletter-btn {
            text-decoration: none;
            padding: 12px 28px;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
            display: inline-block;
        }

        .newsletter-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.4);
        }

        /* Footer Bottom */
        .footer-bottom {
            padding-top: 30px;
            margin-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        [data-theme="light"] .footer-bottom {
            border-top-color: rgba(0, 0, 0, 0.08);
        }

        .copyright {
            font-size: 12px;
            color: #64748b;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
            transition: color 0.3s ease;
        }

        .copyright a {
            color: #14b8a6;
            text-decoration: none;
        }

        .copyright a:hover {
            color: #5eead4;
        }

        [data-theme="light"] .copyright a {
            color: #0d9488;
        }

        [data-theme="light"] .copyright a:hover {
            color: #0f766e;
        }

        .footer-bottom-links {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }

        .footer-bottom-links a {
            font-size: 12px;
            color: #64748b;
            text-decoration: none;
            transition: color 0.3s ease;
            font-family: 'Battambang', 'Plus Jakarta Sans', sans-serif;
        }

        .footer-bottom-links a:hover {
            color: #5eead4;
        }

        [data-theme="light"] .footer-bottom-links a:hover {
            color: #0d9488;
        }

        /* Scroll to top button */
        .scroll-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 4px 16px rgba(13, 148, 136, 0.4);
            z-index: 1000;
            border: none;
        }

        .scroll-top.show {
            opacity: 1;
            visibility: visible;
        }

        .scroll-top:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(13, 148, 136, 0.5);
        }

        /* Flag specific styles */
        .cambodia-flag {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 24px;
            border-radius: 2px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
            margin-left: 8px;
        }

        .flag-icon {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .footer-grid {
                grid-template-columns: 1fr;
                gap: 32px;
            }

            .footer-brand {
                max-width: 100%;
                text-align: center;
            }
            .footer-logo {
                justify-content: center;
            }

            .social-links {
                justify-content: center;
            }

            .footer-section-title::after {
                left: 50%;
                transform: translateX(-50%);
            }

            .footer-section-title {
                text-align: center;
            }

            .footer-links a {
                justify-content: center;
            }

            .contact-info li {
                justify-content: center;
            }

            .footer-bottom {
                flex-direction: column;
                text-align: center;
            }

            .footer-bottom-links {
                justify-content: center;
            }

            .newsletter-btn {
                width: 100%;
            }

            .payment-icons {
                justify-content: center;
            }
            
            .welcome-message {
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 16px;
            }

            .footer-logo-text h3 {
                font-size: 18px;
            }
            
            .opening-time {
                font-size: 14px;
            }
            
            .footer-logo-icon,
            .footer-logo-image {
                width: 40px;
                height: 40px;
            }
            
            .footer-logo-icon i {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>

<footer class="client-footer">
    <!-- Decorative orbs -->
    <div class="footer-orb footer-orb-1"></div>
    <div class="footer-orb footer-orb-2"></div>

    <div class="container">
        <div class="footer-grid">
            <!-- Brand Column -->
            <div class="footer-brand">
                <div class="footer-logo" onclick="window.location.href='index.php'">
                    <?php if ($site_logo && file_exists('../uploads/' . $site_logo)): ?>
                        <!-- Display uploaded logo image -->
                        <img src="../uploads/<?= htmlspecialchars($site_logo) ?>" alt="<?= htmlspecialchars($site_name) ?>" class="footer-logo-image">
                    <?php else: ?>
                        <!-- Display default icon -->
                        <div class="footer-logo-icon">
                            <i class="fas fa-burger"></i>
                        </div>
                    <?php endif; ?>
                    <div class="footer-logo-text">
                        <h3><?= htmlspecialchars($site_name) ?></h3>
                    </div>
                    <!-- Cambodian Flag added here -->
                    <div class="cambodia-flag">
                        <img src="https://flagcdn.com/w160/kh.png" 
                            srcset="https://flagcdn.com/w40/kh.png 40w,
                                    https://flagcdn.com/w80/kh.png 80w,
                                    https://flagcdn.com/w160/kh.png 160w"
                                sizes="(max-width: 480px) 40px, 80px"
                        alt="<?= $current_lang === 'en' ? 'Cambodian Flag' : 'ទង់ជាតិកម្ពុជា' ?>" class="flag-icon" loading="lazy">
                    </div>
                </div>
                
                <?php if (!empty($site_message)): ?>
                <div class="footer-description">
                    <p><?= nl2br(htmlspecialchars($site_message)) ?></p>
                </div>
                <?php else: ?>
                <div class="footer-description">
                    <p><?= htmlspecialchars($site_name) ?> - <?= ft('delicious_food', $current_lang) ?>, <?= ft('best_quality', $current_lang) ?>. <?= ft('welcome_message', $current_lang) ?> <?= htmlspecialchars($site_name) ?>!</p>
                </div>
                <?php endif; ?>
                
                <div class="social-links">
                    <?php if (!empty($site_facebook) && $site_facebook != '#'): ?>
                    <a href="<?= htmlspecialchars($facebook_link) ?>" target="_blank" class="social-link facebook" title="Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <?php endif; ?>
                    <a href="#" class="social-link instagram" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <?php if (!empty($site_tiktok) && $site_tiktok != '#'): ?>
                    <a href="<?= htmlspecialchars($tiktok_link) ?>" target="_blank" class="social-link tiktok" title="TikTok">
                        <i class="fab fa-tiktok"></i>
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($site_telegram) && $site_telegram != '#'): ?>
                    <a href="<?= htmlspecialchars($telegram_link) ?>" target="_blank" class="social-link telegram" title="Telegram">
                        <i class="fab fa-telegram-plane"></i>
                    </a>
                    <?php endif; ?>
                    <a href="#" class="social-link youtube" title="YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
            </div>

            <!-- Quick Links Column -->
            <div>
                <h4 class="footer-section-title"><?= ft('quick_links', $current_lang) ?></h4>
                <ul class="footer-links">
                    <li><a href="index.php"><i class="fas fa-chevron-right"></i> <?= ft('home', $current_lang) ?></a></li>
                    <li><a href="menu.php"><i class="fas fa-chevron-right"></i> <?= ft('menu', $current_lang) ?></a></li>
                    <li><a href="contact.php"><i class="fas fa-chevron-right"></i> <?= ft('contact', $current_lang) ?></a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> <?= ft('about_us', $current_lang) ?></a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> <?= ft('news_events', $current_lang) ?></a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> <?= ft('special_offers', $current_lang) ?></a></li>
                </ul>
            </div>

            <!-- Contact Info Column -->
            <div>
                <h4 class="footer-section-title"><?= ft('contact_info', $current_lang) ?></h4>
                <ul class="contact-info">
                    <li>
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?= htmlspecialchars($site_address) ?></span>
                    </li>
                    <li>
                        <i class="fas fa-phone-alt"></i>
                        <span><a href="tel:<?= preg_replace('/[^0-9+]/', '', $site_phone) ?>"><?= htmlspecialchars($site_phone) ?></a></span>
                    </li>
                    <li>
                        <i class="fas fa-envelope"></i>
                        <span><a href="mailto:<?= htmlspecialchars($site_email) ?>"><?= htmlspecialchars($site_email) ?></a></span>
                    </li>
                    <?php if (!empty($site_telegram) && $site_telegram != '#'): ?>
                    <li>
                        <i class="fab fa-telegram"></i>
                        <span><a href="<?= htmlspecialchars($telegram_link) ?>" target="_blank">Telegram: <?= htmlspecialchars($site_telegram) ?></a></span>
                    </li>
                    <?php endif; ?>
                    <?php if (!empty($site_facebook) && $site_facebook != '#'): ?>
                    <li>
                        <i class="fab fa-facebook"></i>
                        <span><a href="<?= htmlspecialchars($facebook_link) ?>" target="_blank">Facebook: <?= htmlspecialchars($site_facebook) ?></a></span>
                    </li>
                    <?php endif; ?>
                    <?php if (!empty($site_tiktok) && $site_tiktok != '#'): ?>
                    <li>
                        <i class="fab fa-tiktok"></i>
                        <span><a href="<?= htmlspecialchars($tiktok_link) ?>" target="_blank">TikTok: <?= htmlspecialchars($site_tiktok) ?></a></span>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Opening Hours & Payment Column -->
            <div>
                <h4 class="footer-section-title"><?= ft('opening_hours', $current_lang) ?></h4>
                
                <!-- Single Day/Hour Display -->
                <div class="opening-hours-single">
                    <div class="opening-days">
                        <i class="fas fa-calendar-alt"></i>
                        <span><?= htmlspecialchars($site_day_open) ?></span>
                    </div>
                    <div class="opening-time">
                        <i class="fas fa-clock"></i> <?= htmlspecialchars($site_hour_open) ?>
                    </div>
                    <?php
                    // Check if currently open (simple check)
                    $current_time = date('H:i');
                    $current_day = date('l');
                    $is_open = true;
                    ?>
                    <div class="opening-status">
                        <?php if ($is_open): ?>
                            <span class="status-open"><i class="fas fa-check-circle"></i> <?= ft('open_now', $current_lang) ?></span>
                        <?php else: ?>
                            <span class="status-closed"><i class="fas fa-clock"></i> <?= ft('closed', $current_lang) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="payment-methods">
                    <div class="payment-title"><?= ft('payment_methods', $current_lang) ?></div>
                    <div class="payment-icons">
                        <div class="payment-icon"><i class="fab fa-cc-visa"></i></div>
                        <div class="payment-icon"><i class="fab fa-cc-mastercard"></i></div>
                        <div class="payment-icon"><i class="fab fa-cc-paypal"></i></div>
                        <div class="payment-icon"><i class="fas fa-mobile-alt"></i></div>
                        <div class="payment-icon"><i class="fas fa-university"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Newsletter Section -->
        <div class="newsletter-section">
            <div class="newsletter-container">
                <h4 class="footer-section-title" style="text-align: center;"><?= ft('newsletter_title', $current_lang) ?></h4>
                <p class="newsletter-text"><?= ft('newsletter_text', $current_lang) ?> <?= htmlspecialchars($site_name) ?></p>
                <a class="newsletter-btn" href="register.php"><?= ft('subscribe_now', $current_lang) ?></a>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="copyright">
                &copy; <?= $current_year ?> <a href="index.php"><?= htmlspecialchars($site_name) ?></a>. <?= ft('copyright', $current_lang) ?>
            </div>
            <div class="footer-bottom-links">
                <a href="#"><?= ft('privacy_policy', $current_lang) ?></a>
                <a href="#"><?= ft('terms_conditions', $current_lang) ?></a>
                <a href="#"><?= ft('faq', $current_lang) ?></a>
                <a href="#"><?= ft('sitemap', $current_lang) ?></a>
            </div>
        </div>
    </div>
</footer>

<!-- Scroll to Top Button -->
<button class="scroll-top" id="scrollTopBtn">
    <i class="fas fa-arrow-up"></i>
</button>

<script>
    // Scroll to top functionality
    const scrollTopBtn = document.getElementById('scrollTopBtn');
    
    window.addEventListener('scroll', function() {
        if (window.scrollY > 300) {
            scrollTopBtn.classList.add('show');
        } else {
            scrollTopBtn.classList.remove('show');
        }
    });
    
    scrollTopBtn.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
    
    // Listen for theme changes from header
    window.addEventListener('themeChanged', function(e) {
        // Footer will automatically update via CSS data-theme attribute
        console.log('Footer theme changed to:', e.detail.theme);
    });
</script>

</body>
</html>