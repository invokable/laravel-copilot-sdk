<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class NextActionReportedSession implements Arrayable
{
    /** @param  array<NextActionReportedTurn|array>  $turns */
    public function __construct(
        public string $id,
        public string $title,
        public int $updatedAt,
        public array $turns,
        public ?string $repository = null,
        public ?string $branch = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: Arr::string($data, 'id'),
            title: Arr::string($data, 'title'),
            updatedAt: Arr::integer($data, 'updatedAt'),
            turns: array_map(
                static fn (NextActionReportedTurn|array $turn) => $turn instanceof NextActionReportedTurn
                    ? $turn : NextActionReportedTurn::fromArray($turn),
                array_values(Arr::array($data, 'turns')),
            ),
            repository: $data['repository'] ?? null,
            branch: $data['branch'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'title' => $this->title,
            'updatedAt' => $this->updatedAt,
            'turns' => array_map(
                static fn (NextActionReportedTurn|array $turn) => ($turn instanceof NextActionReportedTurn
                    ? $turn : NextActionReportedTurn::fromArray($turn))->toArray(),
                array_values($this->turns),
            ),
            'repository' => $this->repository,
            'branch' => $this->branch,
        ], static fn ($value) => $value !== null);
    }
}
