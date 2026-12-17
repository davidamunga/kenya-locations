<?php
/**
 * Dev stack only: send every email to the Mailpit container instead of the internet.
 * Inbox: http://localhost:8025 (override with MAILPIT_PORT).
 */
add_action('phpmailer_init', static function ($mailer): void {
    $mailer->isSMTP();
    $mailer->Host = 'mailpit';
    $mailer->Port = 1025;
    $mailer->SMTPAuth = false;
    $mailer->SMTPAutoTLS = false;
});

// WordPress defaults the sender to wordpress@<host>, and "localhost" is not a valid address.
add_filter('wp_mail_from', static fn (): string => 'wordpress@example.test');
