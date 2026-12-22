<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Closure;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Reason;
use Lares\Training\Garmin\Source as SourceInterface;
use Lares\Training\Garmin\Trouble;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Model\Garmin\Workout;
use Override;
use Psl\DateTime\Timestamp;
use Psl\Str;
use Psr\Log\LoggerInterface;
use Throwable;

// Garmin, read through the tools of the Garmin server.
final readonly class Source implements SourceInterface
{
    private const int PAGE = 100;

    public function __construct(
        private Account $account,
        private LoggerInterface $logger,
    ) {}

    #[Override]
    public function wellness(Person\Id $athlete, Day $day, Timestamp $now): Wellness
    {
        $on = ['date' => $day->asString()];

        return new Wellness(
            $athlete,
            $day,
            WellnessAnswers::readings(
                $this->read($athlete, 'get_training_status', $on, WellnessAnswers::status(...)),
                $this->read($athlete, 'get_training_readiness', $on, WellnessAnswers::readiness(...)),
                $this->read($athlete, 'get_stats', $on, WellnessAnswers::bodyBattery(...)),
                $this->read($athlete, 'get_hrv_data', $on, WellnessAnswers::heartRateVariability(...)),
                $this->read($athlete, 'get_sleep_summary', $on, WellnessAnswers::sleep(...)),
            ),
            $now,
        );
    }

    #[Override]
    public function weighIns(Person\Id $athlete, Day $from, Day $until): array
    {
        return (
            $this->read(
                $athlete,
                'get_weigh_ins',
                ['start_date' => $from->asString(), 'end_date' => $until->asString()],
                static fn(string $answer): array => WeighInAnswer::read($answer, $athlete),
            ) ?? []
        );
    }

    #[Override]
    public function activities(Person\Id $athlete, Day $from, Day $until): array
    {
        $activities = [];
        $page = 0;

        do {
            $listed = $this->read(
                $athlete,
                'get_activities_by_date',
                [
                    'start_date' => $from->asString(),
                    'end_date' => $until->asString(),
                    'page' => $page,
                    'page_size' => self::PAGE,
                ],
                ActivityAnswers::listed(...),
            );
            ++$page;

            foreach ($listed['activities'] ?? [] as $one) {
                // The load is only in the activity itself.
                $load = $this->read(
                    $athlete,
                    'get_activity',
                    ['activity_id' => $one['id']],
                    ActivityAnswers::load(...),
                );
                $activities[] = ActivityAnswers::activity($one, $load, $athlete);
            }
        } while ($listed['has_more'] ?? false);

        return $activities;
    }

    #[Override]
    public function workouts(Person\Id $athlete): array
    {
        return $this->read($athlete, 'get_workouts', [], WorkoutAnswers::ids(...)) ?? [];
    }

    #[Override]
    public function workout(Person\Id $athlete, int $id): Workout
    {
        return (
            $this->read(
                $athlete,
                'get_workout_by_id',
                // As Garmin has it: the server's own summary leaves out the pool and what follows a repeat.
                ['workout_id' => $id, 'raw' => true],
                static fn(string $answer): Workout => WorkoutAnswers::workout($answer, $athlete),
            ) ?? throw new Trouble(Reason::NotUnderstood)
        );
    }

    /**
     * @template T
     *
     * @param non-empty-string $tool
     * @param array<string, mixed> $arguments
     * @param Closure(string): T $read
     *
     * @return null|T Null when Garmin has nothing, which its server says in a sentence.
     *
     * @throws Trouble
     */
    private function read(Person\Id $athlete, string $tool, array $arguments, Closure $read): mixed
    {
        $answer = Str\trim($this->account->ask($athlete, $tool, $arguments));

        if (Str\starts_with($answer, prefix: 'No ')) {
            return null;
        }

        if (!Str\starts_with($answer, prefix: '{') && !Str\starts_with($answer, prefix: '[')) {
            $this->logger->warning('Garmin did not answer {tool}: {answer}', ['tool' => $tool, 'answer' => $answer]);

            throw new Trouble(Reason::Unreachable);
        }

        try {
            return $read($answer);
        } catch (Throwable $exception) {
            $this->logger->error('What Garmin answered {tool} is not understood: {why}', [
                'tool' => $tool,
                'why' => $exception->getMessage(),
            ]);

            throw new Trouble(Reason::NotUnderstood, $exception);
        }
    }
}
