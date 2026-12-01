<?php
declare(strict_types=1);

namespace flexext\faqkb;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterUrlRulesEvent;
use craft\helpers\UrlHelper;
use craft\web\twig\variables\CraftVariable;
use craft\web\UrlManager;
use flexext\faqkb\models\Settings;
use flexext\faqkb\services\FaqService;
use flexext\faqkb\variables\FaqKbVariable;
use yii\base\Event;

/**
 * FAQ Accordion & Knowledge Base for Craft CMS 4 & 5.
 * Native Craft Editions:
 *   - lite (Free): CP CRUD, WCAG 2.2 AA Light/Dark accordion, Schema.org FAQPage JSON-LD
 *   - pro  (Paid): Instant live search, category filter pills, CSRF-protected helpfulness voting, CSV export
 *
 * @method Settings getSettings()
 * @property-read FaqService $faq
 */
class Plugin extends BasePlugin
{
    public const VERSION = '1.0.0';
    public const EDITION_LITE = 'lite';
    public const EDITION_PRO = 'pro';

    public string $schemaVersion = '1.0.0';
    public bool $hasCpSettings = true;
    public bool $hasCpSection = true;

    public static function editions(): array
    {
        return [
            self::EDITION_LITE,
            self::EDITION_PRO,
        ];
    }

    public static function config(): array
    {
        return [
            'components' => [
                'faq' => FaqService::class,
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            static function (RegisterUrlRulesEvent $event): void {
                $event->rules['faq-knowledge-base'] = 'faq-knowledge-base/faq/index';
                $event->rules['faq-knowledge-base/save'] = 'faq-knowledge-base/faq/save';
                $event->rules['faq-knowledge-base/delete'] = 'faq-knowledge-base/faq/delete';
                $event->rules['faq-knowledge-base/export-csv'] = 'faq-knowledge-base/faq/export-csv';
            }
        );

        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_SITE_URL_RULES,
            static function (RegisterUrlRulesEvent $event): void {
                $event->rules['faq-knowledge-base/vote'] = 'faq-knowledge-base/faq/vote';
            }
        );

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            static function (Event $event): void {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('faqKb', FaqKbVariable::class);
            }
        );
    }

    public function getCpNavItem(): ?array
    {
        $item = parent::getCpNavItem();
        if ($item !== null) {
            $item['label'] = 'FAQ & Knowledge Base';
            $item['url'] = 'faq-knowledge-base';
        }
        return $item;
    }

    public function getFaq(): FaqService
    {
        /** @var FaqService $svc */
        $svc = $this->get('faq');
        return $svc;
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('faq-knowledge-base/settings', [
            'plugin'   => $this,
            'settings' => $this->getSettings(),
            'isPro'    => $this->is(self::EDITION_PRO),
            'cpUrl'    => UrlHelper::cpUrl('faq-knowledge-base'),
        ]);
    }
}
