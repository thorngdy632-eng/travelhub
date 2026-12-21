<?php
// Run once from the project root: php install-features.php
function patch(string $file, string $pattern, string $add, string $marker): void
{
    if (! is_file($file)) { echo "Missing: $file\n"; return; }
    $code = file_get_contents($file);
    if (str_contains($code, $marker)) return;
    $new = preg_replace_callback($pattern, fn ($m) => $m[0].$add, $code, 1, $count);
    if ($count) file_put_contents($file, $new);
    echo ($count ? 'Updated' : 'Edit by hand') . ": $file\n";
}

patch('routes/web.php', '/\z/', "\nrequire __DIR__.'/features.php';\n", 'features.php');
patch('routes/channels.php', '/\z/', "\nrequire __DIR__.'/chat-channels.php';\n", 'chat-channels.php');
patch('bootstrap/app.php', '/->withMiddleware\(function \(Middleware \$middleware\)[^{]*\{/', "\n        \$middleware->web(append: [\\App\\Http\\Middleware\\TwoFactor::class]);", 'TwoFactor::class');
patch('app/Models/User.php', '/class User extends Authenticatable(?!\s+implements)/', ' implements \Illuminate\Contracts\Auth\MustVerifyEmail', 'implements');
patch('resources/views/profile/edit.blade.php', '/<div class="py-12">/', "\n        @include('partials.photo')", 'partials.photo');
