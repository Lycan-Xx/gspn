<?php

namespace Database\Seeders;

use App\Enums\ProgrammeType;
use App\Models\Programme;
use Illuminate\Database\Seeder;

/**
 * The first programme, requested by the Diaspora Unit to replace its Google Form for PTDF alumni.
 * Created once only, so admins' later edits are kept on every deploy.
 */
class ProgrammeSeeder extends Seeder
{
    public function run(): void
    {
        Programme::firstOrCreate(['slug' => 'ptdf-scholarship'], [
            'type' => ProgrammeType::Scholarship,
            'name' => 'PTDF Scholarship',
            'sponsor' => 'Petroleum Technology Development Fund',
            'summary' => 'Were you a PTDF scholar? Add your scholarship to your GSPN profile so the Adamawa PTDF alumni network can find you, keep in touch and call on your expertise.',
            'sort' => 10,
            'is_active' => true,
            'is_featured' => true,
        ]);
    }
}
