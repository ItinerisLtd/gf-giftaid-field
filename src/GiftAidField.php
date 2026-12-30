<?php

declare(strict_types=1);

namespace Itineris\GfGiftaidField;

use GF_Field;

use function array_keys;
use function array_values;
use function number_format;
use function ob_get_clean;
use function ob_start;
use function sprintf;
use function str_replace;
use function trim;

class GiftAidField extends GF_Field
{
    public string $type = 'gift_aid';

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

    /**
     * The description is below the checkbox unless the field itself says otherwise.
     * The form setting is ignored, as Gravity Forms treats an unsaved one as "above".
     *
     * @param array $form
     */
    public function is_description_above($form): bool
    {
        return 'above' === $this->descriptionPlacement && parent::is_description_above($form);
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
        $giftaidImage = plugins_url('public/img/giftaid.svg', __DIR__);
        $selectedPriceField = $this->selectedPriceField ?? '';
        $isDescriptionAbove = $this->is_description_above($form);
        $logoId = "giftaid_logo_{$this->formId}_{$id}";
        $checkboxId = "gift-check-{$this->formId}-{$id}";
        $wrapperId = $this->get_first_input_id($form);

        ob_start();
        ?>
        <div
            class="gift-box-wrapper gf-giftaid-field"
            role="group"
            aria-labelledby="<?php echo esc_attr($logoId); ?>"
            <?php if (!empty($selectedPriceField)) : ?>
                data-selected-price-field-id="<?php echo esc_attr($selectedPriceField); ?>"
            <?php endif; ?>
        >

            <div class="giftaid-logo">
                <img
                    id="<?php echo esc_attr($logoId); ?>"
                    src="<?php echo esc_url($giftaidImage); ?>"
                    alt="<?php esc_attr_e('Gift Aid', 'itineris-gf-giftaid-field'); ?>"
                    width="171"
                    height="60"
                    loading="lazy"
                >
            </div>

            <div class="description" aria-live="polite" aria-atomic="true">
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php echo wpautop(wp_kses_post($this->get_calculated_gift())); ?>
            </div>

            <?php if ($isDescriptionAbove) : ?>
                <?php $this->renderDescription(); ?>
            <?php endif; ?>

            <div class="gift-box-form-wrapper">
                <div class="ginput_container ginput_container_checkbox">
                    <div class="gfield_checkbox" id="<?php echo esc_attr($wrapperId); ?>">
                        <div class="gchoice gchoice_<?php echo esc_attr($id); ?>">
                            <input
                                class="gfield-choice-input"
                                id="<?php echo esc_attr($checkboxId); ?>"
                                name="input_<?php echo esc_attr($id); ?>"
                                type="checkbox"
                                value="Yes"
                                <?php if ($this->isRequired) : ?>
                                    aria-required="true"
                                <?php endif; ?>
                                aria-invalid="<?php echo $this->failed_validation ? 'true' : 'false'; ?>"
                                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <?php echo $this->get_aria_describedby(); ?>
                                <?php if (! $is_form_editor) : ?>
                                    <?php checked('Yes', $value); ?>
                                <?php endif; ?>
                            >
                            <label for="<?php echo esc_attr($checkboxId); ?>">
                                <?php echo wp_kses_post($this->getCheckboxLabel()); ?>
                                <?php if ($this->isRequired) : ?>
                                    <?php echo wp_kses_post($this->get_required_indicator()); ?>
                                <?php endif; ?>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (! $isDescriptionAbove) : ?>
                <?php $this->renderDescription(); ?>
            <?php endif; ?>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * @param string|array $value
     * @param bool         $force_frontend_label
     * @param array        $form
     */
    public function get_field_content($value, $force_frontend_label, $form): string
    {
        $form_id = $form['id'];
        $admin_buttons = $this->get_admin_buttons();
        $is_entry_detail = $this->is_entry_detail();
        $is_form_editor = $this->is_form_editor();
        $is_admin = $is_entry_detail || $is_form_editor;
        $field_label = $this->get_field_label($force_frontend_label, $value);
        $field_id = ($is_admin || 0 === $form_id) ? "input_{$this->id}" : "input_{$form_id}_{$this->id}";

        if ($is_admin) {
            return sprintf(
                '%s<label class="gfield_label gform-field-label" for="%s">%s</label>{FIELD}',
                $admin_buttons,
                $field_id,
                esc_html($field_label),
            );
        }

        $validation_message = $this->getValidationMessage((int) $form_id);
        $is_validation_above = 'above' === ($form['validationPlacement'] ?? '');

        return $is_validation_above ? "{$validation_message}{FIELD}" : "{FIELD}{$validation_message}";
    }

    private function renderDescription(): void
    {
        if (empty($this->description)) {
            return;
        }

        ?>
        <div class="details-description" id="<?php echo esc_attr("gfield_description_{$this->formId}_{$this->id}"); ?>">
            <?php echo wp_kses_post($this->description); ?>
        </div>
        <?php
    }

    private function getCheckboxLabel(): string
    {
        $label = trim((string) $this->checkboxLabel);

        return '' === $label ? __('Yes, please claim Gift Aid', 'itineris-gf-giftaid-field') : $label;
    }

    private function getValidationMessage(int $form_id): string
    {
        if (!$this->failed_validation || empty($this->validation_message)) {
            return '';
        }

        return sprintf(
            '<div id="%s" class="gfield_description validation_message gfield_validation_message">%s</div>',
            esc_attr("validation_message_{$form_id}_{$this->id}"),
            wp_kses_post($this->validation_message),
        );
    }

    public function get_calculated_gift(): string
    {
        // phpcs:ignore Generic.Files.LineLength.TooLong
        $calculationText = 'With Gift Aid, your donation of {{ donation }} would be worth {{ calculated_giftaid }} at no extra cost to you.';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $donation = absint($_GET['amount'] ?? 0);
        $amount = ($donation * 25) / 100;
        $totalAmt = $donation + $amount;
        $displayNum = number_format((float) $totalAmt, 2, '.', '');
        $searchReplace = [
            '{{ donation }}' => "<span>£<span class=\"gform_donation_total\">{$donation}</span></span>",
            // phpcs:ignore Generic.Files.LineLength.TooLong
            '{{ calculated_giftaid }}' => "<strong>£<span class=\"gform_donation_gifttotal\">{$displayNum}</span></strong>",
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
