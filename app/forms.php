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
            // Answers keyed by field key. The fields themselves come from Theme Settings, never from the request.
            'fields' => ['type' => 'object', 'default' => []],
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

    $submitted = (array) $request->get_param('fields');
    $settings = settings();
    $errors = [];
    $lines = [];
    $replyTo = '';
    $name = '';
    $area = 'school';

    foreach (form_fields() as $field) {
        $raw = $submitted[$field['key']] ?? '';
        $raw = is_scalar($raw) ? (string) $raw : '';
        $value = $field['type'] === 'textarea' ? mb_substr(sanitize_textarea_field($raw), 0, 3000) : mb_substr(sanitize_text_field($raw), 0, 200);
        $digits = strlen(preg_replace('/\D+/', '', $value) ?? '');
        $isPhone = $digits >= 10 && $digits <= 15;

        if ($field['type'] === 'checkbox') {
            $value = $value !== '' ? __('Yes', 'sage') : '';
        }

        if ($value === '') {
            if ($field['required']) {
                $errors[$field['key']] = __('Fill in this field.', 'sage');
            }

            $lines[] = $field['label'] . ': ' . __('(empty)', 'sage');

            continue;
        }

        // Each kind of field has its own check.
        $problem = match ($field['type']) {
            'email' => is_email($value) ? '' : __('Enter an email address, like name@example.com.', 'sage'),
            'tel' => $isPhone ? '' : __('Enter a phone number with area code.', 'sage'),
            'contact' => is_email($value) || $isPhone ? '' : __('Enter a phone number with area code, or an email address.', 'sage'),
            'select', 'radio' => in_array($value, $field['options'], true) ? '' : __('Choose one of the options.', 'sage'),
            default => '',
        };

        if ($problem !== '') {
            $errors[$field['key']] = $problem;

            continue;
        }

        if ($replyTo === '' && is_email($value)) {
            $replyTo = sanitize_email($value);
        }

        if ($name === '' && $field['type'] === 'text') {
            $name = $value; // the first short text answer names the request in the email subject
        }

        if (in_array($field['type'], ['select', 'radio'], true) && $settings['estate_answer'] !== '' && $value === $settings['estate_answer']) {
            $area = 'estate';
        }

        $lines[] = $field['label'] . ($field['type'] === 'textarea' ? ":\n" : ': ') . $value;
    }

    if ($errors) {
        return new WP_Error('bgl_form_invalid', __('Please fix the marked fields.', 'sage'), ['status' => 422, 'fields' => $errors]);
    }

    set_transient($limitKey, $attempts + 1, HOUR_IN_SECONDS);

    /**
     * Where consultation requests are sent. Defaults to the site admin email.
     *
     * @param  string  $recipient  Email address.
     * @param  string  $area  Where the request belongs: school or estate.
     */
    $recipient = (string) apply_filters('bgl_consultation_recipient', get_option('admin_email'), $area);

    $body = __('New consultation request from the website.', 'sage') . "\n\n" . implode("\n", $lines);
    $headers = $replyTo !== '' ? ['Reply-To: ' . $replyTo] : [];
    $subject = $name !== ''
        /* translators: %s is the visitor's name. */
        ? sprintf(__('Consultation request from %s', 'sage'), $name)
        : __('Consultation request from the website', 'sage');
    $sent = wp_mail($recipient, $subject, $body, $headers);

    if (! $sent) {
        return new WP_Error('bgl_form_mail', __('We could not send your note. Please call the office instead.', 'sage'), ['status' => 500]);
    }

    return $thanks;
}
