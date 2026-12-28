<?php
/**
 * The template for displaying product content in the single-product.php template
 *
 * This template has been highly customized for Armodafinil Australia to match the Figma design.
 */

defined('ABSPATH') || exit;

global $product;

/**
 * Hook: woocommerce_before_single_product.
 *
 * @hooked woocommerce_output_all_notices - 10
 */
do_action('woocommerce_before_single_product');

if (post_password_required()) {
    echo get_the_password_form(); // WPCS: XSS ok.
    return;
}

// Remove default WooCommerce actions we don't need
remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);
remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50);
remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10);
remove_action('woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15);
remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);

// Reviews anchor button removed per request
function armo_custom_reviews_anchor_button()
{
    return;
}

// Add "Total Price" box after quantity input, before the add to cart button
add_action('woocommerce_after_add_to_cart_quantity', 'armo_custom_total_price_box', 10);
function armo_custom_total_price_box()
{
    global $product;
    if ($product->is_type('variable')) {
        // We will update this dynamically via JS
        echo '<div class="armo-total-price-box mt-0 mb-1 bg-gradient-to-r from-[#FFF6EA] to-[#E1EDFF] border border-[#ff0000] rounded-[5px] p-2 md:p-3">';
        echo '<div class="text-[11px] md:text-xs text-primary font-semibold mb-0.5">Total Price (prices in AUD)</div>';
        echo '<div class="text-xl md:text-2xl font-bold text-gray-900" id="armo-dynamic-total">$0.00</div>';
        echo '</div>';
    }
}

// Add "Need Help Placing Your Order?" box under the Add to Cart button
add_action('woocommerce_after_add_to_cart_button', 'armo_custom_order_help_box', 15);
function armo_custom_order_help_box()
{
    $contact_phone = armo_get_contact_phone();
    $contact_phone_url = armo_get_contact_tel_url();
    ?>
    <div class="armo-order-help-box">
        <div class="help-header">
            <svg style="width: 17px; height: 17px; color: #00104a; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Need Help Placing Your Order?</span>
        </div>

        <div class="help-content">
            <?php if ($contact_phone && $contact_phone_url): ?>
            <div class="help-row">
                <svg style="width: 15px; height: 15px; color: #00104a; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                </svg>
                <span class="help-label">Direct Helpline:</span>
                <a href="<?php echo esc_url($contact_phone_url); ?>" onclick="event.stopPropagation();" class="help-link"><?php echo esc_html($contact_phone); ?></a>
            </div>
            <?php endif; ?>

            <div class="help-row">
                <svg style="width: 15px; height: 15px; color: #00104a; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <span class="help-label">Order Support:</span>
                <a href="mailto:orders@armodafinilaustralia.com.au" onclick="event.stopPropagation();" class="help-link">orders@armodafinilaustralia.com.au</a>
            </div>
        </div>

        <div class="help-footer">
            <svg style="width: 14px; height: 14px; color: #16a34a; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
            <span>Fast responses via call, SMS, or email.</span>
        </div>
    </div>
    <?php
}
?>

<div id="product-<?php the_ID(); ?>" <?php wc_product_class('custom-product-layout flex flex-col max-w-7xl mx-auto w-full', $product); ?>>

    <!-- Top Grid Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-[40%_60%] gap-4 lg:gap-8 mb-4 lg:mb-6 items-start">

        <!-- Left Column: Images & Features -->
        <div class="product-gallery-column hidden lg:flex flex-col w-full gap-y-4">
            <div class="w-full">
                <?php
                /**
                 * Hook: woocommerce_before_single_product_summary.
                 * Outputs Product Images
                 */
                do_action('woocommerce_before_single_product_summary');
                ?>
            </div>

            <!-- Feature Pills under the image (Desktop Only) -->
            <div class="hidden lg:block w-full bg-white shadow-lg rounded-xl p-5">
                <?php armo_feature_pills(); ?>
            </div>
        </div>

        <!-- Right Column: Summary -->
        <div class="summary entry-summary lg:bg-white lg:shadow-md lg:rounded-xl lg:p-6">
            <?php
            /**
             * Hook: woocommerce_single_product_summary.
             * Outputs Title, Price, Excerpt, Add to Cart
             */
            do_action('woocommerce_single_product_summary');
            ?>
        </div>
    </div>

    <!-- Custom Tabs Section (Description + ACF Repeater "extra_tabs") -->
    <?php
    global $product;
    $product_id = $product->get_id();
    $description = get_the_content();
    $extra_tabs = get_field('extra_tabs', $product_id); // ACF Repeater: tab_title (Text), tab_content (WYSIWYG)
    
    // Show tabs if at least Description or extra tabs exist
    $has_description = '' !== trim(wp_strip_all_tags((string) $description));
    $extra_tab_count = is_array($extra_tabs) ? count($extra_tabs) : 0;
    $total_tab_count = ($has_description ? 1 : 0) + $extra_tab_count;

    if ($total_tab_count > 0):
        ?>
        <div class="armo-product-tabs <?php echo 1 === $total_tab_count ? 'mt-0 mb-8' : 'mt-2 lg:mt-4 mb-12'; ?>">
            <?php if ($total_tab_count > 1): ?>
            <!-- Tab Navigation (only shown when 2+ tabs exist) -->
            <div class="armo-tabs-nav-wrapper">
                <nav class="armo-tabs-nav" aria-label="Product Tabs" id="product-tabs-nav">
                    <?php if ($has_description): ?>
                        <button class="armo-tab-btn" data-target="tab-description" type="button">
                            Description
                        </button>
                    <?php endif; ?>
                    <?php if ($extra_tabs): ?>
                        <?php foreach ($extra_tabs as $index => $tab): ?>
                            <button class="armo-tab-btn" data-target="tab-extra-<?php echo $index; ?>" type="button">
                                <?php echo esc_html($tab['tab_title']); ?>
                            </button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </nav>
            </div>
            <?php endif; ?>

            <!-- Tab Content Panels -->
            <div class="armo-tabs-content<?php echo 1 === $total_tab_count ? ' armo-tabs-content--single' : ''; ?>" id="product-tabs-content">
                <?php if ($has_description): ?>
                    <div class="armo-tab-pane<?php echo 1 === $total_tab_count ? ' active' : ''; ?> prose max-w-none text-primary-dark" id="tab-description">
                        <?php echo apply_filters('the_content', $description); ?>
                    </div>
                <?php endif; ?>
                <?php if ($extra_tabs): ?>
                    <?php foreach ($extra_tabs as $index => $tab): ?>
                        <div class="armo-tab-pane<?php echo (1 === $total_tab_count && 0 === $index) ? ' active' : ''; ?> prose max-w-none text-primary-dark" id="tab-extra-<?php echo $index; ?>">
                            <?php echo wp_kses_post($tab['tab_content']); ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabs Interaction Script -->
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const tabBtns = document.querySelectorAll('.armo-tab-btn');
                const tabPanes = document.querySelectorAll('.armo-tab-pane');

                tabBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        // Deactivate all tabs
                        tabBtns.forEach(function (b) { b.classList.remove('active'); });
                        // Hide all panes
                        tabPanes.forEach(function (p) { p.classList.remove('active'); });

                        // Activate clicked tab
                        btn.classList.add('active');

                        // Show corresponding pane
                        var targetId = btn.getAttribute('data-target');
                        var targetPane = document.getElementById(targetId);
                        if (targetPane) {
                            targetPane.classList.add('active');
                        }
                    });
                });

                // Auto-open the very first tab by default
                if (tabBtns.length > 0) {
                    tabBtns[0].click();
                }
            });
        </script>
    <?php endif; ?>

    <?php
    /**
     * Render any ACF FAQs module(s) ABOVE Customer Reviews across all product pages.
     * Remaining non-FAQ modules continue to render below the product wrapper.
     */
    $armo_has_faq_modules = false;
    if (function_exists('have_rows') && have_rows('modules', $product_id)) {
        while (have_rows('modules', $product_id)) {
            the_row();
            if ('faqs' === get_row_layout()) {
                $armo_has_faq_modules = true;
                break;
            }
        }
        reset_rows();
    }

    if ($armo_has_faq_modules) {
        // Temporarily break out of the inner product container so the FAQs section keeps full width
        echo '<div class="relative left-1/2 -translate-x-1/2 w-screen">';
        while (have_rows('modules', $product_id)) {
            the_row();
            if ('faqs' === get_row_layout()) {
                get_template_part('modules/content', 'faqs');
            }
        }
        reset_rows();
        echo '</div>';
    }
    ?>

    <?php
    /**
     * Product-Specific Reviews Section
     * Queries Reviews CPT where linked_product matches current product.
     */
    $review_query = new WP_Query(array(
        'post_type'      => 'reviews',
        'posts_per_page' => 5,
        'post_status'    => 'publish',
        'meta_query'     => array(
            array(
                'key'     => 'linked_product',
                'value'   => $product_id,
                'compare' => '=',
            ),
        ),
    ));

    // Calculate total reviews, average rating, and 5-star to 1-star breakdown
    $all_product_reviews = new WP_Query(array(
        'post_type'      => 'reviews',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'fields'         => 'ids',
        'no_found_rows'  => true,
        'meta_query'     => array(
            array(
                'key'     => 'linked_product',
                'value'   => $product_id,
                'compare' => '=',
            ),
        ),
    ));

    $star_counts           = array(5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0);
    $total_product_reviews = count($all_product_reviews->posts);
    $total_rating          = 0;
    $valid_ratings         = 0;

    foreach ($all_product_reviews->posts as $rev_id) {
        $r = function_exists('get_field') ? intval(get_field('rating', $rev_id)) : intval(get_post_meta($rev_id, 'rating', true));
        $r = max(1, min(5, $r ?: 5));
        $star_counts[$r]++;
        $total_rating += $r;
        $valid_ratings++;
    }

    $average_rating = $valid_ratings > 0 ? round($total_rating / $valid_ratings, 1) : 5.0;
    $shown_count    = min(5, $total_product_reviews);

    // Editable ACF Theme Settings (blank = hidden)
    $reviews_heading     = function_exists('get_field') ? trim((string) get_field('product_reviews_heading', 'option')) : 'Customer Reviews';
    $reviews_prompt      = function_exists('get_field') ? trim((string) get_field('product_reviews_prompt', 'option')) : 'Bought this product? Share your experience with other customers.';
    $reviews_button_text = function_exists('get_field') ? trim((string) get_field('product_reviews_button_text', 'option')) : 'Write a review';
    ?>

    <!-- Product Reviews Section (Modafinil-Sydney-style Rating Summary + Modal next to Reviews) -->
    <section class="armo-product-reviews mt-8 lg:mt-12 mb-12" id="product-reviews-section"
        data-product-id="<?php echo esc_attr($product_id); ?>" aria-label="Customer Reviews">

        <?php if ('' !== $reviews_heading): ?>
            <div class="mb-6 lg:mb-8 pb-4 border-b border-primary/10 flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-2xl lg:text-3xl font-extrabold text-primary m-0">
                    <?php echo esc_html($reviews_heading); ?>
                </h2>
                <?php if ($total_product_reviews > 0): ?>
                    <span class="text-xs text-slate-500 uppercase tracking-wider font-semibold" id="product-reviews-count-display">
                        Showing <?php echo esc_html($shown_count); ?> of <?php echo esc_html($total_product_reviews); ?>
                        <?php echo esc_html(_n('review', 'reviews', $total_product_reviews, 'armodafinil-australia')); ?>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-[340px_minmax(0,1fr)] gap-6 lg:gap-7 items-start">

            <!-- Left Column: Sticky Rating Summary Card -->
            <aside class="lg:sticky lg:top-24">
                <div class="bg-white rounded-2xl border border-[#d6e4f7] p-6 shadow-sm">
                    <div class="flex items-center gap-4 mb-5">
                        <div class="text-5xl font-extrabold text-[#00125E] leading-none tracking-tight tabular-nums">
                            <?php echo esc_html(number_format($average_rating, 1)); ?>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-0.5 mb-1" aria-label="<?php echo esc_attr(number_format($average_rating, 1) . ' out of 5 stars'); ?>">
                                <?php
                                for ($star = 1; $star <= 5; $star++) {
                                    $pct = max(0, min(1, $average_rating - $star + 1)) * 100;
                                    ?>
                                    <span class="relative inline-block w-5 h-5" aria-hidden="true">
                                        <svg class="w-5 h-5 text-slate-200 block" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                        </svg>
                                        <span class="absolute inset-0 overflow-hidden text-amber-400" style="width: <?php echo esc_attr($pct); ?>%;">
                                            <svg class="w-5 h-5 block" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                            </svg>
                                        </span>
                                    </span>
                                    <?php
                                }
                                ?>
                            </div>
                            <div class="text-xs font-medium text-slate-500">
                                <?php
                                if ($total_product_reviews > 0) {
                                    echo esc_html(sprintf(_n('Based on %s review', 'Based on %s reviews', $total_product_reviews, 'armodafinil-australia'), number_format_i18n($total_product_reviews)));
                                } else {
                                    echo esc_html__('No reviews yet', 'armodafinil-australia');
                                }
                                ?>
                            </div>
                        </div>
                    </div>

                    <!-- 5-Star to 1-Star Distribution Bars -->
                    <div class="space-y-2.5">
                        <?php for ($s = 5; $s >= 1; $s--):
                            $cnt = $star_counts[$s];
                            $bar_pct = $total_product_reviews > 0 ? round(($cnt / $total_product_reviews) * 100) : 0;
                            ?>
                            <div class="flex items-center gap-2.5 text-xs">
                                <span class="inline-flex items-center gap-1 w-8 font-semibold text-slate-600 shrink-0 tabular-nums">
                                    <span><?php echo esc_html($s); ?></span>
                                    <svg class="w-3 h-3 text-slate-400" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                    </svg>
                                </span>
                                <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden" aria-hidden="true">
                                    <div class="h-full bg-amber-400 rounded-full transition-all duration-300" style="width: <?php echo esc_attr($bar_pct); ?>%;"></div>
                                </div>
                                <span class="w-6 text-right font-semibold text-slate-500 shrink-0 tabular-nums">
                                    <?php echo esc_html($cnt); ?>
                                </span>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <?php if ('' !== $reviews_prompt || '' !== $reviews_button_text): ?>
                        <hr class="my-5 border-slate-200">
                    <?php endif; ?>

                    <?php if ('' !== $reviews_prompt): ?>
                        <p class="text-sm text-slate-600 leading-snug mb-4">
                            <?php echo esc_html($reviews_prompt); ?>
                        </p>
                    <?php endif; ?>

                    <?php if ('' !== $reviews_button_text): ?>
                        <button type="button" id="armo-open-review-modal"
                            class="w-full inline-flex items-center justify-center gap-2 bg-[#00125E] hover:bg-[#073980] text-[#FFD000] font-extrabold text-sm md:text-base py-3 px-5 rounded-full transition-colors cursor-pointer border-0 shadow-sm">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                            </svg>
                            <span><?php echo esc_html($reviews_button_text); ?></span>
                        </button>
                    <?php endif; ?>
                </div>
            </aside>

            <!-- Right Column: Customer Reviews List -->
            <div class="min-w-0 flex flex-col gap-4" id="product-reviews-wrapper">
                <?php if ($total_product_reviews > 0 && $review_query->have_posts()): ?>
                    <div id="product-reviews-container" class="flex flex-col gap-4">
                        <?php
                        while ($review_query->have_posts()) {
                            $review_query->the_post();
                            echo armo_render_product_review_card(get_the_ID());
                        }
                        wp_reset_postdata();
                        ?>
                    </div>

                    <?php if ($review_query->max_num_pages > 1): ?>
                        <div id="product-reviews-pagination" class="mt-2 flex flex-col items-center">
                            <div class="text-xs text-slate-500 mb-3 font-semibold">
                                Showing <?php echo esc_html($shown_count); ?> of <?php echo esc_html($total_product_reviews); ?> reviews
                            </div>
                            <button type="button" id="product-reviews-load-more"
                                class="group inline-flex items-center gap-2 bg-white hover:bg-[#EAF2FF] text-[#00125E] border-2 border-[#b9cee8] hover:border-[#00125E] font-bold py-2.5 px-7 rounded-full transition-colors text-sm cursor-pointer"
                                data-page="1" data-product-id="<?php echo esc_attr($product_id); ?>">
                                <span>Load More Reviews</span>
                                <svg class="w-4 h-4 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </button>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="bg-white rounded-2xl border border-[#d6e4f7] p-8 text-center shadow-sm">
                        <p class="text-slate-600 text-sm md:text-base m-0">
                            No reviews yet for <?php echo esc_html(get_the_title($product_id)); ?>. Be the first to share your experience.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Write a Review Modal (Opens from Summary Card Button) -->
    <div id="armo-review-modal" class="fixed inset-0 z-[100000] hidden items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="armo-review-modal-title" aria-hidden="true">
        <div id="armo-review-modal-backdrop" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

        <div class="relative z-10 w-full sm:max-w-lg bg-white rounded-t-2xl sm:rounded-2xl overflow-hidden shadow-2xl border border-[#d6e4f7] max-h-[92vh] flex flex-col">
            <!-- Modal Header -->
            <div class="bg-[#00125E] px-6 py-4 flex items-center justify-between gap-4 shrink-0">
                <div class="min-w-0">
                    <h3 id="armo-review-modal-title" class="text-lg font-extrabold text-white m-0 leading-tight">
                        <?php echo esc_html('' !== $reviews_button_text ? $reviews_button_text : 'Write a review'); ?>
                    </h3>
                    <p class="text-xs text-[#E1EDFF] m-0 mt-0.5 truncate">
                        <?php echo esc_html(get_the_title($product_id)); ?>
                    </p>
                </div>
                <button type="button" id="armo-close-review-modal" aria-label="Close review form"
                    class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-colors shrink-0 border-0 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Modal Body (AJAX Review Form) -->
            <div class="p-6 overflow-y-auto">
                <form id="armo-product-review-form" method="POST" class="flex flex-col gap-3.5">
                    <?php wp_nonce_field('armo_submit_review', 'armo_review_nonce'); ?>
                    <input type="hidden" name="action" value="armo_submit_review">
                    <input type="hidden" name="review_product_id" value="<?php echo esc_attr($product_id); ?>">
                    <input type="hidden" name="review_rating" id="product-review-rating-value" value="5">

                    <!-- Rating -->
                    <div>
                        <label class="block text-sm font-bold text-[#00125E] mb-1">Your overall rating *</label>
                        <div id="product-star-rating-selector" class="whitespace-nowrap">
                            <?php
                            for ($i = 1; $i <= 5; $i++) {
                                echo '<span data-rating="' . $i . '" class="product-star-icon text-2xl text-amber-400 cursor-pointer transition-colors leading-none select-none inline-block mr-1">★</span>';
                            }
                            ?>
                        </div>
                    </div>

                    <!-- Title -->
                    <div>
                        <label class="block text-sm font-bold text-[#00125E] mb-1" for="armo-review-title">Title of your review *</label>
                        <input id="armo-review-title" type="text" name="review_title" placeholder="Summary of your experience"
                            class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-[#00125E] transition-colors"
                            required>
                    </div>

                    <!-- Review Content -->
                    <div>
                        <label class="block text-sm font-bold text-[#00125E] mb-1" for="armo-review-content">Your review *</label>
                        <textarea id="armo-review-content" name="review_content" placeholder="Share details about shipping, packaging, or quality" rows="3"
                            class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-[#00125E] transition-colors resize-none"
                            required></textarea>
                    </div>

                    <!-- Name and Email -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-bold text-[#00125E] mb-1" for="armo-review-name">Your name *</label>
                            <input id="armo-review-name" type="text" name="review_name" placeholder="e.g. Daniel M."
                                class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-[#00125E] transition-colors"
                                required>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-[#00125E] mb-1" for="armo-review-email">Your email address *</label>
                            <input id="armo-review-email" type="email" name="review_email" placeholder="Not shown publicly"
                                class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-[#00125E] transition-colors"
                                required>
                        </div>
                    </div>

                    <!-- Success / Error Messages -->
                    <div id="product-review-form-message" class="hidden rounded-lg p-3 text-sm font-medium text-center"></div>

                    <!-- Submit Button -->
                    <div class="pt-1">
                        <button type="submit" id="product-review-submit-btn"
                            class="w-full bg-[#00125E] hover:bg-[#073980] text-[#FFD000] font-extrabold py-3 px-6 rounded-full transition-colors text-sm md:text-base cursor-pointer border-0">
                            Submit your review
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Product Reviews & Modal Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // ── Write a Review Modal Open / Close ──
            var modal = document.getElementById('armo-review-modal');
            var openBtn = document.getElementById('armo-open-review-modal');
            var closeBtn = document.getElementById('armo-close-review-modal');
            var backdrop = document.getElementById('armo-review-modal-backdrop');

            function openReviewModal() {
                if (!modal) return;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
                var firstInput = modal.querySelector('input[name="review_title"]');
                if (firstInput) firstInput.focus();
            }

            function closeReviewModal() {
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                modal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }

            if (openBtn) openBtn.addEventListener('click', openReviewModal);
            if (closeBtn) closeBtn.addEventListener('click', closeReviewModal);
            if (backdrop) backdrop.addEventListener('click', closeReviewModal);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    closeReviewModal();
                }
            });

            // ── Load More Reviews ──
            var reviewsWrapper = document.getElementById('product-reviews-wrapper');
            if (reviewsWrapper) {
                reviewsWrapper.addEventListener('click', function (e) {
                    var loadMoreBtn = e.target.closest('#product-reviews-load-more');
                    if (!loadMoreBtn) return;

                    e.preventDefault();

                    var currentPage = parseInt(loadMoreBtn.getAttribute('data-page'), 10) + 1;
                    var productId = loadMoreBtn.getAttribute('data-product-id');
                    var originalHTML = loadMoreBtn.innerHTML;

                    loadMoreBtn.innerHTML = 'Loading...';
                    loadMoreBtn.style.pointerEvents = 'none';

                    var formData = new FormData();
                    formData.append('action', 'armo_load_product_reviews');
                    formData.append('product_id', productId);
                    formData.append('page', currentPage);

                    fetch('<?php echo esc_url(admin_url("admin-ajax.php")); ?>', {
                        method: 'POST',
                        body: formData,
                    })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            if (data.success && data.data.html) {
                                document.getElementById('product-reviews-container').insertAdjacentHTML('beforeend', data.data.html);
                                loadMoreBtn.setAttribute('data-page', currentPage);

                                var countDisplay = document.getElementById('product-reviews-count-display');
                                if (countDisplay) {
                                    countDisplay.textContent = 'Showing ' + data.data.shown + ' of ' + data.data.total + ' reviews';
                                }
                                var paginationText = loadMoreBtn.previousElementSibling;
                                if (paginationText) {
                                    paginationText.textContent = 'Showing ' + data.data.shown + ' of ' + data.data.total + ' reviews';
                                }

                                if (!data.data.has_more) {
                                    document.getElementById('product-reviews-pagination').innerHTML =
                                        '<div class="text-xs text-slate-500 font-semibold">Showing all ' + data.data.total + ' reviews</div>';
                                } else {
                                    loadMoreBtn.innerHTML = originalHTML;
                                    loadMoreBtn.style.pointerEvents = 'auto';
                                }
                            }
                        })
                        .catch(function () {
                            loadMoreBtn.innerHTML = originalHTML;
                            loadMoreBtn.style.pointerEvents = 'auto';
                        });
                });
            }

            // ── Star Rating Selector (Modal Review Form) ──
            var stars = document.querySelectorAll('#product-star-rating-selector .product-star-icon');
            var ratingInput = document.getElementById('product-review-rating-value');
            var currentRating = 5;

            function updateProductStars(rating) {
                stars.forEach(function (star) {
                    var starRating = parseInt(star.getAttribute('data-rating'), 10);
                    if (starRating <= rating) {
                        star.classList.add('text-amber-400');
                        star.classList.remove('text-slate-200');
                    } else {
                        star.classList.remove('text-amber-400');
                        star.classList.add('text-slate-200');
                    }
                });
            }

            stars.forEach(function (star) {
                star.addEventListener('click', function () {
                    currentRating = parseInt(this.getAttribute('data-rating'), 10);
                    ratingInput.value = currentRating;
                    updateProductStars(currentRating);
                });
                star.addEventListener('mouseenter', function () {
                    updateProductStars(parseInt(this.getAttribute('data-rating'), 10));
                });
                star.addEventListener('mouseleave', function () {
                    updateProductStars(currentRating);
                });
            });

            // ── Product Review Form Submission ──
            var form = document.getElementById('armo-product-review-form');
            var submitBtn = document.getElementById('product-review-submit-btn');
            var messageDiv = document.getElementById('product-review-form-message');

            if (form) {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();

                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Submitting...';
                    messageDiv.classList.add('hidden');

                    var formData = new FormData(form);

                    fetch('<?php echo esc_url(admin_url("admin-ajax.php")); ?>', {
                        method: 'POST',
                        body: formData,
                    })
                        .then(function (response) { return response.json(); })
                        .then(function (data) {
                            messageDiv.classList.remove('hidden');
                            if (data.success) {
                                messageDiv.className = 'rounded-lg p-3.5 text-sm font-medium text-center bg-emerald-50 text-emerald-800 border border-emerald-200';
                                messageDiv.textContent = data.data.message;
                                form.reset();
                                currentRating = 5;
                                updateProductStars(5);
                                ratingInput.value = 5;
                            } else {
                                messageDiv.className = 'rounded-lg p-3.5 text-sm font-medium text-center bg-red-50 text-red-800 border border-red-200';
                                messageDiv.textContent = data.data.message || 'Something went wrong. Please try again.';
                            }
                        })
                        .catch(function () {
                            messageDiv.classList.remove('hidden');
                            messageDiv.className = 'rounded-lg p-3.5 text-sm font-medium text-center bg-red-50 text-red-800 border border-red-200';
                            messageDiv.textContent = 'Connection error. Please try again.';
                        })
                        .finally(function () {
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Submit your review';
                        });
                });
            }
        });
    </script>

    <?php
    /**
     * Hook: woocommerce_after_single_product_summary.
     */
    do_action('woocommerce_after_single_product_summary');
    ?>


</div>

<?php
/**
 * Render remaining ACF Flexible Content Modules (skipping 'faqs', which already rendered above Reviews).
 * Appears FULL WIDTH below the entire product.
 */
echo '</div>';

if (have_rows('modules', $product_id)) {
    while (have_rows('modules', $product_id)) {
        the_row();
        if ('faqs' === get_row_layout()) {
            continue;
        }
        get_template_part('modules/content', get_row_layout());
    }
}

// Re-open it to avoid breaking footer layout
echo '<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">';
?>

<?php do_action('woocommerce_after_single_product'); ?>
