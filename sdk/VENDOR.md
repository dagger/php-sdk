# Vendored PHP library

`src/`, `scripts/`, `tests/`, `composer.json`, `composer.lock`, `LICENSE`,
`phpstan-baseline.neon` and `phpunit.xml.dist` come from `sdk/php` in dagger/dagger
at `v1.0.0`, commit `fdc58037bbb4d5e647b2b3ef180355209be00e0e`.

Local changes to the vendored files:

- `src/Attribute/ListOfType.php` also targets properties. `DaggerField` already
  reads it from a property, and instantiating it there fails without this target.
- `src/Attribute/Doc.php` also targets properties, for the same reason.
- `src/Codegen/CodeWriter.php` creates its target directory and fails when a write
  fails. The upstream tree commits `generated/`, so it never needs either.
- `src/Codegen/CodeWriter.php`, `src/Codegen/Codegen.php`,
  `src/Codegen/Introspection/NewCodegenVisitor.php` and `src/Command/CodegenCommand.php`
  partition the schema by `@sourceMap(module:)`. Without `--client`, it generates what
  no module contributes. `--client <module>` generates what the module contributes into
  `generated/Clients/<Name>/`, in namespace `Dagger\Clients\<Name>`.
- `src/Client/AbstractClient.php` gains `serve(address, pin)`, which sends
  `serveModule` once per address and pin in a session, and again after a failure. `src/Codegen/Introspection/NewCodegenVisitor.php`, `src/Codegen/Codegen.php`
  and `src/Command/CodegenCommand.php` generate a client's `Query` fields as static
  methods of `Dagger\Clients\<Name>\Client`, which serve the target given by
  `--address` and `--pin` on the shared `Dagger::getClientInstance()`.
- `tests/Unit/Service/Serialisation/SerialiserTest.php` uses `Id`. `ContainerId`
  exists upstream only as a stale committed class, which a regenerated client lacks.
- `src/ValueObject/DaggerFunction.php` accepts a check with a required
  `Workspace`, which the engine supplies. It validates checks, generators and up
  functions through one rule beside the agent's own, and builds constructors and
  methods through one call. `src/Exception/RegistrationError/Invalid.php` has one
  factory per kind of mistake instead of one per role, and
  `tests/Unit/ValueObject/DaggerFunctionTest.php` runs the shared rule over a
  provider of roles.
- `src/ValueObject/DaggerFunction.php` refuses a check that does not return void:
  the engine refuses one in a module whose engine version is from `v1.0.0-0`, as
  the version of every module this SDK generates is (dagger/dagger
  v1.0.0-beta.27, `validateObjectFunction`). Its test fixture,
  `tests/Unit/Fixture/DaggerObjectWithDaggerFunctions.php`, drops its check that
  returns a `Container`.
- `src/functions.php` requires `src/dag.php` when the file is there, which
  generation keeps only for a module with the global client, and disables the
  PSR-1 side-effects sniff that this `require_once` beside a function trips.
- `composer.json` autoloads the `DaggerModule` namespace of the test fixtures for
  development.
- `src/Client/QueryBuilder.php` and `src/Client/AbstractInputObject.php` write each
  string argument, also in a list or an input object, as a JSON string literal. The
  GraphQL client writes a string with a newline as a raw block string, and the
  engine rejects a control character such as ESC in it.
- `src/ValueObject/Argument.php`, `src/ValueObject/DaggerField.php`,
  `src/ValueObject/DaggerFunction.php`, `src/ValueObject/DaggerObject.php` and
  `src/ValueObject/DaggerEnumCase.php` read `#[Deprecated]`. `Argument.php` refuses it
  on a required argument, and `DaggerObject.php` and
  `src/ValueObject/DaggerEnum.php` on an interface or an enum, through two factories of
  `src/Exception/RegistrationError/Invalid.php`. Their tests in `tests/Unit/ValueObject/`
  cover it.
- `src/Command/EntrypointCommand.php`, which no console registers, and its only
  helpers `src/Service/FindsSrcDirectory.php` and `src/Service/DecodesValue.php`
  are removed with their tests: `bin/dagger-module` runs modules.

Files this repository adds, which have no counterpart in dagger/dagger:

- `src/Module/`, `bin/dagger-module`, `tests/Unit/Module/`, `tests/Unit/Client/`,
  `tests/Unit/Codegen/CodegenTest.php`, `tests/Unit/Codegen/Fixture/` and this file.
- `src/Attribute/Deprecated.php`, with its fixtures
  `tests/Unit/Unsupported/DeprecatedEnum.php` and
  `tests/Unit/Unsupported/DeprecatedInterface.php`.

`.gitignore` replaces the upstream one: it ignores `vendor/`, `generated/` and `.cache/`,
not the upstream tree's tooling files.

`phpcs.xml.dist` replaces the upstream `phpcs.xml`: it also checks `tests/Unit/Module/`.

`phpstan.dist.neon` differs from the upstream file: it also analyses `tests/Unit/Module/`.
The baseline holds the two errors that upstream records in `src/Client/`. Apart
from `serve` and the escaping of string arguments, `src/Client/` is unchanged from
upstream.

`generated/` is not committed. `Mod` generates it for each module from the schema
of `PhpSDK.targetEngineVersion`, and the e2e module generates it for the unit
tests.
