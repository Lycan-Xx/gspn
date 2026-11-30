<?php

namespace Database\Seeders;

use App\Models\Lga;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LgaSeeder extends Seeder
{
    /** The 21 Local Government Areas of Adamawa State. */
    public const LGAS = [
        'Demsa', 'Fufore', 'Ganye', 'Girei', 'Gombi', 'Guyuk', 'Hong', 'Jada', 'Lamurde', 'Madagali',
        'Maiha', 'Mayo-Belwa', 'Michika', 'Mubi North', 'Mubi South', 'Numan', 'Shelleng', 'Song',
        'Toungo', 'Yola North', 'Yola South',
    ];

    public function run(): void
    {
        foreach (self::LGAS as $name) {
            Lga::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
