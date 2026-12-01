# Release Notes for FAQ Accordion & Knowledge Base

## 1.0.0 - 2026-12-01
### Added
- Initial release for Craft CMS 4.5+ and 5.x with native `lite` (Free) and `pro` editions.
- Dedicated Control Panel CRUD manager for FAQ categories, questions, answers, ordering, and helpfulness stats.
- WCAG 2.2 AA Light & Dark mode semantic `<details>`/`<summary>` accordion rendered via `{{ craft.faqKb.render() }}`.
- Automatic `Schema.org FAQPage` JSON-LD generator escaped with `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`.
- Pro Edition: Instant live keyword search, interactive category filter pills, CSRF-protected helpfulness voting, and 1-click CSV export.
