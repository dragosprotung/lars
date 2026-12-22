<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Infrastructure\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tests\Training\Garmin\StandInGarmin;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Source as SourceInterface;
use Lares\Training\Infrastructure\Garmin\ActivityAnswers;
use Lares\Training\Infrastructure\Garmin\Label;
use Lares\Training\Infrastructure\Garmin\Source;
use Lares\Training\Infrastructure\Garmin\StepAnswer;
use Lares\Training\Infrastructure\Garmin\WeighInAnswer;
use Lares\Training\Infrastructure\Garmin\WellnessAnswers;
use Lares\Training\Infrastructure\Garmin\WorkoutAnswers;
use Lares\Training\Model\Garmin\Activity\Effort;
use Lares\Training\Model\Garmin\Activity\Kind;
use Lares\Training\Model\Garmin\Wellness\BodyBattery;
use Lares\Training\Model\Garmin\Wellness\HeartRateVariability;
use Lares\Training\Model\Garmin\Wellness\Readiness;
use Lares\Training\Model\Garmin\Wellness\Readings;
use Lares\Training\Model\Garmin\Wellness\Sleep;
use Lares\Training\Model\Garmin\Wellness\Status;
use Lares\Training\Model\Garmin\Workout\Content;
use Lares\Training\Model\Garmin\Workout\End;
use Lares\Training\Model\Garmin\Workout\Exercise;
use Lares\Training\Model\Garmin\Workout\Repeat;
use Lares\Training\Model\Garmin\Workout\Step;
use Lares\Training\Model\Garmin\Workout\Swim;
use Lares\Training\Model\Garmin\Workout\Target;
use Lares\Training\Model\Sport;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Timestamp;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;

/**
 * Garmin's answers as its server gives them, with made-up values. What the readers make of real ones was compared
 * with the copies of the old training platform when they were written.
 */
#[CoversClass(ActivityAnswers::class)]
#[CoversClass(Label::class)]
#[CoversClass(Source::class)]
#[CoversClass(StepAnswer::class)]
#[CoversClass(WeighInAnswer::class)]
#[CoversClass(WellnessAnswers::class)]
#[CoversClass(WorkoutAnswers::class)]
final class SourceTest extends KernelTestCase
{
    private SourceInterface $source;
    private Person\Id $person;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInGarmin::reset();
        $this->person = Person\Id::generate();
        $this->getContainerService(Account::class)->connect($this->person, new Login('a login'));
        $this->source = $this->getContainerService(SourceInterface::class);
    }

    public function testADayOfWellnessIsPutTogetherFromFiveAnswers(): void
    {
        StandInGarmin::$answers = [
            'get_training_status' => '{"training_status_feedback": "OVERREACHING_2", "acute_load": 788, "chronic_load": 453, "acwr_status": "HIGH", "sport": "RUNNING"}',
            'get_training_readiness' => '[{"timestamp": "2026-12-22T08:43:19.0", "score": 41, "level": "MODERATE", "feedback": "TAKE_IT_EASY", "recovery_time_hours": 19.5}, {"timestamp": "2026-12-22T06:00:00.0", "score": 1, "level": "POOR"}]',
            'get_stats' => '{"date": "2026-12-22", "body_battery_current": 68, "body_battery_highest": 70, "body_battery_lowest": 32, "body_battery_charged": 36, "body_battery_drained": 2}',
            'get_hrv_data' => '{"last_night_avg_hrv_ms": 30, "weekly_avg_hrv_ms": 29, "status": "LOW", "baseline_balanced_low_ms": 31, "baseline_balanced_upper_ms": 40}',
            'get_sleep_summary' => '{"sleep_seconds": 27024, "sleep_score": 73, "sleep_score_qualifier": "FAIR"}',
        ];

        self::assertEquals(
            new Readings(
                new Status('Overreaching', 'OVERREACHING_2', 788.0, 453.0, 'High'),
                new Readiness(41.0, 'Moderate', 'Take it easy', 20.0),
                new BodyBattery(68.0, 70.0, 32.0, 36.0, 2.0),
                new HeartRateVariability(30.0, 29.0, 'Low', 31.0, 40.0),
                new Sleep(73.0, 'Fair', 450.0),
            ),
            $this->readings(),
        );
    }

    public function testADayGarminHasNothingOnIsEmpty(): void
    {
        StandInGarmin::$answers = [
            'get_training_status' => '{"date": "2030-01-01"}',
            'get_training_readiness' => 'No training readiness data found for 2030-01-01',
            'get_stats' => '{"date": "2030-01-01"}',
            'get_hrv_data' => 'No HRV data found for 2030-01-01.',
            'get_sleep_summary' => '{}',
        ];

        self::assertEquals(new Readings(), $this->readings());
    }

    public function testTheLastWeightOfADayCounts(): void
    {
        StandInGarmin::$answers = [
            'get_weigh_ins' => '{"measurements": [{"date": "2026-12-20", "weight_grams": 90449.0, "source_type": "INDEX_SCALE", "timestamp_gmt": 3, "body_fat_percent": 15.24}, {"date": "2026-12-20", "weight_grams": 91000.0, "timestamp_gmt": 2}, {"date": "2026-12-18", "weight_grams": 90000.0, "source_type": "MANUAL", "timestamp_gmt": 1}]}',
        ];

        $weighIns = $this->source->weighIns($this->person, Day::of(2026, 12, 1), Day::of(2026, 12, 22));

        self::assertCount(2, $weighIns);
        self::assertSame(['2026-12-18', 90.0, null], [
            $weighIns[0]->day()->asString(),
            $weighIns[0]->kg(),
            $weighIns[0]->bodyFat(),
        ]);
        self::assertSame([90.4, 15.2, 'index_scale'], [
            $weighIns[1]->kg(),
            $weighIns[1]->bodyFat(),
            $weighIns[1]->source(),
        ]);
    }

    public function testActivitiesAreReadPageByPageWithTheirLoad(): void
    {
        StandInGarmin::$answers = [
            'get_activities_by_date' => '{"has_more": false, "activities": [{"id": 1, "name": "Plan 13", "type": "lap_swimming", "event_type": "uncategorized", "start_time": "2026-12-21 19:35:00", "distance_meters": 1800.0, "duration_seconds": 2997.798, "avg_hr_bpm": 136.4}, {"id": 2, "type": "multi_sport", "event_type": "race", "start_time": "2026-12-20 09:00:00", "duration_seconds": 60}]}',
            'get_activity 1' => '{"id": 1, "training_load": 131.0267}',
            'get_activity 2' => '{"id": 2}',
        ];

        $activities = $this->source->activities($this->person, Day::of(2026, 12, 8), Day::of(2026, 12, 22));

        self::assertCount(2, $activities);
        self::assertSame('2026-12-21', $activities[0]->day()->asString());
        self::assertSame('19:35', $activities[0]->start()?->asString());
        self::assertEquals(new Kind('lap_swimming', Sport::Swim, 'Plan 13'), $activities[0]->kind());
        self::assertEquals(new Effort(50.0, 1.8, 136, 131.0), $activities[0]->effort());
        self::assertEquals(new Kind('multi_sport', Sport::Other, '', race: true), $activities[1]->kind());
        self::assertEquals(new Effort(1.0), $activities[1]->effort());
    }

    public function testAWorkoutIsReadWithTheStepsInsideItsRepeats(): void
    {
        StandInGarmin::$answers = [
            'get_workout_by_id 7' =>
                '{"workoutId": 7, "workoutName": "Mixed", "updatedDate": "2026-12-12T14:38:50.0", "sportType": {"sportTypeKey": "swimming"}, "estimatedDistanceInMeters": 1900.0, "estimatedDurationInSecs": 0, "poolLength": 25.0, "workoutSegments": [{"workoutSteps": ['
                    . '{"type": "ExecutableStepDTO", "stepType": {"stepTypeKey": "warmup"}, "endCondition": {"conditionTypeKey": "distance"}, "endConditionValue": 400.0, "strokeType": {"strokeTypeKey": "any_stroke"}, "equipmentType": {"equipmentTypeId": 0}, "targetType": {"workoutTargetTypeKey": "no.target"}, "secondaryTargetType": {"workoutTargetTypeKey": "swim.instruction"}, "secondaryTargetValueOne": 3.0},'
                    . '{"type": "RepeatGroupDTO", "stepType": {"stepTypeKey": "repeat"}, "numberOfIterations": 3, "skipLastRestStep": true, "workoutSteps": ['
                    . '{"type": "ExecutableStepDTO", "stepType": {"stepTypeKey": "interval"}, "description": "one dumbbell", "endCondition": {"conditionTypeKey": "reps"}, "endConditionValue": 10.0, "category": "SQUAT", "exerciseName": "GOBLET_SQUAT", "weightValue": 50.0, "weightUnit": {"unitKey": "pound"}},'
                    . '{"type": "ExecutableStepDTO", "stepType": {"stepTypeKey": "rest"}, "endCondition": {"conditionTypeKey": "lap.button"}, "endConditionValue": 1.0}]},'
                    . '{"type": "ExecutableStepDTO", "stepType": {"stepTypeKey": "interval"}, "targetType": {"workoutTargetTypeKey": "power.zone"}, "targetValueOne": 180, "targetValueTwo": 190, "secondaryTargetType": {"workoutTargetTypeKey": "cadence"}, "secondaryTargetValueOne": 85, "secondaryTargetValueTwo": 95}]}]}',
        ];

        self::assertEquals(
            new Content(
                'Mixed',
                'swimming',
                '2026-12-12T14:38:50.0',
                [
                    new Step('warmup', end: new End('distance', 400.0), swim: new Swim('any_stroke', intensity: 3.0)),
                    new Step(
                        'repeat',
                        repeat: new Repeat(
                            3,
                            [
                                new Step(
                                    'interval',
                                    'one dumbbell',
                                    new End('reps', 10.0),
                                    new Exercise('GOBLET_SQUAT', 'SQUAT', 22.7),
                                ),
                                new Step('rest', end: new End('lap.button')),
                            ],
                            skipLastRest: true,
                        ),
                    ),
                    new Step(
                        'interval',
                        target: new Target('power.zone', 180.0, 190.0),
                        second: new Target('cadence', 85.0, 95.0),
                    ),
                ],
                metres: 1900.0,
                poolMetres: 25.0,
            ),
            $this->source->workout($this->person, 7)->content(),
        );
    }

    public function testTheLibraryIsReadByItsIds(): void
    {
        StandInGarmin::$answers = ['get_workouts' => '{"count": 2, "workouts": [{"id": 5, "name": "A"}, {"id": 7}]}'];

        self::assertSame([5, 7], $this->source->workouts($this->person));
    }

    private function readings(): Readings
    {
        $day = Day::of(2026, 12, 22);

        return $this->source->wellness($this->person, $day, Timestamp::fromParts(1_797_900_000))->readings();
    }
}
