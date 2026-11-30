<?php

/**
 * Consultation form.
 *
 * A small REST endpoint replaces a form plugin. The form is public, so there is no login
 * state to protect with a nonce (and a nonce would break on cached pages). Spam and abuse
 * are handled with a honeypot, a signed timestamp and a per-visitor rate limit instead.
 * Messages are emailed and never stored in the database.
 */

namespace App;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/** Choices for "What do you need help with?": value => label. */
function consultation_areas(): array
{
    return [
        'school' => __('A school or special education issue', 'sage'),
        'estate' => __('Estate planning', 'sage'),
        'unsure' => __('I am not sure', 'sage'),
    ];
}

/**
 * Sign the time the form was rendered, so a bot cannot fake how long it waited.
 *
 * @param  int  $time  Unix timestamp.
 */
function form_signature(int $time): string
{
    return wp_hash($time . '|bgl-consultation');
}

/**
 * Register the endpoint.
 *
 * @link https://developer.wordpress.org/reference/functions/register_rest_route/
 */
add_action('rest_api_init', function (): void {
    register_rest_route('bgl/v1', '/consultation', [
        'methods' => 'POST',
        'callback' => __NAMESPACE__ . '\\handle_consultation',
        // Public on purpose: anyone may ask for a consultation. Abuse checks are in the callback.
        'permission_callback' => '__return_true',
        'args' => [
            'name' => ['type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field'],
            'contact' => ['type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field'],
            'area' => ['type' => 'string', 'default' => 'unsure', 'enum' => array_keys(consultation_areas())],
            'message' => ['type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_textarea_field'],
            'website' => ['type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field'],
            'ts' => ['type' => 'integer', 'default' => 0],
            'sig' => ['type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field'],
        ],
    ]);
});

/**
 * Validate a consultation request and email it to the firm.
 *
 * @param  WP_REST_Request  $request  Incoming request.
 * @return WP_REST_Response|WP_Error
 */
function handle_consultation(WP_REST_Request $request)
{
    $thanks = rest_ensure_response([
        'message' => __('Thank you. We have your note and will contact you to set up a time.', 'sage'),
    ]);

    // Honeypot: real visitors never see this field. Pretend it worked so bots learn nothing.
    if ($request->get_param('website') !== '') {
        return $thanks;
    }

    // Signed timestamp: reject forged values, instant submissions and very old pages.
    $time = (int) $request->get_param('ts');
    $elapsed = time() - $time;

    if (! hash_equals(form_signature($time), (string) $request->get_param('sig')) || $elapsed < 3 || $elapsed > DAY_IN_SECONDS) {
        return new WP_Error('bgl_form_expired', __('This form timed out. Please reload the page and try again.', 'sage'), ['status' => 400]);
    }

    // Rate limit: five requests an hour per address.
    $address = filter_var(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''), FILTER_VALIDATE_IP) ?: 'unknown';
    $limitKey = 'bgl_form_' . md5($address);
    $attempts = (int) get_transient($limitKey);

    if ($attempts >= 5) {
        return new WP_Error('bgl_form_limit', __('Too many requests. Please call the office instead.', 'sage'), ['status' => 429]);
    }

    $name = (string) $request->get_param('name');
    $contact = (string) $request->get_param('contact');
    $message = mb_substr((string) $request->get_param('message'), 0, 3000);
    $areas = consultation_areas();
    $area = (string) $request->get_param('area');
    $errors = [];

    if ($name === '' || mb_strlen($name) > 120) {
        $errors['name'] = __('Enter your name.', 'sage');
    }

    $isEmail = (bool) is_email($contact);
    $digits = strlen(preg_replace('/\D+/', '', $contact) ?? '');

    if (! $isEmail && ($digits < 10 || $digits > 15)) {
        $errors['contact'] = __('Enter a phone number with area code, or an email address.', 'sage');
    }

    if ($errors) {
        return new WP_Error('bgl_form_invalid', __('Please fix the marked fields.', 'sage'), ['status' => 422, 'fields' => $errors]);
    }

    set_transient($limitKey, $attempts + 1, HOUR_IN_SECONDS);

    /**
     * Where consultation requests are sent. Defaults to the site admin email.
     *
     * @param  string  $recipient  Email address.
     * @param  string  $area  Chosen legal area: school, estate or unsure.
     */
    $recipient = (string) apply_filters('bgl_consultation_recipient', get_option('admin_email'), $area);

    $body = implode("\n", [
        __('New consultation request from the website.', 'sage'),
        '',
        __('Name:', 'sage') . ' ' . $name,
        __('Phone or email:', 'sage') . ' ' . $contact,
        __('Needs help with:', 'sage') . ' ' . ($areas[$area] ?? $areas['unsure']),
        '',
        __('Message:', 'sage'),
        $message !== '' ? $message : __('(none)', 'sage'),
    ]);

    $headers = $isEmail ? ['Reply-To: ' . sanitize_email($contact)] : [];
    /* translators: %s is the visitor's name. */
    $sent = wp_mail($recipient, sprintf(__('Consultation request from %s', 'sage'), $name), $body, $headers);

    if (! $sent) {
        return new WP_Error('bgl_form_mail', __('We could not send your note. Please call the office instead.', 'sage'), ['status' => 500]);
    }

    return $thanks;
}
