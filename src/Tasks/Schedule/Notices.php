<?php

declare(strict_types=1);

namespace Lares\Tasks\Schedule;

use Lares\Core\Calendar\Dates;
use Lares\Core\Model\Person;
use Lares\Core\Notification\Notice;
use Lares\Tasks\Model\Reminder;
use Lares\Tasks\Model\Reminder\Kind;
use Psl\Str;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;

// Puts a reminder into the words of the one it is for: a notice with the task's title, what is the matter, and the task to open.
final readonly class Notices
{
    private const string LANGUAGE_OF_NOBODYS_CHOICE = 'en';

    public function __construct(
        private TranslatorInterface $translator,
        private Dates $dates,
        private LocaleSwitcher $locale,
        private UrlGeneratorInterface $urls,
    ) {}

    public function of(Reminder $reminder, Person $for): Notice
    {
        $task = $reminder->round->task();

        return $this->locale->runWithLocale(
            $for->language()->value ?? self::LANGUAGE_OF_NOBODYS_CHOICE,
            fn(): Notice => new Notice(
                $reminder->step?->title() ?? $task->definition()->title,
                $this->text($reminder),
                $this->urls->generate('tasks_task', ['id' => $task->id()->asString()]),
                // One notice a task: a later reminder of it takes the place of an earlier one on the device.
                'task-' . $task->id()->asString(),
            ),
        );
    }

    private function text(Reminder $reminder): string
    {
        $round = $reminder->round;
        $settings = $round->task()->reminders();
        $time = $round->time()?->asString();
        $day = $round->day();
        $when = $day === null ? '' : Str\trim($this->dates->long($day) . ' ' . ($time ?? ''));
        $reason = Str\trim($round->reason() ?? '');

        return match ($reminder->kind) {
            Kind::Due => $this->translator->trans('tasks.reminder.due', ['time' => $time ?? 'none']),
            Kind::Before => $this->translator->trans('tasks.reminder.before', [
                'days' => $settings->daysBefore ?? 1,
                'day' => $when,
            ]),
            Kind::After => $this->translator->trans('tasks.reminder.after', [
                'days' => $settings->daysAfter ?? 1,
                'day' => $when,
            ]),
            Kind::Start => $this->translator->trans('tasks.reminder.start', ['day' => $when]),
            Kind::CheckAgain => $reason === ''
                ? $this->translator->trans('tasks.reminder.check_again')
                : $this->translator->trans('tasks.reminder.check_again_for', ['reason' => $reason]),
            Kind::Step => $this->translator->trans('tasks.reminder.step', [
                'task' => $round->task()->definition()->title,
            ]),
        };
    }
}
