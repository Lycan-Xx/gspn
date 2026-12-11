<form wire:submit="save" class="max-w-2xl space-y-12" novalidate>
    {{-- Qualifications --}}
    <fieldset>
        <legend class="font-display mb-2 text-2xl">Qualifications</legend>
        <p class="mb-6 text-[15px] text-muted">Degrees, professional certifications and memberships.</p>

        <div class="space-y-4">
            @foreach ($qualifications as $i => $qualification)
                <div class="rounded-box border border-base-300 p-5" wire:key="qualification-{{ $i }}">
                    <div class="grid gap-4 sm:grid-cols-[180px_1fr]">
                        <x-field label="Type" for="q-type-{{ $i }}" error="qualifications.{{ $i }}.type">
                            <select id="q-type-{{ $i }}" wire:model="qualifications.{{ $i }}.type" class="select w-full">
                                @foreach ($qualificationTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field label="Title" for="q-title-{{ $i }}" error="qualifications.{{ $i }}.title">
                            <input id="q-title-{{ $i }}" type="text" wire:model="qualifications.{{ $i }}.title" placeholder="MSc Civil Engineering" class="input w-full">
                        </x-field>
                    </div>
                    <div class="mt-4 grid gap-4 sm:grid-cols-[1fr_120px_auto] sm:items-end">
                        <x-field label="Institution or body" for="q-inst-{{ $i }}" error="qualifications.{{ $i }}.institution" optional>
                            <input id="q-inst-{{ $i }}" type="text" wire:model="qualifications.{{ $i }}.institution" class="input w-full">
                        </x-field>
                        <x-field label="Year" for="q-year-{{ $i }}" error="qualifications.{{ $i }}.year" optional>
                            <input id="q-year-{{ $i }}" type="number" inputmode="numeric" wire:model="qualifications.{{ $i }}.year" class="input w-full">
                        </x-field>
                        <button type="button" wire:click="removeQualification({{ $i }})" class="btn btn-ghost btn-sm h-10 text-muted" aria-label="Remove this qualification">
                            <x-lucide-trash-2 class="size-4" stroke-width="1.75" />
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <button type="button" wire:click="addQualification" class="btn btn-ghost btn-sm mt-4 px-2 text-primary">
            <x-lucide-plus class="size-4" stroke-width="2" /> Add another
        </button>
    </fieldset>

    {{-- Scholarships and programmes (admins create them under Scholarships & events) --}}
    @if ($programmes || $this->programmeOptions)
        <fieldset id="programmes" class="scroll-mt-8 border-t border-base-300 pt-10">
            <legend class="font-display mb-2 text-2xl">Scholarships and programmes</legend>
            <p class="mb-6 text-[15px] text-muted">Were you a PTDF scholar, or part of another scheme? Add it so its alumni network can find you.</p>

            <div class="space-y-4">
                @foreach ($programmes as $i => $programme)
                    <div class="rounded-box border border-base-300 p-5" wire:key="programme-{{ $i }}">
                        <div class="grid gap-4 sm:grid-cols-[1fr_110px_110px]">
                            <x-field label="Scholarship or programme" for="p-id-{{ $i }}" error="programmes.{{ $i }}.programme_id">
                                <select id="p-id-{{ $i }}" wire:model="programmes.{{ $i }}.programme_id" @class(['select w-full', 'select-error' => $errors->has("programmes.$i.programme_id")])>
                                    <option value="">Choose one</option>
                                    @foreach ($this->programmeOptions as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                            <x-field label="From" for="p-start-{{ $i }}" error="programmes.{{ $i }}.start_year" optional>
                                <input id="p-start-{{ $i }}" type="number" inputmode="numeric" wire:model="programmes.{{ $i }}.start_year" placeholder="2006" class="input w-full">
                            </x-field>
                            <x-field label="To" for="p-end-{{ $i }}" error="programmes.{{ $i }}.end_year" optional>
                                <input id="p-end-{{ $i }}" type="number" inputmode="numeric" wire:model="programmes.{{ $i }}.end_year" placeholder="2007" class="input w-full">
                            </x-field>
                        </div>
                        <div class="mt-4 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                            <x-field label="University or host" for="p-inst-{{ $i }}" error="programmes.{{ $i }}.institution" optional>
                                <input id="p-inst-{{ $i }}" type="text" wire:model="programmes.{{ $i }}.institution" placeholder="e.g. University of Aberdeen" class="input w-full">
                            </x-field>
                            <x-field label="Course of study" for="p-course-{{ $i }}" error="programmes.{{ $i }}.course" optional>
                                <input id="p-course-{{ $i }}" type="text" wire:model="programmes.{{ $i }}.course" placeholder="e.g. MSc Petroleum Engineering" class="input w-full">
                            </x-field>
                            <button type="button" wire:click="removeProgramme({{ $i }})" class="btn btn-ghost btn-sm h-10 text-muted" aria-label="Remove this scholarship or programme">
                                <x-lucide-trash-2 class="size-4" stroke-width="1.75" />
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="button" wire:click="addProgramme" class="btn btn-ghost btn-sm mt-4 px-2 text-primary">
                <x-lucide-plus class="size-4" stroke-width="2" /> {{ $programmes ? 'Add another' : 'Add a scholarship or programme' }}
            </button>
        </fieldset>
    @endif

    {{-- Specialisations --}}
    @if ($memberSectors->isNotEmpty())
        <fieldset class="space-y-5 border-t border-base-300 pt-10">
            <legend class="font-display mb-2 text-2xl">Specialisation</legend>
            <p class="-mt-3 mb-4 text-[15px] text-muted">Your particular area within each sector. Change sectors on your <a href="{{ route('account.profile') }}" class="link-quiet">profile</a>.</p>
            @foreach ($memberSectors as $sector)
                <x-field :label="$sector->name" for="spec-{{ $sector->id }}" error="specialisations.{{ $sector->id }}" optional>
                    <input id="spec-{{ $sector->id }}" type="text" wire:model="specialisations.{{ $sector->id }}" placeholder="{{ $sector->isOther() ? 'e.g. Project Management' : 'e.g. Water resources engineering' }}" class="input w-full">
                </x-field>
            @endforeach
        </fieldset>
    @endif

    {{-- Skills --}}
    <fieldset class="border-t border-base-300 pt-10">
        <legend class="font-display mb-2 text-2xl">Skills</legend>
        <p class="mb-5 text-[15px] text-muted">Add up to {{ config('gspn.limits.max_skills') }} skills and technical competencies. Press Enter after each one.</p>

        <div class="join w-full">
            <input type="text" wire:model="newSkill" wire:keydown.enter.prevent="addSkill" placeholder="e.g. Project management" aria-label="New skill" class="input join-item w-full">
            <button type="button" wire:click="addSkill" class="btn join-item border-base-300 bg-base-200">Add</button>
        </div>
        @error('skills') <p class="mt-2 text-sm text-error">{{ $message }}</p> @enderror

        @if ($skills)
            <ul class="mt-5 flex flex-wrap gap-2">
                @foreach ($skills as $i => $skill)
                    <li wire:key="skill-{{ $i }}-{{ md5($skill) }}" class="flex items-center gap-1.5 rounded-full bg-green-50 py-1.5 pl-3.5 pr-2 text-[15px] text-green-800">
                        {{ $skill }}
                        <button type="button" wire:click="removeSkill({{ $i }})" class="rounded-full p-0.5 hover:bg-green-100" aria-label="Remove {{ $skill }}">
                            <x-lucide-x class="size-3.5" stroke-width="2" />
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
    </fieldset>

    {{-- Achievements, publications, links --}}
    <fieldset class="space-y-5 border-t border-base-300 pt-10">
        <legend class="font-display mb-6 text-2xl">Achievements and links</legend>
        <x-field label="Key achievements" for="achievements" error="achievements" optional>
            <textarea id="achievements" wire:model="achievements" rows="4" class="textarea w-full"></textarea>
        </x-field>
        <x-field label="Selected publications or research" for="publications" error="publications" optional>
            <textarea id="publications" wire:model="publications" rows="4" class="textarea w-full"></textarea>
        </x-field>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="LinkedIn profile" for="linkedin_url" error="linkedin_url" optional>
                <input id="linkedin_url" type="url" wire:model="linkedin_url" placeholder="https://www.linkedin.com/in/…" class="input w-full">
            </x-field>
            <x-field label="Website or portfolio" for="website_url" error="website_url" optional>
                <input id="website_url" type="url" wire:model="website_url" placeholder="https://" class="input w-full">
            </x-field>
        </div>
    </fieldset>

    <x-save-bar :saved="$saved" />
</form>
