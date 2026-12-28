<?php
/**
 * ── 301 Redirects (Raw PHP — runs BEFORE WordPress) ──
 * This must stay at the very top of functions.php.
 * Add old-to-new URL mappings in the array below.
 */
$_armo_redirects = array(
    '/shop-page' => '/shop',
    // Add more redirects here:
    // '/old-url' => '/new-url',
);
if (!empty($_SERVER['REQUEST_URI'])) {
    $_armo_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $_armo_path = '/' . trim(strtolower($_armo_path), '/');
    foreach ($_armo_redirects as $_armo_old => $_armo_new) {
        $_armo_old_n = '/' . trim(strtolower($_armo_old), '/');
        if ($_armo_path === $_armo_old_n || strpos($_armo_path, $_armo_old_n . '/') === 0) {
            $_armo_dest = str_replace($_armo_old_n, $_armo_new, $_armo_path);
            header('Location: ' . $_armo_dest, true, 301);
            exit;
        }
    }
}
unset($_armo_redirects, $_armo_path, $_armo_old, $_armo_new, $_armo_old_n, $_armo_dest);

/**
 * Armodafinil Australia — Theme Functions
 *
 * =====================================================================
 * 🔰 PHP GUIDE:
 * =====================================================================
 * This is the "brain" of your WordPress theme.
 * It runs automatically when WordPress loads your theme.
 *
 * Think of it like your JavaScript entry point — it sets everything up.
 * We keep it clean by putting the actual code in separate files
 * inside the inc/ folder and using require_once to include them.
 *
 * require_once = "load this file, but only once (don't duplicate)"
 * get_stylesheet_directory() = the absolute path to YOUR theme folder
 * =====================================================================
 *
 * @package Armodafinil_Australia
 * @since   2.0.0
 */

// Define constants for easy reference
define('ARMO_THEME_VERSION', '2.0.0');
define('ARMO_THEME_DIR', get_stylesheet_directory());
define('ARMO_THEME_URI', get_stylesheet_directory_uri());

/**
 * The contact phone is the Direct Helpline in Theme Settings > Footer > Contact Info.
 * It is the only source: an empty field means no phone is shown anywhere (header, footer, contact page,
 * product pages). There is no default and no fallback to a file.
 */
function armo_get_contact_phone()
{
    $phone = function_exists('get_field') ? get_field('footer_direct_helpline', 'option') : '';

    return is_string($phone) ? trim($phone) : '';
}

/** Return the configured contact phone as digits suitable for WhatsApp. */
function armo_phone_digits($phone)
{
    $digits = preg_replace('/\D+/', '', (string) $phone);

    if (strpos($digits, '0') === 0) {
        return '61' . substr($digits, 1);
    }

    return $digits;
}

function armo_get_contact_phone_digits()
{
    return armo_phone_digits(armo_get_contact_phone());
}

function armo_get_contact_whatsapp_url()
{
    $digits = armo_get_contact_phone_digits();
    return $digits ? 'https://wa.me/' . $digits : '';
}

function armo_get_contact_tel_url()
{
    $digits = armo_get_contact_phone_digits();
    return $digits ? 'tel:+' . $digits : '';
}

function armo_get_phone_tel_url($phone)
{
    $digits = armo_phone_digits($phone);
    return $digits ? 'tel:+' . $digits : '';
}


/**
 * Helper function to sanitize content, automatically fix email links (ensuring mailto: prefix),
 * and automatically replace the ✅ emoji with our custom premium yellow checkmark icon.
 */
function armo_content($content)
{
    if (!$content)
        return '';

    // Fix existing <a> tags where href is just an email address (e.g. href="orders@armodafinilaustralia.com.au")
    $content = preg_replace(
        '/href=(["\'])\s*(?!(?:mailto:|https?:\/\/|\/|#|\?|tel:))([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})\s*\1/i',
        'href="mailto:$2"',
        $content
    );

    // Auto-link any plain-text emails if WordPress make_clickable is available
    if (function_exists('make_clickable')) {
        $content = make_clickable($content);
    }

    // Removed wp_kses_post because it strips <style> tags injected by form plugins like WPForms
    return str_replace('✅', '<span class="armo-yellow-tick"></span>', $content);
}

/*
 * ── One-time fix: tell WordPress this is a standalone theme ──
 * When we removed "Template: astra" from style.css, WordPress still had
 * the old value cached in the database. This auto-corrects it once.
 */
if (get_option('template') !== get_option('stylesheet')) {
    update_option('template', get_option('stylesheet'));
}

/*
 * ── Load Theme Setup ──
 * Registers: menus, theme supports, image sizes, widget areas
 * File: inc/theme-setup.php
 */
require_once ARMO_THEME_DIR . '/inc/theme-setup.php';
require_once ARMO_THEME_DIR . '/inc/nav-walkers.php';

/*
 * ── Load Asset Enqueuing ──
 * Registers: CSS and JS files
 * File: inc/enqueue.php
 */
require_once ARMO_THEME_DIR . '/inc/enqueue.php';

/*
 * ── Load WooCommerce Support ──
 * Registers: WooCommerce compatibility, custom wrappers
 * File: inc/woocommerce.php
 */
if (class_exists('WooCommerce')) {
    require_once ARMO_THEME_DIR . '/inc/woocommerce.php';
    require_once ARMO_THEME_DIR . '/inc/checkout-medical.php';
    require_once get_template_directory() . '/inc/shipping-label.php';
}

/*
 * ── Load Theme Options (ACF Options Page) ──
 * Registers: Options page in WP Admin for editable footer, contact info, etc.
 * File: inc/theme-options.php
 */
require_once ARMO_THEME_DIR . '/inc/theme-options.php';

/*
 * ── Load Custom Shortcodes ──
 * Registers: [armo_button] and [armo_info]
 * File: inc/shortcodes.php
 */
require_once ARMO_THEME_DIR . '/inc/shortcodes.php';

/*
 * ── Fix: Make ACF "Modules" field group show on ALL page templates & products ──
 * The ACF field group was set to only show on "Default Template".
 * This overrides that rule so modules appear no matter which
 * page template you select in the editor, AND on WooCommerce products.
 *
 * 🔰 How this works:
 * ACF checks "location rules" to decide if a field group should appear.
 * This filter intercepts that check and says "yes, show it" for any page or product.
 */
function armo_acf_modules_on_all_pages($match, $rule, $screen, $field_group)
{
    // Show on all page templates (regardless of template selected)
    if ($rule['param'] === 'page_template' && isset($screen['post_type']) && $screen['post_type'] === 'page') {
        return true;
    }
    // Also show on WooCommerce product pages so ACF modules work on products
    if ($rule['param'] === 'page_template' && isset($screen['post_type']) && $screen['post_type'] === 'product') {
        return true;
    }
    return $match;
}
add_filter('acf/location/match_rule', 'armo_acf_modules_on_all_pages', 10, 4);

/**
 * Dynamically register the Hero Section (Split Fields) layout inside the ACF Modules flexible content field.
 */
function armo_add_hero_section_layout_to_modules($field)
{
    // Ensure Hero Section (Split Fields) layout has all its sub-fields
    if (isset($field['layouts'])) {
        foreach ($field['layouts'] as &$layout) {
            if (isset($layout['name']) && $layout['name'] === 'hero_section') {
                // Force inject the sub-fields so they never disappear
                $layout['sub_fields'] = array(
                    array(
                        'key' => 'field_hero_section_image',
                        'label' => 'Background Image',
                        'name' => 'image',
                        'type' => 'image',
                        'return_format' => 'url',
                        'wrapper' => array('width' => '50'),
                    ),
                    array(
                        'key' => 'field_hero_section_title',
                        'label' => 'Title',
                        'name' => 'title',
                        'type' => 'text',
                        'wrapper' => array('width' => '50'),
                        'default_value' => 'Armodafinil Australia',
                    ),
                    array(
                        'key' => 'field_hero_section_subtitle',
                        'label' => 'Subtitle',
                        'name' => 'subtitle',
                        'type' => 'text',
                        'wrapper' => array('width' => '50'),
                        'default_value' => 'Trusted Armodafinil Supplier with Fast Australia-Wide Delivery',
                    ),
                    array(
                        'key' => 'field_hero_section_tagline',
                        'label' => 'Yellow Tagline',
                        'name' => 'tagline',
                        'type' => 'text',
                        'wrapper' => array('width' => '50'),
                        'default_value' => 'Wake up sharper, stay focused longer',
                    ),
                    array(
                        'key' => 'field_hero_section_features',
                        'label' => 'Features List',
                        'name' => 'features',
                        'type' => 'repeater',
                        'layout' => 'table',
                        'button_label' => 'Add Feature',
                        'sub_fields' => array(
                            array(
                                'key' => 'field_hero_section_feature_text',
                                'label' => 'Feature Text',
                                'name' => 'feature_text',
                                'type' => 'text',
                                'required' => 1,
                            )
                        ),
                    ),
                    array(
                        'key' => 'field_hero_section_button_text',
                        'label' => 'Button Text',
                        'name' => 'button_text',
                        'type' => 'text',
                        'wrapper' => array('width' => '50'),
                        'default_value' => 'Shop Armodafinil Now',
                    ),
                    array(
                        'key' => 'field_hero_section_button_link',
                        'label' => 'Button Link (URL)',
                        'name' => 'button_link',
                        'type' => 'page_link',
                        'wrapper' => array('width' => '50'),
                        'default_value' => '',
                    ),
                );
                return $field;
            }
        }
    }

    // Register Hero Section (Split Fields) layout
    $field['layouts']['layout_hero_section_layout'] = array(
        'key' => 'layout_hero_section_layout',
        'name' => 'hero_section',
        'label' => 'Hero Section (Split Fields)',
        'display' => 'block',
        'sub_fields' => array(
            array(
                'key' => 'field_hero_section_image',
                'label' => 'Background Image',
                'name' => 'image',
                'type' => 'image',
                'return_format' => 'url',
                'wrapper' => array('width' => '50'),
            ),
            array(
                'key' => 'field_hero_section_title',
                'label' => 'Title',
                'name' => 'title',
                'type' => 'text',
                'wrapper' => array('width' => '50'),
                'default_value' => 'Armodafinil Australia',
            ),
            array(
                'key' => 'field_hero_section_subtitle',
                'label' => 'Subtitle',
                'name' => 'subtitle',
                'type' => 'text',
                'wrapper' => array('width' => '50'),
                'default_value' => 'Trusted Armodafinil Supplier with Fast Australia-Wide Delivery',
            ),
            array(
                'key' => 'field_hero_section_tagline',
                'label' => 'Yellow Tagline',
                'name' => 'tagline',
                'type' => 'text',
                'wrapper' => array('width' => '50'),
                'default_value' => 'Wake up sharper, stay focused longer',
            ),
            array(
                'key' => 'field_hero_section_features',
                'label' => 'Features List',
                'name' => 'features',
                'type' => 'repeater',
                'layout' => 'table',
                'button_label' => 'Add Feature',
                'sub_fields' => array(
                    array(
                        'key' => 'field_hero_section_feature_text',
                        'label' => 'Feature Text',
                        'name' => 'feature_text',
                        'type' => 'text',
                        'required' => 1,
                    )
                ),
            ),
            array(
                'key' => 'field_hero_section_button_text',
                'label' => 'Button Text',
                'name' => 'button_text',
                'type' => 'text',
                'wrapper' => array('width' => '50'),
                'default_value' => 'Shop Armodafinil Now',
            ),
            array(
                'key' => 'field_hero_section_button_link',
                'label' => 'Button Link (URL)',
                'name' => 'button_link',
                'type' => 'page_link',
                'wrapper' => array('width' => '50'),
                'default_value' => '',
            ),
        ),
    );

    return $field;
}
add_filter('acf/load_field/name=modules', 'armo_add_hero_section_layout_to_modules');

/**
 * Dynamically register the Reviews Carousel layout inside the ACF Modules flexible content field.
 */
function armo_add_reviews_carousel_layout_to_modules($field)
{
    if (isset($field['layouts'])) {
        foreach ($field['layouts'] as &$layout) {
            if (isset($layout['name']) && $layout['name'] === 'reviews_carousel') {
                $layout['sub_fields'] = array(
                    array(
                        'key' => 'field_reviews_carousel_heading',
                        'label' => 'Heading',
                        'name' => 'heading',
                        'type' => 'text',
                        'default_value' => 'What Our Customers Say',
                    ),
                );
                return $field;
            }
        }
    }

    $field['layouts']['layout_reviews_carousel_layout'] = array(
        'key' => 'layout_reviews_carousel_layout',
        'name' => 'reviews_carousel',
        'label' => 'Reviews Carousel',
        'display' => 'block',
        'sub_fields' => array(
            array(
                'key' => 'field_reviews_carousel_heading',
                'label' => 'Heading',
                'name' => 'heading',
                'type' => 'text',
                'default_value' => 'What Our Customers Say',
            ),
        ),
    );

    return $field;
}
add_filter('acf/load_field/name=modules', 'armo_add_reviews_carousel_layout_to_modules');

/**
 * Ensure the Reviews Carousel Grid layout exists in the ACF Modules flexible content field
 * without overwriting its database-stored sub_fields.
 */
function armo_add_reviews_carousel_grid_layout_to_modules($field)
{
    if (isset($field['layouts']) && is_array($field['layouts'])) {
        foreach ($field['layouts'] as &$layout) {
            if (isset($layout['name']) && $layout['name'] === 'reviews_carousel_grid') {
                if (empty($layout['sub_fields'])) {
                    $layout['sub_fields'] = array(
                        array(
                            'key' => 'field_reviews_carousel_grid_heading',
                            'label' => 'Heading',
                            'name' => 'heading',
                            'type' => 'text',
                            'default_value' => 'Trusted by Everyday Australians',
                        ),
                    );
                }
                return $field;
            }
        }
        unset($layout);
    }

    $field['layouts']['layout_reviews_carousel_grid_layout'] = array(
        'key' => 'layout_reviews_carousel_grid_layout',
        'name' => 'reviews_carousel_grid',
        'label' => 'Reviews Carousel Grid (3 Col)',
        'display' => 'block',
        'sub_fields' => array(
            array(
                'key' => 'field_reviews_carousel_grid_heading',
                'label' => 'Heading',
                'name' => 'heading',
                'type' => 'text',
                'default_value' => 'Trusted by Everyday Australians',
            ),
        ),
    );

    return $field;
}
add_filter('acf/load_field/name=modules', 'armo_add_reviews_carousel_grid_layout_to_modules');

/**
 * One-time safe DB registration of sub-fields on Reviews Carousel Grid (pickable reviews + built-in CTA button)
 * and Featured Blog (pickable blog posts). Uses real ACF DB fields via acf_update_field() so existing DB fields
 * are never shadowed or touched.
 */
add_action('admin_init', function () {
    if (get_option('armo_rev_blog_pickers_v1') === '1') {
        return;
    }
    if (!function_exists('acf_get_field') || !function_exists('acf_update_field')) {
        return;
    }

    $modules = acf_get_field('modules');
    if (empty($modules['ID']) || empty($modules['layouts']) || !is_array($modules['layouts'])) {
        return;
    }

    $parent_id = (int) $modules['ID'];
    $rev_layout_key = '';
    $blog_layout_key = '';
    foreach ($modules['layouts'] as $lkey => $layout) {
        if (($layout['name'] ?? '') === 'reviews_carousel_grid') {
            $rev_layout_key = $lkey;
        }
        if (($layout['name'] ?? '') === 'featured_blog') {
            $blog_layout_key = $lkey;
        }
    }

    $to_add = array();
    if ($rev_layout_key !== '') {
        $to_add[] = array(
            'key' => 'field_reviews_carousel_grid_heading',
            'label' => 'Heading',
            'name' => 'heading',
            'type' => 'text',
            'default_value' => 'Trusted by Everyday Australians',
            'parent' => $parent_id,
            'parent_layout' => $rev_layout_key,
            'menu_order' => 0,
        );
        $to_add[] = array(
            'key' => 'field_reviews_carousel_grid_selected_reviews',
            'label' => 'Select Reviews (Optional)',
            'name' => 'selected_reviews',
            'type' => 'relationship',
            'post_type' => array('reviews'),
            'filters' => array('search'),
            'elements' => array(),
            'return_format' => 'id',
            'instructions' => 'Pick specific reviews in the exact order you want. Leave empty to show the latest 12 general reviews automatically.',
            'parent' => $parent_id,
            'parent_layout' => $rev_layout_key,
            'menu_order' => 1,
        );
        $to_add[] = array(
            'key' => 'field_reviews_carousel_grid_button_text',
            'label' => 'Button Text (Optional)',
            'name' => 'button_text',
            'type' => 'text',
            'placeholder' => 'Read genuine Aussie reviews',
            'instructions' => 'Shown directly below the carousel (no separate CTA button module needed). Leave empty to hide.',
            'wrapper' => array('width' => '50'),
            'parent' => $parent_id,
            'parent_layout' => $rev_layout_key,
            'menu_order' => 2,
        );
        $to_add[] = array(
            'key' => 'field_reviews_carousel_grid_button_link',
            'label' => 'Button Link',
            'name' => 'button_link',
            'type' => 'text',
            'placeholder' => '/reviews/',
            'wrapper' => array('width' => '50'),
            'parent' => $parent_id,
            'parent_layout' => $rev_layout_key,
            'menu_order' => 3,
        );
    }

    if ($blog_layout_key !== '') {
        $to_add[] = array(
            'key' => 'field_featured_blog_selected_posts',
            'label' => 'Select Blog Posts (Optional)',
            'name' => 'selected_posts',
            'type' => 'relationship',
            'post_type' => array('post'),
            'post_status' => array('publish'),
            'filters' => array('search'),
            'elements' => array('featured_image'),
            'return_format' => 'id',
            'instructions' => 'Pick specific published blog posts to display in this order (if fewer than 3 published posts are selected, remaining slots automatically fill with the latest published posts). Leave empty to show the latest 3 posts automatically.',
            'parent' => $parent_id,
            'parent_layout' => $blog_layout_key,
            'menu_order' => 10,
        );
    }

    foreach ($to_add as $sf) {
        if (!acf_get_field($sf['key'])) {
            acf_update_field($sf);
        }
    }

    update_option('armo_rev_blog_pickers_v1', '1');
}, 30);

/**
 * Restrict the Featured Blog relationship picker to published posts so editors
 * cannot accidentally pick draft/scheduled posts that disappear on the frontend.
 */
add_filter('acf/load_field/key=field_featured_blog_selected_posts', function ($field) {
    $field['post_status']  = array('publish');
    $field['instructions'] = 'Pick specific published blog posts to display in this order (if fewer than 3 published posts are selected, remaining slots automatically fill with the latest published posts). Leave empty to show the latest 3 posts automatically.';
    return $field;
});

add_filter('acf/fields/relationship/query/key=field_featured_blog_selected_posts', function ($args) {
    $args['post_status'] = array('publish');
    return $args;
});

/**
 * Dynamically register the Review Page layout inside the ACF Modules flexible content field.
 */
function armo_add_review_page_layout_to_modules($field)
{
    if (isset($field['layouts'])) {
        foreach ($field['layouts'] as &$layout) {
            if (isset($layout['name']) && $layout['name'] === 'review_page') {
                $layout['sub_fields'] = array(
                    array(
                        'key' => 'field_review_page_heading',
                        'label' => 'Heading',
                        'name' => 'heading',
                        'type' => 'text',
                        'default_value' => 'Customer Reviews',
                    ),
                );
                return $field;
            }
        }
    }

    $field['layouts']['layout_review_page_layout'] = array(
        'key' => 'layout_review_page_layout',
        'name' => 'review_page',
        'label' => 'Review Page',
        'display' => 'block',
        'sub_fields' => array(
            array(
                'key' => 'field_review_page_heading',
                'label' => 'Heading',
                'name' => 'heading',
                'type' => 'text',
                'default_value' => 'Customer Reviews',
            ),
        ),
    );

    return $field;
}
add_filter('acf/load_field/name=modules', 'armo_add_review_page_layout_to_modules');

/**
 * Dynamically register the Review Form layout inside the ACF Modules flexible content field.
 */
function armo_add_review_form_layout_to_modules($field)
{
    if (isset($field['layouts'])) {
        foreach ($field['layouts'] as &$layout) {
            if (isset($layout['name']) && $layout['name'] === 'review_form') {
                $layout['sub_fields'] = array(
                    array(
                        'key' => 'field_review_form_heading',
                        'label' => 'Heading',
                        'name' => 'heading',
                        'type' => 'text',
                        'default_value' => 'Leave us a review 🙏',
                    ),
                );
                return $field;
            }
        }
    }

    $field['layouts']['layout_review_form_layout'] = array(
        'key' => 'layout_review_form_layout',
        'name' => 'review_form',
        'label' => 'Review Form',
        'display' => 'block',
        'sub_fields' => array(
            array(
                'key' => 'field_review_form_heading',
                'label' => 'Heading',
                'name' => 'heading',
                'type' => 'text',
                'default_value' => 'Leave us a review 🙏',
            ),
        ),
    );

    return $field;
}
add_filter('acf/load_field/name=modules', 'armo_add_review_form_layout_to_modules');

/**
 * Dynamically register the Why Choose Us layout inside the ACF Modules flexible content field.
 */
function armo_add_why_choose_us_layout_to_modules($field)
{
    if (isset($field['layouts'])) {
        foreach ($field['layouts'] as &$layout) {
            if (isset($layout['name']) && $layout['name'] === 'why_choose_us') {
                $layout['sub_fields'] = array(
                    array(
                        'key' => 'field_why_choose_us_heading',
                        'label' => 'Heading',
                        'name' => 'heading',
                        'type' => 'text',
                        'default_value' => 'Why Australians Choose Armodafinil 👍',
                    ),
                    array(
                        'key' => 'field_why_choose_us_features',
                        'label' => 'Features List',
                        'name' => 'features',
                        'type' => 'repeater',
                        'layout' => 'block',
                        'button_label' => 'Add Feature',
                        'sub_fields' => array(
                            array(
                                'key' => 'field_why_choose_us_feature_title',
                                'label' => 'Feature Title',
                                'name' => 'title',
                                'type' => 'text',
                                'required' => 1,
                            ),
                            array(
                                'key' => 'field_why_choose_us_feature_content',
                                'label' => 'Feature Description',
                                'name' => 'content',
                                'type' => 'textarea',
                                'rows' => 3,
                                'required' => 1,
                            ),
                        ),
                    ),
                    array(
                        'key' => 'field_why_choose_us_image',
                        'label' => 'Side Image',
                        'name' => 'image',
                        'type' => 'image',
                        'return_format' => 'array',
                    ),
                    array(
                        'key' => 'field_why_choose_us_button_text',
                        'label' => 'Button Text',
                        'name' => 'button_text',
                        'type' => 'text',
                        'default_value' => 'Shop Now',
                    ),
                    array(
                        'key' => 'field_why_choose_us_button_link',
                        'label' => 'Button Link',
                        'name' => 'button_link',
                        'type' => 'page_link',
                        'default_value' => '',
                    ),
                );
                return $field;
            }
        }
    }

    $field['layouts']['layout_why_choose_us_layout'] = array(
        'key' => 'layout_why_choose_us_layout',
        'name' => 'why_choose_us',
        'label' => 'Why Choose Us',
        'display' => 'block',
        'sub_fields' => array(
            array(
                'key' => 'field_why_choose_us_heading',
                'label' => 'Heading',
                'name' => 'heading',
                'type' => 'text',
                'default_value' => 'Why Australians Choose Armodafinil 👍',
            ),
            array(
                'key' => 'field_why_choose_us_features',
                'label' => 'Features List',
                'name' => 'features',
                'type' => 'repeater',
                'layout' => 'block',
                'button_label' => 'Add Feature',
                'sub_fields' => array(
                    array(
                        'key' => 'field_why_choose_us_feature_title',
                        'label' => 'Feature Title',
                        'name' => 'title',
                        'type' => 'text',
                        'required' => 1,
                    ),
                    array(
                        'key' => 'field_why_choose_us_feature_content',
                        'label' => 'Feature Description',
                        'name' => 'content',
                        'type' => 'textarea',
                        'rows' => 3,
                        'required' => 1,
                    ),
                ),
            ),
            array(
                'key' => 'field_why_choose_us_image',
                'label' => 'Side Image',
                'name' => 'image',
                'type' => 'image',
                'return_format' => 'array',
            ),
            array(
                'key' => 'field_why_choose_us_button_text',
                'label' => 'Button Text',
                'name' => 'button_text',
                'type' => 'text',
                'default_value' => 'Shop Now',
            ),
            array(
                'key' => 'field_why_choose_us_button_link',
                'label' => 'Button Link',
                'name' => 'button_link',
                'type' => 'page_link',
                'default_value' => '',
            ),
        ),
    );

    return $field;
}
add_filter('acf/load_field/name=modules', 'armo_add_why_choose_us_layout_to_modules');

/**
 * Dynamically register the Why Buy layout inside the ACF Modules flexible content field.
 */
function armo_add_why_buy_layout_to_modules($field)
{
    if (isset($field['layouts'])) {
        foreach ($field['layouts'] as &$layout) {
            if (isset($layout['name']) && $layout['name'] === 'why_buy') {
                $layout['sub_fields'] = array(
                    array(
                        'key' => 'field_why_buy_heading',
                        'label' => 'Heading',
                        'name' => 'heading',
                        'type' => 'text',
                        'default_value' => 'Why Buy From Armodafinil Australia?',
                    ),
                    array(
                        'key' => 'field_why_buy_intro',
                        'label' => 'Intro Text',
                        'name' => 'intro',
                        'type' => 'wysiwyg',
                        'default_value' => 'Looking to buy Armodafinil online in Australia without the stress?',
                    ),
                    array(
                        'key' => 'field_why_buy_features',
                        'label' => 'Features Grid',
                        'name' => 'features',
                        'type' => 'repeater',
                        'layout' => 'block',
                        'button_label' => 'Add Feature Card',
                        'sub_fields' => array(
                            array(
                                'key' => 'field_why_buy_feature_icon',
                                'label' => 'Icon (Image)',
                                'name' => 'icon',
                                'type' => 'image',
                                'return_format' => 'array',
                            ),
                            array(
                                'key' => 'field_why_buy_feature_title',
                                'label' => 'Title',
                                'name' => 'title',
                                'type' => 'text',
                                'required' => 1,
                            ),
                            array(
                                'key' => 'field_why_buy_feature_content',
                                'label' => 'Description',
                                'name' => 'content',
                                'type' => 'textarea',
                                'rows' => 4,
                                'required' => 1,
                            ),
                        ),
                    ),
                );
                return $field;
            }
        }
    }

    $field['layouts']['layout_why_buy_layout'] = array(
        'key' => 'layout_why_buy_layout',
        'name' => 'why_buy',
        'label' => 'Why Buy From Us',
        'display' => 'block',
        'sub_fields' => array(
            array(
                'key' => 'field_why_buy_heading',
                'label' => 'Heading',
                'name' => 'heading',
                'type' => 'text',
                'default_value' => 'Why Buy From Armodafinil Australia?',
            ),
            array(
                'key' => 'field_why_buy_intro',
                'label' => 'Intro Text',
                'name' => 'intro',
                'type' => 'wysiwyg',
                'default_value' => 'Looking to buy Armodafinil online in Australia without the stress?',
            ),
            array(
                'key' => 'field_why_buy_features',
                'label' => 'Features Grid',
                'name' => 'features',
                'type' => 'repeater',
                'layout' => 'block',
                'button_label' => 'Add Feature Card',
                'sub_fields' => array(
                    array(
                        'key' => 'field_why_buy_feature_icon',
                        'label' => 'Icon (Image)',
                        'name' => 'icon',
                        'type' => 'image',
                        'return_format' => 'array',
                    ),
                    array(
                        'key' => 'field_why_buy_feature_title',
                        'label' => 'Title',
                        'name' => 'title',
                        'type' => 'text',
                        'required' => 1,
                    ),
                    array(
                        'key' => 'field_why_buy_feature_content',
                        'label' => 'Description',
                        'name' => 'content',
                        'type' => 'textarea',
                        'rows' => 4,
                        'required' => 1,
                    ),
                ),
            ),
        ),
    );

    return $field;
}
add_filter('acf/load_field/name=modules', 'armo_add_why_buy_layout_to_modules');



/**
 * Dynamically register the Text Left layout inside the ACF Modules flexible content field.
 */
function armo_add_text_left_layout_to_modules($field)
{
    if (isset($field['layouts'])) {
        foreach ($field['layouts'] as &$layout) {
            if (isset($layout['name']) && $layout['name'] === 'text_left') {
                $layout['sub_fields'] = array(
                    array(
                        'key' => 'field_text_left_sections',
                        'label' => 'Sections',
                        'name' => 'sections',
                        'type' => 'repeater',
                        'layout' => 'block',
                        'button_label' => 'Add Section',
                        'sub_fields' => array(
                            array(
                                'key' => 'field_text_left_content',
                                'label' => 'Content',
                                'name' => 'content',
                                'type' => 'wysiwyg',
                            ),
                        ),
                    ),
                );
                return $field;
            }
        }
    }

    $field['layouts']['layout_text_left_layout'] = array(
        'key' => 'layout_text_left_layout',
        'name' => 'text_left',
        'label' => 'Text - Left Aligned',
        'display' => 'block',
        'sub_fields' => array(
            array(
                'key' => 'field_text_left_sections',
                'label' => 'Sections',
                'name' => 'sections',
                'type' => 'repeater',
                'layout' => 'block',
                'button_label' => 'Add Section',
                'sub_fields' => array(
                    array(
                        'key' => 'field_text_left_content',
                        'label' => 'Content',
                        'name' => 'content',
                        'type' => 'wysiwyg',
                    ),
                ),
            ),
        ),
    );

    return $field;
}
add_filter('acf/load_field/name=modules', 'armo_add_text_left_layout_to_modules');



/**
 * Enable the 'modules' field group on Products
 */
add_filter('acf/get_field_group', function ($group) {
    if ($group['title'] == 'Modular Page Content' || strpos(strtolower($group['title']), 'module') !== false) {
        $group['location'][] = array(
            array(
                'param' => 'post_type',
                'operator' => '==',
                'value' => 'product',
            ),
        );
    }
    return $group;
});

/**
 * Change WooCommerce Add to Cart button text on single product pages
 */
add_filter('woocommerce_product_single_add_to_cart_text', 'armo_custom_add_to_cart_text');
function armo_custom_add_to_cart_text()
{
    return __('Add to cart', 'woocommerce');
}

/**
 * Enable SVG Uploads in Media Library
 */
add_filter('upload_mimes', 'armo_allow_svg_uploads');
function armo_allow_svg_uploads($mimes)
{
    $mimes['svg'] = 'image/svg+xml';
    $mimes['svgz'] = 'image/svg+xml';
    return $mimes;
}

/**
 * Override the variation attribute label on single product pages
 * to show "Select Size/Quantity" instead of the WooCommerce default.
 */
add_filter('woocommerce_attribute_label', 'armo_custom_variation_label', 10, 3);
function armo_custom_variation_label($label, $name, $product)
{
    if (is_product()) {
        return __('Select Size/Quantity', 'woocommerce');
    }
    return $label;
}

/**
 * Hide the WooCommerce default variation price display via CSS
 * (we use our custom Total Price box instead).
 */
add_action('wp_head', 'armo_hide_variation_price_css');
function armo_hide_variation_price_css()
{
    if (is_product()) {
        echo '<style>
            .woocommerce-variation-price { display: none !important; }
            .single_variation .woocommerce-variation-price { display: none !important; }
        </style>';
    }
}

/**
 * Hide the WooCommerce coupon section on the checkout page
 */
remove_action('woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10);


/**
 * Style Shipping Insurance Row
 */
add_action('wp_footer', 'armo_style_shipping_insurance', 99);
function armo_style_shipping_insurance()
{
    if (is_checkout()) {
        ?>
        <script>
            jQuery(document).ready(function ($) {
                var isFormatting = false;
                var observer = null;
                var target = document.getElementById('order_review') || document.querySelector('.woocommerce-checkout-review-order-table') || document.querySelector('form.checkout');

                function formatInsurance() {
                    if (isFormatting) return;
                    isFormatting = true;

                    // Disconnect observer to prevent infinite loops during DOM modification
                    if (observer) {
                        observer.disconnect();
                    }

                    $('.woocommerce-checkout-review-order-table tfoot tr').each(function () {
                        var $tr = $(this);
                        var $th = $tr.find('th');
                        if (($th.length && $th.text().indexOf('Shipping Insurance') !== -1) || $tr.hasClass('shipping-insurance')) {

                            // Reformat the row to exactly match WooCommerce Shipping row
                            if (!$tr.hasClass('armo-insurance-reformatted')) {
                                $tr.addClass('armo-insurance-reformatted');
                                var $td = $tr.find('td');

                                var title = $th.clone().children().remove().end().text().trim() || 'Shipping Insurance';
                                $th.remove();
                                $td.attr('colspan', '2');
                                $td.prepend('<div class="shipping-method-header">' + title + '</div>');

                                var $ul = $('<ul class="woocommerce-shipping-methods"></ul>');

                                // Process labels or wrap bare inputs if needed
                                var $labels = $td.find('label');
                                if ($labels.length === 0) {
                                    $td.find('input[type="radio"]').each(function () {
                                        var $wrapper = jQuery('<label></label>');
                                        $(this).nextUntil('input, br').addBack().wrapAll($wrapper);
                                    });
                                    $labels = $td.find('label');
                                }

                                $labels.each(function () {
                                    var $label = $(this);

                                    // Extract tooltip text and convert into description subtext
                                    var $tooltip = $label.find('.woocommerce-help-tip, a.shipping-insurance-terms, .tooltip-icon, [data-tip]').first();
                                    if (!$tooltip.length) {
                                        $tooltip = $label.next('.woocommerce-help-tip, .tooltip-icon, [data-tip]').first();
                                    }

                                    var tooltipText = '';
                                    if ($tooltip.length) {
                                        tooltipText = $tooltip.attr('data-tip') || $tooltip.attr('title') || $tooltip.attr('aria-label') || $tooltip.data('tip') || '';
                                        $tooltip.removeAttr('data-tip').removeAttr('title').removeAttr('aria-label');
                                        $tooltip.remove();
                                    }

                                    // Fallback for Shipping Insurance description
                                    if (!tooltipText && $label.text().indexOf('Shipping Insurance') !== -1) {
                                        tooltipText = 'Protect your order from loss, damage or customs hold ups';
                                    }

                                    // Wrap label text node(s) in .shipping-title so CSS can cleanly separate title and price
                                    var $input = $label.find('input[type="radio"]');
                                    $label.contents().filter(function () {
                                        return this.nodeType === 3 && this.nodeValue.trim().length > 0;
                                    }).each(function () {
                                        var text = this.nodeValue.replace(':', '').trim();
                                        if (text) {
                                            $(this).replaceWith('<span class="shipping-title">' + text + '</span>');
                                        }
                                    });

                                    // If tooltip/description exists, append as span.description inside label (matches shipment section style)
                                    if (tooltipText && $label.find('.description').length === 0) {
                                        $label.append('<span class="description">' + tooltipText + '</span>');
                                    }

                                    // Move into LI: input outside label, exactly matching WooCommerce shipping methods
                                    var $li = $('<li></li>');
                                    if ($input.length) {
                                        var inputVal = $input.val();
                                        var inputId = $input.attr('id') || ('shipping_insurance_' + (inputVal === '' ? 'none' : inputVal));
                                        $input.attr('id', inputId);
                                        $label.attr('for', inputId);
                                        $li.append($input);
                                        if ($input.is(':checked')) {
                                            $li.addClass('is-checked');
                                        }
                                    }
                                    $li.append($label);
                                    $ul.append($li);
                                });

                                // Allow clicking anywhere on the card to select the radio button
                                $ul.on('click', 'li', function (e) {
                                    if (!$(e.target).is('input') && !$(e.target).closest('label').length) {
                                        var $radio = $(this).find('input[type="radio"]');
                                        if (!$radio.prop('checked')) {
                                            $radio.prop('checked', true).trigger('change');
                                        }
                                    }
                                });

                                // Update checked classes and trigger checkout refresh on radio change
                                $ul.on('change', 'input[type="radio"]', function () {
                                    $ul.find('li').each(function () {
                                        $(this).toggleClass('is-checked', $(this).find('input[type="radio"]').is(':checked'));
                                    });
                                    $(document.body).trigger('update_checkout');
                                });

                                // Clear old contents (except the header we just added)
                                $td.children().not('.shipping-method-header').remove();
                                // Append UL
                                $td.append($ul);
                            }
                        }
                    });

                    // Reconnect observer
                    if (observer && target) {
                        observer.observe(target, { childList: true, subtree: true });
                    }

                    isFormatting = false;
                }

                if (target) {
                    observer = new MutationObserver(function (mutations) {
                        var shouldFormat = false;
                        for (var i = 0; i < mutations.length; i++) {
                            if (mutations[i].addedNodes.length > 0) {
                                shouldFormat = true;
                                break;
                            }
                        }
                        if (shouldFormat) {
                            formatInsurance();
                        }
                    });
                    observer.observe(target, { childList: true, subtree: true });
                }

                formatInsurance();
                $(document.body).on('updated_checkout', formatInsurance);
                $(document).on('updated_checkout', formatInsurance);
                setTimeout(formatInsurance, 300);
                setTimeout(formatInsurance, 1000);
                setTimeout(formatInsurance, 2500);
            });
        </script>
        <?php
    }
}




add_action('wp_ajax_dump_html', function () {
    file_put_contents(get_stylesheet_directory() . '/debug_insurance.html', ['html']);
    wp_die();
});
add_action('wp_ajax_nopriv_dump_html', function () {
    file_put_contents(get_stylesheet_directory() . '/debug_insurance.html', ['html']);
    wp_die();
});


/**
 * Remove categories from WooCommerce product breadcrumbs.
 * Forces breadcrumb to be: Home / Shop / Product Name
 */
add_filter('woocommerce_get_breadcrumb', 'armo_remove_categories_from_product_breadcrumb', 10, 2);
function armo_remove_categories_from_product_breadcrumb($crumbs, $breadcrumb)
{
    if (is_product()) {
        $new_crumbs = array();

        // 1. Always keep Home (first item)
        if (isset($crumbs[0])) {
            $new_crumbs[] = $crumbs[0];
        }

        // 2. Add Shop page manually
        $shop_page_id = wc_get_page_id('shop');
        if ($shop_page_id > 0) {
            $new_crumbs[] = array(get_the_title($shop_page_id), get_permalink($shop_page_id));
        }

        // 3. Always keep the Product Name (last item)
        $last_crumb = end($crumbs);
        if ($last_crumb) {
            $new_crumbs[] = $last_crumb;
        }

        return $new_crumbs;
    }

    return $crumbs;
}

/**
 * Force 301 redirect from /?post_type=product to /shop/ to clean up Google Index
 */
add_action('template_redirect', 'armo_force_shop_redirect_for_seo');
function armo_force_shop_redirect_for_seo()
{
    if (is_shop() && isset($_GET['post_type']) && $_GET['post_type'] === 'product') {
        $shop_url = wc_get_page_permalink('shop');
        if ($shop_url) {
            wp_redirect($shop_url, 301);
            exit;
        }

    }
}

/**
 * ══════════════════════════════════════════════════════════════════════
 * FIX: Product Permalink — Google Indexing Issues
 * ══════════════════════════════════════════════════════════════════════
 *
 * PROBLEM:
 * Products at /shop/waklert-50-mg-australia/ get "Indexing request
 * rejected" in Google Search Console because they share the /shop/
 * prefix with the shop archive page.
 *
 * ROOT CAUSE:
 * The WooCommerce product permalink base uses the same slug as the
 * Shop page ("shop"). WordPress internally resolves /shop/ as the
 * archive, but /shop/product-slug/ can confuse Google's crawler
 * because the shop page returns paginated product listings and
 * Google may see deep /shop/* URLs as soft-404 duplicates.
 *
 * FIX:
 * 1. Ensure product base uses a DIFFERENT slug than the shop page
 *    by using the "Custom Base" option: /shop/%product_cat%/
 *    This creates URLs like: /shop/armodafinil/waklert-50-mg-australia/
 *    which Google can clearly distinguish from the /shop/ archive.
 * 2. One-time rewrite flush to regenerate .htaccess rules
 * 3. Send explicit indexing headers on product pages
 * ══════════════════════════════════════════════════════════════════════
 */

/**
 * WooCommerce Product Permalink Structure
 *
 * Sets product URLs to: /shop/product-slug/
 * Clean, flat structure without category for better SEO.
 */
add_filter('option_woocommerce_permalinks', 'armo_fix_product_permalink_structure');
function armo_fix_product_permalink_structure($permalinks)
{
    if (!is_array($permalinks)) {
        $permalinks = array();
    }
    // Flat product URLs: /shop/product-slug/
    $permalinks['product_base'] = '/shop';
    return $permalinks;
}

/**
 * Send explicit X-Robots-Tag header on single product pages
 * to tell Google: "Yes, index this page."
 */
add_action('template_redirect', 'armo_product_indexing_headers', 5);
function armo_product_indexing_headers()
{
    if (is_product()) {
        header('X-Robots-Tag: index, follow', true);
    }
}

/**
 * One-time rewrite rules flush after permalink structure change.
 * This regenerates .htaccess so the new flat product URLs work.
 * The flag is stored in options so it only runs once.
 */
add_action('init', 'armo_flush_rewrite_rules_once');
function armo_flush_rewrite_rules_once()
{
    if (get_option('armo_permalinks_flushed_v5') !== 'yes') {
        flush_rewrite_rules();
        update_option('armo_permalinks_flushed_v5', 'yes');
    }
}

/**
 * 301 Redirect: Old category-based product URLs → new flat URLs
 *
 * Redirects /shop/shop-armodafinil/product-slug/ → /shop/product-slug/
 * This preserves SEO link equity from any indexed or bookmarked old URLs.
 */
add_action('template_redirect', 'armo_redirect_old_category_product_urls', 1);
function armo_redirect_old_category_product_urls()
{
    // Only run on 404s (old URLs will 404 since the structure changed)
    if (!is_404()) {
        return;
    }

    $request_uri = trim($_SERVER['REQUEST_URI'], '/');

    // Match pattern: shop/shop-armodafinil/product-slug/
    if (preg_match('#^shop/shop-armodafinil/([^/]+)/?$#i', $request_uri, $matches)) {
        $product_slug = $matches[1];
        $new_url = home_url('/shop/' . $product_slug . '/');

        wp_redirect($new_url, 301);
        exit;
    }
}

/**
 * Force AIOSEO to use the featured image as the default Open Graph and Twitter image.
 */
add_filter('aioseo_facebook_tags', 'armo_force_aioseo_og_image');
function armo_force_aioseo_og_image($facebookMeta)
{
    if (is_singular() && has_post_thumbnail()) {
        $image_url = get_the_post_thumbnail_url(get_the_ID(), 'large');
        if ($image_url) {
            $facebookMeta['og:image'] = $image_url;
            $facebookMeta['og:image:secure_url'] = $image_url;
        }
    }
    return $facebookMeta;
}

add_filter('aioseo_twitter_tags', 'armo_force_aioseo_twitter_image');
function armo_force_aioseo_twitter_image($twitterMeta)
{
    if (is_singular() && has_post_thumbnail()) {
        $image_url = get_the_post_thumbnail_url(get_the_ID(), 'large');
        if ($image_url) {
            $twitterMeta['twitter:image'] = $image_url;
        }
    }
    return $twitterMeta;
}

/**
 * Add FAQ Schema markup to the Shop page
 */
add_action('wp_head', 'armo_add_faq_schema_to_shop_page');
function armo_add_faq_schema_to_shop_page()
{
    if (is_shop()) {
        ?>
        <script
            type="application/ld+json"> { "@context": "https://schema.org", "@type": "FAQPage", "mainEntity": [ {"@type": "Question", "name": "Is it legal to buy Armodafinil online in Australia?", "acceptedAnswer": { "@type": "Answer", "text": "Yes, provided it is executed via the TGA Personal Importation Scheme. You must possess a valid prescription from an Australian doctor, import no more than a 3-month supply at one time, and use the product solely for personal or immediate family needs." } }, { "@type": "Question", "name": "What happens if my package is checked by Australian Customs?", "acceptedAnswer": { "@type": "Answer", "text": "If the Australian Border Force intercepts a shipment of a Schedule 4 medicine like Armodafinil, they will hold the package and request a copy of your prescription. If you provide a valid prescription matching the order quantity, the package is released; otherwise, it is destroyed." } } ] }</script>
        <?php
    }
}

/**
 * Register Product Price Subtext ACF Field Group
 */
if (function_exists('acf_add_local_field_group')):
    acf_add_local_field_group(array(
        'key' => 'group_product_price_subtext',
        'title' => 'Product Subtext Settings',
        'fields' => array(
            array(
                'key' => 'field_price_subtext',
                'label' => 'Price Subtext',
                'name' => 'price_subtext',
                'type' => 'text',
                'instructions' => 'Text to display below the price (e.g. From $1.45/tab). Leave empty to use the default.',
                'default_value' => 'From $1.45/tab',
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'product',
                ),
            ),
        ),
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => '',
    ));
endif;

/**
 * Register "Linked Product" ACF field on Reviews CPT.
 *
 * This allows each review to be associated with a specific WooCommerce product.
 * When the field is empty, the review is considered "global" (appears everywhere).
 */
if (function_exists('acf_add_local_field_group')):
    acf_add_local_field_group(array(
        'key' => 'group_review_linked_product',
        'title' => 'Product Association',
        'fields' => array(
            array(
                'key' => 'field_review_linked_product',
                'label' => 'Linked Product',
                'name' => 'linked_product',
                'type' => 'post_object',
                'instructions' => 'Select the product this review belongs to. Leave empty for a global review.',
                'post_type' => array('product'),
                'return_format' => 'id',
                'ui' => 1,
                'allow_null' => 1,
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'reviews',
                ),
            ),
        ),
        'menu_order' => 0,
        'position' => 'side',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'active' => true,
    ));
endif;

/**
 * One-time seed for Product Reviews Summary Theme Settings so editors can customize
 * or intentionally clear any field (blank = hidden).
 */
add_action('init', function () {
    if (get_option('armo_product_reviews_options_seeded_v1')) {
        return;
    }
    if (!function_exists('update_field')) {
        return;
    }
    $defaults = array(
        'product_reviews_heading'     => 'Customer Reviews',
        'product_reviews_prompt'      => 'Bought this product? Share your experience with other customers.',
        'product_reviews_button_text' => 'Write a review',
    );
    foreach ($defaults as $field_name => $default_value) {
        if (null === get_option('options_' . $field_name, null)) {
            update_field($field_name, $default_value, 'option');
        }
    }
    update_option('armo_product_reviews_options_seeded_v1', 1, true);
}, 30);

/**
 * Render a single product review card (shared by initial render and AJAX Load More).
 */
function armo_render_product_review_card($review_id)
{
    $review_id = absint($review_id);
    if (!$review_id) {
        return '';
    }
    $rating  = function_exists('get_field') ? intval(get_field('rating', $review_id)) : intval(get_post_meta($review_id, 'rating', true));
    $rating  = max(1, min(5, $rating ?: 5));
    $name    = function_exists('get_field') ? trim((string) get_field('name', $review_id)) : trim((string) get_post_meta($review_id, 'name', true));
    if ('' === $name) {
        $name = get_the_title($review_id);
    }
    $title   = get_the_title($review_id);
    $content = get_post_field('post_content', $review_id);
    $date    = get_the_date('j M Y', $review_id);
    $initial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($name, 0, 1)) : strtoupper(substr($name, 0, 1));

    ob_start();
    ?>
    <article class="bg-white rounded-2xl border border-[#d6e4f7] p-5 md:p-6 shadow-sm">
        <div class="flex items-start justify-between gap-3 mb-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-full bg-[#EAF2FF] border border-[#b9cee8] text-[#00125E] font-extrabold text-sm flex items-center justify-center shrink-0" aria-hidden="true">
                    <?php echo esc_html($initial ?: 'A'); ?>
                </div>
                <div class="min-w-0">
                    <div class="font-bold text-[#00125E] text-sm md:text-base leading-tight truncate">
                        <?php echo esc_html($name); ?>
                    </div>
                    <div class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 mt-0.5">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Verified customer</span>
                    </div>
                </div>
            </div>
            <?php if ($date): ?>
                <time class="text-xs text-slate-400 font-medium whitespace-nowrap shrink-0" datetime="<?php echo esc_attr(get_the_date('c', $review_id)); ?>">
                    <?php echo esc_html($date); ?>
                </time>
            <?php endif; ?>
        </div>

        <div class="flex items-center gap-0.5 mb-2.5" aria-label="<?php echo esc_attr($rating . ' out of 5 stars'); ?>">
            <?php for ($s = 1; $s <= 5; $s++): ?>
                <svg class="w-4 h-4 <?php echo $s <= $rating ? 'text-amber-400' : 'text-slate-200'; ?>" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                </svg>
            <?php endfor; ?>
        </div>

        <?php if ($title && $title !== $name): ?>
            <h3 class="text-base md:text-lg font-extrabold text-[#00125E] mb-1.5 leading-snug">
                <?php echo esc_html($title); ?>
            </h3>
        <?php endif; ?>

        <div class="text-slate-600 text-sm md:text-[15px] leading-relaxed [&_p]:mb-2 [&_p:last-child]:mb-0">
            <?php echo wp_kses_post(wpautop($content)); ?>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

/**
 * AJAX handler: Load paginated product-specific reviews.
 *
 * Called by the "Load More" button on individual product review sections.
 * Accepts: product_id, page (pagination)
 * Returns: JSON with reviews HTML, has_more flag, shown count, total count
 */
function armo_load_product_reviews()
{
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
    $per_page = 5;

    if (!$product_id) {
        wp_send_json_error(array('message' => 'Invalid product.'));
    }

    $reviews = new WP_Query(array(
        'post_type' => 'reviews',
        'posts_per_page' => $per_page,
        'paged' => $page,
        'post_status' => 'publish',
        'meta_query' => array(
            array(
                'key' => 'linked_product',
                'value' => $product_id,
                'compare' => '=',
            ),
        ),
    ));

    $html = '';
    if ($reviews->have_posts()) {
        while ($reviews->have_posts()) {
            $reviews->the_post();
            $html .= armo_render_product_review_card(get_the_ID());
        }
        wp_reset_postdata();
    }

    $shown = min($page * $per_page, $reviews->found_posts);

    wp_send_json_success(array(
        'html' => $html,
        'has_more' => $page < $reviews->max_num_pages,
        'shown' => $shown,
        'total' => $reviews->found_posts,
    ));
}
add_action('wp_ajax_armo_load_product_reviews', 'armo_load_product_reviews');
add_action('wp_ajax_nopriv_armo_load_product_reviews', 'armo_load_product_reviews');

function armo_bulk_assign_reviews_to_products()
{
    if (!isset($_GET['armo_bulk_assign_reviews']) || $_GET['armo_bulk_assign_reviews'] !== '1')
        return;
    if (!current_user_can('manage_options'))
        wp_die('Unauthorized.');

    $products = get_posts(array(
        'post_type' => 'product',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'fields' => 'ids',
    ));
    if (empty($products))
        wp_die('No products found.');

    $reviews = new WP_Query(array(
        'post_type' => 'reviews',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'meta_query' => array(
            'relation' => 'OR',
            array('key' => 'linked_product', 'compare' => 'NOT EXISTS'),
            array('key' => 'linked_product', 'value' => '', 'compare' => '='),
            array('key' => 'linked_product', 'value' => '0', 'compare' => '='),
        ),
    ));
    if (!$reviews->have_posts())
        wp_die('No unassigned reviews found.');

    shuffle($products);
    $product_count = count($products);
    $assigned = 0;
    $index = 0;

    $output = '<h2>Bulk Assign Reviews - Results</h2><ul>';
    while ($reviews->have_posts()) {
        $reviews->the_post();
        $target_product_id = $products[$index % $product_count];
        update_field('linked_product', $target_product_id, get_the_ID());
        $output .= '<li>Assigned Review #' . get_the_ID() . ' to Product #' . $target_product_id . '</li>';
        $assigned++;
        $index++;
    }
    wp_reset_postdata();

    wp_die($output . '</ul><p><strong>Done!</strong> Assigned ' . $assigned . ' reviews.</p>', 'Bulk Assign Reviews', array('response' => 200));
}
add_action('template_redirect', 'armo_bulk_assign_reviews_to_products');

// Force WYSIWYG tables to be horizontally scrollable via a robust JS wrapper
add_action('wp_footer', function () {
    ?>
    <style>
        /* 1. Ensure table always takes up full width on desktop */
        .prose table,
        .woocommerce-product-details__short-description table {
            width: 100% !important;
            display: table !important;
            /* Keep it acting like a normal table */
        }

        /* 2. Override the WYSIWYG inline widths everywhere so it sizes naturally */
        .prose table th,
        .prose table td,
        .woocommerce-product-details__short-description table th,
        .woocommerce-product-details__short-description table td {
            width: auto !important;
        }

        /* 3. Force text to not wrap on mobile, which forces the JS wrapper to scroll */
        @media (max-width: 1024px) {

            .prose table th,
            .prose table td,
            .woocommerce-product-details__short-description table th,
            .woocommerce-product-details__short-description table td {
                white-space: nowrap !important;
            }

            /* Style the scrollbar on our new wrapper */
            .armo-table-wrapper::-webkit-scrollbar {
                height: 8px;
                -webkit-appearance: none;
            }

            .armo-table-wrapper::-webkit-scrollbar-track {
                background: #f1f1f1;
                border-radius: 8px;
            }

            .armo-table-wrapper::-webkit-scrollbar-thumb {
                background: #c1c1c1;
                border-radius: 8px;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Find all tables in your content areas
            var tables = document.querySelectorAll('.prose table, .woocommerce-product-details__short-description table');

            tables.forEach(function (table) {
                // Check if it's already wrapped to prevent duplicates
                if (!table.parentNode.classList.contains('armo-table-wrapper')) {
                    // Create a scrollable wrapper div
                    var wrapper = document.createElement('div');
                    wrapper.className = 'armo-table-wrapper';
                    wrapper.style.overflowX = 'auto';
                    wrapper.style.width = '100%';
                    wrapper.style.WebkitOverflowScrolling = 'touch';
                    wrapper.style.marginBottom = '2rem';

                    // Wrap the table!
                    table.parentNode.insertBefore(wrapper, table);
                    wrapper.appendChild(table);
                }
            });
        });
    </script>
    <?php
});

/**
 * Add custom Open Graph and Twitter meta tags for WhatsApp, Facebook, Instagram
 * This ensures the featured image and correct domain are used when sharing links.
 */
add_action('wp_head', 'armo_custom_social_meta_tags', 1);
function armo_custom_social_meta_tags()
{
    // Only output on single posts or pages
    if (is_singular()) {
        global $post;

        $title = get_the_title();
        $url = get_permalink();
        $site_name = get_bloginfo('name');

        echo "\n<!-- Custom Social Meta Tags -->\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . "\n";
        echo '<meta property="og:type" content="article" />' . "\n";
        echo '<meta property="og:url" content="' . esc_url($url) . '" />' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr($site_name) . '" />' . "\n";

        echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($title) . '" />' . "\n";

        // Featured Image
        if (has_post_thumbnail()) {
            $image_url = get_the_post_thumbnail_url(get_the_ID(), 'large');
            if ($image_url) {
                echo '<meta property="og:image" content="' . esc_url($image_url) . '" />' . "\n";
                echo '<meta property="og:image:secure_url" content="' . esc_url($image_url) . '" />' . "\n";
                echo '<meta property="og:image:width" content="1200" />' . "\n";
                echo '<meta property="og:image:height" content="630" />' . "\n";
                echo '<meta name="twitter:image" content="' . esc_url($image_url) . '" />' . "\n";
            }
        }

        // Description
        $excerpt = '';
        if (has_excerpt()) {
            $excerpt = get_the_excerpt();
        } else {
            // Check ACF modules for Text - Full Width
            $post_id = get_the_ID();
            if (function_exists('have_rows') && have_rows('modules', $post_id)) {
                while (have_rows('modules', $post_id)) {
                    the_row();
                    if (get_row_layout() == 'text_-_full_width') {
                        $content = get_sub_field('content');
                        if ($content) {
                            $excerpt = wp_trim_words($content, 20, '...');
                            break;
                        }
                    }
                }
                reset_rows();
            }
            
            // Fallback
            if (empty($excerpt) && isset($post->post_content) && !empty($post->post_content)) {
                $excerpt = wp_trim_words($post->post_content, 20, '...');
            }
        }

        if ($excerpt) {
            echo '<meta property="og:description" content="' . esc_attr(wp_strip_all_tags($excerpt)) . '" />' . "\n";
            echo '<meta name="twitter:description" content="' . esc_attr(wp_strip_all_tags($excerpt)) . '" />' . "\n";
        }
        echo "<!-- End Custom Social Meta Tags -->\n\n";
    }
}

/**
 * Hide the removed "Text Under Product Image" ACF field in WP Admin so editors
 * are not confused by an unused input box.
 */
add_filter('acf/prepare_field/name=text_under_product_image', '__return_false');

/**
 * Automatically hide nav menu items pointing to unpublished (Draft/Pending/Trashed)
 * posts or WooCommerce products on the frontend so retired/301'd products never leak into menus.
 */
add_filter('wp_nav_menu_objects', function ($items) {
    if (is_admin() || empty($items) || !is_array($items)) {
        return $items;
    }
    foreach ($items as $key => $item) {
        if (isset($item->type) && $item->type === 'post_type' && !empty($item->object_id)) {
            if (get_post_status((int) $item->object_id) !== 'publish') {
                unset($items[$key]);
            }
        }
    }
    return $items;
}, 20);
