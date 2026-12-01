# FAQ Accordion & Knowledge Base for Craft CMS 4 & 5

Native WCAG 2.2 AA FAQ Accordion, Knowledge Base manager, and automated `Schema.org FAQPage` JSON-LD plugin for Craft CMS 4.5+ & 5.x — zero jQuery, zero external CDN dependencies, full Light & Dark mode contrast compliance.

## Editions (Native Craft Plugin Store Licensing)
- **Lite (Free):** Dedicated Craft Control Panel FAQ manager (Categories, Questions, Answers, Sort Order), 1-tag Twig helper (`{{ craft.faqKb.render() }}`), native semantic `<details>`/`<summary>` WCAG 2.2 AA accordion with Light & Dark themes, and automatic `Schema.org FAQPage` JSON-LD for Google & AI search engines.
- **Pro ($39):** Instant zero-dependency client-side keyword search box, interactive category filter pills, CSRF-protected helpfulness voting (*"Was this helpful? Yes / No"* with per-session rate limiting), voting analytics in CP, and 1-click CSV export.

## Installation
```bash
composer require flexext/craft-faq-knowledge-base
php craft plugin/install faq-knowledge-base
```

## Twig Usage
Render all published FAQs (with automatic `FAQPage` JSON-LD):
```twig
{{ craft.faqKb.render() }}
```

Filter by category or lock theme (`auto`, `light`, `dark`):
```twig
{{ craft.faqKb.render({ category: 'Billing', theme: 'auto' }) }}
```

Output standalone Schema.org `FAQPage` JSON-LD in `<head>`:
```twig
{{ craft.faqKb.schema() }}
```

## Requirements
- Craft CMS 4.5+ or 5.0+
- PHP 8.1 - 8.4
