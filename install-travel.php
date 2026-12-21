<?php
// Run once from the project root: php install-travel.php
function patch(string $file, string $pattern, string $add, string $marker): void
{
    if (! is_file($file)) { echo "Missing: $file\n"; return; }
    $code = file_get_contents($file);
    if (str_contains($code, $marker)) return;
    $new = preg_replace_callback($pattern, fn ($m) => $m[0].$add, $code, 1, $count);
    if ($count) file_put_contents($file, $new);
    echo ($count ? 'Updated' : 'Edit by hand') . ": $file\n";
}

patch('routes/web.php', '/\z/', "\nrequire __DIR__.'/travelhub.php';\n", 'travelhub.php');
patch('resources/views/dashboard.blade.php', '/<div class="py-12">/', "\n        @include('partials.widgets')", 'partials.widgets');
