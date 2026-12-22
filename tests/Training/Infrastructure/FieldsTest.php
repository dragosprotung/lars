<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Infrastructure;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Infrastructure\Fields;
use Lares\Training\Infrastructure\Unreadable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psl\Type;

#[CoversClass(Fields::class)]
#[CoversClass(Unreadable::class)]
final class FieldsTest extends TestCase
{
    public function testAFieldNobodyTookIsAnErrorThatSaysWhere(): void
    {
        $this->expectExceptionObject(Unreadable::unknown('plan.json.races[1].colour'));

        Fields::of(
            ['races' => [['name' => 'One'], ['name' => 'Two', 'colour' => 'red']]],
            'plan.json',
            static fn(Fields $plan): array => $plan->objects('races', static fn(Fields $race): string => $race->text(
                'name',
            )),
        );
    }

    public function testAFieldThatHasToBeThereIsMissed(): void
    {
        $this->expectExceptionObject(Unreadable::missing('plan.json.name'));

        Fields::of([], 'plan.json', static fn(Fields $plan): string => $plan->take('name', Type\string()));
    }

    public function testAValueThatMeansNothingSaysWhere(): void
    {
        $this->expectException(Unreadable::class);
        $this->expectExceptionMessageMatches('/^plan\.json\.date can not be read: /');

        Fields::of(['date' => '2027-02-30'], 'plan.json', static fn(Fields $plan): Day => $plan->made(
            'date',
            Day::fromString(...),
        ));
    }

    public function testWhatIsNullIsAsGoodAsNotThere(): void
    {
        $read = static fn(Fields $plan): array => [
            $plan->text('title'),
            $plan->number('km'),
            $plan->maybeMade('date', Day::fromString(...)),
            $plan->objects('steps', static fn(): true => true),
        ];

        self::assertSame(['', null, null, []], Fields::of([], 'one', $read));
        self::assertSame(
            ['', null, null, []],
            Fields::of(['title' => null, 'km' => null, 'date' => null, 'steps' => null], 'one', $read),
        );
    }
}
