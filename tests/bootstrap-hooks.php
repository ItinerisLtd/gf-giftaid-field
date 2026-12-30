<?php

declare(strict_types=1);

// Gravity Forms creates its tables on init. Fail loudly if it didn't, and start each run from empty tables.
add_action('init', static function (): void {
    /** @var wpdb $wpdb */
    $wpdb = $GLOBALS['wpdb'];
    $entryTable = "{$wpdb->prefix}gf_entry";

    if ($entryTable !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $entryTable))) {
        throw new RuntimeException('Gravity Forms tables were not installed.');
    }

    $tablePattern = "{$wpdb->esc_like("{$wpdb->prefix}gf_")}%";
    foreach ($wpdb->get_col($wpdb->prepare('SHOW TABLES LIKE %s', $tablePattern)) as $table) {
        $wpdb->query($wpdb->prepare('TRUNCATE TABLE %i', $table));
    }
}, 11);
