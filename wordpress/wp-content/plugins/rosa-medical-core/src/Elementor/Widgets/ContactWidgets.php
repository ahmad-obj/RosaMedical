<?php

declare(strict_types=1);

namespace RosaMedical\Core\Elementor\Widgets;

final class ContactHeroWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-page-hero-contact'; }
    public function get_title(): string { return 'Rosa Contact — Page Hero'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Page Hero');
        $this->addText('page_eyebrow', 'Eyebrow', 'ROSA');
        $this->addText('page_title', 'Heading', 'Contact us');
        $this->addTextarea('page_body', 'Body', 'Get in touch and let us know how we can help.');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('page-hero', [], ['section' => 'contact']); }
}

final class ContactLayoutWidget extends AbstractRosaSectionWidget
{
    protected function is_dynamic_content(): bool { return true; }

    public function get_name(): string { return 'rosa-contact-layout'; }
    public function get_title(): string { return 'Rosa Contact — Conversation & Message'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Conversation & Message');

        // These live-recovery controls intentionally default to an empty value.
        // The public template can then fall back to the correct localized live
        // copy on existing EN/AR Elementor documents that predate the controls.
        $this->addText('conversation_eyebrow', 'Conversation eyebrow', '');
        $this->addText('conversation_title', 'Conversation heading', '');

        $this->addText('location_label', 'Location label', 'Location');
        $this->addText('phone_label', 'Phone label', 'Call us');
        $this->addText('email_label', 'Email label', 'Email us');
        $this->addText('form_title', 'Message card heading', '');
        $this->addText('field_name', 'Name field label', 'Name');
        $this->addText('field_phone', 'Phone field label', 'Phone');
        $this->addText('field_subject', 'Subject field label', 'Subject');
        $this->addText('field_email', 'Email field label', '');
        $this->addText('field_message', 'Message field label', 'Message');
        $this->addText('send_email', 'Send button label', '');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('contact-layout'); }
}

final class ContactMapWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-contact-map'; }
    public function get_title(): string { return 'Rosa Contact — Location Map'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Location Map');
        $this->addText('map_eyebrow', 'Eyebrow', 'OUR RIYADH LOCATION');
        $this->addText('map_button', 'Map button label', 'Open in Google Maps');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('contact-map'); }
}
