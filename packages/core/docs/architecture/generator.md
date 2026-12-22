# Create a file with FileGenerator

Core provides `NomadRelay\Generator\FileGenerator` for writing new files.
The caller supplies the contents and a trusted local path.

```php
use NomadRelay\Generator\FileGenerator;

(new FileGenerator())->generate(
    path: __DIR__ . '/generated/example.txt',
    contents: "Example\n",
);
```

Missing parent directories are created as needed. An existing file or
a symbolic link at the destination causes a `FileGenerationException`.
Parent links and junctions can redirect writes. Use a trusted directory.
Cleanup after a failed write is best effort.

## Migrating module generation

Applications using module scaffolding need Toolkit and its Twig dependency.
Use `NomadRelay\Toolkit\Generator\ModuleGenerator` and register
`NomadRelay\Toolkit\Console\Command\BuiltIn\MakeModuleCommand` once.
Point the Twig loader at Toolkit's `templates/module` directory.
The command name remains `make:module`. Applications that only load modules
can continue to use Core independently.
