<?php

declare(strict_types=1);

namespace RosaMedical\Core\Elementor\Widgets;

final class HomeHeroWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-home-hero'; }
    public function get_title(): string { return 'Rosa Home — Hero'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Hero');
        $this->addText('hero_eyebrow', 'Eyebrow', 'Rosa Medical');
        $this->addText('hero_title', 'Heading', 'Surgical instruments for professional procurement.');
        $this->addTextarea('hero_body', 'Body', 'Explore Rosa instrument families and contact our team for catalogue and quotation support.');
        $this->addText('hero_button', 'Button label', 'Browse products');
        $this->addMedia('image', 'Hero image');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('hero', ['image']); }
}

final class HomeWhoWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-home-who'; }
    public function get_title(): string { return 'Rosa Home — Who We Are'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Who We Are');
        $this->addText('who_eyebrow', 'Eyebrow', 'Who we are');
        $this->addText('who_title', 'Heading', 'Expect more than an instrument catalogue.');
        $this->addTextarea('who_body', 'Body', 'Rosa helps professional buyers identify instrument families, confirm catalogue references and prepare a clear quotation request.');
        $this->addText('who_button', 'Button label', 'Discover Rosa');
        $this->addText('stat_1_value', 'Statistic 1 value', '1000+');
        $this->addText('stat_1_label', 'Statistic 1 label', 'Happy Customers');
        $this->addText('stat_2_value', 'Statistic 2 value', '10K+');
        $this->addText('stat_2_label', 'Statistic 2 label', 'Products Sold');
        $this->addText('stat_3_value', 'Statistic 3 value', '8+');
        $this->addText('stat_3_label', 'Statistic 3 label', 'Years Experience');
        $this->addMedia('image', 'Section image');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('home-who', ['image']); }
}

final class HomeFeaturedWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-home-featured'; }
    public function get_title(): string { return 'Rosa Home — Featured Products'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Featured Products Support');
        $this->addText('featured_title', 'Section heading', 'Featured Products');
        $this->addText('benefit_1_title', 'Benefit 1 heading', 'Catalogue references');
        $this->addText('benefit_1_body', 'Benefit 1 text', 'Find the right family and reference.');
        $this->addText('benefit_2_title', 'Benefit 2 heading', 'Configuration clarity');
        $this->addText('benefit_2_body', 'Benefit 2 text', 'Review available instrument options before you request a quote.');
        $this->addText('benefit_3_title', 'Benefit 3 heading', 'Quotation support');
        $this->addText('benefit_3_body', 'Benefit 3 text', 'Share your requirement for a clear procurement conversation.');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('home-featured'); }
}

final class HomeFeatureBannerWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-home-feature-banner'; }
    public function get_title(): string { return 'Rosa Home — Feature Banner'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Feature Banner');
        $this->addText('feature_eyebrow', 'Eyebrow', 'Procurement support');
        $this->addText('feature_title', 'Heading', 'From catalogue reference to a clear quotation request.');
        $this->addTextarea('feature_body', 'Body', 'Browse instruments by family and share the exact references your procurement team needs.');
        $this->addText('feature_button', 'Button label', 'Contact us');
        $this->addMedia('image', 'Banner image');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('home-feature', ['image']); }
}

final class HomePromotionsWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-home-promotions'; }
    public function get_title(): string { return 'Rosa Home — Promotions'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Promotion Tiles');
        $this->addText('promo_1_title', 'Tile 1 heading', 'Surgical knives');
        $this->addText('promo_1_body', 'Tile 1 text', 'Browse family references');
        $this->addText('promo_2_title', 'Tile 2 heading', 'Precision scissors');
        $this->addText('promo_2_body', 'Tile 2 text', 'Straight and curved options');
        $this->addText('promo_3_title', 'Tile 3 heading', 'Punches and chisels');
        $this->addText('promo_3_body', 'Tile 3 text', 'Identify the instrument needed');
        $this->addText('promo_4_title', 'Tile 4 heading', 'Five instrument catalogues');
        $this->addText('promo_4_body', 'Tile 4 text', 'Start with the right family');
        $this->addMedia('image_1', 'Tile 1 image');
        $this->addMedia('image_2', 'Tile 2 image');
        $this->addMedia('image_3', 'Tile 3 image');
        $this->addMedia('image_4', 'Tile 4 image');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('home-promos', ['image_1', 'image_2', 'image_3', 'image_4']); }
}

final class HomeWhyWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-home-why'; }
    public function get_title(): string { return 'Rosa Home — Why Rosa'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Why Rosa');
        $this->addText('why_eyebrow', 'Eyebrow', 'ROSA');
        $this->addText('why_title', 'Heading', 'Support built around instrument procurement');
        $this->addText('why_1_title', 'Card 1 heading', 'Clear references');
        $this->addTextarea('why_1_body', 'Card 1 text', 'Work with family names and product references.');
        $this->addText('why_2_title', 'Card 2 heading', 'Exact configurations');
        $this->addTextarea('why_2_body', 'Card 2 text', 'Review the real options available for each instrument.');
        $this->addText('why_3_title', 'Card 3 heading', 'Direct support');
        $this->addTextarea('why_3_body', 'Card 3 text', 'Share requirements for quotation support.');
        $this->addMedia('image', 'Section image');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('home-why', ['image']); }
}

final class HomeProofWidget extends AbstractRosaSectionWidget
{
    public function get_name(): string { return 'rosa-home-proof'; }
    public function get_title(): string { return 'Rosa Home — Catalogue Strip'; }
    protected function register_controls(): void
    {
        $this->beginContentSection('Catalogue Strip');
        $this->addText('proof_1', 'Placeholder 1 label', 'Logo 1');
        $this->addText('proof_2', 'Placeholder 2 label', 'Logo 2');
        $this->addText('proof_3', 'Placeholder 3 label', 'Logo 3');
        $this->addText('proof_4', 'Placeholder 4 label', 'Logo 4');
        $this->addText('proof_5', 'Placeholder 5 label', 'Logo 5');
        $this->end_controls_section();
    }
    protected function render(): void { $this->renderSection('home-proof'); }
}
