<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Form\ClockTimeType;
use Lares\Core\Form\DayType;
use Lares\Core\Form\PeopleType;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Sharing;
use Lares\Tasks\Projection\Tags;
use Override;
use Psl\Dict;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TaskDraftType extends AbstractType
{
    public function __construct(
        private readonly Tags $tags,
    ) {}

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $tags = Dict\reindex($this->tags->all(), static fn(Tag $tag): string => $tag->id()->asString());

        $builder
            ->add('title', TextType::class, [
                'label' => 'tasks.add.title',
                'attr' => ['autocomplete' => 'off', 'maxlength' => Task::TITLE_MAX_LENGTH],
            ])
            ->add('day', DayType::class, ['label' => 'tasks.add.day', 'required' => false])
            ->add('time', ClockTimeType::class, ['label' => 'tasks.form.time', 'required' => false])
            ->add('repeat', RepeatDraftType::class, ['label' => false])
            ->add('people', PeopleType::class, [
                'label' => 'tasks.add.people',
                'help' => 'tasks.add.people_help',
                'required' => false,
            ])
            ->add('sharing', EnumType::class, [
                'class' => Sharing::class,
                'label' => 'tasks.form.sharing',
                'choice_label' => static fn(Sharing $sharing): string => 'tasks.form.shared.' . $sharing->value,
                'expanded' => true,
            ])
            ->add('tags', ChoiceType::class, [
                'label' => 'tasks.task.fact.tags',
                'required' => false,
                'choices' => Dict\map($tags, static fn(Tag $tag): string => $tag->id()->asString()),
                'choice_label' => static fn(string $id): string => $tags[$id]->name(),
                'choice_attr' => static fn(string $id): array => ['data-colour' => $tags[$id]->colour()->value],
                'choice_translation_domain' => false,
                'multiple' => true,
                'expanded' => true,
            ])
            ->add('priority', EnumType::class, [
                'class' => Priority::class,
                'label' => 'tasks.task.fact.priority',
                'choice_label' => static fn(Priority $priority): string => 'tasks.priority.' . $priority->value,
                'expanded' => true,
            ])
            ->add('takesDays', IntegerType::class, [
                'label' => 'tasks.form.takes_days',
                'required' => false,
                'help' => 'tasks.form.takes_days_help',
                'attr' => ['min' => 1, 'max' => 365, 'inputmode' => 'numeric'],
            ])
            ->add('reminders', RemindersDraftType::class, ['label' => false])
            ->add('notes', TextareaType::class, [
                'label' => 'tasks.task.notes',
                'required' => false,
                'help' => 'tasks.form.notes_help',
                'attr' => ['rows' => 4],
            ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('data_class', TaskDraft::class);
        $resolver->setDefault('csrf_token_id', 'tasks_editor');
    }
}
