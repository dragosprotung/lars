<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Form\RemindersDraft;
use Lares\Tasks\Form\RepeatDraft;
use Lares\Tasks\Form\RepeatKind;
use Lares\Tasks\Form\StepDraft;
use Lares\Tasks\Form\TaskDraft;
use Lares\Tasks\Model\Repeat\Nth;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Sharing;
use Mcp\Server\Exception\ToolCallException;
use Psl\Str;
use Psl\Type;
use Psl\Vec;

/**
 * Puts what a program gave into the editor's own drafts, so that a task made here is checked and saved
 * exactly as one made on the screen. What is not given stays as the draft has it.
 */
final readonly class Drafting
{
    public const string NTH_WEEKDAY = 'nth-weekday';
    public const string DAY_OF_MONTH = 'day-of-month';

    // What a program is told a rule looks like.
    public const array REPEAT = [
        'type' => ['object', 'null'],
        'description' => 'When it comes back; it needs a day to count from. By kind: "every" with count and unit, and fromCompletion true to count from the day it was done; "weekdays" with weekdays; "nth-weekday" with nth and weekday; "day-of-month" with day (31 is the last day of every month); "yearly" with month and day; "none" for a task that does not come back. What is left out is taken from the task\'s day.',
        'properties' => [
            'kind' => [
                'type' => 'string',
                'enum' => ['none', 'every', 'weekdays', self::NTH_WEEKDAY, self::DAY_OF_MONTH, 'yearly'],
            ],
            'count' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 999],
            'unit' => ['type' => 'string', 'enum' => ['days', 'weeks', 'months', 'years']],
            'fromCompletion' => ['type' => 'boolean'],
            'weekdays' => [
                'type' => 'array',
                'items' => ['type' => 'string', 'enum' => self::WEEKDAYS],
            ],
            'nth' => ['type' => 'string', 'enum' => ['first', 'second', 'third', 'fourth', 'last']],
            'weekday' => ['type' => 'string', 'enum' => self::WEEKDAYS],
            'month' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 12],
            'day' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 31],
        ],
        'required' => ['kind'],
    ];

    // When a task reminds.
    public const array REMINDERS = [
        'type' => ['object', 'null'],
        'description' => 'When it reminds its people on their devices. Left out, it reminds at the time it is due, and a day without a time reminds at 09:00. "on" false switches every reminder of the task off. "atDue" is the one at the time it is due. "daysBefore" adds one that many days ahead, for a deadline that needs a run-up; "daysAfter" one that many days later, while it is still not done; 0 takes either away. "atStart" adds one on the day a task that takes long should be started.',
        'properties' => [
            'on' => ['type' => 'boolean'],
            'atDue' => ['type' => 'boolean'],
            'daysBefore' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 365],
            'daysAfter' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 365],
            'atStart' => ['type' => 'boolean'],
        ],
    ];

    // And a step.
    public const array STEP = [
        'type' => 'object',
        'properties' => [
            'title' => ['type' => 'string'],
            'person' => [
                'type' => 'string',
                'description' => 'Whose it is, by name. Left out, it follows the task\'s people.',
            ],
            'day' => [
                'type' => 'string',
                'description' => 'A day of its own, as 2026-12-24. Left out, it follows the task\'s day.',
            ],
        ],
        'required' => ['title'],
    ];

    private const array WEEKDAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    private const array KINDS = [
        'none' => RepeatKind::None,
        'every' => RepeatKind::Every,
        'weekdays' => RepeatKind::Weekdays,
        self::NTH_WEEKDAY => RepeatKind::NthWeekday,
        self::DAY_OF_MONTH => RepeatKind::DayOfMonth,
        'yearly' => RepeatKind::Yearly,
    ];

    public function __construct(
        private Names $names,
    ) {}

    /**
     * @param null|string $day An empty text takes the day away.
     * @param null|string $time An empty text takes the time away.
     * @param null|list<string> $people Names. An empty list makes it anyone's.
     * @param null|list<string> $tags Names. An empty list leaves it without tags.
     * @param null|array<string, mixed> $repeat The rule, with its `kind`.
     * @param null|int $takesDays Nothing or less than 1 means it does not take long.
     * @param null|array<string, mixed> $reminders When it reminds: only what is given of it changes.
     */
    public function fill(
        TaskDraft $draft,
        Day $today,
        ?string $title = null,
        ?string $notes = null,
        ?string $day = null,
        ?string $time = null,
        ?array $people = null,
        ?string $shared = null,
        ?array $tags = null,
        ?string $priority = null,
        ?array $repeat = null,
        ?int $takesDays = null,
        ?array $reminders = null,
    ): TaskDraft {
        // A form takes the spaces around a text away before it is checked; so does this.
        $draft->title = $title === null ? $draft->title : Str\trim($title);
        $draft->notes = $notes === null ? $draft->notes : Str\trim($notes);
        if ($day !== null) {
            $draft->day = Given::day($day);
        }
        if ($time !== null) {
            $draft->time = Given::time($time);
        }
        if ($people !== null) {
            $draft->people = Vec\map(
                $this->names->people($people),
                static fn(Person\Id $person): string => $person->asString(),
            );
        }
        if ($shared !== null) {
            $draft->sharing = Given::oneOf(Sharing::cases(), $shared, 'way of sharing');
        }
        if ($tags !== null) {
            $draft->tags = Vec\map($this->names->tags($tags), static fn(Tag\Id $tag): string => $tag->asString());
        }
        if ($priority !== null) {
            $draft->priority = Given::oneOf(Priority::cases(), $priority, 'priority');
        }
        if ($repeat !== null) {
            $draft->repeat = self::repeat($repeat, $draft->day ?? $today);
        }
        if ($takesDays !== null) {
            $draft->takesDays = $takesDays >= 1 ? $takesDays : null;
        }
        if ($reminders !== null) {
            self::remind($draft->reminders, $reminders);
        }

        return $draft;
    }

    /**
     * @param array<string, mixed> $given
     */
    private static function remind(RemindersDraft $draft, array $given): void
    {
        foreach (['on', 'atDue', 'atStart'] as $switch) {
            if (!Type\bool()->matches($given[$switch] ?? null)) {
                continue;
            }

            $draft->{$switch} = $given[$switch];
        }

        foreach (['daysBefore', 'daysAfter'] as $days) {
            if (!Type\int()->matches($given[$days] ?? null)) {
                continue;
            }

            $draft->{$days} = $given[$days] >= 1 ? $given[$days] : null;
        }
    }

    /**
     * @param array<string, mixed> $given A title, and maybe a person and a day.
     */
    public function step(array $given, ?StepDraft $draft = null): StepDraft
    {
        $draft ??= new StepDraft();
        if (Type\string()->matches($given['title'] ?? null)) {
            $draft->title = Str\trim($given['title']);
        }
        if (Type\string()->matches($given['person'] ?? null)) {
            $draft->person = Str\trim($given['person']) === ''
                ? null
                : $this->names->person($given['person'])->id()->asString();
        }
        if (Type\string()->matches($given['day'] ?? null)) {
            $draft->day = Given::day($given['day']);
        }

        return $draft;
    }

    /**
     * A rule's fields that are not given are those of the task's date: yearly on its day, weekly on its weekday.
     *
     * @param array<string, mixed> $given
     */
    private static function repeat(array $given, Day $day): RepeatDraft
    {
        $kind = Str\lowercase(Str\trim(Type\string()->matches($given['kind'] ?? null) ? $given['kind'] : ''));
        $draft = RepeatDraft::around(null, $day);
        $draft->kind = self::KINDS[$kind] ?? throw new ToolCallException(Str\format(
            '"%s" is no kind of repeating. There are: %s.',
            $kind,
            Str\join(Vec\keys(self::KINDS), glue: ', '),
        ));

        if (Type\int()->matches($given['count'] ?? null)) {
            $draft->count = $given['count'];
        }
        if (Type\string()->matches($given['unit'] ?? null)) {
            $draft->unit = Given::oneOf(Unit::cases(), $given['unit'], 'unit');
        }
        if (Type\bool()->matches($given['fromCompletion'] ?? null)) {
            $draft->fromCompletion = $given['fromCompletion'];
        }
        if (Type\vec(Type\string())->matches($given['weekdays'] ?? null)) {
            $draft->weekdays = Vec\map($given['weekdays'], Given::weekday(...));
        }
        if (Type\string()->matches($given['nth'] ?? null)) {
            $draft->nth = Given::oneOf(Nth::cases(), $given['nth'], 'place in the month');
        }
        if (Type\string()->matches($given['weekday'] ?? null)) {
            $draft->weekday = Given::weekday($given['weekday']);
        }
        if (Type\int()->matches($given['month'] ?? null)) {
            $draft->month = $given['month'];
        }
        if (Type\int()->matches($given['day'] ?? null)) {
            $draft->dayOfMonth = $given['day'];
            $draft->dayOfYear = $given['day'];
        }

        return $draft;
    }
}
