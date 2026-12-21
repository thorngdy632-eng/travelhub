<?php
// Run once from the project root, after the earlier installs: php install-rest.php
function edit(string $file, string $marker, callable $change): void
{
    if (! is_file($file)) { echo "Missing: $file\n"; return; }
    $code = file_get_contents($file);
    if ($marker !== '' && str_contains($code, $marker)) return;
    $new = $change($code);
    if ($new === $code) { echo ($marker === '' ? '' : "Edit by hand: $file\n"); return; }
    file_put_contents($file, $new);
    echo "Updated: $file\n";
}
$before = fn (string $anchor, string $add) => fn (string $c) => str_replace($anchor, $add."\n".$anchor, $c);
$links = "@include('partials.links')";
$lang = "@includeIf('partials.language')";

edit('routes/web.php', 'places.php', fn ($c) => $c."\nrequire __DIR__.'/places.php';\n");
edit('resources/views/dashboard.blade.php', 'place-widgets', fn ($c) => str_replace('<div class="py-12">', "<div class=\"py-12\">\n        @include('partials.place-widgets')", $c));
edit('resources/views/layouts/navigation.blade.php', 'partials.links', $before('<!-- Settings Dropdown -->', $links));
// Swap the three fixed links in the travel layout for the full menu and language switcher
edit('resources/views/layouts/travel.blade.php', 'partials.links', fn ($c) => preg_replace(
    '/(\s*<a class="text-white" href="\{\{ route\(\'(weather|currency|fuel\.index)\'\) \}\}">\w+<\/a>)+/',
    "\n        <div class=\"text-white d-flex flex-wrap\">$links $lang</div>", $c));
edit('resources/views/layouts/bs.blade.php', 'partials.links', $before('<form method="POST" action="{{ route(\'logout\') }}">', "<div class=\"text-white d-flex flex-wrap\">$links $lang</div>"));
foreach (['travel', 'bs'] as $layout) {
    edit("resources/views/layouts/$layout.blade.php", 'Kantumruy', $before('</head>', '<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro&display=swap" rel="stylesheet"><style>body{font-family:\'Kantumruy Pro\',sans-serif}</style>'));
}
// The first seeder still used the old fuel columns
edit('database/seeders/DatabaseSeeder.php', '', fn ($c) => preg_replace('/^.*FuelPrice::create\(\[\'province_id\'.*\R/m', '', $c));
if (is_file('database/factories/FuelPriceFactory.php') && str_contains(file_get_contents('database/factories/FuelPriceFactory.php'), 'province_id')) {
    unlink('database/factories/FuelPriceFactory.php');
    echo "Removed outdated FuelPriceFactory\n";
}
