<?php
declare(strict_types=1);

namespace flexext\faqkb\controllers;

use Craft;
use craft\db\Query;
use craft\helpers\Db;
use craft\helpers\StringHelper;
use craft\web\Controller;
use flexext\faqkb\migrations\Install;
use flexext\faqkb\Plugin;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

class FaqController extends Controller
{
    protected array|int|bool $allowAnonymous = ['vote'];

    public function actionIndex(): Response
    {
        $this->requireCpRequest();
        $plugin = Plugin::getInstance();
        $isPro = $plugin !== null && $plugin->is(Plugin::EDITION_PRO);

        $items = [];
        if (Craft::$app->getDb()->tableExists(Install::TABLE)) {
            $items = (new Query())
                ->from(Install::TABLE)
                ->orderBy(['sortOrder' => SORT_ASC, 'id' => SORT_DESC])
                ->all();
        }

        return $this->renderTemplate('faq-knowledge-base/cp/index', [
            'plugin' => $plugin,
            'isPro'  => $isPro,
            'items'  => $items,
        ]);
    }

    public function actionSave(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();

        $req = Craft::$app->getRequest();
        $id = (int)$req->getBodyParam('id', 0);
        $category = trim(substr((string)$req->getBodyParam('category', 'General'), 0, 120)) ?: 'General';
        $question = trim(substr((string)$req->getBodyParam('question', ''), 0, 500));
        $answer = trim(substr((string)$req->getBodyParam('answer', ''), 0, 8000));
        $sortOrder = (int)$req->getBodyParam('sortOrder', 0);
        $enabled = (int)$req->getBodyParam('enabled', 1) === 1 ? 1 : 0;

        if ($question === '' || $answer === '') {
            Craft::$app->getSession()->setError('Both Question and Answer are required.');
            return $this->redirect('faq-knowledge-base');
        }

        $now = Db::prepareDateForDb(new \DateTime());
        $siteId = (int)Craft::$app->getSites()->getCurrentSite()->id;
        $db = Craft::$app->getDb();

        if ($id > 0) {
            $db->createCommand()->update(Install::TABLE, [
                'category'    => $category,
                'question'    => $question,
                'answer'      => $answer,
                'sortOrder'   => $sortOrder,
                'enabled'     => $enabled,
                'dateUpdated' => $now,
            ], ['id' => $id])->execute();
            Craft::$app->getSession()->setNotice('FAQ item updated.');
        } else {
            $db->createCommand()->insert(Install::TABLE, [
                'siteId'      => $siteId,
                'category'    => $category,
                'question'    => $question,
                'answer'      => $answer,
                'sortOrder'   => $sortOrder,
                'enabled'     => $enabled,
                'helpfulYes'  => 0,
                'helpfulNo'   => 0,
                'dateCreated' => $now,
                'dateUpdated' => $now,
                'uid'         => StringHelper::UUID(),
            ])->execute();
            Craft::$app->getSession()->setNotice('FAQ item created.');
        }

        return $this->redirect('faq-knowledge-base');
    }

    public function actionDelete(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();

        $id = (int)Craft::$app->getRequest()->getBodyParam('id', 0);
        if ($id > 0) {
            Craft::$app->getDb()->createCommand()->delete(Install::TABLE, ['id' => $id])->execute();
            Craft::$app->getSession()->setNotice('FAQ item deleted.');
        }

        return $this->redirect('faq-knowledge-base');
    }

    public function actionVote(): Response
    {
        $this->requirePostRequest();
        $plugin = Plugin::getInstance();
        if (!$plugin || !$plugin->is(Plugin::EDITION_PRO) || !$plugin->getSettings()->enableVoting) {
            return $this->asJson(['ok' => false, 'error' => 'Helpfulness voting requires Pro edition.']);
        }

        $req = Craft::$app->getRequest();
        $id = (int)$req->getBodyParam('id', 0);
        $vote = (string)$req->getBodyParam('vote', '');
        if ($id <= 0 || !in_array($vote, ['yes', 'no'], true)) {
            return $this->asJson(['ok' => false, 'error' => 'Invalid vote parameters.']);
        }

        // Session-level duplicate vote protection
        $session = Craft::$app->getSession();
        $votedKey = 'flx_faq_voted_' . $id;
        if ($session->get($votedKey)) {
            $row = (new Query())->from(Install::TABLE)->where(['id' => $id])->one();
            return $this->asJson([
                'ok'         => true,
                'duplicate'  => true,
                'helpfulYes' => (int)($row['helpfulYes'] ?? 0),
                'helpfulNo'  => (int)($row['helpfulNo'] ?? 0),
            ]);
        }

        $col = $vote === 'yes' ? 'helpfulYes' : 'helpfulNo';
        Craft::$app->getDb()->createCommand()->updateCounters(Install::TABLE, [$col => 1], ['id' => $id, 'enabled' => 1])->execute();
        $session->set($votedKey, 1);

        $row = (new Query())->from(Install::TABLE)->where(['id' => $id])->one();
        return $this->asJson([
            'ok'         => true,
            'helpfulYes' => (int)($row['helpfulYes'] ?? 0),
            'helpfulNo'  => (int)($row['helpfulNo'] ?? 0),
        ]);
    }

    public function actionExportCsv(): Response
    {
        $this->requireCpRequest();
        $plugin = Plugin::getInstance();
        if (!$plugin || !$plugin->is(Plugin::EDITION_PRO)) {
            throw new ForbiddenHttpException('CSV export requires FAQ Accordion & Knowledge Base Pro edition.');
        }

        $safeCsv = static function (string $val): string {
            return preg_match('/^[=+\-@\t\r]/', $val) ? "'" . $val : $val;
        };

        $rows = (new Query())->from(Install::TABLE)->orderBy(['sortOrder' => SORT_ASC, 'id' => SORT_ASC])->all();
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['ID', 'Category', 'Question', 'Answer', 'Sort Order', 'Enabled', 'Helpful Yes', 'Helpful No']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'],
                $safeCsv((string)$r['category']),
                $safeCsv((string)$r['question']),
                $safeCsv((string)$r['answer']),
                $r['sortOrder'],
                $r['enabled'] ? 'yes' : 'no',
                $r['helpfulYes'],
                $r['helpfulNo'],
            ]);
        }
        rewind($out);
        $csv = stream_get_contents($out) ?: '';
        fclose($out);

        return Craft::$app->getResponse()->sendContentAsFile($csv, 'craft-faq-knowledge-base.csv', [
            'mimeType' => 'text/csv',
        ]);
    }
}
