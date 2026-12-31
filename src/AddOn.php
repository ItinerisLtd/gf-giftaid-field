<?php

declare(strict_types=1);

namespace Itineris\GfGiftaidField;

use GF_Fields;
use GFAddOn;
use GFAPI;
use GFFormsModel;

use function version_compare;

class AddOn extends GFAddOn
{
    private static ?self $_instance = null;

    protected $_version = GfGiftAidField::VERSION;
    protected $_slug = 'gf-giftaid-field';
    protected $_path = 'gf-giftaid-field/gf-giftaid-field.php';
    protected $_full_path = __DIR__;
    protected $_title = 'GF GiftAid Field';
    protected $_short_title = 'GF GiftAid Field';
    protected $_url = 'https://github.com/ItinerisLtd/gf-giftaid-field';

    public static function get_instance(): self
    {
        if (! self::$_instance instanceof self) {
            self::$_instance = new self();
        }

        return self::$_instance;
    }

    public function __construct()
    {
        $this->_min_gravityforms_version = MinimumRequirements::GRAVITY_FORMS_VERSION->value;

        parent::__construct();
    }

    public function minimum_requirements(): array
    {
        return MinimumRequirements::toArray();
    }

    public function pre_init(): void
    {
        parent::pre_init();

        if ($this->is_gravityforms_supported() && class_exists('GF_Field')) {
            GF_Fields::register(new GiftAidField());
        }
    }

    /**
     * Changes the saved value of existing entries from 'Yes' to 1, on versions below 2.0.0.
     *
     * @param string|false $previous_version
     */
    public function upgrade($previous_version): void
    {
        if (version_compare((string) $previous_version, '2.0.0', '>=')) {
            return;
        }

        /** @var \wpdb $wpdb */
        $wpdb = $GLOBALS['wpdb'];
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
        foreach (GFAPI::get_forms(null, null) as $form) {
            foreach (GFAPI::get_fields_by_type($form, ['gift_aid']) as $field) {
                $result = $wpdb->update(
                    GFFormsModel::get_entry_meta_table_name(),
                    ['meta_value' => '1'],
                    ['form_id' => $form['id'], 'meta_key' => (string) $field->id, 'meta_value' => 'Yes'],
                );
                if (false === $result) {
                    $this->log_error("Could not update the entries of form {$form['id']}, field {$field->id}.");
                }
            }
        }
        // phpcs:enable
    }

    public function scripts(): array
    {
        return [
            ...parent::scripts(),
            [
                'handle' => "{$this->_slug}-frontend",
                'src' => $this->get_base_url() . "/public/js/{$this->_slug}-frontend.js",
                'version' => $this->_version,
                'deps' => [],
                'in_footer' => true,
                // Enqueue conditions cannot exclude the admin, where the field type also matches.
                'enqueue' => is_admin() ? [] : [
                    ['field_types' => ['gift_aid']],
                ],
            ],
            [
                'handle' => "{$this->_slug}-admin",
                'src' => $this->get_base_url() . "/public/js/{$this->_slug}-admin.js",
                'version' => $this->_version,
                'deps' => [],
                'in_footer' => true,
                'enqueue' => [
                    [
                        'admin_page' => ['form_editor'],
                    ],
                ],
            ],
        ];
    }

    public function styles(): array
    {
        return [
            ...parent::styles(),
            [
                'handle' => $this->_slug,
                'src' => $this->get_base_url() . "/public/css/{$this->_slug}.css",
                'version' => $this->_version,
                'enqueue' => [
                    ['field_types' => ['gift_aid']],
                    ['admin_page' => ['form_editor', 'block_editor']],
                ],
            ],
        ];
    }
}
