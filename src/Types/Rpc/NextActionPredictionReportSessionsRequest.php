<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class NextActionPredictionReportSessionsRequest implements Arrayable
{
    /** @param  array<NextActionReportedSession|array>  $sessions */
    public function __construct(public array $sessions) {}

    public static function fromArray(array $data): self
    {
        return new self(sessions: array_map(
            static fn (NextActionReportedSession|array $session) => $session instanceof NextActionReportedSession
                ? $session : NextActionReportedSession::fromArray($session),
            array_values(Arr::array($data, 'sessions')),
        ));
    }

    public function toArray(): array
    {
        return ['sessions' => array_map(
            static fn (NextActionReportedSession|array $session) => ($session instanceof NextActionReportedSession
                ? $session : NextActionReportedSession::fromArray($session))->toArray(),
            array_values($this->sessions),
        )];
    }
}
