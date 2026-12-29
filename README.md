# php-sdk

A Dagger module for managing Dagger modules that use the PHP SDK.

SDK-specific module authoring (scaffolding new modules, codegen) lives in
modules like this one. The engine drives the SDK: it records a module scope in
`dagger.toml`, sets the workspace cwd to it, and asks this module to generate
the scope through `findClientRoot` and `generateScope`. This module writes the
template files, the module's `dagger-module.toml` and the generated SDK files;
the engine owns the workspace bookkeeping. Dependencies between modules are
module clients, which this SDK generates into the `sdk/` of a module or a PHP
program; see [Module clients](#module-clients).

The PHP library and codegen live under [`sdk/`](./sdk), vendored from
dagger/dagger; [`sdk/VENDOR.md`](./sdk/VENDOR.md) records the commit.

A module or a PHP program installs the library, `dagger/dagger`, and the core
client, `dagger/clients-core`, from Packagist at the target, `v1.0.0`.
`sdk/` holds the module clients, `dagger/module-clients`, with `bin/dagger-module`
and the entrypoint. A template module requires only the module clients and relies
on `minimum-stability: dev`. `bin/dagger-module` and the client codegen come from
this SDK: they match the library of a release only while this SDK is at the
php-sdk commit that release built it from, `a838b9a` for `v1.0.0`.

## PHP version

A module requires PHP `^8.2`, the floor of the library in `sdk/composer.json`. The
module image builds and runs with PHP 8.4. The library's dev tooling (PHPUnit 12)
needs PHP 8.3 or later. Modules do not need the dev tooling, so their floor stays
`^8.2`.

## Engine requirement

This module needs an engine from `v1.0.0`, the floor. It generates
modules for `v1.0.0`, the target. An engine from the floor to the target
serves its own API view to a module generated for the target. On an engine below
the floor, `dagger generate` and `dagger module init` stop with a message that
names the engine: upgrade the engine to generate. The engine resolves its built-in
PHP runtime from `github.com/dagger/dagger/sdk/php`, not from this module, so a
module on the built-in runtime still loads on an older engine, without this module
generating it.

## Install

From your workspace root:

```sh
dagger module install github.com/dagger/php-sdk
```

The engine recognizes the SDK interface and records the module as the `php` SDK
in `dagger.toml`. After install, the module is also available in `dagger call`
as `php-sdk`.

Calls that return a `Changeset` will print the diff and prompt you to confirm
before writing anything to your workspace.

## Create a new module

```sh
dagger module init php --name my-module
```

The engine records the module scope in `dagger.toml` and calls `generateScope`,
which seeds the starter template, writes `dagger-module.toml`, the SDK and the
entrypoint in one step. Files already in the module directory are kept.

`--template` is `default` (a `container` function over the workspace) or
`empty`:

```sh
dagger module init php --name my-module --template empty
```

A module calls the core API from `Dagger\core()`:

```php
use function Dagger\core;

return core()->container()->from('alpine:3.24');
```

### Global client

Code written for the built-in PHP runtime calls the global client,
`Dagger\dag()`. The library from Packagist always defines it.

`dag()` returns the same client as `core()`, so it restores core calls only. Call
a dependency through `Dagger\Clients\<Name>`; see [Module clients](#module-clients).

The `globalClient` setting has no effect with the published libraries. The global
client is temporary: move the code to `core()`.

## What a module exposes

Dagger sees only what an attribute marks. PHP visibility is not enough: a public method
or property without `#[DaggerFunction]` stays internal to the module.

```php
#[DaggerObject]
class Image
{
    #[DaggerFunction]
    public function __construct(
        #[DaggerFunction] public string $tag = 'latest',
        private string $registry = 'docker.io',
    ) {
    }

    #[DaggerFunction]
    public function reference(string $name, ?string $digest = null): string
    {
        return "{$this->registry}/{$name}:{$this->tag}" . ($digest === null ? '' : "@{$digest}");
    }
}
```

| PHP | Dagger | Command |
| --- | --- | --- |
| public method with `#[DaggerFunction]` | function | `dagger call reference --name=alpine` |
| public property with `#[DaggerFunction]` | field, a value the caller reads | `dagger call tag` |
| parameter of the main object's `__construct`, with `#[DaggerFunction]` on `__construct` | module argument | `dagger call --tag=3.24 reference --name=alpine` |

A promoted property is a constructor argument, and also a field when it is public and has
`#[DaggerFunction]`: `$tag` is both, `$registry` only an argument.

An argument is optional when it has a default value, a nullable type or `#[DefaultPath]`.
Unlike in PHP, `?string $digest` is optional even without `= null`: the SDK passes `null`.

## Function roles

A role attribute next to `#[DaggerFunction]` registers the function for a CLI command. The
SDK rejects a role function that does not match its row in the table.
[What a module exposes](#what-a-module-exposes) says which arguments are required.

| Attribute | Command | Return type | Required arguments | Engine API since |
| --- | --- | --- | --- | --- |
| `#[Check]` | `dagger check` | `void` | `Workspace` only | [`v0.19.7`](https://github.com/dagger/dagger/blob/v0.19.7/core/schema/module.go) |
| `#[Generate]` | `dagger generate` | non-null `Changeset` | `Workspace` only | [`v0.19.11`](https://github.com/dagger/dagger/blob/v0.19.11/core/schema/module.go) |
| `#[Up]` | `dagger start`, alias `dagger up` | non-null `Service` | `Workspace` only | [`v0.20.4`](https://github.com/dagger/dagger/blob/v0.20.4/core/schema/module.go) |
| `#[Agent]` | `dagger agent` | non-null `LLM` | exactly one required `LLM`; any other required argument is `Workspace` or `Agent` | [`v1.0.0-beta.10`](https://github.com/dagger/dagger/blob/v1.0.0-beta.10/core/schema/module.go) |

The [engine floor](#engine-requirement), `v1.0.0`, has all four APIs and commands.

A `#[Check]` function must return `void`. The engine refuses to load a module with a
check that returns anything else, such as a `Container`: `check <Object>.<function>
must return Void`. Run the container with `sync()` instead.

Inside a `#[DaggerObject]` class, with the attributes from `Dagger\Attribute`:
```php
#[DaggerFunction, Check]
public function lint(): void
{
    core()->container()->from('php:8.4-cli')->withExec(['php', '--version'])->sync();
}

#[DaggerFunction, Generate]
public function generateFile(): Changeset
{
    return core()
        ->directory()
        ->withNewFile('generated.txt', 'generated')
        ->changes(core()->directory());
}

#[DaggerFunction, Up]
public function serve(): Service
{
    return core()->container()->from('alpine:latest')->asService();
}

#[DaggerFunction, Agent]
public function review(LLM $base): LLM
{
    return $base->withPrompt('Review the code in this module');
}
```

## Deprecation

`#[Deprecated]` marks an object, a field, a function, an argument or an enum case as
deprecated, with an optional reason. The engine records it in the module's types, and
marks the function, field, argument or enum value in its GraphQL schema. The CLI shows no
warning, and a deprecated function or argument still answers calls. The engine does not
offer a deprecated function or field to an agent as a tool.

With the attributes from `Dagger\Attribute`:
```php
#[DaggerObject, Deprecated('Use Builder instead.')]
class LegacyBuilder
{
    #[DaggerFunction, Deprecated]
    public string $tag = 'latest';

    #[DaggerFunction, Deprecated('Use build instead.')]
    public function make(#[Deprecated('Unused.')] ?string $target = null): Container
    {
        return core()->container()->from('alpine:' . $this->tag);
    }
}
```

What `#[Deprecated]` does depends on where it is:

| On | Result |
| --- | --- |
| object, function, `__construct`, enum case | deprecated |
| property that is a field | the field is deprecated |
| optional argument | the argument is deprecated |
| required argument | refused |
| promoted property that is a field | the field and the argument are deprecated; refused when the argument is required |
| enum or interface | refused: the engine cannot deprecate it. Deprecate its cases or functions instead |
| method or property without `#[DaggerFunction]` | ignored, as Dagger does not see it |

A required argument is refused because the caller could not act on the deprecation: they
must keep passing it. The GraphQL specification forbids it too. To rename or remove one,
make it optional first, then deprecate it:

```php
#[DaggerFunction]
public function build(
    ?string $tag = null,
    #[Deprecated('Use tag instead.')] ?string $version = null,
): Container {
    return core()->container()->from('alpine:' . ($tag ?? $version ?? 'latest'));
}
```

A promoted property is a single declaration, so the attribute applies to both sides. To
deprecate only the field or only the argument, declare the property outside the
constructor:

```php
#[DaggerFunction, Deprecated('Use reference instead.')]
public string $tag;

#[DaggerFunction]
public function __construct(string $tag)
{
    $this->tag = $tag;
}
```

Import `Dagger\Attribute\Deprecated`. The SDK does not read PHP's own `#[\Deprecated]`,
which cannot mark a property or an argument. Without the import, `#[Deprecated]` in a
namespaced file names a class that does not exist, and generation ignores it.

A module reads `#[Deprecated]` from the first `dagger/dagger` release that publishes the
library with it. With an earlier library, or on the built-in PHP runtime, generation
ignores the attribute without an error.

## Generate SDK files

For every recorded PHP module scope:

```sh
dagger generate
```

For a single module:

```sh
dagger call php-sdk mod --path my-module generate
```

`mod` walks up from `--path` to the nearest module config, supporting both CLI
1.0 `dagger-module.toml` and legacy `dagger.json`. `rootPath` is the stable
workspace-root-relative identity; `path` is relative to the caller's current
directory.

See [`php-sdk.dang`](./php-sdk.dang) for the full type surface.

## Generated entrypoint

Generation writes `sdk/` and a Dang entrypoint in `sdk/entrypoint/`: `main.dang`,
`types.dang`, `build.dang` and `dang.toml`. `dagger-module.toml` names the
entrypoint, and the engine runs a function through it, including its
[role](#function-roles). Commit `sdk/` and
`composer.lock`: a module loaded from Git needs them. Generation writes a
missing `sdk/` again for a module whose `composer.json` installs from `./sdk`.

> [!WARNING]
> The entrypoint describes the module as it was when it was generated: its
> functions, their signatures and roles, and each `#[DefaultPath]`. After
> changing one of them in the PHP sources, run `dagger generate`. Until then
> `dagger functions` and `dagger call` use the previous description without a
> warning: a new function is missing, and a changed default path still reads
> the old directory. `dagger check` reports the difference through the
> `WorkspaceSDK.generate.stale` check, unless `dagger.toml` sets
> `check-generated = false`.

A module on the built-in PHP runtime moves to the entrypoint when it is
self-contained. This SDK does not have the engine generate a module on that
runtime. Generation refuses a module that has any of the following and changes
nothing. The refusal names each reason it finds from the module's files and
points to [Migrate from the built-in PHP runtime](#migrate-from-the-built-in-php-runtime).
An exclusion of a file generation writes is found only by generating the module,
so it is reported once the other reasons are fixed. Each reason comes with its fix:

- `[[dependencies]]` that no client of the scope provides: add each dependency as
  a client; see [Module clients](#module-clients). `dagger call php-sdk mod ...
  generate` does not know the scope's clients, so it refuses a module with
  dependencies or clients: run `dagger generate`.
- `blueprint`: the generated entrypoint has no equivalent; remove it.
- `toolchains`: run `dagger module migrate`, which records them as clients.
- a `[[clients]]` table: remove the table and add each client with `dagger module
  client add`.
- `disableDefaultFunctionCaching = true`: remove it. The generated entrypoint
  caches every function by default, and no PHP attribute sets a cache policy.
- an `engineVersion` later than `v1.0.0`: set it to `v1.0.0` or
  lower.
- a `source` other than the module directory: move the module; see
  [Migrate from the built-in PHP runtime](#migrate-from-the-built-in-php-runtime).
- a Composer `vendor-dir` other than `vendor`: remove `config.vendor-dir` from
  `composer.json`. The generated entrypoint loads `vendor/autoload.php`.
- a Composer path or autoload path that is absolute, starts with `~`, holds a
  variable, has a `..` after a directory name, leaves the workspace, or names the
  workspace root, or that names a file outside the module: point it at a
  directory of the workspace, reached through leading `..` segments only.
- an `include` path outside the module that is absolute, holds a variable, leaves
  the workspace, names the workspace root or a file, or is a glob; an exclusion
  outside the module; or a plain `include` pattern after an exclusion, unless it
  names a directory beside the module rather than one above it: change the
  patterns; see [Migrate from the built-in PHP runtime](#migrate-from-the-built-in-php-runtime).
- an exclusion of a file generation writes, such as `sdk/` or `composer.json`, or
  of a name that starts with `!`: remove the exclusion.

This SDK does not move a module with a runtime other than `php`, or with an
entrypoint it did not write, to the generated entrypoint.

A module without `composer.json` also moves to the entrypoint. Generation first
adds the starter template's files that the module does not have, as the engine's
PHP runtime does. The `template` setting selects the template. A new module in a
directory that already has a `composer.json` keeps it and gets no starter files.

A module whose `composer.json` does not require `dagger/module-clients` also
moves to the entrypoint. Generation adds the path repository `./sdk` and the
requirements of the module clients, the library and the core client with
Composer's own commands, as it does for a PHP program. [Module
clients](#module-clients) describes that wiring. These commands keep the other
keys but may reformat the file. They replace a `dagger/dagger` requirement that
the module already has. A module that already requires `dagger/module-clients`
keeps its `composer.json`, except a requirement under `require` of
`dagger/dagger` or `dagger/clients-core` at any constraint other than the target
version, such as one written for an earlier release. Generation moves that
requirement to the target with `composer require`, whatever its constraint.

A Composer path repository or autoload directory outside the module, such as `../lib`,
moves with the module. Generation lists each such directory in the manifest's
`include`, and the generated entrypoint returns it from its `sources` member, so
the engine loads it with the module. The engine loads a local
module's files from its Git repository, so the directory must be inside that
repository. Run `dagger generate` again after you change those paths.

`sources` returns such a directory without its `vendor/` and any `.git`: for a
local module, every other file its `.gitignore` rules keep; for a Git module,
every other committed file. The build installs the module's dependencies itself.

Generation fails for such a path in the cases below. A failed generation applies
none of its changes.

- The path holds no file.
- `.gitignore` drops every file of the path.
- The path goes through a symlink.

A module with `include` or `exclude` patterns inside the module also moves to the
entrypoint. From dagger/dagger v1.0.0-beta.33, the engine ignores `include` and
`exclude` in a version 2 manifest for the module's own files. It loads every file
of the module directory that `.gitignore` keeps, so an `exclude` entry or an
`include` pattern that starts with `!` no longer drops a file. Ignore such a file in
`.gitignore`, or move it out of the module. The migrated manifest keeps the
patterns in `include`, with each `exclude` entry as a `!` pattern. Generation reads
the directories outside the module from them, and the generated entrypoint returns
those directories from its `sources` member. Every generation reads them again, so
editing `include` and running `dagger generate` updates the build.

A plain `include` directory outside the module, such as `../data`, moves with the
module, as a Composer path outside it does. Generation lists the Composer
directories outside the module before the patterns. It does not remove an entry
it added. After you remove such a Composer path, remove its entry from `include`
too.

A module with `[[dependencies]]` moves to the entrypoint when each dependency is a
client of its scope; see [Module clients](#module-clients). In dagger/dagger
v1.0.0-beta.30, `dagger module migrate` records a module's dependencies as the
clients of its scope (`core/workspace/migrate.go`, `MigratedModuleClients`).
Generation drops `[[dependencies]]` from the manifest and generates each dependency
as a client.

A dependency matches a client by its source only, whatever the dependency's name,
so a dependency named by an alias matches the client of its source. A local path
is relative to the module. A Git ref must be spelled as the client was added,
with the same version or version query such as `@v1`, or at the client's pin; a
dependency with a `pin` is compared at that pin. A ref with a `#` selector, such
as `https://host/org/repo#v1:sub`, is refused: write it as `host/org/repo/sub@v1`. A
dependency written as a source string, as in a legacy `dagger.json`, is read as
that source.

Generation refuses a dependency that no client provides. The message lists one
`dagger module client add <source>` command per such dependency, to run from the
module directory. The command names the dependency's pin in place of its
version when the dependency has one.

The runtime generated a dependency's types into namespace `Dagger`, next to core, and
its constructor on `dag()`. A client generates them into `Dagger\Clients\<Name>`, and
its constructor is a static method of `Dagger\Clients\<Name>\Client`. Generation does
not change the module's code, and does not detect a call through the runtime's API:
such a call fails when it runs. Update the module's code when it moves:

```php
// On the runtime:
$report = dag()->lister()->lint($source);

// On the entrypoint:
use Dagger\Clients\Lister\Client as Lister;

$report = Lister::lister()->lint($source);
```

A module already on the generated entrypoint fails to generate when it gains one
of these patterns or Composer paths.

Generating the entrypoint fails for an enum whose cases the engine would give one name,
such as `Low` and `LOW`, because the engine would replace one with the other without
an error. The message names the enum and both cases. The failed generation applies none
of its changes: the module's manifest and `sdk/` stay as they were, so a module moving
from the built-in runtime stays as it was until you rename one of the cases and update its
references. The engine can still update the workspace's `dagger.lock` when the session
ends. A generated entrypoint gets this check the next time it is generated.

Generation asks the engine for the names. It names `Base64` `BASE64`, not `BASE_64`,
so `Base64` and `BASE64` collide and `Base64` and `BASE_64` do not.

A PHP interface with `#[DaggerObject]` is a module interface. A module function
can take a module interface, or a list of one, as an argument. Generation writes a
class for each module interface into `sdk/generated/ModuleInterfaces/`. The function
receives the argument as an instance of that class.

Every method of a module interface needs `#[DaggerFunction]`. No method can be
static or variadic, or be named `id` or `queryLeaf`. A module interface cannot have
a constant named `GRAPHQL_TYPE`. A function of a module interface takes and returns
only `bool`, `int`, `float`, `string`, `void` and non-null core objects such as
`Directory`.

A module function can return a module interface, or a list of one, that it
received as an argument. An object field cannot hold a module interface. A module loaded under another
name, as a dependency alias, cannot take its own interfaces.

### Migrate from the built-in PHP runtime

Generation refuses a module on the built-in PHP runtime that cannot move to the
generated entrypoint, for the reasons listed in
[Generated entrypoint](#generated-entrypoint), and the refusal points here. One
such module stops `dagger generate` for its whole scope. The module still loads,
because the engine regenerates it when it loads. To move the module, apply the
fix of each reason, then run `dagger generate`.

A module whose `source` is not the module directory is refused. The
generated entrypoint builds from the module directory, and a version 2 manifest
has no `source` key. To move the module:

1. Move the files of the source directory, such as `composer.json`,
   `composer.lock` and `src/`, into the module directory.
2. Remove the top-level `source` key from `dagger-module.toml`. Keep the one under
   `[runtime]`.
3. Run `dagger generate`.

Those steps keep the module's directory. They do not fit a module directory that
holds another project's `composer.json` or `src/`, such as the root of a PHP
library. Move the manifest down instead, which changes the module's directory:

1. Move `dagger-module.toml` into the source directory and remove its top-level
   `source` key. Keep the one under `[runtime]`.
2. In the moved manifest, rewrite each relative path of `include`, `exclude` and
   `[[dependencies]]`: they start at the module directory, so `./lib` becomes
   `../lib`.
3. In `dagger.toml`, set the module's `source` to that directory and rename the
   key of the module's scope to the same path. Give the scope the module's `name`:
   without it, generation can rename the module after its new directory. For a
   source directory `.dagger`:

   ```toml
   [modules.my-module]
   source = ".dagger"

   [sdks.php.scopes.".dagger"]
   is-module = true
   name = "my-module"
   ```

4. Replace each relative `#[DefaultPath]`. A relative path starts at the module
   directory, so `#[DefaultPath('.')]` now reads the source directory. A path
   that starts with `/` starts at the workspace root.
5. Run `dagger generate`.

Rename the scope before you generate. Generation sets up a module in a scope that
has none, so a scope left on the old directory gets a second module, written into
the other project's `composer.json`.

A module whose `include` or `exclude` pattern is refused needs the pattern
changed. To move the module:

1. Change an `include` glob outside the module to the directory it reads, such as
   `../lib` for `../lib/*.php`. The module then loads every file of that
   directory, not only the files the glob matched.
2. Remove an exclusion outside the module.
3. Ignore in `.gitignore` the files an exclusion inside the module should keep out.
   The engine loads every other file of the module directory.
4. Remove a plain `include` pattern that follows an exclusion, unless it names a
   directory beside the module.
5. Run `dagger generate`.

A module with an entrypoint this SDK did not write keeps that entrypoint.
Generation does not change the entrypoint, and the engine runs it as written. A
module in a PHP scope whose runtime is not `php` keeps that runtime, and
generation changes no files.

### Git

The engine reads the entrypoint from the module's files, which `.gitignore` filters.
Generation appends rules to the module's `.gitignore` and changes no existing rule:
`!/sdk/` and `!/sdk/**` after any rule other than a `vendor/` rule, `/vendor/`
when no rule ignores `vendor/`, and `!/composer.lock` unless the module's
`composer.lock` is already visible: a rule above the module, such as the `composer.lock`
rule of a PHP library, would hide it. Any other ignore rule in a directory above the
module still applies. Remove that rule yourself.

### dang.toml

The SDK manages the Dagger version in `sdk/entrypoint/dang.toml`, and sets it to the
version the module's client is generated against, `v1.0.0`. Generation
replaces `dagger = true` or an older version on the `Dagger` import, requires
`dang = "2.1"`, and keeps every other setting. Comments and formatting are lost, and
keys are written in alphabetical order.

Generation fails, and applies none of its changes, in these cases:

- `dang` declares another language version.
- The `Dagger` import has a `path` or a non-empty `endpoint`.
- Another import declares a different Dagger version.
- An import has a `path` inside `sdk/`, which generation replaces.
- `sdk/entrypoint/dang.toml` exists and the module's manifest does not name the
  entrypoint this SDK wrote.
- `sdk/` exists and is not this SDK's library.
- A `dang.toml` above the entrypoint within the module holds settings that the
  generated file would hide. Files are not merged, so move those settings into
  `sdk/entrypoint/dang.toml`.

Generation never changes a `dang.toml` above the entrypoint.

`dang = "2.1"` is the language version. The version on the import is a Dagger
version, and parsing it needs Dang v2.2.0. Standalone Dang tooling older than v2.2.0
may reject the import.

The engine selects the module's API view from that import, and its calls from
`DAGGER_CLIENT_VERSION` on the exec that runs the module, which carries the same
version. The engine names the module's types, functions and enum members by the
identifier rules of that version.

## Client roots

`findClientRoot` detects the PHP client root containing your current directory:
the nearest `composer.json` at or above it. This is how
`dagger module client add` finds the module you are standing in. The SDK
vendored under a module's `sdk/` has a `composer.json` of its own; from there
the module that owns it answers.

Detection records nothing. The scopes `dagger generate` regenerates are the ones
recorded in `dagger.toml` under `[sdks.php.scopes."<path>"]`.

## Module clients

The engine's `dagger module client add`, `dagger module client rm` and
`dagger generate` commands record a module's clients in its scope in
`dagger.toml` and regenerate the module with them. A local client's path is
relative to the directory that holds `dagger.toml`.

Each client generates into `sdk/generated/Clients/<Name>/`, in namespace
`Dagger\Clients\<Name>`, where `<Name>` is the client module's name in PascalCase.
`sdk/composer.json` already autoloads it, so the module's `composer.json` does not
change. A call starts from a static method of the class `Client`, named after the
client module:

```php
use Dagger\Clients\Lister\Client as Lister;

$report = Lister::lister()->lint($source);
```

A client shares the session of `Dagger\core()`, so core
objects such as a `Dagger\Directory` pass into its calls. A Git client is bound to
its address and to the commit the engine resolved it to. Commit `sdk/` with its clients.

A scope without a module is a PHP program, such as a Composer project that calls
Dagger. Its clients generate the same way, against the same core schema as a
module's, without workspace fields such as `currentWorkspace`. Generation also adds
the path repository `./sdk` and the requirements of the three packages to its
`composer.json` with Composer's own commands, which keep the other keys but may
reformat the file. It updates `composer.lock` when the lock no longer matches
`composer.json` or `sdk/composer.json`. When the last client is removed,
generation keeps the Composer wiring and regenerates `sdk/` without clients. A
program with no clients and no `sdk/` from this SDK is left unchanged. A program
loads a local client's module by its path from the root of the workspace it runs
in. Commit `sdk/`, `composer.json` and `composer.lock`.

Generation fails, and applies none of its changes, in these cases:

- The module cannot move from the PHP runtime; see [Generated entrypoint](#generated-entrypoint).
- A scope without a module and without `composer.json` is given clients.
- A program's `composer.json`, or a module's without the `./sdk` repository, names
  another repository `dagger-sdk`, which generation would replace with `./sdk`.
- The Composer repositories of such a program or module install
  `dagger/module-clients` from somewhere other than `./sdk`, such as an earlier
  repository or a filter on `./sdk`.
- A client is the module itself, by its path. A module of a workspace opened from
  Git can arrive as a Git client, which this check does not catch.
- Two clients have the same name once case and separators are ignored, such as
  `file-lister` and `FileLister`.
- A client module declares a release before the identifier-casing cut at
  `v1.0.0-beta.26`. The engine names the client module by the rules of the release
  it declares, whatever the API view of the session that calls it, and its client
  uses the names of `v1.0.0`. Set the client module's `engineVersion` to
  `v1.0.0`.
- A module function takes or returns a client's type. The message is in the
  generation's log; the error itself carries only the exit code.
- A client module adds a field to a core type other than `Query`.

## Published libraries

A PHP program that does not use this SDK's generation installs two Composer
packages:

- `dagger/dagger`: the library, `sdk/src/`, without API classes.
- `dagger/clients-core`: the core client, generated for one Dagger release. It
  requires `dagger/dagger` at exactly the same version.

```sh
composer require dagger/dagger:^1.0@beta dagger/clients-core:^1.0@beta
```

While releases are betas, name both packages. Composer reads stability flags
from the root project only, so a project that requires `dagger/clients-core`
alone does not get a beta of `dagger/dagger`, unless its `minimum-stability` is
`beta` or lower.

A module or a program with a generated `sdk/` already requires both.

The release of dagger/dagger builds both packages with `libraries.dist` at a
pinned commit of this repository and publishes them.
`libraries.check` installs them into a clean project.

## Skipping generation

To exclude a directory tree from generation, drop an empty
`.dagger-php-sdk-skip-generate` file at or above the module root. Useful for
fixtures, vendored modules, or anything you don't want regenerated in bulk.

```sh
touch some/fixture/.dagger-php-sdk-skip-generate
```
