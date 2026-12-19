# Accessibility Statement — FlexExt FAQ & Knowledge Base (Schema.org FAQPage)

**Package:** `flexext/craft-faq-knowledge-base`
**Version Covered:** `1.0.2`
**Craft CMS Compatibility:** Craft CMS 4.5+ and Craft CMS 5.0+
**Last Reviewed:** December 19, 2026

## Standards Targeted

This plugin is developed with the goal of conforming to:

- **WCAG 2.2 Level AA** for all Control Panel views and any frontend output rendered by the plugin.
- **ATAG 2.0 Part A** (Authoring Tool Accessibility Guidelines) for Control Panel authoring and configuration screens, building on Craft CMS's native Control Panel UI components and form macros (`_includes/forms.twig`).

## Scope & Screens Covered

### Control Panel Screens
- FAQ Manager (`src/templates/cp/index.twig`) — Control Panel interface for creating, ordering, and categorizing FAQ items.
- Plugin Settings (`src/templates/settings.twig`) — native Craft CP fields for JSON-LD `FAQPage` output and accordion behavior.

### Frontend / Storefront Output
Semantic accordion markup using native `<button>` triggers with `aria-expanded` / `aria-controls` (or native `<details>`/`<summary>`), keyboard operable via `Tab`, `Enter`, and `Space`, plus `Schema.org FAQPage` JSON-LD.

## How Accessibility Was Checked

- Built with Craft CMS native Control Panel components, form labels, and field instructions wherever possible to inherit Craft's accessible UI patterns.
- Reviewed via static HTML/ARIA inspection and WCAG 2.2 AA color contrast checks in both light and dark themes.
- Verified keyboard-only navigation (`Tab`, `Shift+Tab`, `Enter`, `Space`, `Escape`) across settings and dashboard controls.
- Verified with browser zoom up to 200% and reduced-motion preferences where animations or transitions are used.

## Known Limitations & Honest Status

- Frontend color contrast depends on the site's Twig template styles when custom CSS overrides are applied.
- Control Panel screens have been checked via keyboard navigation and static HTML inspection, but have not yet undergone formal third-party screen reader testing (NVDA, JAWS, VoiceOver).

## Reporting Accessibility Issues

If you encounter any screen, control, keyboard trap, contrast issue, or assistive-technology barrier while using this plugin in the Craft Control Panel or on the frontend, please let us know:

- **GitHub Issues:** https://github.com/flexext-dev/craft-faq-knowledge-base/issues
- **Email:** contact@flexext.dev
- **Support Portal:** https://flexext.dev/support

Please include your Craft CMS version, plugin version, browser/assistive technology used, and the screen or action affected. We aim to acknowledge accessibility reports within 2 business days and prioritize fixes in upcoming patch releases.
