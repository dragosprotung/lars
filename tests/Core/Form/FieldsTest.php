<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Form;

use Lares\Core\Clock;
use Lares\Core\Components\DayPicker;
use Lares\Core\Form\DayType;
use Lares\Core\Form\PeopleType;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Projection\People;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psl\Str;
use Psl\Type;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\FormFactoryInterface;

#[CoversClass(DayType::class)]
#[CoversClass(DayPicker::class)]
#[CoversClass(PeopleType::class)]
final class FieldsTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    public function testADayIsCarriedAsTextAndNoneAsNothing(): void
    {
        $forms = $this->getContainerService(FormFactoryInterface::class);

        $field = $forms->create(DayType::class, Day::fromString('2026-12-24'), ['csrf_protection' => false]);
        self::assertSame('2026-12-24', $field->createView()->vars['value']);

        $field->submit('2027-01-15');
        self::assertTrue($field->isValid());
        self::assertSame('2027-01-15', Type\instance_of(Day::class)->coerce($field->getData())->asString());

        $none = $forms->create(DayType::class, Day::fromString('2026-12-24'), ['csrf_protection' => false]);
        $none->submit('');
        self::assertTrue($none->isValid());
        self::assertNull($none->getData());
    }

    public function testWhatIsNotADayIsRefused(): void
    {
        $field = $this->getContainerService(FormFactoryInterface::class)->create(DayType::class, null, [
            'csrf_protection' => false,
        ]);
        $field->submit('24.12.2026');

        self::assertFalse($field->isValid());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function nearDays(): iterable
    {
        yield 'on a Monday, next week is seven days off' => ['2026-12-21', '2026-12-22', '2026-12-28'];
        yield 'on a Friday' => ['2026-12-25', '2026-12-26', '2026-12-28'];
        yield 'on a Sunday, next week starts tomorrow' => ['2026-12-27', '2026-12-28', '2026-12-28'];
        yield 'late in the evening it is still that day in the house' => [
            '2026-12-21 23:30',
            '2026-12-22',
            '2026-12-28',
        ];
    }

    #[DataProvider('nearDays')]
    public function testTheNearDaysAreCountedFromTheHousesToday(string $now, string $tomorrow, string $nextWeek): void
    {
        self::mockTime($now . ' Europe/Berlin');

        $picker = new DayPicker($this->getContainerService(Clock::class));

        self::assertSame(Str\slice($now, offset: 0, length: 10), $picker->today());
        self::assertSame($tomorrow, $picker->tomorrow());
        self::assertSame($nextWeek, $picker->nextWeek());
    }

    public function testPeopleAreChosenFromEveryoneOfTheHouseByTheirId(): void
    {
        $people = $this->getContainerService(People::class)->all();
        $oana = $people[1]->id()->asString();

        $field = $this->getContainerService(FormFactoryInterface::class)->create(
            PeopleType::class,
            [$oana],
            [
                'csrf_protection' => false,
            ],
        );
        $choices = Type\vec(Type\instance_of(ChoiceView::class))->coerce($field->createView()->vars['choices']);

        self::assertSame(
            ['Dragos', 'Oana', 'Adara', 'Astrid', 'Cleaning help'],
            Vec\map($choices, static fn(ChoiceView $choice): string => Type\string()->coerce($choice->label)),
        );
        self::assertSame(['data-colour' => 'rose', 'data-initials' => 'O'], $choices[1]->attr);

        $field->submit([$people[0]->id()->asString(), $people[3]->id()->asString()]);
        self::assertSame([$people[0]->id()->asString(), $people[3]->id()->asString()], $field->getData());

        $nobody = $this->getContainerService(FormFactoryInterface::class)->create(
            PeopleType::class,
            [$oana],
            [
                'csrf_protection' => false,
            ],
        );
        $nobody->submit([]);
        self::assertSame([], $nobody->getData());
    }
}
