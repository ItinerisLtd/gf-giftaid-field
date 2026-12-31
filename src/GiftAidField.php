<?php

declare(strict_types=1);

namespace Itineris\GfGiftaidField;

use GF_Field;
use GFCommon;

use function array_keys;
use function array_values;
use function implode;
use function in_array;
use function ob_get_clean;
use function ob_start;
use function str_replace;
use function trim;

class GiftAidField extends GF_Field
{
    public string $type = 'gift_aid';

    /**
     * The label is hidden, as the logo shows the same name.
     * It names the field for screen readers, so a blank one becomes 'Gift Aid'.
     * The description is below the checkbox unless the field itself says otherwise.
     *
     * @param array|GF_Field $data
     */
    public function __construct($data = [])
    {
        parent::__construct($data);
        $this->labelPlacement = 'hidden_label';
        $this->descriptionPlacement = $this->descriptionPlacement ?: 'below';

        // The type is registered with an empty field, before translations can be loaded.
        if (empty($data)) {
            return;
        }

        $this->choices = [['text' => __('Yes', 'itineris-gf-giftaid-field'), 'value' => '1']];
        if ('' === trim((string) $this->label)) {
            $this->label = __('Gift Aid', 'itineris-gf-giftaid-field');
        }
    }

    public function get_form_editor_field_title(): string
    {
        return esc_attr__('Gift aid field', 'itineris-gf-giftaid-field');
    }

    public function get_form_editor_field_description(): string
    {
        return esc_attr__(
            'Offers a “yes/no” checkbox to allow a user to give permission for you to claim GiftAid on their behalf.',
            'itineris-gf-giftaid-field',
        );
    }

    public function get_form_editor_field_icon(): string
    {
        return 'gform-icon--consent';
    }

    public function get_form_editor_button(): array
    {
        return [
            'group' => 'pricing_fields',
            'text'  => $this->get_form_editor_field_title(),
        ];
    }

    public function get_form_editor_field_settings(): array
    {
        return [
            'selected_price_field_setting',
            'label_setting',
            'label_placement_setting',
            'description_setting',
            'rules_setting',
            'error_message_setting',
            'css_class_setting',
            'conditional_logic_field_setting',
            'checkbox_label_setting',
        ];
    }

    public function is_value_submission_array(): bool
    {
        return true;
    }

    public function get_field_css_class(): string
    {
        return 'gfield--type-choice';
    }

    /**
     * @param array $form
     */
    public function get_field_container_tag($form): string
    {
        return 'fieldset';
    }

    /**
     * The suffix matches the Consent field, and lets conditional logic find the checkbox.
     *
     * @param array $form
     */
    public function get_first_input_id($form): string
    {
        $input_id = parent::get_first_input_id($form);

        return "{$input_id}_1";
    }

    /**
     * @param array        $form
     * @param string|array $value
     * @param ?array       $entry
     *
     * @return string
     */
    public function get_field_input($form, $value = '', $entry = null): string
    {
        $id = (int) $this->id;
        $is_form_editor = $this->is_form_editor();
        // A setting with a single field can be an ID instead of a list.
        $selectedPriceFields = implode(',', (array) $this->selectedPriceField);
        // The entry screen only shows the input, so the description has to be part of it.
        $hasDescriptionInside = ! empty($this->description)
            && ($this->is_description_above($form) || $this->is_entry_detail());
        $checkboxId = $this->get_first_input_id($form);

        ob_start();
        ?>
        <div
            class="ginput_container ginput_container_gift_aid"
            <?php if ('' !== $selectedPriceFields) : ?>
                data-selected-price-field-id="<?php echo esc_attr($selectedPriceFields); ?>"
            <?php endif; ?>
        >

            <div class="gfield_gift_aid_logo">
                <img
                    src="<?php echo esc_url(plugins_url('public/img/giftaid.svg', __DIR__)); ?>"
                    alt=""
                    width="171"
                    height="60"
                    loading="lazy"
                >
            </div>

            <div class="gfield_gift_aid_summary" aria-live="polite" aria-atomic="true">
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php echo wpautop(wp_kses_post($this->get_calculated_gift())); ?>
            </div>

            <?php if ($hasDescriptionInside) : ?>
                <?php echo wp_kses_post($this->get_description($this->description, 'gfield_description')); ?>
            <?php endif; ?>

            <div class="gfield_checkbox gfield_gift_aid_choice">
                <div class="gchoice">
                    <input
                        class="gfield-choice-input"
                        id="<?php echo esc_attr($checkboxId); ?>"
                        name="input_<?php echo esc_attr($id); ?>"
                        type="checkbox"
                        value="1"
                        <?php if ($this->isRequired) : ?>
                            aria-required="true"
                        <?php endif; ?>
                        aria-invalid="<?php echo $this->should_show_validation_error() ? 'true' : 'false'; ?>"
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php echo $this->get_aria_describedby(); ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php echo $this->get_tabindex(); ?>
                        <?php disabled($is_form_editor); ?>
                        <?php if (! $is_form_editor) : ?>
                            <?php checked($this->isTicked($value)); ?>
                        <?php endif; ?>
                    >
                    <label
                        class="gform-field-label gform-field-label--type-inline gfield_gift_aid_label"
                        for="<?php echo esc_attr($checkboxId); ?>"
                    >
                        <?php echo wp_kses_post($this->getCheckboxLabel()); ?>
                        <?php if ($this->isRequired) : ?>
                            <?php echo wp_kses_post($this->get_required_indicator()); ?>
                        <?php endif; ?>
                    </label>
                </div>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * A description above the checkbox is part of the input, so that it stays below the donation text.
     *
     * @param string|array $value
     * @param bool         $force_frontend_label
     * @param array        $form
     */
    public function get_field_content($value, $force_frontend_label, $form): string
    {
        $content = parent::get_field_content($value, $force_frontend_label, $form);

        return $this->is_description_above($form)
            ? str_replace($this->get_description($this->description, 'gfield_description'), '', $content)
            : $content;
    }

    /**
     * A required field needs a value that is saved as a declaration.
     *
     * @param int $form_id
     */
    public function is_value_submission_empty($form_id): bool
    {
        return ! $this->isTicked(rgpost("input_{$this->id}"));
    }

    /**
     * A declaration is only saved for a value that ticks the checkbox.
     * Integrations can send other text, such as 'No'.
     *
     * @param string|array $value
     * @param array        $form
     * @param string       $input_name
     * @param int          $entry_id
     * @param array        $entry
     * @param string       $repeater_index
     */
    public function get_value_save_input($value, $form, $input_name, $entry_id, $entry, $repeater_index = ''): string
    {
        return $this->isTicked($value) ? '1' : '';
    }

    /**
     * @param string|array $value
     * @param array        $entry
     * @param string       $field_id
     * @param array        $columns
     * @param array        $form
     */
    public function get_value_entry_list($value, $entry, $field_id, $columns, $form): string
    {
        return esc_html($this->getDisplayValue($value, true));
    }

    /**
     * Only the entry view and the printed entry show 'No'.
     * Gravity Forms also asks for the screen value while it builds emails, to find out whether a section is empty.
     *
     * @param string|array $value
     * @param array        $entry
     * @param bool         $use_text
     * @param string       $format
     * @param string       $media
     */
    public function get_value_entry_detail(
        $value,
        $entry = [],
        $use_text = false,
        $format = 'html',
        $media = 'screen'
    ): string {
        $isEntryPage = $this->is_entry_detail() || 'print-entry' === rgget('gf_page');
        $displayValue = $this->getDisplayValue($value, 'screen' === $media && $isEntryPage);

        return 'html' === $format ? esc_html($displayValue) : $displayValue;
    }

    /**
     * {all_fields:value} gives the saved value, as for the choice fields of Gravity Forms.
     *
     * @param string|array $value
     * @param array        $entry
     * @param bool         $use_text
     * @param string       $format
     */
    public function get_value_all_fields_merge_tag($value, $entry, $use_text, $format): string
    {
        if ($use_text) {
            return parent::get_value_all_fields_merge_tag($value, $entry, $use_text, $format);
        }

        return 'html' === $format ? esc_html((string) $value) : (string) $value;
    }

    /**
     * The 'value' modifier gives the saved value.
     *
     * @param string|array $value
     * @param string       $input_id
     * @param array        $entry
     * @param array        $form
     * @param string       $modifier
     * @param string|array $raw_value
     * @param bool         $url_encode
     * @param bool         $esc_html
     * @param string       $format
     * @param bool         $nl2br
     */
    public function get_value_merge_tag(
        $value,
        $input_id,
        $entry,
        $form,
        $modifier,
        $raw_value,
        $url_encode,
        $esc_html,
        $format,
        $nl2br
    ): string {
        $shouldUseSavedValue = in_array('value', $this->get_modifiers(), true);

        return GFCommon::format_variable_value(
            $shouldUseSavedValue ? (string) $raw_value : $this->getDisplayValue($raw_value, false),
            $url_encode,
            $esc_html || 'html' === $format,
            $format,
            $nl2br,
        );
    }

    /**
     * Used for the CSV export and the values sent to other add-ons.
     * Add-ons get a blank value, as some of them read any text, even 'No', as true.
     *
     * @param string|array $value
     * @param array        $entry
     * @param string|int   $input_id
     * @param bool         $use_text
     * @param bool         $is_csv
     */
    protected function format_value_export(
        $value,
        $entry,
        $input_id = '',
        $use_text = false,
        $is_csv = false
    ): string {
        return $this->getDisplayValue($value, $is_csv);
    }

    public function get_filter_operators(): array
    {
        return ['is', 'isnot'];
    }

    /**
     * Entries, drafts, links and cached pages from before 2.0.0 have the value 'Yes'.
     *
     * @param string|array|null $value
     */
    private function isTicked($value): bool
    {
        return 'Yes' === $value || ! empty($this->get_selected_choice($value));
    }

    /**
     * @param string|array|null $value
     */
    private function getDisplayValue($value, bool $shouldShowNo): string
    {
        $displayValue = $this->get_selected_choice_output($value, '', true);

        return '' === $displayValue && $shouldShowNo ? __('No', 'itineris-gf-giftaid-field') : $displayValue;
    }

    private function getCheckboxLabel(): string
    {
        $label = trim((string) $this->checkboxLabel);

        return '' === $label ? __('Yes, please claim Gift Aid', 'itineris-gf-giftaid-field') : $label;
    }

    public function get_calculated_gift(): string
    {
        // phpcs:ignore Generic.Files.LineLength.TooLong
        $calculationText = 'With Gift Aid, your donation of {{ donation }} would be worth {{ calculated_giftaid }} at no extra cost to you.';
        $searchReplace = [
            '{{ donation }}' => '<span>£<span class="gform_donation_total">0.00</span></span>',
            '{{ calculated_giftaid }}' => '<strong>£<span class="gform_donation_gifttotal">0.00</span></strong>',
        ];

        return str_replace(
            array_keys($searchReplace),
            array_values($searchReplace),
            $calculationText,
        );
    }

    public function sanitize_settings(): void
    {
        parent::sanitize_settings();
        $this->checkboxLabel = $this->maybe_wp_kses($this->checkboxLabel);
    }
}
