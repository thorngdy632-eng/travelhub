<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    private function fakeExternalApis(): void
    {
        config(['travel.weather_key' => 'test-key']);

        Http::fake([
            'api.openweathermap.org/*' => Http::response([
                'name' => 'Phnom Penh',
                'main' => ['temp' => 30, 'humidity' => 60],
                'wind' => ['speed' => 2],
                'weather' => [['icon' => '01d', 'description' => 'clear sky']],
            ]),
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'time_last_update_unix' => 1790000000,
                'rates' => ['USD' => 1, 'KHR' => 4000, 'THB' => 32.5, 'EUR' => 0.9, 'CNY' => 7.1],
            ]),
            'geocoding-api.open-meteo.com/*' => Http::response(['results' => []]),
            'api.open-meteo.com/*' => Http::response([
                'timezone' => 'Asia/Bangkok',
                'current' => [],
                'hourly' => ['time' => []],
            ]),
        ]);
    }

    public function test_language_files_have_matching_keys_and_non_empty_values(): void
    {
        $en = json_decode(file_get_contents(resource_path('lang/en.json')), true, 512, JSON_THROW_ON_ERROR);

        foreach (['km', 'zh', 'fr'] as $locale) {
            $data = json_decode(file_get_contents(resource_path("lang/{$locale}.json")), true, 512, JSON_THROW_ON_ERROR);

            $this->assertSame([], array_diff_key($en, $data), "{$locale}.json is missing keys.");
            $this->assertSame([], array_diff_key($data, $en), "{$locale}.json has unexpected keys.");

            foreach ($data as $key => $value) {
                $this->assertIsString($value, "{$locale}.json value for '{$key}' must be a string.");
                $this->assertNotSame('', trim($value), "{$locale}.json value for '{$key}' is empty.");
            }
        }
    }

    public function test_views_do_not_contain_emoji(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $this->assertDoesNotMatchRegularExpression(
                '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u',
                $file->getContents(),
                "Emoji found in {$file->getRelativePathname()}"
            );
        }
    }

    public function test_new_module_pages_render_in_khmer(): void
    {
        $this->fakeExternalApis();
        $admin = User::factory()->create(['role' => 'admin']);
        $get = fn (string $url) => $this->actingAs($admin)->withSession(['locale' => 'km'])->get($url);

        $get('/fuel')->assertOk()->assertSee('តម្លៃប្រេងនៅ Phnom Penh')->assertSee('បន្ថែមតម្លៃ');
        $get('/places')->assertOk()->assertSee('ស្វែងរកគោលដៅ')->assertSee('បន្ថែមទីតាំង');
        $get('/chat')->assertOk()->assertSee('ស្វែងរកឈ្មោះដើម្បីចាប់ផ្តើមការសន្ទនា');
        $get('/2fa')->assertOk()->assertSee('ការផ្ទៀងផ្ទាត់ពីរជាន់');
        $get('/admin/users')->assertOk()->assertSee('អ្នកប្រើប្រាស់');
        $get('/profile')->assertOk()->assertSee('រូបថតប្រវត្តិរូប');
        $get('/weather')->assertOk()->assertSee('ស្វែងរកទីក្រុង');
        $get('/currency')->assertOk()->assertSee('រូបិយប័ណ្ណ');
    }

    public function test_new_module_pages_follow_chinese_and_french_locales(): void
    {
        $this->fakeExternalApis();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->withSession(['locale' => 'zh'])->get('/places')
            ->assertOk()
            ->assertSee('搜索目的地')
            ->assertSee('添加地点');

        $this->actingAs($admin)->withSession(['locale' => 'fr'])->get('/places')
            ->assertOk()
            ->assertSee('Rechercher une destination')
            ->assertSee('Ajouter un lieu');

        $this->actingAs($admin)->withSession(['locale' => 'fr'])->get('/2fa')
            ->assertOk()
            ->assertSee('Authentification à deux facteurs');

        $this->actingAs($admin)->withSession(['locale' => 'zh'])->get('/currency')
            ->assertOk()
            ->assertSee('换算');
    }
}
