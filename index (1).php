<?php
/**
 * Homepage - BC-RESERVA
 * Trip.com-inspired travel booking homepage
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isMobileDevice(): bool
{
    $secChUaMobile = $_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? '';
    if ($secChUaMobile === '?1' || $secChUaMobile === '1') {
        return true;
    }

    $userAgent = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($userAgent === '') {
        return false;
    }

    return (bool) preg_match('/android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini|mobile|phone/i', $userAgent);
}

$isMobileDevice = isMobileDevice();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
$currentUser = $isLoggedIn ? [
    'user_id' => $_SESSION['user_id'] ?? null,
    'name' => $_SESSION['user_name'] ?? 'User',
    'email' => $_SESSION['user_email'] ?? '',
    'role' => $_SESSION['user_role'] ?? '',
] : null;

// Get popular destinations
require_once __DIR__ . '/models/Flight.php';
$flightModel = new Flight();

$popularDestinations = ['Manila', 'Cebu', 'Boracay Island', 'Legazpi', 'Baguio', 'Tagaytay', 'Puerto Princesa', 'Iloilo'];

// Links for the 5 "Get inspired" destination cards (e.g. Wikipedia). Edit URLs below; opens in new tab.
$destinationLinks = [
    'https://en.wikipedia.org/wiki/Manila',
    'https://en.wikipedia.org/wiki/Cebu_City',
    'https://en.wikipedia.org/wiki/Boracay',
    'https://en.wikipedia.org/wiki/Legazpi,_Albay',
    'https://en.wikipedia.org/wiki/Baguio',
];

// Check for success messages
$successMessage = '';
if (isset($_GET['verified']) && $_GET['verified'] === 'success') {
    $successMessage = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : 'Account created successfully! Please login.';
} elseif (isset($_GET['password_reset']) && $_GET['password_reset'] === '1') {
    $successMessage = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : 'Your password has been reset. You can now sign in.';
}

// Main hero image: prefer custom 16:9 image, fallback to mayon.jpg
$heroPrimaryPath = __DIR__ . '/assets/images/hero/homepage-16x9.jpg';
$heroFallbackPath = __DIR__ . '/assets/images/featured/mayon.jpg';
if (file_exists($heroPrimaryPath)) {
    $heroMainUrl = 'assets/images/hero/homepage-16x9.jpg?v=' . filemtime($heroPrimaryPath);
} else {
    $heroMainUrl = 'assets/images/featured/mayon.jpg?v=' . (file_exists($heroFallbackPath) ? filemtime($heroFallbackPath) : time());
}

// Hero images for slideshow fallback (optional)
$heroDir = __DIR__ . '/assets/images/hero/';
$heroUrls = [];
foreach (['hero1.jpg', 'hero2.jpg', 'hero3.jpg', 'hero4.jpg', 'hero5.jpg'] as $file) {
    $path = $heroDir . $file;
    $url = 'assets/images/hero/' . $file;
    $v = file_exists($path) ? filemtime($path) : time();
    $heroUrls[] = $url . '?v=' . $v;
}

// Hero + card destinations: first = main hero (e.g. Mayon), rest = right-side cards. Click a card to make it the hero (bg + text change).
$featuredDir = __DIR__ . '/assets/images/featured/';
$heroDir = __DIR__ . '/assets/images/hero/';
$heroDestinations = [
    // Main hero (big background): uses same mayon.jpg from featured – no hero folder
    [
        'image' => $heroMainUrl,
        'location' => 'Albay, Philippines',
        'titleLine1' => 'MAYON',
        'titleLine2' => 'VOLCANO',
        'description' => 'Mayon, also known as Mount Mayon and Mayon Volcano, is an active stratovolcano in the province of Albay in Bicol, Philippines. A popular tourist destination, it is renowned for its "perfect cone" owing to its symmetric conical shape, and is regarded as sacred in Philippine mythology.',
    ],
    // Card: Mayon – assets/images/featured/mayon.jpg only
    [
        'image' => 'mayon.jpg',
        'location' => 'Albay, Philippines',
        'titleLine1' => 'MAYON',
        'titleLine2' => 'VOLCANO',
        'description' => 'Mayon, also known as Mount Mayon and Mayon Volcano, is an active stratovolcano in the province of Albay in Bicol, Philippines. A popular tourist destination, it is renowned for its "perfect cone" owing to its symmetric conical shape, and is regarded as sacred in Philippine mythology.',
    ],
    [
        'image' => 'card1.jpg',
        'location' => 'Bohol, Philippines',
        'titleLine1' => 'CHOCOLATE',
        'titleLine2' => 'HILLS',
        'description' => 'The Chocolate Hills are a geological formation in Bohol, Philippines. There are at least 1,260 hills spread over an area of more than 50 square kilometres. They are covered in green grass that turns brown during the dry season, resembling chocolate.',
    ],
    [
        'image' => 'card2.jpg',
        'location' => 'Palawan, Philippines',
        'titleLine1' => 'EL NIDO',
        'titleLine2' => 'ISLAND',
        'description' => 'El Nido is a Philippine municipality on Palawan island. It is known for its white-sand beaches, coral reefs, and as the gateway to the Bacuit archipelago. Its clear waters are ideal for snorkeling and diving.',
    ],
    [
        'image' => 'card3.jpg',
        'location' => 'Aklan, Philippines',
        'titleLine1' => 'BORACAY',
        'titleLine2' => 'ISLAND',
        'description' => 'Boracay is a small island in the central Philippines known for its resorts and beaches. Along the west coast, White Beach is backed by palm trees, bars and restaurants. The island is popular for water sports and nightlife.',
    ],
    [
        'image' => 'card4.jpg',
        'location' => 'Manila, Philippines',
        'titleLine1' => 'RIZAL',
        'titleLine2' => 'PARK',
        'description' => 'Rizal Park is a historic urban park in Manila, Philippines. It is named after Dr. José Rizal, the country\'s national hero. The park features gardens, monuments, and the Rizal Monument.',
    ],
    [
        'image' => 'card5.jpg',
        'location' => 'Cebu, Philippines',
        'titleLine1' => 'MACTAN',
        'titleLine2' => 'ISLAND',
        'description' => 'Mactan Island is a densely populated island in the Philippines, part of Cebu Province. It is known for beaches, resorts, and the Lapu-Lapu shrine. The island is connected to Cebu City by bridge.',
    ],
    [
        'image' => 'card6.jpg',
        'location' => 'Palawan, Philippines',
        'titleLine1' => 'PUERTO',
        'titleLine2' => 'PRINCESA',
        'description' => 'Puerto Princesa is the capital of Palawan province. It is known for the Puerto Princesa Subterranean River National Park, a UNESCO World Heritage Site with an underground river.',
    ],
    [
        'image' => 'card7.jpg',
        'location' => 'Baguio, Philippines',
        'titleLine1' => 'BAGUIO',
        'titleLine2' => 'CITY',
        'description' => 'Baguio is a mountain resort city in the Philippines. Known as the "Summer Capital," it features cool climate, pine trees, Burnham Park, and the famous Session Road.',
    ],
    [
        'image' => 'card8.jpg',
        'location' => 'Batangas, Philippines',
        'titleLine1' => 'TAAL',
        'titleLine2' => 'VOLCANO',
        'description' => 'Taal Volcano is an active complex volcano on the island of Luzon. The volcano and its lake form a popular tourist destination with views from Tagaytay Ridge.',
    ],
    [
        'image' => 'card9.jpg',
        'location' => 'Davao, Philippines',
        'titleLine1' => 'MOUNT',
        'titleLine2' => 'APO',
        'description' => 'Mount Apo is the highest mountain in the Philippines, rising to 2,954 meters. It is a popular climbing destination and is home to diverse flora and fauna including the Philippine eagle.',
    ],
    // Card 10: Palawan (Ilocos Sur / Vigan removed)
    [
        'image' => 'card10.jpg',
        'location' => 'Palawan, Philippines',
        'titleLine1' => 'PALAWAN',
        'titleLine2' => 'ISLAND',
        'description' => 'Palawan is an island province in the Philippines known for its pristine beaches, limestone cliffs, and the Puerto Princesa Underground River. It is often ranked among the world\'s best islands for its natural beauty and biodiversity.',
    ],
];
foreach ($heroDestinations as $i => &$dest) {
    if ($i === 0) continue; // index 0 = hero (uses hero image)
    $path = $featuredDir . $dest['image'];
    if (file_exists($path)) {
        $dest['image'] = 'assets/images/featured/' . $dest['image'] . '?v=' . filemtime($path);
    } else {
        $dest['image'] = 'assets/images/featured/' . $dest['image'] . '?v=' . time();
    }
}
unset($dest);
$heroDestinations[0]['image'] = $heroMainUrl; // main hero = mayon.jpg from featured (1 image only)
// Cards order: other destinations first, Mayon last (since main hero is already Mayon)
$featuredCards = [];
foreach (array_slice($heroDestinations, 2, 10) as $i => $card) {
    $featuredCards[] = $card + ['dest_index' => $i + 2];
}
$featuredCards[] = $heroDestinations[1] + ['dest_index' => 1];

// Destination images for "Get inspired" (add dest1.jpg ... dest5.jpg to assets/images/destinations/)
$destDir = __DIR__ . '/assets/images/destinations/';
$destUrls = [];
for ($i = 1; $i <= 5; $i++) {
    $file = 'dest' . $i . '.jpg';
    $path = $destDir . $file;
    $url = 'assets/images/destinations/' . $file;
    $v = file_exists($path) ? filemtime($path) : time();
    $destUrls[] = $url . '?v=' . $v;
}

// Popular destinations in the Philippines (10 items) – edit city names; add popular1.jpg … popular10.jpg to assets/images/popular/
$popularDestinationsPhilippines = ['Manila', 'Cebu', 'Boracay', 'Legazpi', 'Baguio', 'Tagaytay', 'Puerto Princesa', 'Iloilo', 'Davao', 'Palawan'];
$popularDir = __DIR__ . '/assets/images/popular/';
$popularUrls = [];
for ($i = 1; $i <= 10; $i++) {
    $file = 'popular' . $i . '.jpg';
    $path = $popularDir . $file;
    $url = 'assets/images/popular/' . $file;
    $v = file_exists($path) ? filemtime($path) : time();
    $popularUrls[] = $url . '?v=' . $v;
}

$heroExploreLink = '#'; // Link for the "Explore" button
$initialHero = $heroDestinations[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/includes/favicon_meta.php'; ?>
    <title>BC-RESERVA - Your Travel Booking Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        html { scroll-behavior: smooth; }
        #popularScroll::-webkit-scrollbar { display: none; }
        .nav-link-active { border-bottom: 2px solid #ffffff; padding-bottom: 2px; color: #ffffff; font-weight: 700; }
        .hero-full {
            position: relative;
            min-height: 100vh;
            background-color: #4a5568;
        }
        .hero-bg-layer {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center center;
            z-index: 0;
        }
        .fade-in-section {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 800ms ease, transform 800ms ease;
        }
        .fade-in-section.is-visible {
            opacity: 1;
            transform: translateY(0);
        }
        /* Homepage theme override: blue/indigo/purple -> maroon */
        .text-blue-600, .text-blue-700, .text-blue-800, .text-blue-900,
        .text-indigo-600, .text-indigo-700, .text-indigo-800, .text-indigo-900,
        .text-purple-600, .text-purple-700, .text-purple-800, .text-purple-900 {
            color: #800000 !important;
        }
        .hover\:text-blue-800:hover, .hover\:text-blue-900:hover,
        .hover\:text-indigo-800:hover, .hover\:text-indigo-900:hover,
        .hover\:text-purple-800:hover, .hover\:text-purple-900:hover {
            color: #660000 !important;
        }
        .bg-blue-50, .bg-indigo-50, .bg-purple-50 { background-color: #fff1f2 !important; }
        .bg-blue-100, .bg-indigo-100, .bg-purple-100 { background-color: #fce7ea !important; }
        .bg-blue-600, .bg-indigo-600, .bg-purple-600 { background-color: #800000 !important; color: #fff !important; }
        .bg-blue-700, .bg-indigo-700, .bg-purple-700 { background-color: #660000 !important; color: #fff !important; }
        .border-blue-200, .border-indigo-200, .border-purple-200,
        .border-blue-500, .border-indigo-500, .border-purple-500,
        .border-blue-600, .border-indigo-600, .border-purple-600 {
            border-color: #d9a5ad !important;
        }
        .hover\:bg-blue-700:hover, .hover\:bg-indigo-700:hover, .hover\:bg-purple-700:hover,
        .hover\:bg-blue-600:hover, .hover\:bg-indigo-600:hover, .hover\:bg-purple-600:hover {
            background-color: #660000 !important;
            color: #fff !important;
        }
        .hover\:bg-blue-50:hover, .hover\:bg-indigo-50:hover, .hover\:bg-purple-50:hover {
            background-color: #fff1f2 !important;
        }
        .hover\:border-blue-400:hover, .hover\:border-indigo-400:hover, .hover\:border-purple-400:hover,
        .hover\:border-blue-600:hover, .hover\:border-indigo-600:hover, .hover\:border-purple-600:hover {
            border-color: #800000 !important;
        }
        button.bg-blue-500, button.bg-blue-600, button.bg-blue-700, button.bg-indigo-500, button.bg-indigo-600, button.bg-indigo-700, button.bg-purple-500, button.bg-purple-600, button.bg-purple-700,
        a.bg-blue-500, a.bg-blue-600, a.bg-blue-700, a.bg-indigo-500, a.bg-indigo-600, a.bg-indigo-700, a.bg-purple-500, a.bg-purple-600, a.bg-purple-700,
        input[type="submit"].bg-blue-500, input[type="submit"].bg-blue-600, input[type="submit"].bg-blue-700, input[type="submit"].bg-indigo-500, input[type="submit"].bg-indigo-600, input[type="submit"].bg-indigo-700, input[type="submit"].bg-purple-500, input[type="submit"].bg-purple-600, input[type="submit"].bg-purple-700 {
            background-color: #800000 !important;
            color: #fff !important;
        }
        button.hover\:bg-blue-500:hover, button.hover\:bg-blue-600:hover, button.hover\:bg-blue-700:hover, button.hover\:bg-indigo-500:hover, button.hover\:bg-indigo-600:hover, button.hover\:bg-indigo-700:hover, button.hover\:bg-purple-500:hover, button.hover\:bg-purple-600:hover, button.hover\:bg-purple-700:hover,
        a.hover\:bg-blue-500:hover, a.hover\:bg-blue-600:hover, a.hover\:bg-blue-700:hover, a.hover\:bg-indigo-500:hover, a.hover\:bg-indigo-600:hover, a.hover\:bg-indigo-700:hover, a.hover\:bg-purple-500:hover, a.hover\:bg-purple-600:hover, a.hover\:bg-purple-700:hover,
        input[type="submit"].hover\:bg-blue-500:hover, input[type="submit"].hover\:bg-blue-600:hover, input[type="submit"].hover\:bg-blue-700:hover, input[type="submit"].hover\:bg-indigo-500:hover, input[type="submit"].hover\:bg-indigo-600:hover, input[type="submit"].hover\:bg-indigo-700:hover, input[type="submit"].hover\:bg-purple-500:hover, input[type="submit"].hover\:bg-purple-600:hover, input[type="submit"].hover\:bg-purple-700:hover {
            background-color: #660000 !important;
            color: #fff !important;
        }
        .about-cards-slider {
            position: relative;
            width: 100%;
            overflow: visible;
            padding: 2.5rem 0;
        }
        .about-cards-mask {
            overflow: hidden;
            padding: 1.8rem 0;
        }
        .about-cards-track {
            display: flex;
            width: max-content;
            gap: 1.5rem;
            animation: aboutCardsSlide 34s linear infinite;
            padding: 0;
            overflow: visible;
        }
        @media (hover: hover) and (pointer: fine) {
            .about-cards-slider:hover .about-cards-track {
                animation-play-state: paused;
            }
        }
        .about-slide-card {
            width: 320px;
            height: 220px;
            border-radius: 0.75rem;
            overflow: visible;
            position: relative;
            flex: 0 0 auto;
            box-shadow: none;
            border: none;
            margin: 0;
            transition: margin 250ms ease, box-shadow 250ms ease;
        }
        .about-slide-card:hover {
            box-shadow: none;
            z-index: 2;
        }
        .about-slide-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            border-radius: 0.75rem;
            transition: transform 250ms ease;
            transform-origin: center center;
        }
        .about-slide-card:hover img {
            transform: scale(1.24);
        }
        .about-slide-card:hover {
            margin: 0 30px;
        }
        .about-slide-card::after {
            content: none;
        }
        @keyframes aboutCardsSlide {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        @media (prefers-reduced-motion: reduce) {
            .about-cards-track {
                animation: none;
            }
        }
        @media (max-width: 768px) {
            .hero-full {
                min-height: 52vh;
                background-color: #800000;
            }
            .hero-bg-layer {
                background-size: contain;
                background-position: center center;
                background-repeat: no-repeat;
            }
            .about-cards-slider {
                padding: 0.7rem 0;
            }
            .about-cards-mask {
                overflow-x: auto;
                overflow-y: hidden;
                padding: 0.4rem 0;
                -webkit-overflow-scrolling: touch;
                scroll-snap-type: x mandatory;
                scrollbar-width: none;
            }
            .about-cards-mask::-webkit-scrollbar { display: none; }
            .about-cards-track {
                gap: 0.5rem;
                padding: 0 0.5rem;
            }
            .about-slide-card {
                width: 220px;
                height: 145px;
                border-radius: 0.6rem;
                scroll-snap-align: start;
            }
            .about-slide-card img {
                border-radius: 0.6rem;
            }
            .about-slide-card:hover img {
                transform: none;
            }
            .about-slide-card:hover {
                margin: 0;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <header class="fixed top-0 left-0 w-full z-50 bg-black/15 backdrop-blur-sm">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 py-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
                <!-- Left: Logo -->
                <a href="index.php" class="flex items-center gap-2 text-base sm:text-lg font-bold text-white drop-shadow min-w-0">
                    <img src="assets/images/red_logo.png" alt="BC-RESERVA" class="h-8 sm:h-10 w-auto object-contain shrink-0" onerror="this.style.display='none'">
                    <span class="truncate">BC-RESERVA</span>
                </a>

                <!-- Center: Navigation (line + bold = current part of page) -->
                <nav class="order-3 sm:order-none w-full sm:w-auto flex items-center justify-center gap-6 text-sm" id="mainNav">
                    <a href="index.php#heroSection" id="navLinkHome" class="nav-link-active text-white hover:text-white/90">Home</a>
                    <a href="#about" id="navLinkAbout" class="text-white/90 hover:text-white font-medium">About Us</a>
                </nav>

                <!-- Right: Auth -->
                <div class="flex items-center gap-3 sm:gap-4">
                    <?php if ($isLoggedIn): ?>
                        <a href="<?php echo $currentUser['role'] === 'student' ? 'student/dashboard.php' : (($currentUser['role'] === 'admin' || $currentUser['role'] === 'super_admin') ? 'admin/dashboard.php' : 'faculty/dashboard.php'); ?>" class="text-white hover:text-white/90 text-sm font-medium">Dashboard</a>
                        <div id="index-profile-dropdown" class="relative inline-block">
                            <button type="button" onclick="event.stopPropagation(); this.nextElementSibling.classList.toggle('hidden')" class="text-white hover:text-white/90 text-base font-medium cursor-pointer flex items-center gap-2">
                                <?php echo htmlspecialchars($currentUser['name']); ?>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div class="index-profile-menu hidden absolute right-0 mt-2 w-56 min-w-[200px] bg-white rounded-xl shadow-xl border border-gray-200 z-50 overflow-hidden">
                                <div class="px-4 py-3.5 bg-gray-50 border-b border-gray-100">
                                    <p class="text-sm font-semibold text-gray-900 truncate"><?php echo htmlspecialchars($currentUser['name']); ?></p>
                                    <p class="text-xs text-gray-500 mt-0.5"><?php echo ucfirst($currentUser['role']); ?></p>
                                </div>
                                <div class="py-1">
                                    <a href="auth/logout.php" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-red-50 hover:text-red-600 transition mx-1 rounded-lg">
                                        <svg class="w-5 h-5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        <span>Logout</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <script>(function(){document.addEventListener('click',function(e){var el=document.getElementById('index-profile-dropdown');if(el&&!el.contains(e.target))el.querySelector('.index-profile-menu').classList.add('hidden');});})();</script>
                    <?php else: ?>
                        <button onclick="openSignInModal()" class="bg-white/20 backdrop-blur-sm hover:bg-white/30 text-white border border-white/60 px-4 py-2 rounded-lg font-semibold text-xs">
                            Sign in / Register
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Success Message -->
    <?php if ($successMessage): ?>
        <div class="max-w-7xl mx-auto px-4 py-3">
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline"><?php echo $successMessage; ?></span>
                <button onclick="this.parentElement.remove()" class="absolute top-0 bottom-0 right-0 px-4 py-3">
                    <span class="sr-only">Dismiss</span>
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <div>
        <main>
            <div id="heroSection" class="hero-full">
                <div class="hero-bg-layer" id="heroBg1" style="background-image: url('<?php echo htmlspecialchars($initialHero['image']); ?>');"></div>
            </div>
            <section class="w-full px-0 pt-4 pb-6 fade-in-section" data-fade-delay="120">
                <div class="about-cards-slider" aria-label="Endless destination cards">
                    <div class="about-cards-mask">
                        <div class="about-cards-track">
                            <!-- Replace image files below with your own images -->
                            <div class="about-slide-card"><img src="assets/images/about-cards/card1.jpg" alt="Destination card 1"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card2.jpg" alt="Destination card 2"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card3.jpg" alt="Destination card 3"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card4.jpg" alt="Destination card 4"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card5.jpg" alt="Destination card 5"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card6.jpg" alt="Destination card 6"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card1.jpg" alt="Destination card 1 duplicate"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card2.jpg" alt="Destination card 2 duplicate"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card3.jpg" alt="Destination card 3 duplicate"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card4.jpg" alt="Destination card 4 duplicate"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card5.jpg" alt="Destination card 5 duplicate"></div>
                            <div class="about-slide-card"><img src="assets/images/about-cards/card6.jpg" alt="Destination card 6 duplicate"></div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- About Us -->
            <section id="about" class="max-w-7xl mx-auto px-4 pt-2 pb-16 fade-in-section">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">About BC-RESERVA</h2>
                <p class="text-gray-600 leading-relaxed max-w-3xl">
                    BC-RESERVA is a web-based travel booking simulator designed to help users search, compare, and reserve flights, hotels, and car rentals efficiently. The system aims to provide a user-friendly and reliable platform for managing travel services in one place.
                </p>
            </section>
        </main>
    </div>

    <!-- Sign In Modal -->
    <div id="signInModal" class="hidden fixed inset-0 bg-black/25 backdrop-blur-md z-50 flex items-stretch md:items-center justify-end p-0 md:p-4">
        <div id="signInPanel" class="bg-[#4a0f0f]/72 backdrop-blur-md rounded-none md:rounded-2xl w-full md:max-w-lg lg:max-w-xl h-full md:h-auto md:max-h-[90vh] overflow-y-auto border border-white/40 shadow-[0_20px_60px_rgba(15,23,42,0.22)] transform translate-x-full opacity-0 transition-all duration-300 ease-out">
            <div class="flex justify-end p-4">
                <button onclick="closeSignInModal()" class="text-white/70 hover:text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <div class="px-8 pb-8">
                <h2 class="text-2xl font-bold text-white mb-6">Sign in / Register</h2>
                <?php if ($isMobileDevice): ?>
                    <div class="bg-yellow-100 border border-yellow-400 text-yellow-800 px-4 py-3 rounded mb-4 text-sm">
                        Login is not available on mobile devices. You can still browse the homepage and create an account.
                    </div>
                <?php endif; ?>
                
                <div>
                    <!-- Left: Sign-in Options -->
                    <div>
                        <!-- Error Message -->
                        <div id="loginError" class="hidden bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 text-sm"></div>
                        
                        <!-- Success Message -->
                        <div id="loginSuccess" class="hidden bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 text-sm"></div>

                        <form id="homeLoginForm" method="POST" onsubmit="return handleHomeLogin(event)" autocomplete="off">
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-white mb-2">Please enter your School ID or Email</label>
                                <input type="text" name="school_id" id="modal_school_id" placeholder="School ID or Email" 
                                       title="Enter your School ID or email address"
                                       required
                                       maxlength="50"
                                       autocomplete="off"
                                       class="w-full px-4 py-2 border border-white/60 bg-white/95 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]">
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-white mb-2">Password</label>
                                <div class="relative">
                                    <input type="password" name="password" id="modal_password" placeholder="Password" 
                                           required
                                           autocomplete="off"
                                           class="w-full px-4 py-2 pr-10 border border-white/60 bg-white/95 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]">
                                    <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-[#800000] hover:text-[#660000] focus:outline-none" onclick="var i=document.getElementById('modal_password');i.type=i.type==='password'?'text':'password';this.querySelector('.pw-show').classList.toggle('hidden');this.querySelector('.pw-hide').classList.toggle('hidden');" aria-label="Show password">
                                        <svg class="pw-show w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <svg class="pw-hide hidden w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                                    </button>
                                </div>
                                <p class="mt-1 text-right">
                                    <a href="auth/forgot_password.php" class="text-sm text-white/90 hover:text-white">Forgot password?</a>
                                </p>
                            </div>
                            <button type="submit" id="loginSubmitBtn" class="w-full bg-[#800000] hover:bg-[#660000] text-white px-4 py-2 rounded-lg font-semibold mb-4">
                                Sign In
                            </button>
                        </form>
                        <div class="text-center mb-4">
                            <a href="auth/register.php" class="text-white hover:text-white/90 text-sm font-semibold">
                                New student? Create Account
                            </a>
                        </div>

                        <div class="relative my-6">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-white/40"></div>
                            </div>
                            <div class="relative flex justify-center text-sm">
                                <span class="px-2 bg-transparent text-white/80">or</span>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <a href="auth/login_google.php" id="googleLoginLink" class="flex items-center justify-center w-full border-2 border-white/60 hover:border-white px-4 py-3 rounded-lg font-semibold text-white transition">
                                <svg class="w-5 h-5 mr-2" viewBox="0 0 24 24">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                                </svg>
                                Continue with Google
                            </a>
                        </div>

                        <p class="text-xs text-white/75 mt-6">
                            By signing in or registering, you are deemed to have agreed to the BC-RESERVA Terms and Conditions and Privacy Statement.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Terms Modal -->
    <div id="termsModal" class="hidden fixed inset-0 bg-black/35 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div id="termsPanel" class="bg-white rounded-2xl w-full max-w-3xl max-h-[85vh] overflow-y-auto border border-gray-200 shadow-2xl" tabindex="-1">
            <div class="flex items-center justify-between p-5 border-b border-gray-200">
                <h2 class="text-2xl font-bold text-gray-800">Terms & Conditions</h2>
                <button type="button" onclick="closeTermsModal()" class="text-gray-400 hover:text-gray-600" aria-label="Close Terms and Conditions">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <div class="p-6 text-gray-700 space-y-4">
                <p>
                    BC-RESERVA is an educational tourism booking simulator. By using the platform, you agree to use it for lawful and school-related learning purposes only.
                </p>
                <p>
                    You are responsible for keeping your login credentials secure and for all activities performed under your account.
                </p>
                <p>
                    Flight, hotel, and transport listings shown in the simulator may not represent real-time commercial availability. Data is for practice and demonstration purposes.
                </p>
                <p>
                    Administrators may suspend accounts that misuse the system, attempt unauthorized access, or submit false information.
                </p>
                <p>
                    These terms may be updated to improve academic use, system reliability, and user safety. Continued use means acceptance of the latest version.
                </p>
            </div>
        </div>
    </div>
    
    <!-- Privacy Modal -->
    <div id="privacyModal" class="hidden fixed inset-0 bg-black/35 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div id="privacyPanel" class="bg-white rounded-2xl w-full max-w-3xl max-h-[85vh] overflow-y-auto border border-gray-200 shadow-2xl" tabindex="-1">
            <div class="flex items-center justify-between p-5 border-b border-gray-200">
                <h2 class="text-2xl font-bold text-gray-800">Privacy Statement</h2>
                <button type="button" onclick="closePrivacyModal()" class="text-gray-400 hover:text-gray-600" aria-label="Close Privacy Statement">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <div class="p-6 text-gray-700 space-y-4">
                <p>
                    BC-RESERVA collects only the information needed to run the tourism booking simulator, such as account details, login activity, and booking form entries.
                </p>
                <p>
                    Data in this system is used for educational simulation, project evaluation, and platform improvement. It is not intended for real commercial travel transactions.
                </p>
                <p>
                    Access to user data is limited to authorized administrators and relevant faculty members for academic and support purposes.
                </p>
                <p>
                    We do not sell personal data. Any data sharing is limited to required system operations, security monitoring, and school-approved processes.
                </p>
                <p>
                    By continuing to use BC-RESERVA, you acknowledge this Privacy Statement and agree to responsible use of the simulator environment.
                </p>
            </div>
        </div>
    </div>

    <!-- Footer / About -->
    <footer class="bg-gray-800 text-white mt-16">
        <div class="max-w-7xl mx-auto px-4 py-12">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 fade-in-section" data-fade-delay="0">
                <div>
                    <h3 class="font-bold mb-4">Contact Us</h3>
                    <ul class="space-y-2 text-sm text-gray-300">
                        <li><a href="#" class="hover:text-white">Service Info</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="font-bold mb-4">About</h3>
                    <ul class="space-y-2 text-sm text-gray-300">
                        <li><a href="#" class="hover:text-white">About BC-RESERVA</a></li>
                        <li><a href="#" onclick="showTermsSection(event)" class="hover:text-white">Terms & Conditions</a></li>
                        <li><a href="#" onclick="showPrivacyModal(event)" class="hover:text-white">Privacy Statement</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="font-bold mb-4">Follow Us</h3>
                    <div class="flex space-x-4">
                        <a href="https://www.facebook.com/share/18SCWVQ5WZ/" target="_blank" rel="noopener noreferrer" class="text-gray-300 hover:text-white">Facebook</a>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-sm text-gray-400 fade-in-section" data-fade-delay="0">
                <p>Copyright © <?php echo date('Y'); ?> BC-RESERVA. All rights reserved.</p>
            </div>
        </div>
    </footer>


    <script>
        const isMobileDevice = <?php echo $isMobileDevice ? 'true' : 'false'; ?>;

        function openSignInModal() {
            const modal = document.getElementById('signInModal');
            const panel = document.getElementById('signInPanel');
            if (!modal || !panel) return;

            modal.classList.remove('hidden');
            requestAnimationFrame(function() {
                panel.classList.remove('translate-x-full', 'opacity-0');
                panel.classList.add('translate-x-0', 'opacity-100');
            });
        }

        function closeSignInModal() {
            const modal = document.getElementById('signInModal');
            const panel = document.getElementById('signInPanel');
            if (!modal || !panel) return;

            panel.classList.remove('translate-x-0', 'opacity-100');
            panel.classList.add('translate-x-full', 'opacity-0');
            setTimeout(function() {
                modal.classList.add('hidden');
            }, 300);
        }

        function scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function showTermsSection(event) {
            if (event) event.preventDefault();
            const termsModal = document.getElementById('termsModal');
            const termsPanel = document.getElementById('termsPanel');
            if (!termsModal || !termsPanel) return;
            termsModal.classList.remove('hidden');
            setTimeout(function() {
                termsPanel.focus();
            }, 50);
        }

        function closeTermsModal() {
            const termsModal = document.getElementById('termsModal');
            if (!termsModal) return;
            termsModal.classList.add('hidden');
        }

        function showPrivacyModal(event) {
            if (event) event.preventDefault();
            const privacyModal = document.getElementById('privacyModal');
            const privacyPanel = document.getElementById('privacyPanel');
            if (!privacyModal || !privacyPanel) return;
            privacyModal.classList.remove('hidden');
            setTimeout(function() {
                privacyPanel.focus();
            }, 50);
        }

        function closePrivacyModal() {
            const privacyModal = document.getElementById('privacyModal');
            if (!privacyModal) return;
            privacyModal.classList.add('hidden');
        }

        // Switch active nav underline between Home and About Us
        (function() {
            const navHome = document.getElementById('navLinkHome');
            const navAbout = document.getElementById('navLinkAbout');
            const aboutSection = document.getElementById('about');
            if (!navHome || !navAbout || !aboutSection) return;

            function setActive(activeLink) {
                [navHome, navAbout].forEach((link) => {
                    const isActive = link === activeLink;
                    link.classList.toggle('nav-link-active', isActive);
                    link.classList.toggle('text-white', isActive);
                    link.classList.toggle('text-white/90', !isActive);
                });
            }

            function updateActiveNav() {
                const trigger = 260;
                const aboutTop = aboutSection.getBoundingClientRect().top;
                setActive(aboutTop <= trigger ? navAbout : navHome);
            }

            navHome.addEventListener('click', function() {
                setActive(navHome);
            });
            navAbout.addEventListener('click', function() {
                setActive(navAbout);
            });

            window.addEventListener('scroll', updateActiveNav, { passive: true });
            window.addEventListener('resize', updateActiveNav);
            updateActiveNav();
        })();

        // Handle login form submission with AJAX
        function handleHomeLogin(event) {
            event.preventDefault();
            const form = document.getElementById('homeLoginForm');
            const formData = new FormData(form);
            const errorDiv = document.getElementById('loginError');
            const successDiv = document.getElementById('loginSuccess');
            const submitBtn = document.getElementById('loginSubmitBtn');
            
            // Hide previous messages
            errorDiv.classList.add('hidden');
            successDiv.classList.add('hidden');

            if (isMobileDevice) {
                errorDiv.textContent = 'Login is not available on mobile devices. Please use a desktop/laptop to sign in.';
                errorDiv.classList.remove('hidden');
                return false;
            }
            
            // Show loading state
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Signing in...';
            
            // Submit via fetch to JSON endpoint
            fetch('auth/login_homepage.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Success - redirect to dashboard
                    successDiv.textContent = 'Login successful! Redirecting...';
                    successDiv.classList.remove('hidden');
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 500);
                } else {
                    // Show error message
                    errorDiv.textContent = data.error || 'Invalid school ID or password. Please try again.';
                    errorDiv.classList.remove('hidden');
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            })
            .catch(error => {
                console.error('Login error:', error);
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
            
            return false;
        }

        // Close modal when clicking outside
        document.getElementById('signInModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeSignInModal();
            }
        });
        document.getElementById('termsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeTermsModal();
            }
        });
        document.getElementById('privacyModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePrivacyModal();
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeTermsModal();
                closePrivacyModal();
            }
        });

        const googleLoginLink = document.getElementById('googleLoginLink');
        if (googleLoginLink && isMobileDevice) {
            googleLoginLink.addEventListener('click', function(event) {
                event.preventDefault();
                const errorDiv = document.getElementById('loginError');
                if (!errorDiv) return;
                errorDiv.textContent = 'Login is not available on mobile devices. Please use a desktop/laptop to sign in.';
                errorDiv.classList.remove('hidden');
            });
        }

        // Fade in sections on scroll (with delay, repeatable)
        (function() {
            const sections = document.querySelectorAll('.fade-in-section');
            if (!sections.length || !('IntersectionObserver' in window)) {
                sections.forEach(function(section) {
                    section.classList.add('is-visible');
                });
                return;
            }

            const timers = new WeakMap();
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    const prevTimer = timers.get(entry.target);
                    if (prevTimer) clearTimeout(prevTimer);

                    if (entry.isIntersecting) {
                        const delay = parseInt(entry.target.getAttribute('data-fade-delay') || '180', 10);
                        const timer = setTimeout(function() {
                            entry.target.classList.add('is-visible');
                        }, Number.isNaN(delay) ? 180 : delay);
                        timers.set(entry.target, timer);
                    } else {
                        entry.target.classList.remove('is-visible');
                    }
                });
            }, { threshold: 0.25 });

            sections.forEach(function(section) {
                observer.observe(section);
            });
        })();

        // Check for login errors in URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('error')) {
            const errorDiv = document.getElementById('loginError');
            if (errorDiv) {
                errorDiv.textContent = decodeURIComponent(urlParams.get('error'));
                errorDiv.classList.remove('hidden');
                openSignInModal();
            }
        }
        
        // Check if modal should be opened from URL parameter (e.g., from register page)
        if (urlParams.get('openSignIn') === '1') {
            window.addEventListener('DOMContentLoaded', function() {
                openSignInModal();
            });
        }
        
        // Check for success messages and open sign-in modal
        <?php if ($successMessage): ?>
        window.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                openSignInModal();
            }, 500);
        });
        <?php endif; ?>
    </script>
</body>
</html>
