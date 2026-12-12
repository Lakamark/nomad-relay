<?php

declare(strict_types=1);

namespace NomadRelay\Tests\Unit\Modules\Validator;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Exception\Module\InvalidModuleDefinitionException;
use NomadRelay\Modules\Validator\DefinitionValidator;
use NomadRelay\Tests\Fixtures\Modules\AbstractTestModule;
use NomadRelay\Tests\Fixtures\Modules\TestModule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use Generator;
use ReflectionException;
use stdClass;

#[CoversClass(DefinitionValidator::class)]
final class DefinitionValidatorTest extends TestCase
{
    /**
     * @throws ReflectionException
     */
    #[DataProvider('invalidModuleIdentifiersProvider')]
    public function testRejectsAnInvalidModuleIdentifier(string $id): void
    {
        $this->expectException(InvalidModuleDefinitionException::class);
        $this->expectExceptionMessageIs(sprintf(
            'Invalid module identifier "%s". Expected vendor.module.',
            $id,
        ));

        DefinitionValidator::validate($id, TestModule::class);
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsAClassThatDoesNotImplementTheModuleContract(): void
    {
        $this->expectException(InvalidModuleDefinitionException::class);
        $this->expectExceptionMessageIs(sprintf(
            'Module class "%s" must be instantiable and implement %s.',
            stdClass::class,
            ModuleInterface::class,
        ));

        DefinitionValidator::validate('lakamark.clock', stdClass::class);
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsAnInterfaceAsTheModuleClass(): void
    {
        $this->expectException(InvalidModuleDefinitionException::class);
        $this->expectExceptionMessageIs(sprintf(
            'Module class "%s" must be instantiable and implement %s.',
            ModuleInterface::class,
            ModuleInterface::class,
        ));

        DefinitionValidator::validate(
            'lakamark.clock',
            ModuleInterface::class,
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsAnAbstractModuleClass(): void
    {
        $this->expectException(InvalidModuleDefinitionException::class);
        $this->expectExceptionMessageIs(sprintf(
            'Module class "%s" must be instantiable and implement %s.',
            AbstractTestModule::class,
            ModuleInterface::class,
        ));

        DefinitionValidator::validate(
            'lakamark.clock',
            AbstractTestModule::class,
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsANonExistentModuleClass(): void
    {
        $moduleClass = 'NomadRelay\\Tests\\Fixtures\\Modules\\NonExistentModule';

        $this->expectException(InvalidModuleDefinitionException::class);
        $this->expectExceptionMessageIs(sprintf(
            'Module class "%s" must be instantiable and implement %s.',
            $moduleClass,
            ModuleInterface::class,
        ));

        DefinitionValidator::validate('lakamark.clock', $moduleClass);
    }

    /**
     * @throws ReflectionException
     */
    #[DataProvider('validModuleIdentifiersProvider')]
    #[DoesNotPerformAssertions]
    public function testAcceptsAValidModuleDefinition(string $id): void
    {
        DefinitionValidator::validate($id, TestModule::class);
    }

    /**
     * Provides module identifiers that do not conform
     * to the expected vendor.module format.
     *
     * @return Generator<string, array{string}>
     */
    public static function invalidModuleIdentifiersProvider(): Generator
    {
        yield 'empty identifier' => [''];
        yield 'missing vendor' => ['system'];
        yield 'empty vendor' => ['.system'];
        yield 'empty module' => ['nomadrelay.'];
        yield 'uppercase vendor' => ['NomadRelay.system'];
        yield 'uppercase module' => ['nomadrelay.System'];
        yield 'multiple separators' => ['nomadrelay.system.clock'];
        yield 'underscore' => ['nomadrelay.user_profile'];
        yield 'whitespace' => ['nomadrelay.user profile'];
        yield 'numeric vendor prefix' => ['1vendor.system'];
        yield 'numeric module prefix' => ['nomadrelay.1system'];
        yield 'leading hyphen' => ['-vendor.system'];
        yield 'trailing newline' => ["nomadrelay.system\n"];
    }

    /**
     * Provides module identifiers that conform
     * to the expected vendor.module format.
     *
     * @return Generator<string, array{string}>
     */
    public static function validModuleIdentifiersProvider(): Generator
    {
        yield 'built-in module' => ['nomadrelay.system'];
        yield 'community module' => ['lakamark.clock'];
        yield 'hyphenated vendor' => ['laka-mark.clock'];
        yield 'hyphenated module' => ['nomadrelay.user-profile'];
        yield 'numeric vendor suffix' => ['vendor2.clock'];
        yield 'numeric module suffix' => ['lakamark.clock2'];
        yield 'single character segments' => ['a.b'];
        yield 'combined identifier' => ['vendor-2.user-profile2'];
    }
}
