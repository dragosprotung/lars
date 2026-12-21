<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Symfony\Component\DomCrawler\Crawler;

// Reads what is drawn in the place a task opens in: the view, its menu, the editor.
final readonly class Panel
{
    public static function view(Crawler $page): Crawler
    {
        return $page->filter('[data-live-name-value="Tasks:Components:TaskView"]');
    }

    public static function editor(Crawler $page): Crawler
    {
        return $page->filter('[data-live-name-value="Tasks:Components:Editor"]');
    }

    public static function menu(Crawler $page): Crawler
    {
        return $page->filter('[data-live-name-value="Tasks:Components:TaskMenu"]');
    }

    // One of the small forms the menu shows in place of its list.
    public static function form(Crawler $menu, string $name): Crawler
    {
        return $menu->filter('[data-live-name-value="Tasks:Components:Menu:' . $name . '"]');
    }

    /**
     * @return array<string, string> What the task view says under each of its facts' names.
     */
    public static function facts(Crawler $view): array
    {
        $facts = [];

        foreach ($view->filter('.task-fact') as $fact) {
            $fact = new Crawler($fact);
            $facts[$fact->filter('dt')->text()] = $fact->filter('dd')->text();
        }

        return $facts;
    }
}
