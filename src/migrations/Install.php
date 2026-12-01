<?php
declare(strict_types=1);

namespace flexext\faqkb\migrations;

use craft\db\Migration;

class Install extends Migration
{
    public const TABLE = '{{%flexext_faq_items}}';

    public function safeUp(): bool
    {
        if (!$this->db->tableExists(self::TABLE)) {
            $this->createTable(self::TABLE, [
                'id'          => $this->primaryKey(),
                'siteId'      => $this->integer()->notNull()->defaultValue(1),
                'category'    => $this->string(120)->notNull()->defaultValue('General'),
                'question'    => $this->string(500)->notNull(),
                'answer'      => $this->text()->notNull(),
                'sortOrder'   => $this->integer()->notNull()->defaultValue(0),
                'enabled'     => $this->boolean()->notNull()->defaultValue(true),
                'helpfulYes'  => $this->integer()->notNull()->defaultValue(0),
                'helpfulNo'   => $this->integer()->notNull()->defaultValue(0),
                'dateCreated' => $this->dateTime()->notNull(),
                'dateUpdated' => $this->dateTime()->notNull(),
                'uid'         => $this->uid(),
            ]);
            $this->createIndex(null, self::TABLE, ['siteId', 'enabled', 'sortOrder']);
            $this->createIndex(null, self::TABLE, ['category']);
        }
        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(self::TABLE);
        return true;
    }
}
