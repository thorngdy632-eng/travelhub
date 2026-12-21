<?php
// Run once from the project root, after copying the files: php install-localization.php
function patch(string $file, string $pattern, string $add, bool $before = false): void
{
    if (! is_file($file)) { echo "Missing: $file\n"; return; }
    $code = file_get_contents($file);
    if (str_contains($code, $add) || (str_contains($add, 'partials.language') && str_contains($code, 'partials.language'))) return;
    $new = preg_replace_callback($pattern, fn ($m) => $before ? "$add\n$m[0]" : "$m[0]\n$add", $code, 1, $count);
    if ($count) file_put_contents($file, $new);
    echo ($count ? 'Updated' : 'Edit by hand') . ": $file\n";
}

patch('bootstrap/app.php', '/->withMiddleware\(function \(Middleware \$middleware\)[^{]*\{/', '$middleware->web(append: [\App\Http\Middleware\SetLocale::class]);');
patch('routes/web.php', '/\z/', "require __DIR__.'/language.php';");
patch('resources/views/layouts/navigation.blade.php', '/<!-- Settings Dropdown -->/', "@include('partials.language')", true);
foreach (['resources/views/layouts/guest.blade.php', 'resources/views/welcome.blade.php'] as $view) {
    patch($view, '/<body[^>]*>/', "<div style=\"display:flex;padding:8px\">@include('partials.language')</div>");
}
patch('resources/views/layouts/travelhub.blade.php', '/<a class="nav-link text-white"/', "<div class=\"text-white ms-auto\">@include('partials.language')</div>", true);
