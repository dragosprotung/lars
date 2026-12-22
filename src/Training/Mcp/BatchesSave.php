<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\PlanBatches\PlanBatches;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Batch;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Capability\Attribute\Schema;
use Mcp\Server\Exception\ToolCallException;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;

#[McpTool(
    name: 'batches_save',
    description: 'Sets the batches of a season: the weeks that are planned in one go, with their status (draft, fixed or done) and notes. Each is known by its name; those that are not named stay as they are, and what is left out of one that is there stays too. Answers with every batch as it is stored.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class BatchesSave
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param list<array<string, mixed>> $batches
     * @param list<string> $remove The names of batches that are to go. Their sessions stay.
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(type: 'array', items: Shapes::BATCH)]
        array $batches = [],
        array $remove = [],
        ?string $season = null,
    ): array {
        $was = $this->training->season($season);
        $given = Given::all($batches, 'batches');
        foreach ($given as $batch) {
            self::isFree($was, $batch);
        }

        // One that gets another name takes the place of the one it was.
        $renamed = Vec\filter_nulls(Vec\map(
            $given,
            static fn(Given $batch): ?string => self::there($was, $batch->name('name'))?->name,
        ));

        $this->training->send(
            static fn(): PlanBatches => new PlanBatches(
                $was->id(),
                Vec\map($given, static fn(Given $batch): Batch => SeasonDrafting::batch($batch, self::there(
                    $was,
                    $batch->name('name'),
                ))),
                [
                    ...$renamed,
                    ...Vec\map(
                        $remove,
                        static fn(string $name): string => (
                            self::there($was, $name)->name ?? throw new ToolCallException(Str\format(
                                'The season has no batch "%s".',
                                $name,
                            ))
                        ),
                    ),
                ],
            ),
        );

        return ['season' => $was->name(), 'batches' => WrittenSeason::batches($was)];
    }

    // Two batches of one name could not be told apart, and the one would take the place of the other.
    private static function isFree(Season $season, Given $batch): void
    {
        $taken = self::there($season, $batch->text('newName'));

        if ($taken !== null && !Given::isSameName($taken->name, $batch->name('name'))) {
            throw new ToolCallException(Str\format('There is a batch "%s" already.', $taken->name));
        }
    }

    private static function there(Season $season, string $name): ?Batch
    {
        return Iter\search($season->batches(), static fn(Batch $batch): bool => Given::isSameName($batch->name, $name));
    }
}
