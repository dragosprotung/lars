<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Components\Overview;
use Lares\Tasks\Components\Overview\Ticking;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(Overview::class)]
#[CoversClass(Ticking::class)]
final class TickingTest extends ScreenTestCase
{
    public function testATickOnWhatIsMineCompletesItAsMe(): void
    {
        $client = $this->asDragos();
        $plants = $this->add('Water the plants');

        $answer = $this->press($client, $this->overview($client), 'tick', with: ['task' => $plants->asString()]);

        $round = $this->task($plants)->round();
        self::assertSame(State::Done, $round->state());
        self::assertTrue($round->ticks()[0]->person()->equals($this->who('Dragos')));
        self::assertTrue($round->ticks()[0]->by()->equals($this->who('Dragos')));
        self::assertSame(['Done.'], Shown::said($answer));
        self::assertSame([], Shown::groups(Shown::answered($answer)));
    }

    public function testATickOnWhatRepeatsSaysWhenItComesBack(): void
    {
        $client = $this->asDragos();
        $bin = $this->addAs(
            new Definition('Take out the bin', repeat: new Every(1, Unit::Weeks, Day::fromString(self::TODAY))),
        );

        $answer = $this->press($client, $this->overview($client), 'tick', with: ['task' => $bin->asString()]);

        self::assertSame(['Done. Back on Mon 28.12.'], Shown::said($answer));
        self::assertSame(['Take out the bin'], Shown::rows(Shown::answered($answer), 'next-week'));
        self::assertTrue($this->task($bin)->rounds()[0]->ticks()[0]->person()->equals($this->who('Dragos')));
    }

    public function testATickOnWhatIsOneOtherPersonsIsDoneByThemAndTickedByMe(): void
    {
        $client = $this->asDragos();
        $backups = $this->add('Check the backups', people: ['Claude']);

        $list = $this->overview($client, '?whose=everyone');
        $answer = $this->press($client, $list, 'tick', with: ['task' => $backups->asString()]);

        $tick = $this->task($backups)->round()->ticks()[0];
        self::assertTrue($tick->person()->equals($this->who('Claude')));
        self::assertTrue($tick->by()->equals($this->who('Dragos')));
        self::assertSame(['Done.'], Shown::said($answer));
    }

    public function testATickOnWhatIsSeveralOthersAsksWhoDidItFirst(): void
    {
        $client = $this->asDragos();
        $cards = $this->add('Post the cards', people: ['Adara', 'Astrid']);

        $list = $this->overview($client, '?whose=everyone');
        $asked = $this->press($client, $list, 'tick', with: ['task' => $cards->asString()]);
        $asking = Shown::answered($asked);

        self::assertSame(State::Open, $this->task($cards)->round()->state());
        self::assertSame([], Shown::said($asked));
        self::assertSame(
            ['A Adara', 'A Astrid', 'D Dragos'],
            $asking->filter('.tasks-ask .pick-one')->each(static fn(Crawler $one): string => $one->text()),
        );

        $left = Shown::answered($this->press($client, $asking, 'leave'));
        self::assertCount(0, $left->filter('.tasks-ask'));

        $answer = $this->press($client, $asking, 'tick', with: [
            'task' => $cards->asString(),
            'who' => $this->who('Astrid')->asString(),
        ]);

        $tick = $this->task($cards)->round()->ticks()[0];
        self::assertTrue($tick->person()->equals($this->who('Astrid')));
        self::assertTrue($tick->by()->equals($this->who('Dragos')));
        self::assertSame(['Done.'], Shown::said($answer));
        self::assertCount(0, Shown::answered($answer)->filter('.tasks-ask'));
    }

    public function testWhatEachHasToDoIsTickedForOneselfAndStaysOpenForTheOthers(): void
    {
        $client = $this->asDragos();
        $phones = $this->addAs(
            new Definition('Free up the phones', people: $this->people('Dragos', 'Oana'), sharing: Sharing::All),
        );

        $answer = $this->press($client, $this->overview($client), 'tick', with: ['task' => $phones->asString()]);

        self::assertSame(State::Open, $this->task($phones)->round()->state());
        self::assertSame(['Ticked. Still open for Oana.'], Shown::said($answer));
        self::assertSame([], Shown::groups(Shown::answered($answer)));
        self::assertSame(
            ['1 of 2 done'],
            Shown::marks($this->overview($client, '?whose=everyone'), 'Free up the phones'),
        );
    }

    public function testWhatEachOfSeveralOthersHasToDoAsksOnlyForThem(): void
    {
        $client = $this->asDragos();
        $playroom = $this->addAs(
            new Definition('Tidy the playroom', people: $this->people('Adara', 'Astrid'), sharing: Sharing::All),
        );

        $list = $this->overview($client, '?whose=everyone');
        $asking = Shown::answered($this->press($client, $list, 'tick', with: ['task' => $playroom->asString()]));

        self::assertSame(
            ['A Adara', 'A Astrid'],
            $asking->filter('.tasks-ask .pick-one')->each(static fn(Crawler $one): string => $one->text()),
        );

        $answer = $this->press($client, $asking, 'tick', with: [
            'task' => $playroom->asString(),
            'who' => $this->who('Dragos')->asString(),
        ]);

        self::assertSame(['That did not work: the task has changed in the meantime.'], Shown::said($answer));
        self::assertSame([], $this->task($playroom)->round()->ticks());
    }

    public function testATickOnAStepTicksTheStepForItsPerson(): void
    {
        $client = $this->asDragos();
        $inspection = $this->add('Car inspection', '2027-01-18');
        [$book, $papers] = [Step\Id::generate(), Step\Id::generate()];
        $this->send(
            new AddStep($inspection, $book, 'Book the appointment', $this->who('Oana'), Day::fromString(self::TODAY)),
        );
        $this->send(new AddStep($inspection, $papers, 'Find the papers', null, Day::fromString('2026-12-22')));

        $list = $this->overview($client, '?whose=everyone');
        $first = $this->press($client, $list, 'tick', with: [
            'task' => $inspection->asString(),
            'step' => $book->asString(),
        ]);

        $step = $this->task($inspection)->round()->step($book);
        self::assertTrue($step->doneBy()?->equals($this->who('Oana')));
        self::assertTrue($step->tickedBy()?->equals($this->who('Dragos')));
        self::assertSame(['Step done.'], Shown::said($first));
        self::assertSame(State::Open, $this->task($inspection)->round()->state());

        $last = $this->press($client, Shown::answered($first), 'tick', with: [
            'task' => $inspection->asString(),
            'step' => $papers->asString(),
        ]);

        self::assertSame(['Step done. That was the last one.'], Shown::said($last));
        self::assertTrue($this->task($inspection)->round()->step($papers)->doneBy()?->equals($this->who('Dragos')));
        self::assertSame(['later'], Shown::groups(Shown::answered($last)));
    }

    public function testATickOnWhatSomeoneElseHasDoneInTheMeantimeSaysSoAndDoesNothing(): void
    {
        $client = $this->asDragos();
        $plants = $this->add('Water the plants', people: []);
        $list = $this->overview($client);

        $this->send(new CompleteTask($plants, $this->who('Oana'), $this->who('Oana')));
        $answer = $this->press($client, $list, 'tick', with: ['task' => $plants->asString()]);

        self::assertSame(['That did not work: the task has changed in the meantime.'], Shown::said($answer));
        self::assertCount(1, $this->task($plants)->round()->ticks());
        self::assertSame([], Shown::groups(Shown::answered($answer)));

        $nonsense = $this->press($client, $list, 'tick', with: ['task' => 'not-a-task', 'step' => 'nor-a-step']);
        self::assertSame(['That did not work: the task has changed in the meantime.'], Shown::said($nonsense));
    }
}
