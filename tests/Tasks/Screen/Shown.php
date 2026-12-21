<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Psl\Json;
use Psl\Str;
use Psl\Type;
use Psl\Vec;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

// Reads what the overview shows from its markup, for the tests of the screens.
final readonly class Shown
{
    public static function list(Crawler $page): Crawler
    {
        return $page->filter('[data-live-name-value="Tasks:Components:Overview"]');
    }

    public static function view(Crawler $page): Crawler
    {
        return $page->filter('[data-live-name-value="Tasks:Components:TaskView"]');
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

    // What the server sent back for a button of the overview: the list as it is now.
    public static function answered(Response $response): Crawler
    {
        return self::list(new Crawler((string) $response->getContent()));
    }

    /**
     * @return list<string> The names of the groups, in their order.
     */
    public static function groups(Crawler $list): array
    {
        return Type\vec(Type\string())->coerce($list->filter('.tasks-group')->extract(['data-group']));
    }

    /**
     * @return list<string> The titles of a group's rows, in their order.
     */
    public static function rows(Crawler $list, string $group): array
    {
        return $list->filter('.tasks-group[data-group="' . $group . '"] .tasks-row-title')->each(
            static fn(Crawler $title): string => $title->text(),
        );
    }

    /**
     * @return list<string> The marks of the row with that title.
     */
    public static function marks(Crawler $list, string $title): array
    {
        return $list
            ->filter('.tasks-row')
            ->reduce(static fn(Crawler $row): bool => Str\starts_with($row->filter('.tasks-row-title')->text(), $title))
            ->filter('.tasks-mark')
            ->each(static fn(Crawler $mark): string => $mark->text());
    }

    /**
     * @return list<string> What the component told the page to say or do: the text of a message, or an event's name.
     */
    public static function said(Response $response): array
    {
        $root = new Crawler((string) $response->getContent())->filter('[data-live-events-to-dispatch-value]');

        if ($root->count() === 0) {
            return [];
        }

        $events = Json\typed(
            (string) $root->attr('data-live-events-to-dispatch-value'),
            Type\vec(Type\shape([
                'event' => Type\string(),
                'payload' => Type\dict(Type\string(), Type\mixed()),
            ])),
        );

        return Vec\map($events, static fn(array $event): string => Type\string()->matches(
            $event['payload']['text'] ?? null,
        )
                ? $event['payload']['text']
                : $event['event']);
    }
}
