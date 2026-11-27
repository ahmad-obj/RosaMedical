<?php
/** Template Name: Rosa Client Preview News */
if (! defined('ABSPATH')) { exit; }

$locale = function_exists('rosa_preview_locale') ? rosa_preview_locale() : 'en';
get_header();
get_template_part('template-parts/client-preview/news-page', null, ['locale' => $locale]);
get_footer();
