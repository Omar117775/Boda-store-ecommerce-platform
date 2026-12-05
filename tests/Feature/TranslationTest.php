<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use App\Rules\EgyptianPhone;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    public function test_arabic_and_english_define_the_same_keys(): void
    {
        foreach (File::files(lang_path('ar')) as $file) {
            $name = $file->getFilenameWithoutExtension();
            $english = lang_path('en/'.$file->getFilename());

            if (! file_exists($english) || $name === 'validation') {
                continue; // English defaults ship with Laravel; ours only adds to them
            }

            $ar = array_keys(Arr::dot(require $file->getPathname()));
            $en = array_keys(Arr::dot(require $english));

            $this->assertSame([], array_values(array_diff($en, $ar)), "missing in ar/{$name}");
            $this->assertSame([], array_values(array_diff($ar, $en)), "missing in en/{$name}");
        }
    }

    public function test_every_literal_translation_key_in_the_code_exists(): void
    {
        $missing = [];

        foreach ([app_path(), resource_path('views')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                // Only complete literal keys: a quote followed by ")" or ",".
                preg_match_all("/__\('([a-z_]+\.[a-zA-Z0-9_.]+)'\s*[),]/", $file->getContents(), $matches);

                foreach (array_unique($matches[1]) as $key) {
                    foreach (['ar', 'en'] as $locale) {
                        if (! Lang::has($key, $locale, false)) {
                            $missing[] = "{$locale}: {$key} ({$file->getFilename()})";
                        }
                    }
                }
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_the_phone_rule_has_a_real_message_in_both_languages(): void
    {
        foreach (['ar', 'en'] as $locale) {
            app()->setLocale($locale);
            $message = Validator::make(['customerPhone' => '123'], ['customerPhone' => new EgyptianPhone])->errors()->first();

            $this->assertStringNotContainsString('validation.', $message, $locale);
            $this->assertNotSame('', $message);
        }

        // Laravel's own messages must still be there beside ours.
        app()->setLocale('en');
        $this->assertStringContainsString('required', Validator::make([], ['name' => 'required'])->errors()->first());
    }
}

