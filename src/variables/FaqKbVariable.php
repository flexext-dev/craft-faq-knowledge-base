<?php
declare(strict_types=1);

namespace flexext\faqkb\variables;

use flexext\faqkb\Plugin;
use Twig\Markup;

class FaqKbVariable
{
    /**
     * Returns published FAQ items for the current site (optionally filtered by category).
     */
    public function items(?string $category = null): array
    {
        $plugin = Plugin::getInstance();
        return $plugin ? $plugin->getFaq()->getPublishedItems($category) : [];
    }

    /**
     * Renders the WCAG 2.2 AA FAQ Accordion (and Pro search/pills/voting + FAQPage JSON-LD).
     */
    public function render(array $options = []): Markup
    {
        $plugin = Plugin::getInstance();
        $html = $plugin ? $plugin->getFaq()->renderAccordion($options) : '';
        return new Markup($html, 'UTF-8');
    }

    /**
     * Renders standalone Schema.org FAQPage JSON-LD script tag.
     */
    public function schema(?string $category = null): Markup
    {
        $plugin = Plugin::getInstance();
        $html = $plugin ? $plugin->getFaq()->renderSchemaTag($category) : '';
        return new Markup($html, 'UTF-8');
    }
}
