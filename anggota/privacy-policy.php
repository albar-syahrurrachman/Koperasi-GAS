<?php
$appName = "Koperasi Gusti Artha Sejahtera";
$contactEmail = "gustiarthasejahtera@gmail.com";
$emailComposeUrl = "https://mail.google.com/mail/?view=cm&fs=1&to=" . rawurlencode($contactEmail)
    . "&su=" . rawurlencode("Pertanyaan untuk Koperasi GAS")
    . "&body=" . rawurlencode("Halo Koperasi Gusti Artha Sejahtera,\n\nSaya ingin bertanya mengenai layanan koperasi.\n\nTerima kasih.");
$whatsappNumber = "6281110569900"; // ganti dengan nomor WA kamu
$lastUpdated = date('F j, Y');
?>
<!DOCTYPE html>
<html lang="en" data-translation-source="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="https://koperasi.coglinetech.com/privacy-policy">
    <style>
        html.language-scroll-restoring body { visibility: hidden !important; }
    </style>
    <script>
        (function () {
            var restoreKey = 'languageScrollRestore';
            var expectedPath = location.pathname + location.search + location.hash;
            if (sessionStorage.getItem(restoreKey) === expectedPath) {
                document.documentElement.classList.add('language-scroll-restoring');
                window.setTimeout(function () {
                    document.documentElement.classList.remove('language-scroll-restoring');
                }, 3000);
            }
        })();
    </script>
    <title data-copy-id="Kebijakan Privasi - <?php echo $appName; ?>" data-copy-en="Privacy Policy - <?php echo $appName; ?>">Kebijakan Privasi - <?php echo $appName; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="https://koperasi.coglinetech.com/assets/logo.png">
    <link rel="stylesheet" href="/anggota/assets/public-polish.css?v=20261215-4">
    <style>
        * { scroll-behavior: smooth; }
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        nav.public-navbar {
            height: 72px;
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #E2E8F0;
        }
        .public-nav-inner {
            max-width: 1200px;
            height: 72px;
            margin: 0 auto;
            padding: 0 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }
        .public-nav-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #0F172A;
            text-decoration: none;
        }
        .public-nav-logo-icon {
            width: 40px;
            height: 40px;
            border: 1px solid #FFD6BA;
            border-radius: 10px;
            background: #FFF9F5;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
        }
        .public-nav-logo-icon img { width: 100%; height: 100%; object-fit: contain; }
        .public-nav-brand {
            font-family: 'Sora', sans-serif;
            font-size: .95rem;
            font-weight: 700;
            line-height: 1.25;
        }
        .public-nav-brand span {
            display: block;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #EA580C;
            font-size: .72rem;
            font-weight: 600;
        }
        .public-nav-links {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .public-nav-link {
            padding: 8px 14px;
            border-radius: 8px;
            color: #475569;
            font-size: .875rem;
            font-weight: 600;
            text-decoration: none;
        }
        .public-nav-link:hover { background: #F1F5F9; color: #0F172A; }
        .public-nav-download {
            margin-left: 8px;
            padding: 9px 18px;
            border-radius: 8px;
            background: #FF5F0A;
            color: #FFFFFF;
            font-size: .85rem;
            font-weight: 600;
            text-decoration: none;
        }
        .public-footer {
            background: #0F172A;
            color: #94A3B8;
            padding: 48px 5% 20px;
        }
        .public-footer-inner { max-width: 1200px; margin: 0 auto; }
        .public-footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
            gap: 48px;
            padding-bottom: 36px;
        }
        .public-footer-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            color: #FFFFFF;
            font-family: 'Sora', sans-serif;
            font-size: .95rem;
            font-weight: 700;
        }
        .public-footer-logo-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: #FFFFFF;
            padding: 5px;
        }
        .public-footer-logo-icon img { width: 100%; height: 100%; object-fit: contain; }
        .public-footer-logo span span { color: #FF5F0A; }
        .public-footer-brand p,
        .public-footer-col a { color: #94A3B8; font-size: .85rem; }
        .public-footer-col h4 {
            color: #FFFFFF;
            font-size: .78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            margin-bottom: 16px;
        }
        .public-footer-col ul { list-style: none; margin: 0; padding: 0; }
        .public-footer-col a { text-decoration: none; }
        .public-footer-col a:hover { color: #FF5F0A; }
        .public-footer-bottom {
            border-top: 1px solid #1E293B;
            padding-top: 20px;
            display: flex;
            justify-content: space-between;
            gap: 20px;
            font-size: .75rem;
        }
        .fade-in { animation: fadeIn 0.5s ease-in; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .section-card { transition: all 0.3s ease; }
        .section-card:hover { transform: translateY(-4px); box-shadow: 0 20px 40px rgba(0,0,0,0.08); }
        .gradient-text {
            background: linear-gradient(135deg, #1a6b3c 0%, #2ecc71 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .language-toggle { display: flex; gap: 4px; transition: all 0.3s ease; }
        .language-btn {
            padding: 6px 12px;
            border-radius: 6px;
            border: 1px solid #E2E8F0;
            background: #FFFFFF;
            color: #64748B;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .language-btn:hover { background: #F1F5F9; color: #0F172A; }
        .language-btn.active {
            background: #FF5F0A;
            color: #FFFFFF;
            border-color: #FF5F0A;
        }
        .toc-link {
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            padding-left: 12px;
        }
        .toc-link:hover, .toc-link.active {
            border-left-color: #1a6b3c;
            color: #1a6b3c;
        }
        .accent { color: #1a6b3c; }
        .accent-bg { background-color: #1a6b3c; }
        .accent-light { background-color: #e8f5e9; }
        .accent-border { border-color: #1a6b3c; }
        @media (max-width: 768px) {
            .public-nav-links { display: none; }
            .public-nav-inner { height: 64px; padding: 0 16px; }
            nav.public-navbar { height: 64px; }
            .public-footer-grid { grid-template-columns: 1fr 1fr; gap: 32px; }
        }
        @media (max-width: 600px) {
            .public-footer-grid { grid-template-columns: 1fr; }
            .public-footer-bottom { flex-direction: column; }
        }

    /* ========================================================================
       PAGE HEADER - SESUAI DENGAN syarat.html / panduan.html / tentang.html
       ======================================================================== */
    .page-header {
        background: #FFFFFF;
        border-bottom: 1px solid #E2E8F0;
        padding: 48px 5%;
    }
    .page-header-inner {
        max-width: 1120px;
        margin: 0 auto;
    }
    .page-breadcrumb {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #64748B;
        margin-bottom: 14px;
    }
    .page-breadcrumb a {
        color: #64748B;
        text-decoration: none;
        transition: color 0.15s;
    }
    .page-breadcrumb a:hover {
        color: #EA580C;
    }
    .page-breadcrumb .current {
        color: #EA580C;
    }
    .page-header h1 {
        font-family: 'Sora', sans-serif;
        font-size: clamp(1.75rem, 3.2vw, 2.4rem);
        font-weight: 800;
        color: #0F172A;
        letter-spacing: -0.025em;
        line-height: 1.2;
        margin-bottom: 12px;
    }
    .page-header h1 span {
        color: #FF5F0A;
    }
    .page-header h1 .page-title-lead {
        color: #0F172A;
    }
    .page-header p {
        color: #475569;
        font-size: 1rem;
        max-width: 640px;
        line-height: 1.7;
    }
    </style>
</head>

<body class="bg-gradient-to-br from-gray-50 to-gray-100 text-gray-800 antialiased">
<div class="min-h-screen flex flex-col">

    <!-- Header -->
    <nav class="public-navbar">
        <div class="public-nav-inner">
            <a href="https://koperasi.coglinetech.com/" class="public-nav-logo">
                <div class="public-nav-logo-icon">
                    <img src="https://koperasi.coglinetech.com/assets/logo.png" alt="Logo Koperasi GAS">
                </div>
                <div class="public-nav-brand">
                    Koperasi GAS
                    <span>Gusti Artha Sejahtera</span>
                </div>
            </a>
            <div class="public-nav-links">
                <a href="https://koperasi.coglinetech.com/#fitur" class="public-nav-link" data-copy-id="Fitur" data-copy-en="Features">Fitur</a>
                <a href="panduan" class="public-nav-link" data-copy-id="Panduan" data-copy-en="Guide">Panduan</a>
                <a href="#privacy-footer" class="public-nav-link" data-copy-id="Dukungan" data-copy-en="Support">Dukungan</a>
                <a href="/anggota/downloads/KOPGAS%20Mobile.apk" download="KOPGAS Mobile.apk" class="public-nav-download">
                    <i class="fas fa-mobile-screen-button mr-1"></i> <span data-copy-id="Unduh Aplikasi" data-copy-en="Download App">Unduh Aplikasi</span>
                </a>
            </div>
            <div class="language-toggle">
                <button class="language-btn" data-language="en" type="button" aria-label="Switch to English">EN</button>
                <button class="language-btn active" data-language="id" type="button" aria-label="Ganti ke Bahasa Indonesia">ID</button>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-inner">
            <div class="page-breadcrumb">
                <a href="https://koperasi.coglinetech.com/" data-copy-id="Beranda" data-copy-en="Home">Beranda</a>
                <span>/</span>
                <span class="current" data-copy-id="Kebijakan Privasi" data-copy-en="Privacy Policy">Kebijakan Privasi</span>
            </div>
            <h1><span class="page-title-lead" data-copy-id="Kebijakan" data-copy-en="Privacy">Kebijakan</span> <span data-copy-id="Privasi" data-copy-en="Policy">Privasi</span></h1>
            <p data-copy-id="Kami berkomitmen untuk melindungi privasi Anda dan memastikan transparansi dalam cara kami menangani data pribadi Anda." data-copy-en="We are committed to protecting your privacy and ensuring transparency in how we handle your personal data.">Kami berkomitmen untuk melindungi privasi Anda dan memastikan transparansi dalam cara kami menangani data pribadi Anda.</p>
        </div>
    </div>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl mx-auto w-full px-6 py-12">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">

            <!-- Sidebar TOC -->
            <aside class="lg:col-span-1 order-2 lg:order-1">
                <div class="sticky top-24 bg-white rounded-xl p-6 shadow-sm border border-gray-100/50 fade-in">
                    <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i class="fas fa-list accent"></i>
                        <span class="lang-toc">On this page</span>
                    </h3>
                    <nav class="space-y-2 text-sm">
                        <a href="#overview" class="toc-link text-gray-600 block"><span class="lang-overview">Overview</span></a>
                        <a href="#data-collection" class="toc-link text-gray-600 block"><span class="lang-data">Data Collection</span></a>
                        <a href="#camera-access" class="toc-link text-gray-600 block"><span class="lang-camera">Camera Access</span></a>
                        <a href="#notifications" class="toc-link text-gray-600 block"><span class="lang-notifications">Notifications</span></a>
                        <a href="#data-usage" class="toc-link text-gray-600 block"><span class="lang-usage">Data Usage</span></a>
                        <a href="#legal-basis" class="toc-link text-gray-600 block"><span class="lang-legal">Legal Basis</span></a>
                        <a href="#data-retention" class="toc-link text-gray-600 block"><span class="lang-retention">Data Retention</span></a>
                        <a href="#security" class="toc-link text-gray-600 block"><span class="lang-security">Security</span></a>
                        <a href="#third-parties" class="toc-link text-gray-600 block"><span class="lang-third">Third Parties</span></a>
                        <a href="#your-rights" class="toc-link text-gray-600 block"><span class="lang-rights">Your Rights</span></a>
                        <a href="#cookies" class="toc-link text-gray-600 block"><span class="lang-cookies">Cookies & Tracking</span></a>
                        <a href="#account-deletion" class="toc-link text-gray-600 block"><span class="lang-account-deletion">Account Deletion</span></a>
                        <a href="#contact" class="toc-link text-gray-600 block"><span class="lang-contact">Contact Us</span></a>
                    </nav>
                </div>
            </aside>

            <!-- Article -->
            <article class="lg:col-span-3 order-1 lg:order-2">

                <!-- Hero -->
                <div class="mb-12 fade-in">
                    <div class="inline-block mb-4">
                        <span class="px-4 py-2 bg-green-100 text-green-800 rounded-full text-sm font-semibold flex items-center gap-2">
                            <i class="fas fa-lock"></i>
                            <span class="lang-privacy">Privacy & Security</span>
                        </span>
                    </div>
                    <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">
                        <span class="lang-title">Privacy Policy</span>
                    </h1>
                    <p class="text-lg text-gray-600 max-w-2xl mb-6">
                        <span class="lang-subtitle">We are committed to protecting your privacy and ensuring transparency in how we handle your personal data.</span>
                    </p>
                    <div class="flex items-center gap-2 text-sm text-gray-500">
                        <i class="fas fa-calendar accent"></i>
                        <span class="lang-updated">Last updated:</span>
                        <strong class="text-gray-700"><?php echo $lastUpdated; ?></strong>
                    </div>
                </div>

                <!-- Overview -->
                <section id="overview" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-overview">Overview</span>
                    </h2>
                    <p class="text-gray-700 leading-relaxed mb-4">
                        <span class="lang-overview-desc">At <?php echo $appName; ?>, we respect your privacy and are committed to being transparent about how we collect, use, and protect your personal data. This Privacy Policy explains what information we gather, why we collect it, and what choices you have regarding your data.</span>
                    </p>
                    <p class="text-gray-700 leading-relaxed">
                        <span class="lang-overview-desc2">This policy applies to all users of our cooperative information system and covers our practices regarding data collection, processing, storage, and security. We comply with applicable data protection regulations and international best practices.</span>
                    </p>
                </section>

                <!-- Data Collection -->
                <section id="data-collection" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-data">Data Collection</span>
                    </h2>
                    <div class="space-y-5">
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-user accent"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1"><span class="lang-personal">Personal Identification</span></h3>
                                <p class="text-gray-600"><span class="lang-personal-desc">Member ID and full name are collected for account identification and administrative purposes. This data is essential for linking transaction records to the correct individual.</span></p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-map-marker-alt accent"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1"><span class="lang-location">Location Data (GPS)</span></h3>
                                <p class="text-gray-600"><span class="lang-location-desc">GPS location data may be collected for verifying transactions at designated locations. This data is not continuously tracked and is deleted according to our retention policy.</span></p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-cogs accent"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1"><span class="lang-diagnostics">Device & App Diagnostics</span></h3>
                                <p class="text-gray-600"><span class="lang-diagnostics-desc">Optional aggregated data about your device (OS version, app version) and application performance is collected to identify and resolve technical issues. This data is anonymized and never linked to individual identities.</span></p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-clock accent"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1"><span class="lang-timestamps">Transaction Timestamps</span></h3>
                                <p class="text-gray-600"><span class="lang-timestamps-desc">Precise date and time records of your transactions are automatically recorded. This information forms the basis of your activity records within the cooperative system.</span></p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Camera Access -->
                <section id="camera-access" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-camera">Camera Access</span>
                    </h2>
                    <p class="text-gray-700 mb-6"><span class="lang-camera-desc">Our application requests access to your device's camera for the following purposes:</span></p>
                    <div class="space-y-5">
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                                <i class="fas fa-camera text-blue-600"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1"><span class="lang-photo-capture">Photo Capture for Verification</span></h3>
                                <p class="text-gray-600"><span class="lang-photo-capture-desc">The camera is used to capture a photo during identity verification to confirm the member's identity. This serves as visual proof of identity.</span></p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                                <i class="fas fa-qrcode text-blue-600"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1"><span class="lang-biometric">QR Code / Document Scanning</span></h3>
                                <p class="text-gray-600"><span class="lang-biometric-desc">The camera may be used to scan QR codes or documents for quick data entry and verification within the cooperative system.</span></p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-6 p-4 rounded-lg bg-blue-50 border border-blue-200">
                        <h3 class="font-semibold text-gray-900 mb-3 flex items-center gap-2">
                            <i class="fas fa-info-circle text-blue-600"></i>
                            <span class="lang-camera-privacy-title">Camera Privacy & Control</span>
                        </h3>
                        <ul class="space-y-2 text-sm text-gray-700">
                            <li class="flex gap-2"><span class="text-blue-600 font-bold">•</span><span class="lang-camera-permission">Camera access is only granted when explicitly requested by the application and when you approve it through your device's permission system.</span></li>
                            <li class="flex gap-2"><span class="text-blue-600 font-bold">•</span><span class="lang-camera-manual">You can manually revoke camera permissions at any time through your device's settings without affecting other app features.</span></li>
                            <li class="flex gap-2"><span class="text-blue-600 font-bold">•</span><span class="lang-camera-storage">Captured photos are securely stored and automatically deleted after the retention period specified in our Data Retention section.</span></li>
                            <li class="flex gap-2"><span class="text-blue-600 font-bold">•</span><span class="lang-camera-sharing">Photos are never shared with third parties except as required by law or with explicit consent.</span></li>
                        </ul>
                    </div>
                </section>

                <!-- Notifications -->
                <section id="notifications" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-notifications">User Notifications</span>
                    </h2>
                    <p class="text-gray-700 mb-6"><span class="lang-notifications-desc">We use push notifications and in-app messages to keep you informed about your account and system activities:</span></p>
                    <div class="space-y-5">
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-bell accent"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1"><span class="lang-attendance-alerts">Transaction Alerts</span></h3>
                                <p class="text-gray-600"><span class="lang-attendance-alerts-desc">You will receive notifications for important account activities such as loan approvals, savings updates, and payment confirmations.</span></p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-bullhorn accent"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1"><span class="lang-system-updates">System Updates & Announcements</span></h3>
                                <p class="text-gray-600"><span class="lang-system-updates-desc">Notifications may be sent regarding system maintenance, policy updates, or important announcements from the cooperative management.</span></p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-shield-alt accent"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1"><span class="lang-security-alerts">Security Alerts</span></h3>
                                <p class="text-gray-600"><span class="lang-security-alerts-desc">In case of unusual activity or potential security concerns, we will notify you immediately to help protect your account.</span></p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-6 p-4 rounded-lg bg-green-50 border border-green-200">
                        <h3 class="font-semibold text-gray-900 mb-3 flex items-center gap-2">
                            <i class="fas fa-sliders-h text-green-600"></i>
                            <span class="lang-notification-control-title">Notification Settings & Control</span>
                        </h3>
                        <ul class="space-y-2 text-sm text-gray-700">
                            <li class="flex gap-2"><span class="text-green-600 font-bold">•</span><span class="lang-notification-permission">Notification permissions are requested when you first use the application and can be managed through your device's settings at any time.</span></li>
                            <li class="flex gap-2"><span class="text-green-600 font-bold">•</span><span class="lang-notification-types">You can customize which types of notifications you wish to receive within the app settings.</span></li>
                            <li class="flex gap-2"><span class="text-green-600 font-bold">•</span><span class="lang-notification-disable">You can disable all notifications, though this may prevent you from receiving important account reminders.</span></li>
                        </ul>
                    </div>
                </section>

                <!-- Data Usage -->
                <section id="data-usage" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-usage">How We Use Your Data</span>
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="p-4 rounded-lg bg-gray-50 border border-gray-200">
                            <h3 class="font-semibold text-gray-900 mb-2 flex items-center gap-2">
                                <i class="fas fa-check-circle accent"></i>
                                <span class="lang-verify">Member Verification</span>
                            </h3>
                            <p class="text-sm text-gray-600"><span class="lang-verify-desc">To accurately identify and verify cooperative members for all transactions and services.</span></p>
                        </div>
                        <div class="p-4 rounded-lg bg-gray-50 border border-gray-200">
                            <h3 class="font-semibold text-gray-900 mb-2 flex items-center gap-2">
                                <i class="fas fa-file-alt accent"></i>
                                <span class="lang-reports">Administrative Reports</span>
                            </h3>
                            <p class="text-sm text-gray-600"><span class="lang-reports-desc">To generate financial, loan management, and compliance reports required by the cooperative management.</span></p>
                        </div>
                        <div class="p-4 rounded-lg bg-gray-50 border border-gray-200">
                            <h3 class="font-semibold text-gray-900 mb-2 flex items-center gap-2">
                                <i class="fas fa-wrench accent"></i>
                                <span class="lang-maintain">System Maintenance</span>
                            </h3>
                            <p class="text-sm text-gray-600"><span class="lang-maintain-desc">To troubleshoot technical issues and improve the stability and performance of the application.</span></p>
                        </div>
                        <div class="p-4 rounded-lg bg-gray-50 border border-gray-200">
                            <h3 class="font-semibold text-gray-900 mb-2 flex items-center gap-2">
                                <i class="fas fa-balance-scale accent"></i>
                                <span class="lang-comply">Legal Compliance</span>
                            </h3>
                            <p class="text-sm text-gray-600"><span class="lang-comply-desc">To comply with cooperative laws, financial regulations, and other legal requirements applicable in Indonesia.</span></p>
                        </div>
                    </div>
                </section>

                <!-- Legal Basis -->
                <section id="legal-basis" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-legal">Legal Basis for Processing</span>
                    </h2>
                    <p class="text-gray-700 mb-6"><span class="lang-legal-desc">We process your personal data based on the following legal grounds:</span></p>
                    <ul class="space-y-3">
                        <li class="flex gap-3 items-start">
                            <span class="accent font-bold mt-1">•</span>
                            <div>
                                <span class="font-semibold text-gray-900">Membership Agreement</span>
                                <p class="text-sm text-gray-600"><span class="lang-contract">Processing is necessary for the performance of your cooperative membership agreement and to fulfill our obligations as a cooperative institution.</span></p>
                            </div>
                        </li>
                        <li class="flex gap-3 items-start">
                            <span class="accent font-bold mt-1">•</span>
                            <div>
                                <span class="font-semibold text-gray-900">Legal Obligation</span>
                                <p class="text-sm text-gray-600"><span class="lang-obligation">We are required by Indonesian cooperative law and financial regulations to maintain accurate records of member transactions.</span></p>
                            </div>
                        </li>
                        <li class="flex gap-3 items-start">
                            <span class="accent font-bold mt-1">•</span>
                            <div>
                                <span class="font-semibold text-gray-900">Legitimate Interest</span>
                                <p class="text-sm text-gray-600"><span class="lang-legitimate">We have a legitimate interest in maintaining a secure and efficient cooperative management system for all members.</span></p>
                            </div>
                        </li>
                    </ul>
                </section>

                <!-- Data Retention -->
                <section id="data-retention" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-retention">Data Retention</span>
                    </h2>
                    <p class="text-gray-700 mb-6"><span class="lang-retention-desc">We retain member data in accordance with applicable laws and cooperative record retention policy. Generally:</span></p>
                    <div class="space-y-3 mb-6">
                        <div class="flex gap-3 items-start p-4 rounded-lg bg-blue-50 border border-blue-200">
                            <i class="fas fa-info-circle text-blue-600 mt-1"></i>
                            <div>
                                <span class="font-semibold text-blue-900 block">Active Members</span>
                                <span class="text-sm text-blue-800"><span class="lang-active">Member records are maintained throughout the duration of membership and typically for 5-10 years after membership ends for legal and financial compliance.</span></span>
                            </div>
                        </div>
                        <div class="flex gap-3 items-start p-4 rounded-lg bg-blue-50 border border-blue-200">
                            <i class="fas fa-info-circle text-blue-600 mt-1"></i>
                            <div>
                                <span class="font-semibold text-blue-900 block">Former Members</span>
                                <span class="text-sm text-blue-800"><span class="lang-former">Data is retained only as long as legally required for tax, financial law, and liability purposes.</span></span>
                            </div>
                        </div>
                    </div>
                    <p class="text-gray-700"><span class="lang-retention-request">You have the right to request deletion of your data where retention is not legally required. Requests are reviewed on a case-by-case basis.</span></p>
                </section>

                <!-- Security -->
                <section id="security" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-security">Security Measures</span>
                    </h2>
                    <p class="text-gray-700 mb-6"><span class="lang-security-desc">We implement comprehensive technical and organizational security measures to protect your personal data:</span></p>
                    <div class="space-y-4">
                        <div class="flex gap-3">
                            <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas fa-check text-green-600 text-sm"></i>
                            </div>
                            <div>
                                <span class="font-semibold text-gray-900">Encryption</span>
                                <p class="text-sm text-gray-600"><span class="lang-encryption">All data is encrypted in transit (TLS/SSL) and at rest using industry-standard encryption protocols.</span></p>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas fa-check text-green-600 text-sm"></i>
                            </div>
                            <div>
                                <span class="font-semibold text-gray-900">Access Control</span>
                                <p class="text-sm text-gray-600"><span class="lang-access">Access to personal data is strictly limited to authorized personnel who require it for their duties. All access is logged and monitored.</span></p>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas fa-check text-green-600 text-sm"></i>
                            </div>
                            <div>
                                <span class="font-semibold text-gray-900">Regular Audits</span>
                                <p class="text-sm text-gray-600"><span class="lang-audits">We conduct regular security assessments to identify and address vulnerabilities in our system.</span></p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Third Parties -->
                <section id="third-parties" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-third">Third-Party Data Sharing</span>
                    </h2>
                    <p class="text-gray-700 mb-6"><span class="lang-third-desc">We do not sell or trade your personal data. We only share data with third parties in specific circumstances:</span></p>
                    <div class="space-y-4">
                        <div class="p-4 border-l-4 border-green-500 bg-green-50 rounded">
                            <h3 class="font-semibold text-gray-900 mb-2">Service Providers</h3>
                            <p class="text-sm text-gray-700"><span class="lang-providers">We may share necessary data with service providers (hosting, analytics) who process data under strict contractual obligations and our direction.</span></p>
                        </div>
                        <div class="p-4 border-l-4 border-green-500 bg-green-50 rounded">
                            <h3 class="font-semibold text-gray-900 mb-2">Legal Requirements</h3>
                            <p class="text-sm text-gray-700"><span class="lang-legal-req">We may disclose data when required by Indonesian law, court order, or government request, or to protect our legal rights.</span></p>
                        </div>
                    </div>
                </section>

                <!-- Your Rights -->
                <section id="your-rights" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-rights">Your Data Rights</span>
                    </h2>
                    <p class="text-gray-700 mb-6"><span class="lang-rights-desc">You have the following rights regarding your personal data:</span></p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-lg bg-gradient-to-br from-purple-50 to-purple-100 border border-purple-200">
                            <h3 class="font-semibold text-gray-900 mb-2"><i class="fas fa-eye text-purple-600 mr-2"></i><span class="lang-access-right-title">Right to Access</span></h3>
                            <p class="text-sm text-gray-700"><span class="lang-access-right">Request access to all personal data we hold about you.</span></p>
                        </div>
                        <div class="p-4 rounded-lg bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-200">
                            <h3 class="font-semibold text-gray-900 mb-2"><i class="fas fa-edit text-blue-600 mr-2"></i><span class="lang-correction-right-title">Right to Correction</span></h3>
                            <p class="text-sm text-gray-700"><span class="lang-correction-right">Request correction of inaccurate or incomplete personal data.</span></p>
                        </div>
                        <div class="p-4 rounded-lg bg-gradient-to-br from-red-50 to-red-100 border border-red-200">
                            <h3 class="font-semibold text-gray-900 mb-2"><i class="fas fa-trash text-red-600 mr-2"></i><span class="lang-deletion-right-title">Right to Deletion</span></h3>
                            <p class="text-sm text-gray-700"><span class="lang-deletion-right">Request deletion of your data where retention is not legally required.</span></p>
                        </div>
                        <div class="p-4 rounded-lg bg-gradient-to-br from-yellow-50 to-yellow-100 border border-yellow-200">
                            <h3 class="font-semibold text-gray-900 mb-2"><i class="fas fa-hand-paper text-yellow-600 mr-2"></i><span class="lang-object-right-title">Right to Object</span></h3>
                            <p class="text-sm text-gray-700"><span class="lang-object-right">Object to certain types of data processing where allowed by law.</span></p>
                        </div>
                    </div>
                    <p class="text-gray-700 mt-6"><span class="lang-rights-request">To exercise any of these rights, please contact us using the information provided in the Contact section below.</span></p>
                </section>

                <!-- Cookies -->
                <section id="cookies" class="mb-12 section-card bg-white rounded-2xl p-8 shadow-sm border border-gray-100/50">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-cookies">Cookies & Tracking Technologies</span>
                    </h2>
                    <p class="text-gray-700 mb-6"><span class="lang-cookies-desc">Our application uses minimal tracking technologies:</span></p>
                    <div class="space-y-4">
                        <div class="flex gap-3">
                            <div class="w-2 h-2 rounded-full accent-bg mt-2 flex-shrink-0"></div>
                            <div><span class="font-semibold text-gray-900">Session Cookies</span><p class="text-sm text-gray-600"><span class="lang-session">Used only to maintain your login session and are deleted when you log out.</span></p></div>
                        </div>
                        <div class="flex gap-3">
                            <div class="w-2 h-2 rounded-full accent-bg mt-2 flex-shrink-0"></div>
                            <div><span class="font-semibold text-gray-900">No Advertising Trackers</span><p class="text-sm text-gray-600"><span class="lang-no-ads">We do not use third-party advertising or tracking services.</span></p></div>
                        </div>
                    </div>
                </section>

                <!-- Account Deletion -->
                <section id="account-deletion" class="mb-12 section-card bg-red-50 rounded-2xl p-8 shadow-sm border border-red-200">
                    <h2 class="text-2xl font-bold text-red-700 mb-6 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-red-400 to-red-600 rounded-full"></div>
                        <span class="lang-account-deletion">Account Deletion & Data Removal</span>
                    </h2>
                    <p class="text-gray-700 mb-6"><span class="lang-account-deletion-desc">If you wish to delete your account and all associated personal data, you have the right to request this at any time. We will process your deletion request in accordance with applicable data protection laws.</span></p>
                    <div class="space-y-4 mb-6">
                        <div class="p-4 rounded-lg bg-white border border-red-200">
                            <h3 class="font-semibold text-gray-900 mb-2 flex items-center gap-2">
                                <i class="fas fa-trash-alt text-red-600"></i>
                                <span class="lang-deletion-process">Deletion Process</span>
                            </h3>
                            <p class="text-sm text-gray-700"><span class="lang-deletion-process-desc">To request account and data deletion, please contact our administrator through WhatsApp. Your request will be processed securely and you will receive confirmation once completed.</span></p>
                        </div>
                        <div class="p-4 rounded-lg bg-white border border-red-200">
                            <h3 class="font-semibold text-gray-900 mb-2 flex items-center gap-2">
                                <i class="fas fa-clock text-red-600"></i>
                                <span class="lang-deletion-timeline">Timeline</span>
                            </h3>
                            <p class="text-sm text-gray-700"><span class="lang-deletion-timeline-desc">Your deletion request will typically be processed within 30 days.</span></p>
                        </div>
                        <div class="p-4 rounded-lg bg-white border border-red-200">
                            <h3 class="font-semibold text-gray-900 mb-2 flex items-center gap-2">
                                <i class="fas fa-balance-scale text-red-600"></i>
                                <span class="lang-legal-exceptions">Legal Exceptions</span>
                            </h3>
                            <p class="text-sm text-gray-700"><span class="lang-legal-exceptions-desc">Some data such as transaction logs and financial records may be retained longer if required by cooperative law or tax regulations.</span></p>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg p-6 border border-red-300 mb-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i class="fas fa-mobile-alt text-red-600"></i>
                            <span class="lang-contact-admin">Contact Administrator for Deletion Request</span>
                        </h3>
                        <p class="text-sm text-gray-700 mb-4"><span class="lang-contact-admin-desc">Please click the button below to send a deletion request via WhatsApp to our administrator:</span></p>
                        <a href="https://wa.me/<?php echo $whatsappNumber; ?>?text=Request%20Account%20Deletion%20-%20Please%20delete%20my%20account%20and%20all%20associated%20personal%20data%20from%20<?php echo urlencode($appName); ?>"
                            target="_blank"
                            class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-700 text-white font-semibold px-6 py-3 rounded-lg transition-all duration-300 shadow-md hover:shadow-lg">
                            <i class="fab fa-whatsapp text-lg"></i>
                            <span class="lang-request-deletion-btn">Request Deletion via WhatsApp</span>
                        </a>
                        <p class="text-xs text-gray-600 mt-4">
                            <i class="fas fa-info-circle mr-1"></i>
                            <span class="lang-whatsapp-info">WhatsApp: +<?php echo $whatsappNumber; ?></span>
                        </p>
                    </div>
                    <div class="bg-red-100 rounded-lg p-4 border border-red-300">
                        <h4 class="font-semibold text-red-900 mb-2 flex items-center gap-2">
                            <i class="fas fa-exclamation-circle"></i>
                            <span class="lang-deletion-warning">Important Notice</span>
                        </h4>
                        <ul class="space-y-2 text-sm text-red-900">
                            <li class="flex gap-2"><span class="font-bold">•</span><span class="lang-deletion-warning-irreversible">Account deletion is irreversible. Once deleted, you will not be able to access your account or recover your data.</span></li>
                            <li class="flex gap-2"><span class="font-bold">•</span><span class="lang-deletion-warning-legal">Financial records required by law may be retained separately from your account.</span></li>
                            <li class="flex gap-2"><span class="font-bold">•</span><span class="lang-deletion-warning-verify">We may require additional verification before processing your deletion request for security purposes.</span></li>
                        </ul>
                    </div>
                </section>

                <!-- Contact -->
                <section id="contact" class="mb-12 section-card bg-gradient-to-br from-green-50 to-green-100 rounded-2xl p-8 shadow-sm border border-green-200">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center gap-3">
                        <div class="w-1 h-8 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                        <span class="lang-contact">Contact & Support</span>
                    </h2>
                    <p class="text-gray-700 mb-6"><span class="lang-contact-desc">For any questions about this Privacy Policy or to exercise your data rights, please contact us:</span></p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-white rounded-lg p-6 shadow-sm border border-green-200">
                            <div class="flex items-start gap-3">
                                <i class="fas fa-envelope accent text-xl mt-1"></i>
                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Email</p>
                                    <a href="<?php echo htmlspecialchars($emailComposeUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="accent font-semibold hover:underline">
                                        <?php echo $contactEmail; ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg p-6 shadow-sm border border-green-200">
                            <div class="flex items-start gap-3">
                                <i class="fas fa-building accent text-xl mt-1"></i>
                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Organization</p>
                                    <p class="text-gray-900 font-semibold"><?php echo $appName; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="text-sm text-gray-700 mt-6 p-4 bg-white rounded-lg border border-green-200">
                        <i class="fas fa-info-circle accent mr-2"></i>
                        <span class="lang-response">We aim to respond to all requests within 30 days. Complex requests may require additional time.</span>
                    </p>
                </section>

            </article>
        </div>
    </main>
</div>

<footer class="public-footer" id="privacy-footer" style="background:var(--gas-dark); color:#FFFFFF; border-top:1px solid rgba(255,255,255,0.08);">
    <div class="public-footer-inner" style="max-width:1200px; margin:0 auto;">
        <div class="public-footer-grid">
            <div class="public-footer-brand" style="max-width:320px;">
                <div class="public-footer-logo" style="display:flex; align-items:center; gap:10px; margin-bottom:14px;">
                    <div class="public-footer-logo-icon" style="width:36px; height:36px; border-radius:8px; background:rgba(255,255,255,0.08); padding:4px; display:flex; align-items:center; justify-content:center;">
                        <img src="https://koperasi.coglinetech.com/assets/logo.png" alt="Logo Koperasi GAS" style="width:100%; height:100%; object-fit:contain;">
                    </div>
                    <span style="font-family:var(--gas-font-display); font-weight:700; font-size:0.95rem; color:#FFFFFF;">Koperasi <span style="color:var(--gas-primary);">Gusti Artha Sejahtera</span></span>
                </div>
                <p data-copy-id="Aplikasi mobile resmi untuk anggota Koperasi Gusti Artha Sejahtera. Kelola simpanan, cek tagihan, dan pantau transaksi dengan aman dan transparan." data-copy-en="The official mobile app for members of Koperasi Gusti Artha Sejahtera. Manage savings, check bills, and monitor transactions securely and transparently." style="font-size:0.85rem; color:#94A3B8; line-height:1.7; margin:0;">Aplikasi mobile resmi untuk anggota Koperasi Gusti Artha Sejahtera. Kelola simpanan, cek tagihan, dan pantau transaksi dengan aman dan transparan.</p>
                <div class="footer-trust-badges"></div>
                <div class="footer-social-links"></div>
            </div>
            <div class="public-footer-col">
                <h4 data-copy-id="Navigasi" data-copy-en="Navigation">Navigasi</h4>
                <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:10px;">
                    <li><a href="https://koperasi.coglinetech.com/" data-copy-id="Beranda" data-copy-en="Home">Beranda</a></li>
                    <li><a href="https://koperasi.coglinetech.com/#fitur" data-copy-id="Jelajahi Fitur" data-copy-en="Explore Features">Jelajahi Fitur</a></li>
                    <li><a href="tentang" data-copy-id="Tentang Koperasi" data-copy-en="About the Cooperative">Tentang Koperasi</a></li>
                    <li><a href="panduan" data-copy-id="Panduan Penggunaan" data-copy-en="User Guide">Panduan Penggunaan</a></li>
                    <li><a href="syarat" data-copy-id="Syarat &amp; Ketentuan" data-copy-en="Terms &amp; Conditions">Syarat &amp; Ketentuan</a></li>
                    <li><a href="privacy-policy" data-copy-id="Privasi &amp; Keamanan" data-copy-en="Privacy &amp; Security">Privasi &amp; Keamanan</a></li>
                    <li><a href="panduan" data-copy-id="Pusat Bantuan" data-copy-en="Help Center">Pusat Bantuan</a></li>
                </ul>
            </div>
            <div class="public-footer-col">
                <h4 data-copy-id="Kontak &amp; Operasional" data-copy-en="Contact &amp; Operations">Kontak &amp; Operasional</h4>
                <ul class="footer-contact-list">
                    <li class="footer-contact-item">
                        <span class="footer-contact-icon footer-contact-location" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                        <address>DUSUN SIMPAR, RT.064/RW.028, Panjalu, Kec. Panjalu, Kabupaten Ciamis, Jawa Barat 46264</address>
                    </li>
                    <li class="footer-contact-item">
                        <span class="footer-contact-icon footer-contact-phone" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.4 19.4 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.2-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.8 2.1Z"/></svg></span>
                        <a href="https://wa.me/<?php echo $whatsappNumber; ?>?text=Halo%20CS%20Koperasi%20GAS%2C%20saya%20membutuhkan%20bantuan%20terkait%20layanan%20anggota.%20Mohon%20bantuannya.%20Terima%20kasih." target="_blank" rel="noopener noreferrer">+62 811-1056-9900</a>
                    </li>
                    <li class="footer-contact-item">
                        <span class="footer-contact-icon footer-contact-email" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                        <a href="<?php echo htmlspecialchars($emailComposeUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><?php echo $contactEmail; ?></a>
                    </li>
                    <li class="footer-contact-item footer-hours">
                        <span class="footer-contact-icon footer-contact-hours" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                        <span><span data-copy-id="Hari kerja" data-copy-en="Working hours">Hari kerja</span><br><strong>08.00 - 16.00 WIB</strong></span>
                    </li>
                </ul>
            </div>
            <div class="public-footer-col">
                <h4 data-copy-id="Didukung Oleh" data-copy-en="Powered By">Didukung Oleh</h4>
                <div class="footer-partner">
                    <img src="/anggota/assets/images/logo-cogline.png?v=20261215-1" alt="Cogline - Line of Future" loading="lazy">
                </div>
            </div>
            <div class="public-footer-col">
                <h4 data-copy-id="Unduh Aplikasi" data-copy-en="Download App">Unduh Aplikasi</h4>
                <div class="footer-store-badge" aria-label="Logo Google Play Store">
                    <img src="/anggota/assets/images/PlayStore_Logo.png?v=20261215-3" alt="Google Play Store" loading="lazy">
                </div>
            </div>
        </div>
        <div class="public-footer-bottom" style="border-top:1px solid rgba(255,255,255,0.08); padding-top:22px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; font-size:0.82rem; color:#64748B; margin-top:44px;">
            <p style="margin:0;">&copy; 2026 Koperasi Gusti Artha Sejahtera. All Rights Reserved. <a class="admin-login-link" href="/gas_web/login/" aria-label="Masuk ke portal admin" title="Masuk ke portal admin"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 1 1 8 0v3"></path></svg></a></p>
            <p data-copy-id="Portal Anggota Resmi &bull; Koperasi GAS" data-copy-en="Official Member Portal &bull; Koperasi GAS" style="margin:0;">Portal Anggota Resmi &bull; Koperasi GAS</p>
        </div>
    </div>
</footer>
<script src="/anggota/assets/public-polish.js?v=20261206-1"></script>
<script src="/anggota/assets/language-switcher.js?v=20261206-1"></script>

<script>
window.addEventListener('scroll', () => {
    const sections = ['overview','data-collection','camera-access','notifications','data-usage','legal-basis','data-retention','security','third-parties','your-rights','cookies','account-deletion','contact'];
    sections.forEach(id => {
        const el = document.getElementById(id);
        const link = document.querySelector('a[href="#' + id + '"]');
        if (el && link) {
            const top = el.offsetTop - 100;
            if (window.scrollY >= top && window.scrollY < top + el.offsetHeight) {
                document.querySelectorAll('.toc-link').forEach(l => l.classList.remove('active'));
                link.classList.add('active');
            }
        }
    });
});
</script>
</body>
</html>