<?php
declare(strict_types=1);

namespace flexext\faqkb\models;

use craft\base\Model;

class Settings extends Model
{
    public string $theme = 'auto';
    public bool $outputSchema = true;
    public bool $openFirst = true;
    public bool $enableSearch = true;
    public bool $enableCategoryPills = true;
    public bool $enableVoting = true;
    public string $searchPlaceholder = 'Search frequently asked questions...';

    protected function defineRules(): array
    {
        return [
            [['theme'], 'in', 'range' => ['auto', 'light', 'dark']],
            [['outputSchema', 'openFirst', 'enableSearch', 'enableCategoryPills', 'enableVoting'], 'boolean'],
            [['searchPlaceholder'], 'string', 'max' => 160],
        ];
    }
}
