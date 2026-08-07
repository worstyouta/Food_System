<?php
// Start session and include database
session_start();
include_once 'includes/header.php';

// Get language preference from cookie or default to Khmer
$current_lang = isset($_COOKIE['client_language']) ? $_COOKIE['client_language'] : 'km';

// About page translations
$about_translations = [
    'km' => [
        'page_title' => 'អំពីយើង',
        'hero_title' => 'អំពីយើង',
        'hero_description' => 'ស្វែងយល់ពីប្រវត្តិ ចក្ខុវិស័យ និងតម្លៃរបស់ :site_name - សេវាកម្មបញ្ជាទិញអាហារតាមអនឡាញឈានមុខគេនៅកម្ពុជា',
        'stats_foods' => 'មុខម្ហូប',
        'stats_orders' => 'ការបញ្ជាទិញ',
        'stats_customers' => 'អតិថិជន',
        'stats_rating' => 'ការវាយតម្លៃ',
        'our_story' => 'រឿងរ៉ាវរបស់យើង',
        'our_story_text_1' => ':site_name គឺជាវេទិកាបញ្ជាទិញអាហារតាមអនឡាញឈានមុខគេនៅកម្ពុជា ដែលប្តេជ្ញានាំមកនូវអាហារឆ្ងាញ់ៗពីភោជនីយដ្ឋានល្អៗដល់មាត់ទ្វារផ្ទះអ្នក។',
        'our_story_text_2' => 'ចាប់ផ្តើមពីការសហការជាមួយភោជនីយដ្ឋានក្នុងស្រុកមួយចំនួន សព្វថ្ងៃនេះយើងមានមោទនភាពក្នុងការធ្វើជាដៃគូជាមួយភោជនីយដ្ឋានល្អៗជាង 100 នៅទូទាំងទីក្រុងភ្នំពេញ។ យើងបានបម្រើអាហារឆ្ងាញ់ៗរាប់ម៉ឺនមុខ និងបន្តពង្រីកដើម្បីនាំមកនូវភាពរីករាយនៃអាហារឆ្ងាញ់ដល់អតិថិជនកាន់តែច្រើន។',
        'our_story_text_3' => 'អ្វីដែលធ្វើឱ្យយើងខុសពីគេគឺការប្តេជ្ញាចិត្តរបស់យើងចំពោះគុណភាព ភាពជឿជាក់ និងការពេញចិត្តរបស់អតិថិជន។ យើងធានាថារាល់ការបញ្ជាទិញត្រូវបានរៀបចំដោយប្រុងប្រយ័ត្ន និងចែកចាយយ៉ាងរហ័ស និងក្តៅ។',
        'mission_title' => 'បេសកកម្ម',
        'mission_text' => 'ដើម្បីភ្ជាប់មនុស្សជាមួយអាហារឆ្ងាញ់ៗតាមរយៈវេទិកាដែលអាចទុកចិត្តបាន ងាយស្រួលប្រើប្រាស់ និងលឿន ខណៈពេលដែលគាំទ្រអាជីវកម្មម្ហូបអាហារក្នុងស្រុក។',
        'vision_title' => 'ចក្ខុវិស័យ',
        'vision_text' => 'ក្លាយជាវេទិកាបញ្ជាទិញអាហារតាមអនឡាញឈានមុខគេនៅកម្ពុជា ដែលត្រូវបានគេស្គាល់ថាល្អបំផុតសម្រាប់ភាពជឿជាក់ ភាពចម្រុះនៃមុខម្ហូប និងបទពិសោធន៍អតិថិជនដ៏ល្អឥតខ្ចោះ។',
        'our_values' => 'តម្លៃរបស់យើង',
        'values_subtitle' => 'តម្លៃស្នូលដែលណែនាំរាល់សកម្មភាពរបស់យើង',
        'value_quality' => 'គុណភាព',
        'value_quality_desc' => 'យើងសហការតែជាមួយភោជនីយដ្ឋានដែលបំពេញតាមស្តង់ដារគុណភាពខ្ពស់របស់យើងប៉ុណ្ណោះ។',
        'value_speed' => 'ល្បឿន',
        'value_speed_desc' => 'ពេលវេលាចែកចាយរហ័ស ដើម្បីធានាថាអាហាររបស់អ្នកមកដល់ក្តៅ និងស្រស់។',
        'value_care' => 'ការថែទាំអតិថិជន',
        'value_care_desc' => 'យើងដាក់អតិថិជនរបស់យើងនៅចំកណ្តាលនៃអ្វីៗទាំងអស់ដែលយើងធ្វើ។',
        'value_reliability' => 'ភាពជឿជាក់',
        'value_reliability_desc' => 'ស្ថិរភាពក្នុងការផ្តល់សេវាកម្មដែលអតិថិជនអាចពឹងផ្អែកបានជារៀងរាល់ថ្ងៃ។',
        'meet_team' => 'ជួបក្រុមការងាររបស់យើង',
        'team_subtitle' => 'មនុស្សនៅពីក្រោយភាពជោគជ័យរបស់ :site_name',
        'ceo_name' => 'Yeun Veta',
        'ceo_role' => 'ស្ថាបនិក & CEO',
        'ceo_desc' => 'អតីតអ្នកជំនាញផ្នែកបច្ចេកវិទ្យា ដែលមានចំណង់ចំណូលចិត្តក្នុងការផ្លាស់ប្តូរវិស័យម្ហូបអាហារ។',
        'coo_name' => 'Kun Chanbopha',
        'coo_role' => 'ប្រធានផ្នែកប្រតិបត្តិការ',
        'coo_desc' => 'ធានាថារាល់ការបញ្ជាទិញត្រូវបានដំណើរការដោយរលូន។',
        'cta_title' => 'ត្រៀមខ្លួនដើម្បីបញ្ជាទិញហើយឬនៅ?',
        'cta_text' => 'ចូលរួមជាមួយអតិថិជនរាប់ពាន់នាក់ដែលទុកចិត្ត :site_name សម្រាប់តម្រូវការបញ្ជាទិញអាហាររបស់ពួកគេ។',
        'order_now' => 'បញ្ជាទិញឥឡូវនេះ',
        'contact_us' => 'ទំនាក់ទំនងយើង',
    ],
    'en' => [
        'page_title' => 'About Us',
        'hero_title' => 'About Us',
        'hero_description' => 'Discover the history, vision, and values of :site_name - Cambodia\'s leading online food delivery service',
        'stats_foods' => 'Food Items',
        'stats_orders' => 'Orders',
        'stats_customers' => 'Customers',
        'stats_rating' => 'Rating',
        'our_story' => 'Our Story',
        'our_story_text_1' => ':site_name is Cambodia\'s leading online food delivery platform, committed to bringing delicious food from great restaurants to your doorstep.',
        'our_story_text_2' => 'Starting with a partnership with a few local restaurants, today we are proud to partner with over 100 great restaurants across Phnom Penh. We have served tens of thousands of delicious meals and continue to expand to bring the joy of great food to more customers.',
        'our_story_text_3' => 'What sets us apart is our commitment to quality, reliability, and customer satisfaction. We ensure every order is prepared with care and delivered quickly and hot.',
        'mission_title' => 'Mission',
        'mission_text' => 'To connect people with great food through a reliable, easy-to-use, and fast platform while supporting local food businesses.',
        'vision_title' => 'Vision',
        'vision_text' => 'To become Cambodia\'s leading online food delivery platform, known best for reliability, food variety, and excellent customer experience.',
        'our_values' => 'Our Values',
        'values_subtitle' => 'Core values that guide every action we take',
        'value_quality' => 'Quality',
        'value_quality_desc' => 'We partner only with restaurants that meet our high-quality standards.',
        'value_speed' => 'Speed',
        'value_speed_desc' => 'Fast delivery times to ensure your food arrives hot and fresh.',
        'value_care' => 'Customer Care',
        'value_care_desc' => 'We put our customers at the center of everything we do.',
        'value_reliability' => 'Reliability',
        'value_reliability_desc' => 'Consistency in delivering service that customers can depend on every day.',
        'meet_team' => 'Meet Our Team',
        'team_subtitle' => 'The people behind :site_name\'s success',
        'ceo_name' => 'Yeun Veta',
        'ceo_role' => 'Founder & CEO',
        'ceo_desc' => 'Former tech entrepreneur with a passion for transforming the food industry.',
        'coo_name' => 'Kun Chanbopha',
        'coo_role' => 'Head of Operations',
        'coo_desc' => 'Ensures every order is processed smoothly and efficiently.',
        'cta_title' => 'Ready to Order?',
        'cta_text' => 'Join thousands of customers who trust :site_name for their food delivery needs.',
        'order_now' => 'Order Now',
        'contact_us' => 'Contact Us',
    ]
];

// Helper function for about translation
function ct_about($key, $lang, $replacements = []) {
    global $about_translations;
    $text = isset($about_translations[$lang][$key]) ? $about_translations[$lang][$key] : (isset($about_translations['km'][$key]) ? $about_translations['km'][$key] : $key);
    
    // Replace placeholders like :site_name
    foreach ($replacements as $placeholder => $value) {
        $text = str_replace(':' . $placeholder, $value, $text);
    }
    return $text;
}

// Get site settings from database
$site_name = 'Foodie Express';
$site_email = 'info@foodieexpress.com';
$site_phone = '+855 96 244 0903';
$site_address = '123 Monivong Blvd, Phnom Penh, Cambodia';
$site_message = '';

// Fetch settings from database
$settings_query = "SELECT site_name, site_email, site_phone, site_address, message FROM admin_settings WHERE id = 1";
$settings_result = $conn->query($settings_query);
if ($settings_result && $row = $settings_result->fetch_assoc()) {
    $site_name = !empty($row['site_name']) ? $row['site_name'] : $site_name;
    $site_email = !empty($row['site_email']) ? $row['site_email'] : $site_email;
    $site_phone = !empty($row['site_phone']) ? $row['site_phone'] : $site_phone;
    $site_address = !empty($row['site_address']) ? $row['site_address'] : $site_address;
    $site_message = !empty($row['message']) ? $row['message'] : $site_message;
}

// Get stats
$food_count = 0;
$order_count = 0;
$customer_count = 0;

$food_result = $conn->query("SELECT COUNT(*) as count FROM foods WHERE status = 1");
if ($food_result && $row = $food_result->fetch_assoc()) {
    $food_count = $row['count'];
}

$order_result = $conn->query("SELECT COUNT(*) as count FROM orders");
if ($order_result && $row = $order_result->fetch_assoc()) {
    $order_count = $row['count'];
}

$customer_result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($customer_result && $row = $customer_result->fetch_assoc()) {
    $customer_count = $row['count'];
}

// Get current theme from cookie (set by header)
$current_theme = isset($_COOKIE['client_theme']) ? $_COOKIE['client_theme'] : 'light';
?>

<!DOCTYPE html>
<html lang="<?= $current_lang === 'en' ? 'en' : 'km' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= ct_about('page_title', $current_lang) ?> - <?= htmlspecialchars($site_name) ?></title>
    <meta name="description" content="<?= $current_lang === 'en' ? 'Learn about FoodieExpress - Cambodia\'s leading online food delivery service' : 'ស្វែងយល់អំពី FoodieExpress - សេវាកម្មបញ្ជាទិញអាហារតាមអនឡាញឈានមុខគេនៅកម្ពុជា' ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Khmer:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ===== THEME VARIABLES ===== */
        :root {
            --bg-primary: #f8fafc;
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --hero-bg-start: #0a0f1e;
            --hero-bg-mid: #0f172a;
            --hero-bg-end: #0f172a;
            --hero-text: #cbd5e1;
            --stat-card-bg: #ffffff;
            --value-bg-start: #f0fdfa;
            --value-bg-end: #e6fffa;
            --value-card-bg: #ffffff;
            --team-card-bg: #ffffff;
            --contact-cta-bg: linear-gradient(135deg, #0f172a, #1e293b);
            --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 20px 35px -10px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 25px 40px -12px rgba(13, 148, 136, 0.2);
        }

        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --card-bg: #1e293b;
            --card-border: #334155;
            --hero-bg-start: #0f172a;
            --hero-bg-mid: #0f172a;
            --hero-bg-end: #0f172a;
            --hero-text: #94a3b8;
            --stat-card-bg: #1e293b;
            --value-bg-start: #0f172a;
            --value-bg-end: #1e293b;
            --value-card-bg: #1e293b;
            --team-card-bg: #1e293b;
            --contact-cta-bg: linear-gradient(135deg, #020617, #0f172a);
            --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.2);
            --shadow-md: 0 20px 35px -10px rgba(0, 0, 0, 0.3);
            --shadow-lg: 0 25px 40px -12px rgba(13, 148, 136, 0.3);
        }

        /* English language font optimization */
        html[lang="en"] body,
        html[lang="en"] .stat-label,
        html[lang="en"] .mission-card h3,
        html[lang="en"] .vision-card h3,
        html[lang="en"] .value-card h4,
        html[lang="en"] .team-info h4 {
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
        .about-hero {
            background: linear-gradient(135deg, var(--hero-bg-start) 0%, var(--hero-bg-mid) 50%, var(--hero-bg-end) 100%);
            padding: 60px 24px 70px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .about-hero::before {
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
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .about-hero h1 {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 20px;
            background: white;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .about-hero p {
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

        /* Stats Section */
        .stats-section {
            margin-top: -60px;
            margin-bottom: 60px;
            position: relative;
            z-index: 10;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
        }

        .stat-card {
            background: var(--stat-card-bg);
            border-radius: 24px;
            padding: 32px 24px;
            text-align: center;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
            border: 1px solid var(--card-border);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #e6fffa, #ccfbf1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        [data-theme="dark"] .stat-icon {
            background: linear-gradient(135deg, #0f172a, #1e293b);
        }

        .stat-icon i {
            font-size: 32px;
            color: #0d9488;
        }

        .stat-number {
            font-size: 36px;
            font-weight: 800;
            color: #0d9488;
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 14px;
            color: var(--text-muted);
            font-weight: 500;
        }

        /* About Content */
        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            margin-bottom: 60px;
            align-items: center;
        }

        .about-text h2 {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            position: relative;
            padding-bottom: 15px;
        }

        .about-text h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, #0d9488, #14b8a6);
            border-radius: 2px;
        }

        .about-text p {
            font-size: 15px;
            line-height: 1.8;
            color: var(--text-secondary);
            margin-bottom: 20px;
        }

        .about-image {
            border-radius: 28px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
        }

        .about-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .about-image:hover img {
            transform: scale(1.05);
        }

        /* Mission & Vision Section */
        .mission-vision {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 60px;
        }

        .mission-card, .vision-card {
            background: var(--card-bg);
            border-radius: 28px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
            transition: all 0.3s ease;
        }

        .mission-card:hover, .vision-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: #14b8a6;
        }

        .mission-icon, .vision-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }

        .mission-icon i, .vision-icon i {
            font-size: 36px;
            color: white;
        }

        .mission-card h3, .vision-card h3 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--text-primary);
        }

        .mission-card p, .vision-card p {
            font-size: 14px;
            line-height: 1.7;
            color: var(--text-muted);
        }

        /* Values Section */
        .values-section {
            background: linear-gradient(135deg, var(--value-bg-start), var(--value-bg-end));
            border-radius: 32px;
            padding: 60px 40px;
            margin-bottom: 60px;
            border: 1px solid var(--card-border);
        }

        .values-header {
            text-align: center;
            margin-bottom: 48px;
        }

        .values-header h2 {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 12px;
        }

        .values-header p {
            color: var(--text-muted);
            font-size: 16px;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .value-card {
            text-align: center;
            padding: 24px;
            background: var(--value-card-bg);
            border-radius: 24px;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
        }

        .value-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .value-icon {
            width: 60px;
            height: 60px;
            background: #ccfbf1;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
        }

        [data-theme="dark"] .value-icon {
            background: #0f172a;
        }

        .value-icon i {
            font-size: 28px;
            color: #0d9488;
        }

        .value-card h4 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text-primary);
        }

        .value-card p {
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        /* Team Section */
        .team-section {
            margin-bottom: 60px;
        }

        .team-header {
            text-align: center;
            margin-bottom: 48px;
        }

        .team-header h2 {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 12px;
        }

        .team-header p {
            color: var(--text-muted);
            font-size: 16px;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .team-card {
            background: var(--team-card-bg);
            border-radius: 24px;
            overflow: hidden;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--card-border);
        }

        .team-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .team-image {
            width: 100%;
            height: 280px;
            object-fit: cover;
        }

        .team-info {
            padding: 24px;
        }

        .team-info h4 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 6px;
        }

        .team-role {
            font-size: 13px;
            color: #14b8a6;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .team-desc {
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        /* Contact CTA */
        .contact-cta {
            background: var(--contact-cta-bg);
            border-radius: 32px;
            padding: 50px 40px;
            text-align: center;
            color: white;
            border: 1px solid var(--card-border);
        }

        .contact-cta h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .contact-cta p {
            color: var(--hero-text);
            margin-bottom: 28px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        .cta-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0d9488, #14b8a6);
            color: white;
            padding: 12px 32px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(13, 148, 136, 0.3);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #14b8a6;
            color: #14b8a6;
            padding: 10px 30px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-outline:hover {
            background: #14b8a6;
            color: white;
            transform: translateY(-2px);
        }

        /* Language Switcher Button */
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
            .about-content {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .mission-vision {
                grid-template-columns: 1fr;
            }
            
            .about-hero h1 {
                font-size: 36px;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 40px 20px;
            }
            
            .about-hero {
                padding: 60px 20px 80px;
            }
            
            .about-hero h1 {
                font-size: 28px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }
            
            .stat-number {
                font-size: 28px;
            }
            
            .values-section {
                padding: 40px 24px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .about-text h2 {
                font-size: 24px;
            }
            
            .mission-card h3, .vision-card h3 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body data-theme="<?= $current_theme ?>">

<main class="main-content">
    <!-- Hero Section -->
    <section class="about-hero">
        <h1><?= ct_about('hero_title', $current_lang) ?></h1>
        <p><?= ct_about('hero_description', $current_lang, ['site_name' => htmlspecialchars($site_name)]) ?></p>
    </section>

    <div class="container">
        <!-- Stats Section -->
        <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <div class="stat-number"><?= number_format($food_count) ?>+</div>
                    <div class="stat-label"><?= ct_about('stats_foods', $current_lang) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-number"><?= number_format($order_count) ?>+</div>
                    <div class="stat-label"><?= ct_about('stats_orders', $current_lang) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?= number_format($customer_count) ?>+</div>
                    <div class="stat-label"><?= ct_about('stats_customers', $current_lang) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-number">4.8</div>
                    <div class="stat-label"><?= ct_about('stats_rating', $current_lang) ?></div>
                </div>
            </div>
        </div>

        <!-- About Content -->
        <div class="about-content">
            <div class="about-text">
                <h2><?= ct_about('our_story', $current_lang) ?></h2>
                <p><?= ct_about('our_story_text_1', $current_lang, ['site_name' => htmlspecialchars($site_name)]) ?></p>
                <p><?= ct_about('our_story_text_2', $current_lang, ['site_name' => htmlspecialchars($site_name)]) ?></p>
                <p><?= ct_about('our_story_text_3', $current_lang) ?></p>
            </div>
            <div class="about-image">
                <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=600&h=500&fit=crop" alt="About <?= htmlspecialchars($site_name) ?>">
            </div>
        </div>

        <!-- Mission & Vision -->
        <div class="mission-vision">
            <div class="mission-card">
                <div class="mission-icon">
                    <i class="fas fa-bullseye"></i>
                </div>
                <h3><?= ct_about('mission_title', $current_lang) ?></h3>
                <p><?= ct_about('mission_text', $current_lang) ?></p>
            </div>
            <div class="vision-card">
                <div class="vision-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <h3><?= ct_about('vision_title', $current_lang) ?></h3>
                <p><?= ct_about('vision_text', $current_lang) ?></p>
            </div>
        </div>

        <!-- Values Section -->
        <div class="values-section">
            <div class="values-header">
                <h2><?= ct_about('our_values', $current_lang) ?></h2>
                <p><?= ct_about('values_subtitle', $current_lang) ?></p>
            </div>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-medal"></i>
                    </div>
                    <h4><?= ct_about('value_quality', $current_lang) ?></h4>
                    <p><?= ct_about('value_quality_desc', $current_lang) ?></p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h4><?= ct_about('value_speed', $current_lang) ?></h4>
                    <p><?= ct_about('value_speed_desc', $current_lang) ?></p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h4><?= ct_about('value_care', $current_lang) ?></h4>
                    <p><?= ct_about('value_care_desc', $current_lang) ?></p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h4><?= ct_about('value_reliability', $current_lang) ?></h4>
                    <p><?= ct_about('value_reliability_desc', $current_lang) ?></p>
                </div>
            </div>
        </div>
        
        <!-- Team Section -->
        <div class="team-section">
            <div class="team-header">
                <h2><?= ct_about('meet_team', $current_lang) ?></h2>
                <p><?= ct_about('team_subtitle', $current_lang, ['site_name' => htmlspecialchars($site_name)]) ?></p>
            </div>
            <div class="team-grid">
                <div class="team-card">
                    <img src="https://img.freepik.com/free-photo/lifestyle-scene-anime-style-with-person-doing-daily-tasks_23-2151002599.jpg?semt=ais_hybrid&w=740&q=80" alt="Team Member" class="team-image">
                    <div class="team-info">
                        <h4><?= ct_about('ceo_name', $current_lang) ?></h4>
                        <div class="team-role"><?= ct_about('ceo_role', $current_lang) ?></div>
                        <div class="team-desc"><?= ct_about('ceo_desc', $current_lang) ?></div>
                    </div>
                </div>
                <div class="team-card">
                    <img src="https://wallpapers.com/images/hd/anime-profile-rukia-3z3y5jwy5qm5br3v.jpg" alt="Team Member" class="team-image">
                    <div class="team-info">
                        <h4><?= ct_about('coo_name', $current_lang) ?></h4>
                        <div class="team-role"><?= ct_about('coo_role', $current_lang) ?></div>
                        <div class="team-desc"><?= ct_about('coo_desc', $current_lang) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact CTA -->
        <div class="contact-cta">
            <h2><?= ct_about('cta_title', $current_lang) ?></h2>
            <p><?= ct_about('cta_text', $current_lang, ['site_name' => htmlspecialchars($site_name)]) ?></p>
            <div class="cta-buttons">
                <a href="menu.php" class="btn-primary"><i class="fas fa-shopping-bag"></i> <?= ct_about('order_now', $current_lang) ?></a>
                <a href="contact.php" class="btn-outline"><i class="fas fa-envelope"></i> <?= ct_about('contact_us', $current_lang) ?></a>
            </div>
        </div>
    </div>
</main>

<?php include_once 'includes/footer.php'; ?>


<script>
    // ===== LANGUAGE SWITCHER =====
    function switchLanguage() {
        const currentLang = '<?= $current_lang ?>';
        const newLang = currentLang === 'km' ? 'en' : 'km';
        
        // Set cookie
        document.cookie = "client_language=" + newLang + "; path=/; max-age=" + (30 * 24 * 60 * 60);
        
        // Reload page to apply new language
        location.reload();
    }

    // ===== THEME SYNC WITH HEADER =====
    // Listen for theme changes from header and update body attribute
    window.addEventListener('themeChanged', function(e) {
        document.body.setAttribute('data-theme', e.detail.theme);
    });

    // Add fade-in animation when elements come into view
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
    document.querySelectorAll('.stat-card, .mission-card, .vision-card, .value-card, .team-card, .about-content > div').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(el);
    });
</script>

</body>
</html>