<?php

declare(strict_types=1);

namespace RosaMedical\Core\Elementor\Widgets;

final class AboutHeroWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-page-hero-about'; }
    public function get_title(): string { return 'Rosa About — Page Hero'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Page Hero');
        $this->addText('page_eyebrow', 'Eyebrow', 'ROSA');
        $this->addText('page_title', 'Heading', 'About us');
        $this->addTextarea('page_body', 'Body', 'Learn about Rosa’s approach to medical-instrument discovery and procurement support.');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('page-hero', [], ['section' => 'about']); }
}

final class AboutWhoWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-about-who'; }
    public function get_title(): string { return 'Rosa About — Who We Are'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Who We Are');
        $this->addText('who_eyebrow', 'Eyebrow', 'Who we are');
        $this->addText('who_title', 'Heading', 'A focused medical-instrument supply partner.');
        $this->addTextarea('who_body', 'Body', 'Rosa helps buyers navigate instrument families and catalogue references, then contact the team for procurement support.');
        $this->addMedia('image', 'Section image');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('about-who', ['image']); }
}

final class AboutStatsWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-about-stats'; }
    public function get_title(): string { return 'Rosa About — Statistics'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Statistics');
        $this->addText('stat_1_value', 'Statistic 1 value', '1000+');
        $this->addText('stat_1_label', 'Statistic 1 label', 'Happy Customers');
        $this->addText('stat_2_value', 'Statistic 2 value', '10K+');
        $this->addText('stat_2_label', 'Statistic 2 label', 'Products Sold');
        $this->addText('stat_3_value', 'Statistic 3 value', '8+');
        $this->addText('stat_3_label', 'Statistic 3 label', 'Years Experience');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('about-stats'); }
}

final class AboutCardsWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-about-cards'; }
    public function get_title(): string { return 'Rosa About — Information Cards'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Information Cards');
        $this->addText('card_1_title', 'Card 1 heading', 'Focused Expertise');
        $this->addTextarea('card_1_body', 'Card 1 text', 'Our work centers on surgical and dental instrumentation, with careful attention to product type, specification, and intended use.');
        $this->addText('card_2_title', 'Card 2 heading', 'Trusted Quality');
        $this->addTextarea('card_2_body', 'Card 2 text', 'We value consistency, precision, and dependable product standards across the Rosa Medical range.');
        $this->addText('card_3_title', 'Card 3 heading', 'Client Commitment');
        $this->addTextarea('card_3_body', 'Card 3 text', 'We believe in clear communication, responsive service, and building dependable long-term relationships with our customers.');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('about-cards'); }
}

final class AboutFeatureWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-about-feature'; }
    public function get_title(): string { return 'Rosa About — Feature Banner'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Feature Banner');
        $this->addText('feature_eyebrow', 'Eyebrow', 'ROSA');
        $this->addText('feature_title', 'Heading', 'Details matter here');
        $this->addTextarea('feature_body', 'Body', 'A few millimetres, a different curve, or a different edge can completely change an instrument. That is why precision sits at the centre of how Rosa Medical presents and supplies its range.');
        $this->addMedia('image', 'Banner image');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('about-feature', ['image']); }
}

final class AboutWhyWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-about-why'; }
    public function get_title(): string { return 'Rosa About — Why Rosa'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Why Rosa');
        $this->addText('why_title', 'Heading', 'Support built around instrument procurement');
        $this->addText('why_1_title', 'Card 1 heading', 'Organized families');
        $this->addTextarea('why_1_body', 'Card 1 text', 'Browse instruments across five primary families.');
        $this->addText('why_2_title', 'Card 2 heading', 'Shareable references');
        $this->addTextarea('why_2_body', 'Card 2 text', 'Use product names and references when contacting Rosa.');
        $this->addText('why_3_title', 'Card 3 heading', 'Direct contact');
        $this->addTextarea('why_3_body', 'Card 3 text', 'Use email or phone for procurement support.');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('about-why'); }
}

final class AboutProofWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-about-proof'; }
    public function get_title(): string { return 'Rosa About — Careful where it matters'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Careful where it matters');
        $this->addText('proof_eyebrow', 'Eyebrow', 'Careful where it matters.');
        $this->addText('proof_title', 'Heading', 'Careful where it matters.');
        $this->addTextarea('proof_body', 'Body', 'Surgical instruments are defined by small details. We pay attention to those details while keeping the way we work straightforward and dependable.');
        $this->addText('proof_1_title', 'Point 1 heading', 'Attention to Detail');
        $this->addTextarea('proof_1_body', 'Point 1 text', 'We take the small differences in instruments and specifications seriously.');
        $this->addText('proof_2_title', 'Point 2 heading', 'Straightforward Process');
        $this->addTextarea('proof_2_body', 'Point 2 text', 'Clear information and direct communication without unnecessary complexity.');
        $this->addText('proof_3_title', 'Point 3 heading', 'Long-Term Thinking');
        $this->addTextarea('proof_3_body', 'Point 3 text', 'We aim to build dependable working relationships rather than treat every enquiry as a one-off transaction.');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('about-proof'); }
}
