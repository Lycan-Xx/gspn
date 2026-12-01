<?php

namespace App\Livewire\Account;

use App\Enums\EngagementTerm;
use App\Models\ContributionType;
use App\Models\MemberProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * How the member is willing to contribute, and when they're available (spec §7.3 "Contribute").
 */
class ContributeForm extends Component
{
    /** @var list<int> */
    public array $contribution_type_ids = [];

    public string $contribution_note = '';

    /** @var array<string, bool> */
    public array $availability = [];

    public string $term = 'both';

    public bool $saved = false;

    public function mount(): void
    {
        $profile = $this->profile();

        $this->contribution_type_ids = $profile->contributionTypes()->pluck('contribution_types.id')->map(fn ($id) => (int) $id)->all();
        $this->contribution_note = (string) $profile->contribution_note;

        $stored = (array) ($profile->availability ?? []);
        foreach (array_keys(MemberProfile::AVAILABILITY_FLAGS) as $flag) {
            $this->availability[$flag] = (bool) ($stored[$flag] ?? false);
        }
        $this->term = (string) ($stored['term'] ?? EngagementTerm::Both->value);
    }

    public function updated(): void
    {
        $this->saved = false;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'contribution_type_ids' => ['array'],
            'contribution_type_ids.*' => ['integer', Rule::exists('contribution_types', 'id')->where('is_active', true)],
            'contribution_note' => ['nullable', 'string', 'max:1500'],
            'availability' => ['array'],
            'availability.*' => ['boolean'],
            'term' => ['required', new Enum(EngagementTerm::class)],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();
        $profile = $this->profile();

        $profile->contributionTypes()->sync(array_map('intval', $data['contribution_type_ids']));

        $availability = [];
        foreach (array_keys(MemberProfile::AVAILABILITY_FLAGS) as $flag) {
            $availability[$flag] = (bool) ($data['availability'][$flag] ?? false);
        }
        $availability['term'] = $data['term'];

        $profile->update([
            'availability' => $availability,
            'contribution_note' => trim($data['contribution_note']) ?: null,
        ]);
        $profile->refreshCompleteness();

        $this->saved = true;
    }

    #[Computed]
    public function profile(): MemberProfile
    {
        return Auth::user()->memberProfile()->firstOrFail();
    }

    public function render(): View
    {
        return view('livewire.account.contribute-form', [
            'types' => ContributionType::query()->active()->pluck('name', 'id'),
            'flags' => MemberProfile::AVAILABILITY_FLAGS,
            'terms' => EngagementTerm::options(),
        ]);
    }
}
