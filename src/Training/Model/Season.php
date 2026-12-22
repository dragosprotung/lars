<?php

declare(strict_types=1);

namespace Lares\Training\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Constraints;
use Lares\Training\Model\Season\Entry;
use Lares\Training\Model\Season\Goal;
use Lares\Training\Model\Season\Phase;
use Lares\Training\Model\Season\Week;
use Psl\Vec;

/**
 * An athlete's plan from the first day of training to the last race: its goals, what it has to fit into, its phases,
 * weeks and batches, and its log. Its sessions and its races are aggregates of their own and name it.
 */
final class Season
{
    public const int NAME_MAX_LENGTH = 40;

    private string $id;
    private string $athlete;
    private ?Day $start = null;
    private ?Day $end = null;

    /** @var list<Goal> */
    private array $goals = [];

    private Constraints $constraints;

    /** @var list<Phase> */
    private array $phases = [];

    /** @var list<Week> */
    private array $weeks = [];

    /** @var list<Batch> */
    private array $batches = [];

    /** @var Collection<int, Entry> */
    private Collection $log;

    /**
     * @param non-empty-string $name The year of its last race.
     */
    public function __construct(
        Season\Id $id,
        Person\Id $athlete,
        private string $name,
    ) {
        $this->id = $id->asString();
        $this->athlete = $athlete->asString();
        $this->constraints = new Constraints();
        $this->log = new ArrayCollection();
    }

    public function id(): Season\Id
    {
        return Season\Id::fromString($this->id);
    }

    public function athlete(): Person\Id
    {
        return Person\Id::fromString($this->athlete);
    }

    /**
     * @return non-empty-string
     */
    public function name(): string
    {
        return $this->name;
    }

    // Null: its first session or race says when it starts.
    public function start(): ?Day
    {
        return $this->start;
    }

    // Null: its last race says when it ends.
    public function end(): ?Day
    {
        return $this->end;
    }

    /**
     * @throws Impossible When it would end before it starts.
     */
    public function last(?Day $start, ?Day $end): void
    {
        if ($start !== null && $end !== null && $end->isBefore($start)) {
            throw Impossible::endsBeforeItStarts($start, $end);
        }

        $this->start = $start;
        $this->end = $end;
    }

    // Whether a day lies between its start and its end, as far as they are set.
    public function covers(Day $day): bool
    {
        return $this->start?->isAfter($day) !== true && $this->end?->isBefore($day) !== true;
    }

    /**
     * @return list<Goal>
     */
    public function goals(): array
    {
        return $this->goals;
    }

    /**
     * @param list<Goal> $goals
     */
    public function aimFor(array $goals): void
    {
        $this->goals = $goals;
    }

    public function constraints(): Constraints
    {
        return $this->constraints;
    }

    public function fitInto(Constraints $constraints): void
    {
        $this->constraints = $constraints;
    }

    /**
     * @return list<Phase> In the order of their days.
     */
    public function phases(): array
    {
        return $this->phases;
    }

    /**
     * @param list<Phase> $phases All of them: they take the place of the ones there were.
     *
     * @throws Impossible When two of them share a day.
     */
    public function planPhases(array $phases): void
    {
        $this->phases = self::inOrder($phases);
    }

    /**
     * @return list<Week> In the order of their days.
     */
    public function weeks(): array
    {
        return $this->weeks;
    }

    /**
     * @param list<Week> $weeks All of them: they take the place of the ones there were.
     *
     * @throws Impossible When a week is there twice.
     */
    public function planWeeks(array $weeks): void
    {
        $sorted = Vec\sort(
            $weeks,
            static fn(Week $one, Week $other): int => $one->start->asString() <=> $other->start->asString(),
        );
        $before = null;

        foreach ($sorted as $week) {
            if ($before !== null && $week->start->equals($before->start)) {
                throw Impossible::weekTwice($week->start);
            }

            $before = $week;
        }

        $this->weeks = $sorted;
    }

    /**
     * @return list<Batch> In the order of their days.
     */
    public function batches(): array
    {
        return $this->batches;
    }

    /**
     * @param list<Batch> $batches All of them: they take the place of the ones there were.
     *
     * @throws Impossible When two of them share a day.
     */
    public function planBatches(array $batches): void
    {
        $this->batches = self::inOrder($batches);
    }

    /**
     * @return list<Entry> Oldest first.
     */
    public function log(): array
    {
        return Vec\values($this->log);
    }

    /**
     * @param non-empty-string $note
     */
    public function note(Day $day, string $note): void
    {
        $this->log->add(new Entry(Entry\Id::generate(), $this, $day, $note));
    }

    /**
     * @template T of Batch|Phase
     *
     * @param list<T> $parts
     *
     * @return list<T>
     */
    private static function inOrder(array $parts): array
    {
        $sorted = Vec\sort(
            $parts,
            static fn(Batch|Phase $one, Batch|Phase $other): int => (
                $one->span->start->asString() <=> $other->span->start->asString()
            ),
        );
        $before = null;

        foreach ($sorted as $part) {
            if ($before !== null && $part->span->overlaps($before->span)) {
                throw Impossible::atTheSameTime($before->name, $part->name);
            }

            $before = $part;
        }

        return $sorted;
    }
}
