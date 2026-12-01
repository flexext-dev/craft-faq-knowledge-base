# FAQ Accordion & Knowledge Base for Craft CMS 4 & 5

Native WCAG 2.2 AA FAQ Accordion, Knowledge Base manager, live keyword search, category pills, helpfulness voting, and automated `Schema.org FAQPage` JSON-LD plugin for Craft CMS 4.5+ & 5.x — zero jQuery, full Light & Dark mode contrast compliance.

## Included Features (Single Standard Edition)
- **Control Panel FAQ Manager:** Manage Categories, Questions, Answers, Sort Order, and Helpfulness Stats natively in Craft CP.
- **1-Tag Twig Rendering:** `{{ craft.faqKb.render() }}` or filter by category `{{ craft.faqKb.render({ category: 'Billing' }) }}`.
- **Automated `Schema.org FAQPage` JSON-LD:** Safely JSON-encoded with `JSON_HEX_TAG` for Google Rich Results and AI Search Engines.
- **Instant Live Search & Category Filter Pills:** Zero-dependency instant client-side filtering and category tabs.
- **Helpfulness Voting & CSV Export:** CSRF-protected Yes/No voting with session rate limiting + 1-click CSV export.

## Installation
```bash
composer require flexext/craft-faq-knowledge-base
php craft plugin/install faq-knowledge-base
```

## Requirements
- Craft CMS 4.5+ or 5.0+
- PHP 8.1 - 8.4
