<?php

declare(strict_types=1);

namespace Itineris\GfGiftaidField;

use GF_Field;

use function array_keys;
use function array_values;
use function implode;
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
        if (! empty($data) && '' === trim((string) $this->label)) {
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
                        value="Yes"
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
                            <?php checked('Yes', $value); ?>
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
