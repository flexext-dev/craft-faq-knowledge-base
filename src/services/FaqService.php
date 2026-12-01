<?php
declare(strict_types=1);

namespace flexext\faqkb\services;

use Craft;
use craft\base\Component;
use craft\db\Query;
use craft\helpers\Html;
use craft\helpers\UrlHelper;
use flexext\faqkb\migrations\Install;
use flexext\faqkb\Plugin;

class FaqService extends Component
{
    public function getPublishedItems(?string $category = null, ?int $siteId = null): array
    {
        if (!Craft::$app->getDb()->tableExists(Install::TABLE)) {
            return [];
        }
        $targetSite = $siteId ?? (int)Craft::$app->getSites()->getCurrentSite()->id;
        $q = (new Query())
            ->from(Install::TABLE)
            ->where(['enabled' => 1, 'siteId' => $targetSite])
            ->orderBy(['sortOrder' => SORT_ASC, 'id' => SORT_ASC]);

        if ($category !== null && trim($category) !== '') {
            $q->andWhere(['category' => trim($category)]);
        }

        return $q->all();
    }

    public function buildFaqSchemaJson(array $items): string
    {
        if (empty($items)) {
            return '';
        }
        $entities = [];
        foreach ($items as $item) {
            $q = trim((string)($item['question'] ?? ''));
            $a = trim(strip_tags((string)($item['answer'] ?? '')));
            if ($q === '' || $a === '') {
                continue;
            }
            $entities[] = [
                '@type'          => 'Question',
                'name'           => $q,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text'  => $a,
                ],
            ];
        }
        if (empty($entities)) {
            return '';
        }
        return json_encode([
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => $entities,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '';
    }

    public function renderSchemaTag(?string $category = null): string
    {
        $items = $this->getPublishedItems($category);
        $json = $this->buildFaqSchemaJson($items);
        if ($json === '') {
            return '';
        }
        return '<script type="application/ld+json">' . $json . '</script>';
    }

    public function renderAccordion(array $options = []): string
    {
        $plugin = Plugin::getInstance();
        if ($plugin === null) {
            return '';
        }
        $settings = $plugin->getSettings();
        $isPro = $plugin->is(Plugin::EDITION_PRO);

        $category = isset($options['category']) && is_string($options['category']) ? trim($options['category']) : null;
        $theme = isset($options['theme']) && in_array($options['theme'], ['auto', 'light', 'dark'], true)
            ? $options['theme']
            : $settings->theme;

        $items = $this->getPublishedItems($category);
        if (empty($items)) {
            return '';
        }

        $categories = [];
        foreach ($items as $it) {
            $c = trim((string)($it['category'] ?? 'General')) ?: 'General';
            $categories[$c] = true;
        }
        $catList = array_keys($categories);

        $uid = 'flx-faq-' . substr(md5((string)mt_rand() . implode('|', array_column($items, 'id'))), 0, 8);
        $showSearch = $isPro && $settings->enableSearch;
        $showPills = $isPro && $settings->enableCategoryPills && count($catList) > 1 && $category === null;
        $showVoting = $isPro && $settings->enableVoting;

        $voteEndpoint = UrlHelper::siteUrl('faq-knowledge-base/vote');
        $csrfName = Craft::$app->getConfig()->getGeneral()->csrfTokenName;
        $csrfToken = Craft::$app->getRequest()->getCsrfToken();

        $out = $this->renderStyles();
        $out .= '<section class="flx-faq-wrap" id="' . Html::encode($uid) . '" data-flx-theme="' . Html::encode($theme) . '" aria-label="Frequently Asked Questions">';

        if ($showSearch) {
            $out .= '<div class="flx-faq-search-row">'
                . '<label class="flx-sr-only" for="' . Html::encode($uid) . '-q">Search FAQs</label>'
                . '<input type="search" id="' . Html::encode($uid) . '-q" class="flx-faq-search" placeholder="' . Html::encode($settings->searchPlaceholder) . '" autocomplete="off" />'
                . '</div>';
        }

        if ($showPills) {
            $out .= '<div class="flx-faq-pills" role="tablist" aria-label="FAQ Categories">';
            $out .= '<button type="button" class="flx-faq-pill active" data-cat="__all__" aria-pressed="true">All (' . count($items) . ')</button>';
            foreach ($catList as $cat) {
                $out .= '<button type="button" class="flx-faq-pill" data-cat="' . Html::encode($cat) . '" aria-pressed="false">' . Html::encode($cat) . '</button>';
            }
            $out .= '</div>';
        }

        $out .= '<div class="flx-faq-list">';
        foreach ($items as $idx => $item) {
            $id = (int)$item['id'];
            $cat = trim((string)($item['category'] ?? 'General')) ?: 'General';
            $qText = (string)$item['question'];
            $aHtml = nl2br(Html::encode((string)$item['answer']));
            $openAttr = ($idx === 0 && $settings->openFirst) ? ' open' : '';
            $yes = (int)($item['helpfulYes'] ?? 0);
            $no = (int)($item['helpfulNo'] ?? 0);

            $out .= '<details class="flx-faq-item" data-cat="' . Html::encode($cat) . '" data-search="' . Html::encode(mb_strtolower($cat . ' ' . $qText . ' ' . $item['answer'])) . '"' . $openAttr . '>'
                . '<summary class="flx-faq-q">'
                . '<span class="flx-faq-q-text">' . Html::encode($qText) . '</span>'
                . '<span class="flx-faq-cat-tag">' . Html::encode($cat) . '</span>'
                . '</summary>'
                . '<div class="flx-faq-a"><p>' . $aHtml . '</p>';

            if ($showVoting) {
                $out .= '<div class="flx-faq-vote" data-id="' . $id . '">'
                    . '<span class="flx-faq-vote-label">Was this helpful?</span> '
                    . '<button type="button" class="flx-faq-vote-btn" data-vote="yes" aria-label="Yes, helpful">Yes (<span class="flx-yes-cnt">' . $yes . '</span>)</button> '
                    . '<button type="button" class="flx-faq-vote-btn" data-vote="no" aria-label="No, not helpful">No (<span class="flx-no-cnt">' . $no . '</span>)</button>'
                    . '<span class="flx-faq-vote-msg" aria-live="polite"></span>'
                    . '</div>';
            }

            $out .= '</div></details>';
        }
        $out .= '</div>';
        $out .= '<p class="flx-faq-empty" hidden>No matching questions found.</p>';
        $out .= '</section>';

        if ($showSearch || $showPills || $showVoting) {
            $jsCfg = json_encode([
                'rootId'   => $uid,
                'voteUrl'  => $voteEndpoint,
                'csrfName' => $csrfName,
                'csrfVal'  => $csrfToken,
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            $out .= $this->renderScript($jsCfg ?: '{}');
        }

        if ($settings->outputSchema) {
            $json = $this->buildFaqSchemaJson($items);
            if ($json !== '') {
                $out .= "\n" . '<script type="application/ld+json">' . $json . '</script>';
            }
        }

        return $out;
    }

    private function renderStyles(): string
    {
        static $rendered = false;
        if ($rendered) {
            return '';
        }
        $rendered = true;
        return <<<HTML
<style id="flx-faq-kb-css">
.flx-faq-wrap{--ff-bg:#ffffff;--ff-surface:#f8fafc;--ff-border:#cbd5e1;--ff-fg:#0f172a;--ff-muted:#334155;--ff-accent:#1d4ed8;--ff-accent-fg:#ffffff;--ff-pill-bg:#e2e8f0;--ff-pill-fg:#0f172a;font-family:inherit;color:var(--ff-fg);margin:1.5rem 0}
.flx-faq-wrap[data-flx-theme="dark"],.dark .flx-faq-wrap[data-flx-theme="auto"],[data-bs-theme="dark"] .flx-faq-wrap[data-flx-theme="auto"]{--ff-bg:#0f172a;--ff-surface:#1e293b;--ff-border:#334155;--ff-fg:#f8fafc;--ff-muted:#cbd5e1;--ff-accent:#38bdf8;--ff-accent-fg:#081224;--ff-pill-bg:#1e293b;--ff-pill-fg:#f8fafc}
@media(prefers-color-scheme:dark){.flx-faq-wrap[data-flx-theme="auto"]{--ff-bg:#0f172a;--ff-surface:#1e293b;--ff-border:#334155;--ff-fg:#f8fafc;--ff-muted:#cbd5e1;--ff-accent:#38bdf8;--ff-accent-fg:#081224;--ff-pill-bg:#1e293b;--ff-pill-fg:#f8fafc}}
.flx-sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap}
.flx-faq-search-row{margin-bottom:12px}
.flx-faq-search{width:100%;padding:11px 14px;border:1px solid var(--ff-border);border-radius:10px;background:var(--ff-bg);color:var(--ff-fg);font-size:15px}
.flx-faq-search:focus-visible,.flx-faq-pill:focus-visible,.flx-faq-q:focus-visible,.flx-faq-vote-btn:focus-visible{outline:3px solid var(--ff-accent);outline-offset:2px}
.flx-faq-pills{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.flx-faq-pill{padding:7px 13px;border-radius:999px;border:1px solid var(--ff-border);background:var(--ff-pill-bg);color:var(--ff-pill-fg);font-size:13px;font-weight:700;cursor:pointer}
.flx-faq-pill.active{background:var(--ff-accent);color:var(--ff-accent-fg);border-color:var(--ff-accent)}
.flx-faq-item{background:var(--ff-surface);color:var(--ff-fg);border:1px solid var(--ff-border);border-radius:12px;margin-bottom:10px;overflow:hidden}
.flx-faq-q{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 16px;font-weight:700;font-size:15.5px;cursor:pointer;list-style:none;color:var(--ff-fg);background:var(--ff-surface)}
.flx-faq-q::-webkit-details-marker{display:none}
.flx-faq-cat-tag{font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:999px;background:var(--ff-pill-bg);color:var(--ff-pill-fg);white-space:nowrap}
.flx-faq-a{padding:0 16px 16px;color:var(--ff-muted);background:var(--ff-surface);font-size:14.5px;line-height:1.65}
.flx-faq-a p{margin:0}
.flx-faq-vote{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:12px;padding-top:10px;border-top:1px solid var(--ff-border);font-size:13px;color:var(--ff-muted)}
.flx-faq-vote-btn{padding:4px 10px;border-radius:6px;border:1px solid var(--ff-border);background:var(--ff-bg);color:var(--ff-fg);font-size:12.5px;font-weight:700;cursor:pointer}
.flx-faq-vote-msg{font-weight:700;color:var(--ff-fg)}
.flx-faq-empty{color:var(--ff-muted);font-style:italic;margin:10px 0}
</style>
HTML;
    }

    private function renderScript(string $cfgJson): string
    {
        return <<<HTML
<script>(function(){
'use strict';
var cfg={$cfgJson};
var root=document.getElementById(cfg.rootId);if(!root)return;
var search=root.querySelector('.flx-faq-search');
var pills=root.querySelectorAll('.flx-faq-pill');
var items=root.querySelectorAll('.flx-faq-item');
var empty=root.querySelector('.flx-faq-empty');
var activeCat='__all__';
function applyFilter(){
  var q=search?search.value.trim().toLowerCase():'';
  var visible=0;
  items.forEach(function(el){
    var matchCat=activeCat==='__all__'||el.getAttribute('data-cat')===activeCat;
    var matchQ=!q||(el.getAttribute('data-search')||'').indexOf(q)!==-1;
    var show=matchCat&&matchQ;
    el.hidden=!show;
    if(show)visible++;
  });
  if(empty)empty.hidden=visible>0;
}
if(search)search.addEventListener('input',applyFilter);
pills.forEach(function(btn){
  btn.addEventListener('click',function(){
    activeCat=btn.getAttribute('data-cat')||'__all__';
    pills.forEach(function(b){var on=b===btn;b.classList.toggle('active',on);b.setAttribute('aria-pressed',on?'true':'false');});
    applyFilter();
  });
});
root.querySelectorAll('.flx-faq-vote-btn').forEach(function(btn){
  btn.addEventListener('click',function(){
    var box=btn.closest('.flx-faq-vote');if(!box||box.getAttribute('data-voted')==='1')return;
    var id=box.getAttribute('data-id');var vote=btn.getAttribute('data-vote');
    var fd=new URLSearchParams();fd.set(cfg.csrfName,cfg.csrfVal);fd.set('id',id);fd.set('vote',vote);
    fetch(cfg.voteUrl,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){
      if(d&&d.ok){
        box.setAttribute('data-voted','1');
        var yc=box.querySelector('.flx-yes-cnt');var nc=box.querySelector('.flx-no-cnt');
        if(yc&&typeof d.helpfulYes==='number')yc.textContent=String(d.helpfulYes);
        if(nc&&typeof d.helpfulNo==='number')nc.textContent=String(d.helpfulNo);
        var msg=box.querySelector('.flx-faq-vote-msg');if(msg)msg.textContent='Thank you for your feedback!';
      }
    }).catch(function(){});
  });
});
})();</script>
HTML;
    }
}
