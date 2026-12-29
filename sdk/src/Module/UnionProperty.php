<?php

declare(strict_types=1);

namespace Dagger\Module;

use Dagger\Attribute;
use Dagger\TypeDefKind;
use Dagger\ValueObject\ListOfType;
use Dagger\ValueObject\Type;
use InvalidArgumentException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionUnionType;

use function array_filter;
use function array_is_list;
use function array_key_exists;
use function array_values;
use function class_exists;
use function count;
use function get_parent_class;
use function interface_exists;
use function is_array;
use function is_string;

/** Tells which member of a property's union type a value of the object's state belongs to. */
final readonly class UnionProperty
{
    /**
     * @param array<string, ReflectionNamedType> $builtins
     * @param list<Type> $classes
     */
    private function __construct(
        private ReflectionProperty $property,
        private array $builtins,
        private array $classes,
    ) {
    }

    public static function fromReflection(ReflectionProperty $property): ?self
    {
        // A static property is not part of the object.
        if ($property->isStatic()) {
            return null;
        }

        $union = $property->getType();
        if (!$union instanceof ReflectionUnionType) {
            return null;
        }

        $builtins = [];
        $classes = [];
        foreach ($union->getTypes() as $member) {
            if (!$member instanceof ReflectionNamedType) {
                continue;
            }

            if ($member->isBuiltin()) {
                $builtins[$member->getName()] = $member;
                continue;
            }

            $name = self::className($member, $property);
            if (class_exists($name) || interface_exists($name)) {
                $classes[] = new Type($name);
            }
        }

        return new self($property, $builtins, $classes);
    }

    /** The type to decode the value as, or null when the serialiser reads it as it is. */
    public function typeOf(mixed $value): ListOfType|Type|null
    {
        if (!is_string($value) && !is_array($value)) {
            return null;
        }

        $builtin = is_string($value) ? 'string' : 'array';
        if (array_key_exists($builtin, $this->builtins)) {
            return is_array($value) && array_is_list($value) ? $this->declaredList() : null;
        }

        $candidates = is_array($value) && $value !== [] && array_is_list($value)
            ? []
            : $this->classesStoredAs($builtin);

        return count($candidates) === 1
            ? $candidates[0]
            : throw new InvalidArgumentException(
                "Cannot tell which type of $this a value of the state has; declare a single type",
            );
    }

    public function canRestore(object $value): bool
    {
        $type = new Type($value::class);
        $builtin = self::isStoredAsString($type) ? 'string' : 'array';
        $candidates = $this->classesStoredAs($builtin);

        if (array_key_exists($builtin, $this->builtins) || count($candidates) !== 1) {
            return false;
        }

        return $builtin === 'string'
            ? $value instanceof $candidates[0]->name
            : $value::class === $candidates[0]->name;
    }

    public function __toString(): string
    {
        return "{$this->property->class}::\${$this->property->name} ({$this->property->getType()})";
    }

    private function declaredList(): ?ListOfType
    {
        $attributes = $this->property->getAttributes(Attribute\ListOfType::class);

        return $attributes === []
            ? null
            : ListOfType::fromReflection($this->builtins['array'], $attributes[0]->newInstance());
    }

    /** @return list<Type> */
    private function classesStoredAs(string $builtin): array
    {
        return array_values(array_filter(
            $this->classes,
            static fn(Type $type) => $builtin === 'string'
                ? self::isStoredAsString($type)
                : self::isStoredAsObject($type),
        ));
    }

    private static function isStoredAsString(Type $type): bool
    {
        return match ($type->typeDefKind) {
            TypeDefKind::ENUM_KIND, TypeDefKind::SCALAR_KIND => true,
            TypeDefKind::OBJECT_KIND => $type->isIdable(),
            TypeDefKind::INTERFACE_KIND => $type->isDaggerInterface(),
            default => false,
        };
    }

    /** The serialiser gives an internal class, such as a date, a form of its own. */
    private static function isStoredAsObject(Type $type): bool
    {
        return $type->typeDefKind === TypeDefKind::OBJECT_KIND
            && !$type->isIdable()
            && class_exists($type->name)
            && !(new ReflectionClass($type->name))->isInternal();
    }

    private static function className(ReflectionNamedType $type, ReflectionProperty $property): string
    {
        return match ($type->getName()) {
            'self' => $property->class,
            'parent' => (string) get_parent_class($property->class),
            default => $type->getName(),
        };
    }
}
