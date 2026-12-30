<?php

declare(strict_types=1);

use Osmp\MonitsCoverage\Tests\Cli;

require __DIR__.'/../vendor/autoload.php';

function loadText(string $path): string
{
    $text = file_get_contents(__DIR__.'/../'.$path);

    return $text === false ? throw new RuntimeException('Cannot read '.$path) : trim($text);
}

function checkBlock(string $doc, string $language, string $expected): void
{
    if (!str_contains(loadText($doc), "```$language\n".$expected."\n```")) {
        throw new RuntimeException('Outdated '.$language.' example in '.$doc);
    }
}

$readme = 'README.md';
$guide = 'docs/quickstart.fr.md';
$recipes = 'docs/recipes.md';
foreach ([$readme, $guide, $recipes] as $document) {
    checkBlock($document, 'sh', 'composer require osmp/monits-coverage');
}
foreach ([$readme, $guide] as $document) {
    checkBlock($document, 'json', loadText('examples/services.json'));
}
checkBlock($readme, 'php', loadText('examples/offline.php'));
[$exit, $stdout, $stderr] = Cli::run([], 'examples/offline.php');
if ($exit !== 0 || $stderr !== '') {
    throw new RuntimeException('Unexpected result for the PHP example.');
}
checkBlock($readme, 'text', trim($stdout));
echo $stdout;

// Composer places proxies in vendor/bin for consumers. In the source checkout,
// run the same binary and manifest with their repository-relative paths.
$checks = [
    ['--demo', 0, [$readme, $guide]],
    ['--demo --json', 0, [$readme, $recipes]],
    ['--demo vendor/osmp/monits-coverage/examples/gaps.json', 1, [$guide, $recipes]],
    ['--demo=incomplete --json', 2, [$guide, $recipes]],
];
foreach ($checks as [$arguments, $expectedExit, $documents]) {
    $local = str_replace('vendor/osmp/monits-coverage/', '', $arguments);
    [$exit, $stdout, $stderr] = Cli::run(explode(' ', $local));
    if ($exit !== $expectedExit || ($stderr !== '') !== ($exit === 2)) {
        throw new RuntimeException('Unexpected demo result for '.$arguments);
    }
    foreach ($documents as $document) {
        checkBlock($document, 'sh', 'vendor/bin/monits-coverage '.$arguments);
        checkBlock($document, str_contains($arguments, '--json') ? 'json' : 'text', trim($stdout));
    }
}

echo "Verified the PHP example, manifest and CLI examples in English and French.\n";
