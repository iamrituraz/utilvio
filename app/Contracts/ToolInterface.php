<?php

namespace App\Contracts;

interface ToolInterface
{
    public function getSlug(): string;

    public function getMetadata(): array;

    public function getInputSchema(): array;

    public function validate(array $input): array;

    public function execute(array $input): array;

    public function formatOutput(array $result): array;
}
