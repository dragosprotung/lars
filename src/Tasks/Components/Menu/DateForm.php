<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\Menu;

use Lares\Core\Command\Command;
use Lares\Tasks\Form\Schedule;
use Lares\Tasks\Form\ScheduleType;
use Override;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

// Another date for a round. A repeating task goes on from there.
#[AsLiveComponent(template: '@src/Tasks/Components/Menu/MenuForm.html.twig')]
final class DateForm extends MenuForm
{
    private ?Schedule $schedule = null;

    #[Override]
    public function button(): string
    {
        return 'tasks.menu.date';
    }

    #[Override]
    protected function command(): Command
    {
        return $this->schedule()->reschedule($this->id(), $this->me());
    }

    #[Override]
    protected function said(): string
    {
        return 'tasks.said.rescheduled';
    }

    // The trait declares it protected, and a class may not narrow that, final or not.
    #[Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->forms->create(ScheduleType::class, $this->schedule(), [
            'repeats' => $this->round()->repeats(),
        ]);
    }

    private function schedule(): Schedule
    {
        $this->schedule ??= Schedule::from($this->round());

        return $this->schedule;
    }
}
