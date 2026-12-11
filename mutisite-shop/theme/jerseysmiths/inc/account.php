<?php
/**
 * My Account enhancements & Page-Cache-safe Login / Register Modal.
 *
 * - Renders accessible Sign In / Create Account modal in wp_footer for logged-out visitors
 *   with ZERO static nonces embedded in cached HTML (nonces are hydrated on demand via
 *   uncached REST endpoint /wp-json/jerseysmiths/v1/auth-state).
 * - Processes AJAX login & registration through native WordPress/WooCommerce APIs
 *   (wp_signon, wc_create_new_customer, wc_set_customer_auth_cookie, standard validation hooks).
 * - Respects woocommerce_enable_myaccount_registration, woocommerce_registration_generate_username,
 *   and woocommerce_registration_generate_password dynamically.
 * - Adds Pitch Atelier Quick-Action dashboard cards for logged-in customers.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Helper: whether customer registration is enabled on this store.
 */
function js_is_registration_enabled(): bool {
    return get_option('woocommerce_enable_myaccount_registration', 'no') === 'yes';
}

/**
 * Helper: safe same-origin redirect target after auth.
 */
function js_sanitize_auth_redirect(string $raw): string {
    $fallback = function_exists('wc_get_page_permalink')
        ? (string) wc_get_page_permalink('myaccount')
        : home_url('/my-account/');

    $raw = trim($raw);
    if ($raw === '') {
        return $fallback;
    }

    $validated = wp_validate_redirect($raw, $fallback);
    return $validated !== '' ? $validated : $fallback;
}

/**
 * 1. Register uncached REST endpoints for auth modal nonce hydration, login, and registration.
 */
add_action('rest_api_init', static function (): void {
    // 1a. Hydrate fresh nonce & registration flags (never cached by Page Cache or browser)
    register_rest_route('jerseysmiths/v1', '/auth-state', [
        'methods'             => WP_REST_Server::READABLE,
        'permission_callback' => '__return_true',
        'callback'            => static function (): WP_REST_Response {
            $resp = new WP_REST_Response([
                'loggedIn'            => is_user_logged_in(),
                'registrationEnabled' => js_is_registration_enabled(),
                'generateUsername'    => get_option('woocommerce_registration_generate_username', 'yes') === 'yes',
                'generatePassword'    => get_option('woocommerce_registration_generate_password', 'yes') === 'yes',
                'nonce'               => wp_create_nonce('js_auth_action'),
                'myAccountUrl'        => function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('myaccount') : home_url('/my-account/'),
                'lostPasswordUrl'     => wp_lostpassword_url(),
            ], 200);
            $resp->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            return $resp;
        },
    ]);

    // 1b. AJAX Sign In
    register_rest_route('jerseysmiths/v1', '/auth/login', [
        'methods'             => WP_REST_Server::CREATABLE,
        'permission_callback' => '__return_true',
        'callback'            => static function (WP_REST_Request $request): WP_REST_Response {
            $nonce = (string) $request->get_param('nonce');
            if (!wp_verify_nonce($nonce, 'js_auth_action')) {
                return new WP_REST_Response([
                    'ok'      => false,
                    'message' => __('Your session expired. Please try again.', 'jerseysmiths'),
                ], 403);
            }

            if (is_user_logged_in()) {
                return new WP_REST_Response([
                    'ok'       => true,
                    'redirect' => js_sanitize_auth_redirect((string) $request->get_param('redirect')),
                ], 200);
            }

            $username = sanitize_text_field(trim((string) $request->get_param('username')));
            $password = (string) $request->get_param('password');
            $remember = (bool) $request->get_param('remember');

            $errors = new WP_Error();
            if ($username === '') {
                $errors->add('empty_username', __('Please enter your username or email address.', 'jerseysmiths'));
            }
            if ($password === '') {
                $errors->add('empty_password', __('Please enter your password.', 'jerseysmiths'));
            }

            $errors = apply_filters('woocommerce_process_login_errors', $errors, $username, $password);
            if ($errors instanceof WP_Error && $errors->has_errors()) {
                return new WP_REST_Response([
                    'ok'      => false,
                    'message' => wp_strip_all_tags($errors->get_error_message()),
                ], 400);
            }

            $creds = [
                'user_login'    => $username,
                'user_password' => $password,
                'remember'      => $remember,
            ];

            $user = wp_signon(apply_filters('woocommerce_login_credentials', $creds), is_ssl());
            if (is_wp_error($user)) {
                return new WP_REST_Response([
                    'ok'      => false,
                    'message' => wp_strip_all_tags($user->get_error_message()),
                ], 401);
            }

            wp_set_current_user($user->ID);
            $redirect = apply_filters(
                'woocommerce_login_redirect',
                js_sanitize_auth_redirect((string) $request->get_param('redirect')),
                $user
            );

            $resp = new WP_REST_Response([
                'ok'       => true,
                'redirect' => js_sanitize_auth_redirect((string) $redirect),
                'message'  => __('Signed in successfully. Redirecting…', 'jerseysmiths'),
            ], 200);
            $resp->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            return $resp;
        },
    ]);

    // 1c. AJAX Create Account (uses native wc_create_new_customer)
    register_rest_route('jerseysmiths/v1', '/auth/register', [
        'methods'             => WP_REST_Server::CREATABLE,
        'permission_callback' => '__return_true',
        'callback'            => static function (WP_REST_Request $request): WP_REST_Response {
            $nonce = (string) $request->get_param('nonce');
            if (!wp_verify_nonce($nonce, 'js_auth_action')) {
                return new WP_REST_Response([
                    'ok'      => false,
                    'message' => __('Your session expired. Please try again.', 'jerseysmiths'),
                ], 403);
            }

            if (!js_is_registration_enabled()) {
                return new WP_REST_Response([
                    'ok'      => false,
                    'message' => __('Account registration is currently disabled.', 'jerseysmiths'),
                ], 403);
            }

            if (!function_exists('wc_create_new_customer')) {
                return new WP_REST_Response([
                    'ok'      => false,
                    'message' => __('Registration service is unavailable.', 'jerseysmiths'),
                ], 500);
            }

            $gen_user = get_option('woocommerce_registration_generate_username', 'yes') === 'yes';
            $gen_pass = get_option('woocommerce_registration_generate_password', 'yes') === 'yes';

            $email    = sanitize_email(trim((string) $request->get_param('email')));
            $username = $gen_user ? '' : sanitize_user(trim((string) $request->get_param('username')));
            $password = $gen_pass ? '' : (string) $request->get_param('password');

            $errors = new WP_Error();
            if ($email === '' || !is_email($email)) {
                $errors->add('invalid_email', __('Please enter a valid email address.', 'jerseysmiths'));
            }
            if (!$gen_user && $username === '') {
                $errors->add('empty_username', __('Please choose a username.', 'jerseysmiths'));
            }
            if (!$gen_pass && strlen($password) < 8) {
                $errors->add('weak_password', __('Please choose a password with at least 8 characters.', 'jerseysmiths'));
            }

            $errors = apply_filters('woocommerce_process_registration_errors', $errors, $username, $password, $email);
            if ($errors instanceof WP_Error && $errors->has_errors()) {
                return new WP_REST_Response([
                    'ok'      => false,
                    'message' => wp_strip_all_tags($errors->get_error_message()),
                ], 400);
            }

            $customer_id = wc_create_new_customer($email, $username, $password);
            if (is_wp_error($customer_id)) {
                return new WP_REST_Response([
                    'ok'      => false,
                    'message' => wp_strip_all_tags($customer_id->get_error_message()),
                ], 400);
            }

            if (apply_filters('woocommerce_registration_auth_new_customer', true, $customer_id)) {
                wc_set_customer_auth_cookie($customer_id);
                wp_set_current_user($customer_id);
            }

            $redirect = apply_filters(
                'woocommerce_registration_redirect',
                js_sanitize_auth_redirect((string) $request->get_param('redirect'))
            );

            $resp = new WP_REST_Response([
                'ok'       => true,
                'redirect' => js_sanitize_auth_redirect((string) $redirect),
                'message'  => $gen_pass
                    ? __('Account created! Check your email for a link to set your password.', 'jerseysmiths')
                    : __('Account created! Welcome to JerseySmiths.', 'jerseysmiths'),
            ], 200);
            $resp->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            return $resp;
        },
    ]);
});

/**
 * 2. Add body helper class on My Account page when logged out (excluding lost-password)
 *    so CSS & JS can render a clean modal-driven auth experience without broken 2-col grids.
 */
add_filter('body_class', static function (array $classes): array {
    if (function_exists('is_account_page') && is_account_page()) {
        if (is_user_logged_in()) {
            $classes[] = 'js-account-signed-in';
        } else {
            $is_lost = function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('lost-password');
            $classes[] = $is_lost ? 'js-account-lost-password' : 'js-account-signed-out';
        }
    }
    return $classes;
});

/**
 * 3. Enhance Logged-In My Account Dashboard with Pitch Atelier quick-action tiles.
 */
add_action('woocommerce_account_dashboard', static function (): void {
    if (!is_user_logged_in() || !function_exists('wc_get_account_endpoint_url')) {
        return;
    }

    $uid         = get_current_user_id();
    $order_count = function_exists('wc_get_customer_order_count') ? (int) wc_get_customer_order_count($uid) : 0;
    $orders_url  = wc_get_account_endpoint_url('orders');
    $addr_url    = wc_get_account_endpoint_url('edit-address');
    $details_url = wc_get_account_endpoint_url('edit-account');
    $shop_url    = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
    ?>
    <div class="js-account-cards">
        <a class="js-account-card" href="<?php echo esc_url($orders_url); ?>">
            <span class="js-account-card__eyebrow"><?php esc_html_e('Order History', 'jerseysmiths'); ?></span>
            <strong class="js-account-card__title">
                <?php
                printf(
                    esc_html(_n('%d Order', '%d Orders', $order_count, 'jerseysmiths')),
                    $order_count
                );
                ?>
            </strong>
            <span class="js-account-card__desc"><?php esc_html_e('Track shipments, view receipts, and check order status.', 'jerseysmiths'); ?></span>
        </a>

        <a class="js-account-card" href="<?php echo esc_url($addr_url); ?>">
            <span class="js-account-card__eyebrow"><?php esc_html_e('Shipping & Billing', 'jerseysmiths'); ?></span>
            <strong class="js-account-card__title"><?php esc_html_e('Saved Addresses', 'jerseysmiths'); ?></strong>
            <span class="js-account-card__desc"><?php esc_html_e('Manage delivery and billing addresses for faster checkout.', 'jerseysmiths'); ?></span>
        </a>

        <a class="js-account-card" href="<?php echo esc_url($details_url); ?>">
            <span class="js-account-card__eyebrow"><?php esc_html_e('Profile & Security', 'jerseysmiths'); ?></span>
            <strong class="js-account-card__title"><?php esc_html_e('Account Details', 'jerseysmiths'); ?></strong>
            <span class="js-account-card__desc"><?php esc_html_e('Update your display name, email address, or password.', 'jerseysmiths'); ?></span>
        </a>
    </div>

    <div class="js-account-cta-bar">
        <span><?php esc_html_e('Looking for 2026 World Cup or 26/27 club kits?', 'jerseysmiths'); ?></span>
        <a class="js-btn js-btn--pine js-btn--sm" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Browse All Kits →', 'jerseysmiths'); ?></a>
    </div>
    <?php
});

/**
 * 4. Render the clean Modal Gate card on logged-out /my-account/ (not lost-password)
 *    so direct visits open the Auth Modal cleanly while keeping a crisp fallback card behind it.
 */
add_action('woocommerce_before_customer_login_form', static function (): void {
    if (is_user_logged_in()) {
        return;
    }
    $reg_on = js_is_registration_enabled();
    ?>
    <div class="js-account-gate" data-js-auto-auth="1">
        <span class="js-badge js-badge--pine"><?php esc_html_e('Member Access', 'jerseysmiths'); ?></span>
        <h2><?php esc_html_e('Sign in to your JerseySmiths account', 'jerseysmiths'); ?></h2>
        <p><?php esc_html_e('View recent orders, track delivery updates, save shipping addresses, and speed through checkout.', 'jerseysmiths'); ?></p>
        <div class="js-account-gate__actions">
            <button type="button" class="js-btn js-btn--emerald" data-js-auth-open="login">
                <?php esc_html_e('Sign In', 'jerseysmiths'); ?>
            </button>
            <?php if ($reg_on) : ?>
                <button type="button" class="js-btn js-btn--outline" data-js-auth-open="register">
                    <?php esc_html_e('Create Account', 'jerseysmiths'); ?>
                </button>
            <?php endif; ?>
        </div>
        <a class="js-account-gate__lost" href="<?php echo esc_url(wp_lostpassword_url()); ?>">
            <?php esc_html_e('Forgot your password?', 'jerseysmiths'); ?>
        </a>
    </div>
    <?php
});

/**
 * 5. Output accessible Login / Register Modal in wp_footer for logged-out visitors.
 *    NOTE: Zero nonces are rendered here so public cached HTML remains 100% cache-safe.
 */
add_action('wp_footer', static function (): void {
    if (is_user_logged_in()) {
        return;
    }

    $reg_on   = js_is_registration_enabled();
    $gen_user = get_option('woocommerce_registration_generate_username', 'yes') === 'yes';
    $gen_pass = get_option('woocommerce_registration_generate_password', 'yes') === 'yes';
    $lost_url = wp_lostpassword_url();
    $acct_url = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('myaccount') : home_url('/my-account/');
    ?>
    <div id="js-auth-modal" class="js-modal js-auth-modal" hidden role="dialog" aria-modal="true" aria-labelledby="js-auth-modal-title">
        <div class="js-modal__backdrop" data-js-modal-close></div>
        <div class="js-modal__panel js-auth-modal__panel">
            <div class="js-modal__head">
                <div>
                    <div class="js-auth-modal__brand"><?php echo esc_html(get_bloginfo('name')); ?></div>
                    <h2 id="js-auth-modal-title"><?php esc_html_e('Sign In to Your Account', 'jerseysmiths'); ?></h2>
                </div>
                <button type="button" class="js-modal__close" data-js-modal-close aria-label="<?php esc_attr_e('Close', 'jerseysmiths'); ?>">×</button>
            </div>

            <div class="js-auth-modal__body">
                <?php if ($reg_on) : ?>
                    <div class="js-auth-tabs" role="tablist" aria-label="<?php esc_attr_e('Account access mode', 'jerseysmiths'); ?>">
                        <button type="button" class="js-auth-tab is-active" role="tab" aria-selected="true" data-js-auth-tab="login">
                            <?php esc_html_e('Sign In', 'jerseysmiths'); ?>
                        </button>
                        <button type="button" class="js-auth-tab" role="tab" aria-selected="false" data-js-auth-tab="register">
                            <?php esc_html_e('Create Account', 'jerseysmiths'); ?>
                        </button>
                    </div>
                <?php endif; ?>

                <div class="js-auth-alert" id="js-auth-alert" hidden role="alert"></div>

                <!-- Sign In Panel -->
                <form id="js-auth-login-form" class="js-auth-form" method="post" action="<?php echo esc_url($acct_url); ?>" data-js-auth-panel="login" novalidate>
                    <div class="js-field">
                        <label for="js-login-username"><?php esc_html_e('Email address or username', 'jerseysmiths'); ?></label>
                        <input id="js-login-username" name="username" type="text" autocomplete="username" required placeholder="you@example.com">
                    </div>

                    <div class="js-field">
                        <label for="js-login-password"><?php esc_html_e('Password', 'jerseysmiths'); ?></label>
                        <div class="js-password-wrap">
                            <input id="js-login-password" name="password" type="password" autocomplete="current-password" required placeholder="••••••••">
                            <button type="button" class="js-password-toggle" data-js-toggle-password="js-login-password" aria-label="<?php esc_attr_e('Show password', 'jerseysmiths'); ?>">
                                <?php esc_html_e('Show', 'jerseysmiths'); ?>
                            </button>
                        </div>
                    </div>

                    <div class="js-auth-row">
                        <label class="js-checkbox">
                            <input type="checkbox" name="remember" value="1">
                            <span><?php esc_html_e('Remember me', 'jerseysmiths'); ?></span>
                        </label>
                        <a class="js-auth-link" href="<?php echo esc_url($lost_url); ?>"><?php esc_html_e('Forgot password?', 'jerseysmiths'); ?></a>
                    </div>

                    <button type="submit" class="js-btn js-btn--emerald js-auth-submit">
                        <?php esc_html_e('Sign In', 'jerseysmiths'); ?>
                    </button>

                    <?php if ($reg_on) : ?>
                        <p class="js-auth-switch">
                            <?php esc_html_e("Don't have an account?", 'jerseysmiths'); ?>
                            <button type="button" class="js-auth-link-btn" data-js-auth-tab="register"><?php esc_html_e('Create one', 'jerseysmiths'); ?></button>
                        </p>
                    <?php endif; ?>
                </form>

                <?php if ($reg_on) : ?>
                    <!-- Create Account Panel -->
                    <form id="js-auth-register-form" class="js-auth-form" method="post" action="<?php echo esc_url($acct_url); ?>" data-js-auth-panel="register" hidden novalidate>
                        <?php if (!$gen_user) : ?>
                            <div class="js-field">
                                <label for="js-reg-username"><?php esc_html_e('Username', 'jerseysmiths'); ?></label>
                                <input id="js-reg-username" name="username" type="text" autocomplete="username" required placeholder="yourname">
                            </div>
                        <?php endif; ?>

                        <div class="js-field">
                            <label for="js-reg-email"><?php esc_html_e('Email address', 'jerseysmiths'); ?></label>
                            <input id="js-reg-email" name="email" type="email" autocomplete="email" required placeholder="you@example.com">
                        </div>

                        <?php if (!$gen_pass) : ?>
                            <div class="js-field">
                                <label for="js-reg-password"><?php esc_html_e('Password', 'jerseysmiths'); ?></label>
                                <div class="js-password-wrap">
                                    <input id="js-reg-password" name="password" type="password" autocomplete="new-password" minlength="8" required placeholder="<?php esc_attr_e('At least 8 characters', 'jerseysmiths'); ?>">
                                    <button type="button" class="js-password-toggle" data-js-toggle-password="js-reg-password" aria-label="<?php esc_attr_e('Show password', 'jerseysmiths'); ?>">
                                        <?php esc_html_e('Show', 'jerseysmiths'); ?>
                                    </button>
                                </div>
                            </div>
                        <?php else : ?>
                            <p class="js-auth-hint">
                                <?php esc_html_e('A secure link to set your password will be emailed to you right after registration.', 'jerseysmiths'); ?>
                            </p>
                        <?php endif; ?>

                        <?php if (function_exists('wc_get_privacy_policy_text')) : ?>
                            <p class="js-auth-privacy"><?php echo wp_kses_post(wc_get_privacy_policy_text('registration')); ?></p>
                        <?php endif; ?>

                        <button type="submit" class="js-btn js-btn--emerald js-auth-submit">
                            <?php esc_html_e('Create Account', 'jerseysmiths'); ?>
                        </button>

                        <p class="js-auth-switch">
                            <?php esc_html_e('Already have an account?', 'jerseysmiths'); ?>
                            <button type="button" class="js-auth-link-btn" data-js-auth-tab="login"><?php esc_html_e('Sign in', 'jerseysmiths'); ?></button>
                        </p>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
});
