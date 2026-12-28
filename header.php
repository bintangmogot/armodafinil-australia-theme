<?php ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="overflow-x-hidden">

<head>
    <!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-1SPMRVBFRB"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-1SPMRVBFRB');
</script>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
    <style>
        /* Hide the cart injected by Side Cart plugin into the nav menu to avoid duplicates */
        #desktop-nav .xoo-wsc-cart-trigger, 
        #desktop-nav li.menu-item-cart,
        #mobile-menu .xoo-wsc-cart-trigger,
        #mobile-menu li.menu-item-cart,
        #mobile-menu-drawer .xoo-wsc-cart-trigger,
        #mobile-menu-drawer li.menu-item-cart,
        .menu-item-cart { 
            display: none !important; 
        }
        
        /* Side Cart Button Fix for Mobile - Ultra High Specificity */
        html body .xoo-wsc-cart .xoo-wsc-footer .xoo-wsc-ft-btn-checkout,
        html body .xoo-wsc-cart .xoo-wsc-footer .xoo-wsc-ft-btn-cart,
        html body .xoo-wsc-modal .xoo-wsc-footer .xoo-wsc-ft-btn-checkout,
        html body .xoo-wsc-modal .xoo-wsc-footer .xoo-wsc-ft-btn-cart {
            height: auto !important;
            min-height: 48px !important;
            max-height: none !important;
            white-space: normal !important;
            line-height: normal !important;
            padding: 10px 8px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex-direction: row !important;
            flex-wrap: wrap !important;
            gap: 4px !important;
            text-align: center !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        html body .xoo-wsc-cart .xoo-wsc-footer,
        html body .xoo-wsc-modal .xoo-wsc-footer {
            height: auto !important;
            min-height: fit-content !important;
        }
        html body .xoo-wsc-cart .xoo-wsc-footer .xoo-wsc-ft-btn-checkout *,
        html body .xoo-wsc-cart .xoo-wsc-footer .xoo-wsc-ft-btn-cart *,
        html body .xoo-wsc-modal .xoo-wsc-footer .xoo-wsc-ft-btn-checkout *,
        html body .xoo-wsc-modal .xoo-wsc-footer .xoo-wsc-ft-btn-cart * {
            line-height: normal !important;
            white-space: normal !important;
            margin: 0 !important;
            display: inline-block !important;
        }
        @media (max-width: 768px) {
            html body .xoo-wsc-cart .xoo-wsc-footer .xoo-wsc-ft-btn-checkout,
            html body .xoo-wsc-cart .xoo-wsc-footer .xoo-wsc-ft-btn-cart,
            html body .xoo-wsc-modal .xoo-wsc-footer .xoo-wsc-ft-btn-checkout,
            html body .xoo-wsc-modal .xoo-wsc-footer .xoo-wsc-ft-btn-cart {
                font-size: 13px !important;
                width: 100% !important;
                margin: 0 0 8px 0 !important;
            }
            /* Force buttons to stack vertically on small screens so they don't squish */
            html body .xoo-wsc-cart .xoo-wsc-footer .xoo-wsc-ft-buttons-cont {
                display: flex !important;
                flex-direction: column !important;
                gap: 8px !important;
                width: 100% !important;
            }
        }
    </style>
</head>

<body <?php body_class('antialiased bg-white text-gray-900 overflow-x-hidden'); ?>>
    <?php wp_body_open(); ?>
    <?php
    $header_call_enabled = function_exists('get_field') ? get_field('enable_header_call_button', 'option') : true;
    $header_call_enabled = ($header_call_enabled !== false && $header_call_enabled !== '0' && $header_call_enabled !== 0);

    $header_phone_override = function_exists('get_field') ? trim((string) get_field('header_call_phone', 'option')) : '';
    $header_contact_phone  = $header_phone_override !== '' ? $header_phone_override : armo_get_contact_phone();
    $header_call_label     = function_exists('get_field') ? trim((string) get_field('header_call_label', 'option')) : '';
    $header_call_action    = function_exists('get_field') ? (string) (get_field('header_call_action', 'option') ?: 'tel') : 'tel';
    $header_call_bg        = function_exists('get_field') ? (get_field('header_call_bg_color', 'option') ?: '#00125E') : '#00125E';
    $header_call_text      = function_exists('get_field') ? (get_field('header_call_text_color', 'option') ?: '#ffffff') : '#ffffff';
    $header_call_icon      = function_exists('get_field') ? (get_field('header_call_icon_color', 'option') ?: '#FFD000') : '#FFD000';

    $header_call_url    = '';
    $header_call_target = '';
    if ($header_call_action === 'whatsapp') {
        $digits = armo_phone_digits($header_contact_phone);
        $header_call_url = $digits ? 'https://wa.me/' . $digits : '';
        $header_call_target = ' target="_blank" rel="noopener noreferrer"';
    } elseif ($header_call_action === 'custom') {
        $custom_url = function_exists('get_field') ? trim((string) get_field('header_call_custom_url', 'option')) : '';
        $header_call_url = $custom_url !== '' ? $custom_url : armo_get_phone_tel_url($header_contact_phone);
    } else {
        $header_call_url = armo_get_phone_tel_url($header_contact_phone);
    }
    $header_call_show = $header_call_enabled && $header_contact_phone !== '' && $header_call_url !== '';
    ?>

    <?php
    $has_announcement  = get_field('enable_announcement_bar', 'option');
    $announcement_text = trim((string) get_field('announcement_text', 'option'));
    ?>

    <?php if ($has_announcement !== false && $has_announcement !== '0' && $announcement_text !== ''): ?>
    <!-- Top Announcement Bar (Rebuilt from Zero) -->
    <div class="w-full relative z-50 flex items-center justify-center px-4 py-2 sm:py-2.5" data-aos="fade-down" style="background-color: <?php echo esc_attr(get_field('announcement_bg_color', 'option') ?: '#ff0000'); ?>; color: <?php echo esc_attr(get_field('announcement_text_color', 'option') ?: '#ffffff'); ?>;">
        <div class="w-full max-w-7xl mx-auto text-center text-[13px] sm:text-[15px] font-semibold tracking-wide leading-snug px-2">
            <?php echo wp_kses_post($announcement_text); ?>
        </div>
    </div>
    <?php endif; ?>

    <?php $has_feature_bar = get_field('enable_feature_bar', 'option'); ?>
    <?php if ($has_feature_bar !== false && $has_feature_bar !== '0'): ?>
    <!-- Top Feature Bar -->
    <div class="w-full relative z-40 flex bg-gradient-review" data-aos="fade-down" data-aos-delay="100" style="color: <?php echo esc_attr(get_field('feature_bar_text_color', 'option') ?: '#ffffff'); ?>;">
        <div class="w-full px-4 sm:px-6 lg:px-[72px] py-2.5 grid grid-cols-2 place-items-start sm:flex sm:flex-wrap sm:items-center sm:justify-center gap-y-2 gap-x-2 sm:gap-4">
            <?php 
            $feature_items = get_field('feature_bar_items', 'option');
            if ($feature_items): 
                foreach ($feature_items as $item): 
            ?>
                <div class="flex items-center gap-2 sm:gap-4 text-[12px] sm:text-[15px] font-medium tracking-wide">
                    <?php if (!empty($item['icon'])): ?>
                        <?php if (strpos($item['icon'], '<svg') !== false): ?>
                            <?php echo $item['icon']; ?>
                        <?php else: ?>
                            <img src="<?php echo esc_url($item['icon']); ?>" alt="" class="w-5 h-5 sm:w-6 sm:h-6 object-contain shrink-0" />
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php echo esc_html($item['text']); ?>
                </div>
            <?php 
                endforeach; 
            else: 
            ?>
                <!-- Default placeholders if repeater is empty -->
                <div class="flex items-center gap-2 sm:gap-2.5 text-[12px] sm:text-[15px] font-medium tracking-wide">
                    <!-- Fast Truck Icon -->
                    <svg class="w-5 h-5 sm:w-6 sm:h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 18.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM18 18.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 18.5H3V7h10v11.5h-1M13 7h4l3 4v7.5h-2M1 11h3M2 14h2M1 8h3"></path>
                    </svg>
                    7-10 Day Delivery
                </div>
                <div class="flex items-center gap-2 sm:gap-2.5 text-[12px] sm:text-[15px] font-medium tracking-wide">
                    <!-- Hero/Customer Icon -->
                    <svg class="w-5 h-5 sm:w-6 sm:h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a3 3 0 100-6 3 3 0 000 6z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 3-2.5 5.5-5.5 5.5h-4c-3 0-5.5-2.5-5.5-5.5V9l7-2 7 2v1.5z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 16.5v5l3-2 3 2v-5"></path>
                        <circle cx="16" cy="6" r="3" fill="currentColor" stroke="none"></circle>
                        <path d="M16 4.5l.5 1 1.2.2-.8.8.2 1.2-1-.5-1 .5.2-1.2-.8-.8 1.2-.2z" fill="#fff"></path>
                    </svg>
                    5,000+ Australian Customers
                </div>
                <div class="flex items-center gap-2 sm:gap-2.5 text-[12px] sm:text-[15px] font-medium tracking-wide">
                    <!-- Thumbs up -->
                    <svg class="w-5 h-5 sm:w-6 sm:h-6 shrink-0" fill="currentColor" viewBox="0 0 512 512">
                        <path d="M313.4 32.9c26 5.2 42.9 30.5 37.7 56.5l-2.3 11.4c-5.3 26.7-15.1 52.1-28.8 75.2H464c26.5 0 48 21.5 48 48c0 18.5-10.5 34.6-25.9 42.6C497 275.4 504 288.9 504 304c0 23.4-16.8 42.9-38.9 47.1c4.4 7.3 6.9 15.8 6.9 24.9c0 21.3-13.9 39.4-33.1 45.6c.7 3.3 1.1 6.8 1.1 10.4c0 26.5-21.5 48-48 48H294.5c-19 0-37.5-5.6-53.3-16.1l-38.5-25.7C176 420.4 160 390.1 160 358.3V320 272 247.1c0-29.2 13.3-56.7 36-75l7.4-5.9c26.5-21.2 44.6-51 51.2-84.2l2.3-11.4c5.2-26 30.5-42.9 56.5-37.7zM32 192H96c17.7 0 32 14.3 32 32V448c0 17.7-14.3 32-32 32H32c-17.7 0-32-14.3-32-32V224c0-17.7 14.3-32 32-32z"/>
                    </svg>
                    Genuine Brands
                </div>
                <div class="flex items-center gap-2 sm:gap-2.5 text-[12px] sm:text-[15px] font-medium tracking-wide">
                    <!-- Solid Star -->
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                        <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z" clip-rule="evenodd"></path>
                    </svg>
                    24/7 Customer Support
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Sticky Header (Waklert-style navbar & mega-dropdown in Armodafinil Australia brand palette) -->
    <header id="site-header" class="sticky top-0 z-[9990] w-full border-b-2 border-solid border-[#b9cee8]/80 bg-white/95 backdrop-blur-md shadow-sm transition-all">
        <div class="w-full max-w-7xl mx-auto px-5 sm:px-8 lg:px-[72px] relative flex h-[68px] sm:h-[74px] items-center justify-between gap-3">

            <!-- Left: Mobile Menu Toggle + Logo -->
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <button type="button" id="mobile-menu-open" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-menu-drawer" class="lg:hidden inline-flex items-center justify-center rounded-xl p-2 text-[#00125E] bg-[#EAF2FF] border-2 border-solid border-[#b9cee8] hover:bg-[#E1EDFF] hover:border-[#00125E] transition-all shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <div class="flex-shrink-0 transition-transform duration-200 hover:scale-[1.02]">
                    <?php if (has_custom_logo()): ?>
                        <div class="[&_img]:h-10 sm:[&_img]:h-12 lg:[&_img]:h-14 [&_img]:w-auto [&_img]:max-w-[165px] sm:[&_img]:max-w-[220px] [&_img]:object-contain">
                            <?php the_custom_logo(); ?>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo esc_url(home_url('/')); ?>"
                            class="text-base sm:text-lg lg:text-xl font-extrabold text-[#00125E] no-underline hover:text-[#073980] whitespace-nowrap">
                            <?php bloginfo('name'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Center: Desktop Nav -->
            <nav id="desktop-nav" class="hidden items-center gap-1 lg:flex lg:flex-1 lg:justify-center desktop-nav [&_a]:whitespace-nowrap" aria-label="Primary navigation">
                <?php
                wp_nav_menu(array(
                    'theme_location' => 'primary',
                    'container'      => false,
                    'menu_class'     => 'flex items-center gap-1.5 font-semibold text-slate-700 m-0 p-0 list-none',
                    'fallback_cb'    => false,
                    'depth'          => 2,
                    'walker'         => class_exists('Armo_Desktop_Nav_Walker') ? new Armo_Desktop_Nav_Walker() : '',
                ));
                ?>
            </nav>

            <!-- Right: Call CTA + Cart -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <?php if ($header_call_show): ?>
                <!-- Desktop Call CTA -->
                <a href="<?php echo esc_attr($header_call_url); ?>"<?php echo $header_call_target; ?> class="hidden lg:inline-flex items-center gap-2 hover:opacity-90 transition-all px-3.5 py-1.5 rounded-full shadow-sm no-underline shrink-0 whitespace-nowrap" style="background-color: <?php echo esc_attr($header_call_bg); ?>; color: <?php echo esc_attr($header_call_text); ?>;" aria-label="Call <?php echo esc_attr($header_contact_phone); ?>">
                    <span class="w-7 h-7 rounded-full bg-white/15 flex items-center justify-center flex-shrink-0">
                        <svg class="w-3.5 h-3.5" style="color: <?php echo esc_attr($header_call_icon); ?>;" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z" />
                        </svg>
                    </span>
                    <span class="text-[14px] font-extrabold leading-none tracking-tight" style="color: <?php echo esc_attr($header_call_text); ?>;"><?php echo esc_html($header_call_label !== '' ? $header_call_label . ' ' . $header_contact_phone : $header_contact_phone); ?></span>
                </a>

                <!-- Mobile Call CTA -->
                <a href="<?php echo esc_attr($header_call_url); ?>"<?php echo $header_call_target; ?> class="lg:hidden inline-flex items-center gap-1 hover:opacity-90 transition-opacity px-2.5 py-1.5 rounded-full shadow-sm text-[11px] font-bold whitespace-nowrap no-underline shrink-0" style="background-color: <?php echo esc_attr($header_call_bg); ?>; color: <?php echo esc_attr($header_call_text); ?>;" aria-label="Call <?php echo esc_attr($header_contact_phone); ?>">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" style="color: <?php echo esc_attr($header_call_icon); ?>;" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z" />
                    </svg>
                    <span style="color: <?php echo esc_attr($header_call_text); ?>;"><?php echo esc_html($header_contact_phone); ?></span>
                </a>
                <?php endif; ?>

                <?php if (class_exists('WooCommerce')): ?>
                    <!-- Side Cart Trigger (Desktop & Mobile) -->
                    <div class="flex items-center shrink-0">
                        <?php 
                        if (shortcode_exists('xoo_wsc_cart')) {
                            echo do_shortcode('[xoo_wsc_cart]');
                        } else {
                            ?>
                            <a href="#" class="xoo-wsc-cart-trigger text-[#00125E] hover:text-[#073980] transition-colors relative flex items-center p-1.5" aria-label="Cart">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                                </svg>
                                <?php $count = WC()->cart->get_cart_contents_count();
                                if ($count > 0): ?>
                                    <span class="xoo-wsc-items-count absolute -top-1 -right-1 bg-red-600 text-white text-[11px] w-5 h-5 rounded-full flex items-center justify-center font-bold"><?php echo $count; ?></span>
                                <?php endif; ?>
                            </a>
                            <?php
                        }
                        ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Mobile Nav Overlay (Outside <header> to avoid backdrop-blur containing-block clipping) -->
    <div id="mobile-menu-overlay" class="fixed inset-0 z-[99998] hidden bg-slate-900/60 backdrop-blur-sm lg:hidden transition-opacity" aria-hidden="true"></div>

    <!-- Mobile Nav Drawer (Waklert-style left slide-out drawer) -->
    <div id="mobile-menu-drawer" class="fixed inset-y-0 left-0 z-[99999] w-[88%] max-w-sm h-screen h-[100dvh] transform overflow-y-auto bg-gradient-to-b from-[#f8fafc] via-[#f0f6ff] to-[#eaf2ff] transition-transform duration-300 ease-in-out lg:hidden -translate-x-full shadow-2xl flex flex-col justify-between" aria-hidden="true">
        <div class="shrink-0">
            <div class="flex h-[68px] items-center justify-between border-b-2 border-solid border-[#b9cee8]/80 bg-white/95 px-5 backdrop-blur">
                <div class="min-w-0">
                    <?php if (has_custom_logo()): ?>
                        <div class="[&_img]:h-10 [&_img]:w-auto [&_img]:max-w-[200px] [&_img]:object-contain">
                            <?php the_custom_logo(); ?>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo esc_url(home_url('/')); ?>" class="text-base font-extrabold text-[#00125E] no-underline">
                            <?php bloginfo('name'); ?>
                        </a>
                    <?php endif; ?>
                </div>
                <button type="button" id="mobile-menu-close" aria-label="Close menu" class="rounded-xl p-2 text-[#00125E] bg-[#EAF2FF] border border-solid border-[#b9cee8] hover:bg-[#E1EDFF] transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex flex-col border-b-2 border-solid border-[#b9cee8]/70 py-3 px-4 mobile-nav" aria-label="Mobile navigation">
                <?php
                $mobile_walker = class_exists('Armo_Mobile_Nav_Walker') ? new Armo_Mobile_Nav_Walker() : '';
                wp_nav_menu(array(
                    'theme_location' => 'mobile',
                    'container'      => false,
                    'menu_class'     => 'flex flex-col divide-y divide-solid divide-[#b9cee8]/60 m-0 p-0 list-none',
                    'depth'          => 2,
                    'walker'         => $mobile_walker,
                    'fallback_cb'    => function () use ($mobile_walker) {
                        wp_nav_menu(array(
                            'theme_location' => 'primary',
                            'container'      => false,
                            'menu_class'     => 'flex flex-col divide-y divide-solid divide-[#b9cee8]/60 m-0 p-0 list-none',
                            'depth'          => 2,
                            'fallback_cb'    => false,
                            'walker'         => $mobile_walker,
                        ));
                    },
                ));
                ?>
            </nav>
        </div>
    </div>


    <div id="page" class="min-h-screen flex flex-col min-w-0 overflow-hidden">
        <main id="main-content" class="flex-grow min-w-0 w-full">
