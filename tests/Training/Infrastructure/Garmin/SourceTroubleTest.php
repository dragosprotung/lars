<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Infrastructure\Garmin;

use Lares\Core\Model\Person;
use Lares\Tests\Training\Garmin\StandInGarmin;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Reason;
use Lares\Training\Garmin\Source as SourceInterface;
use Lares\Training\Garmin\Trouble;
use Lares\Training\Infrastructure\Garmin\Source;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;

#[CoversClass(Source::class)]
final class SourceTroubleTest extends KernelTestCase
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

    public function testAnErrorOfTheServerIsNoAnswer(): void
    {
        StandInGarmin::$answers = ['get_workouts' => 'Error retrieving workouts: Garmin rate limit hit.'];
        self::assertSame(Reason::Unreachable, $this->troubleWithTheLibrary());
        self::assertSame([], StandInGarmin::forgotten());

        // Its server would go on saying so: started anew, it finds out whether the login has ended.
        StandInGarmin::$answers = ['get_workouts' => 'Error retrieving workouts: Garmin authentication failed: no.'];
        self::assertSame(Reason::Unreachable, $this->troubleWithTheLibrary());
        self::assertSame([$this->person->asString()], StandInGarmin::forgotten());
    }

    public function testAnAnswerOfAnotherShapeIsNotUnderstood(): void
    {
        StandInGarmin::$answers = ['get_workouts' => '{"library": []}'];

        self::assertSame(Reason::NotUnderstood, $this->troubleWithTheLibrary());
    }

    private function troubleWithTheLibrary(): ?Reason
    {
        try {
            $this->source->workouts($this->person);
        } catch (Trouble $trouble) {
            return $trouble->reason;
        }

        return null;
    }
}
