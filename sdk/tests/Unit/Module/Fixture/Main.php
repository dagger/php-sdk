<?php

declare(strict_types=1);

namespace DaggerModule;

use Dagger\Attribute;
use Dagger\Changeset;
use Dagger\Container;
use Dagger\Directory;
use Dagger\Json;
use Dagger\LLM;
use Dagger\Platform;
use Dagger\Service;
use Dagger\Workspace;
use RuntimeException;

#[Attribute\DaggerObject]
#[Attribute\Doc('The "main" object.')]
class Main
{
    #[Attribute\DaggerFunction]
    #[Attribute\Doc('What it says.')]
    public string $greeting;

    /** @var list<Mode> */
    #[Attribute\DaggerFunction]
    #[Attribute\ListOfType(Mode::class)]
    public array $modes;

    public ?Directory $source;

    public ?Helper $helper = null;

    #[Attribute\DaggerFunction]
    #[Attribute\Deprecated('Construct a Helper instead.')]
    public function __construct(
        string $greeting = 'hello',
        #[Attribute\ListOfType(Mode::class)]
        array $modes = [],
        #[Attribute\Deprecated('Unused.')]
        ?Directory $source = null,
    ) {
        $this->greeting = $greeting;
        $this->modes = $modes;
        $this->source = $source;
    }

    #[Attribute\DaggerFunction]
    #[Attribute\Doc('Reads the state.')]
    public function greet(): string
    {
        return $this->greeting;
    }

    #[Attribute\DaggerFunction]
    #[Attribute\Deprecated('Use greet instead.')]
    public function hello(
        #[Attribute\Deprecated]
        ?string $name = null,
    ): string {
        return $this->greeting;
    }

    #[Attribute\DaggerFunction]
    public function firstMode(): ?Mode
    {
        return $this->modes[0] ?? null;
    }

    #[Attribute\DaggerFunction]
    public function withMode(Mode $mode): Main
    {
        $this->modes[] = $mode;

        return $this;
    }

    #[Attribute\DaggerFunction]
    public function sourceId(): string
    {
        return (string) $this->source->id();
    }

    #[Attribute\DaggerFunction]
    public function required(string $value): string
    {
        return $value;
    }

    #[Attribute\DaggerFunction]
    public function nullable(?string $value): string
    {
        return $value ?? 'was null';
    }

    #[Attribute\DaggerFunction]
    public function defaulted(?string $value = 'fallback'): string
    {
        return $value ?? 'was null';
    }

    #[Attribute\DaggerFunction]
    #[Attribute\ReturnsListOfType(new Attribute\ListOfType('string'))]
    public function rows(
        #[Attribute\ListOfType(new Attribute\ListOfType('string'))]
        array $rows,
    ): array {
        return $rows;
    }

    #[Attribute\DaggerFunction]
    #[Attribute\ReturnsListOfType('string')]
    public function gaps(): array
    {
        return [1 => 'one', 3 => 'three'];
    }

    #[Attribute\DaggerFunction]
    public function directoryId(
        #[Attribute\DefaultPath('./src')]
        #[Attribute\Ignore('vendor', '**/*.log')]
        Directory $directory,
    ): string {
        return (string) $directory->id();
    }

    #[Attribute\DaggerFunction]
    public function scalars(Platform $platform, Json $json): string
    {
        return $platform . ' ' . $json;
    }

    #[Attribute\DaggerFunction]
    public function count(int $number = 3, float $ratio = 0.5, bool $on = true): string
    {
        return sprintf('%d %.1f %s', $number, $ratio, $on ? 'on' : 'off');
    }

    #[Attribute\DaggerFunction]
    public function nothing(): void
    {
    }

    #[Attribute\DaggerFunction]
    #[Attribute\Check]
    public function lint(Workspace $ws): void
    {
    }

    #[Attribute\DaggerFunction]
    #[Attribute\Generate]
    public function generate(Workspace $workspace): Changeset
    {
        return $workspace->directory('.')->changes($workspace->directory('.'));
    }

    #[Attribute\DaggerFunction]
    #[Attribute\Up]
    public function serve(Workspace $workspace): Service
    {
        return $workspace->directory('.')->dockerBuild()->asService();
    }

    #[Attribute\DaggerFunction]
    #[Attribute\Agent]
    public function assist(LLM $base, Workspace $workspace): LLM
    {
        return $base;
    }

    #[Attribute\DaggerFunction]
    public function fail(): string
    {
        throw new RuntimeException('the function failed');
    }

    public function notExposed(): string
    {
        return 'hidden';
    }

    #[Attribute\DaggerFunction]
    public function container(Container $base): Container
    {
        return $base;
    }

    #[Attribute\DaggerFunction]
    public function area(Shape $shape): int
    {
        return $shape->area();
    }

    #[Attribute\DaggerFunction]
    #[Attribute\ReturnsListOfType(Shape::class)]
    public function shapes(Shape $shape): array
    {
        return [$shape];
    }
}
