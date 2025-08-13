<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Translation;
use App\Models\TranslationValue;
use Illuminate\Support\Facades\DB;

class TranslationSeeder extends Seeder
{
    public function run()
    {
        $locales = ['en', 'fr', 'es'];
        $batchSize = 1000; // insert in chunks to avoid memory issues
        $targetCount = 100000;

        for ($i = 0; $i < $targetCount / $batchSize; $i++) {
            $translations = Translation::factory($batchSize)->create();

            $values = [];
            foreach ($translations as $translation) {
                foreach ($locales as $locale) {
                    $values[] = [
                        'translation_id' => $translation->id,
                        'locale' => $locale,
                        'value' => fake()->sentence(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
            DB::table('translation_values')->insert($values);
        }
    }
}
