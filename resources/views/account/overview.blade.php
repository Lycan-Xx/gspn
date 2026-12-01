<x-layouts.account title="Your account">
    @php
        $firstName = strtok($user->name, ' ');
        $status = $profile->verification_status;
        $primary = $profile->primarySector();
    @endphp

    <div class="mb-12 max-w-2xl">
        <p class="eyebrow">Your GSPN profile</p>
        <h1 class="mt-3 text-3xl leading-tight md:text-[2.5rem]">Welcome, {{ $firstName }}.</h1>
        <p class="mt-3 text-muted">Thank you for adding your expertise to the network.</p>
    </div>

    @if ($profile->deletion_requested_at)
        <div class="mb-10 flex items-start gap-3 rounded-box border border-ochre-200 bg-ochre-50 p-5 text-ochre-800" role="status">
            <x-lucide-clock class="mt-0.5 size-5 shrink-0" stroke-width="1.75" />
            <p class="text-[15px]">You asked for your account to be deleted on {{ $profile->deletion_requested_at->format('j F Y') }}. An administrator will remove it within 30 days.</p>
        </div>
    @endif

    <div class="grid gap-6 md:grid-cols-[auto_1fr] md:gap-10">
        {{-- Completeness --}}
        <div class="flex items-center gap-6 rounded-box border border-base-300 bg-base-100 p-6 md:flex-col md:items-start md:p-8">
            <div class="radial-progress text-primary" style="--value: {{ $profile->completeness }}; --size: 7rem; --thickness: 6px;"
                role="progressbar" aria-valuenow="{{ $profile->completeness }}" aria-valuemin="0" aria-valuemax="100" aria-label="Profile completeness">
                <span class="font-display text-2xl text-base-content">{{ $profile->completeness }}%</span>
            </div>
            <div>
                <p class="font-medium">Profile complete</p>
                <p class="mt-1 text-[15px] text-muted">
                    {{ $profile->completeness >= 100 ? 'Everything’s in place.' : 'A fuller profile is easier to match.' }}
                </p>
            </div>
        </div>

        {{-- Next steps --}}
        <div class="rounded-box border border-base-300 bg-base-100 p-6 md:p-8">
            <h2 class="font-sans text-lg font-semibold tracking-normal">
                {{ $nextSteps ? 'Next steps' : 'Your profile is complete' }}
            </h2>
            @if ($nextSteps)
                <ul class="mt-5 divide-y divide-base-300">
                    @foreach ($nextSteps as $step)
                        <li>
                            <a href="{{ route($step['route']) }}" class="group flex items-center justify-between gap-4 py-3.5">
                                <span>{{ $step['label'] }}</span>
                                <x-lucide-arrow-right class="size-4 text-hint transition-transform group-hover:translate-x-0.5 group-hover:text-primary" stroke-width="2" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-muted">Keep your details up to date so GSPN can reach you when your expertise is needed.</p>
            @endif
        </div>
    </div>

    {{-- At a glance --}}
    <section class="mt-12" aria-labelledby="glance">
        <h2 id="glance" class="font-sans text-lg font-semibold tracking-normal">At a glance</h2>
        <dl class="mt-5 grid gap-x-10 gap-y-6 rounded-box border border-base-300 p-6 sm:grid-cols-2 md:p-8">
            <div>
                <dt class="text-sm text-muted">Verification</dt>
                <dd class="mt-1.5">
                    <span @class([
                        'badge border-0 font-medium',
                        'bg-green-100 text-green-800' => $status?->value === 'verified',
                        'bg-ochre-100 text-ochre-800' => in_array($status?->value, ['pending', 'rejected']),
                        'bg-base-200 text-base-content' => $status?->value === 'unverified',
                    ])>{{ $status?->getLabel() }}</span>
                    @if ($status?->value === 'rejected' && $profile->verification_note)
                        <p class="mt-2 text-sm text-muted">{{ $profile->verification_note }}</p>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm text-muted">Main sector</dt>
                <dd class="mt-1.5">{{ $primary?->name ?? 'Not set' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted">From</dt>
                <dd class="mt-1.5">{{ $profile->hometown }}, {{ $profile->lga?->name }} LGA</dd>
            </div>
            <div>
                <dt class="text-sm text-muted">Lives in</dt>
                <dd class="mt-1.5">{{ $profile->city }}, {{ $country }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted">GSPN may contact you</dt>
                <dd class="mt-1.5">{{ $profile->contactable_by_gspn ? 'Yes' : 'No' }} · <a href="{{ route('account.privacy') }}" class="link-quiet text-[15px]">Change</a></dd>
            </div>
            <div>
                <dt class="text-sm text-muted">Member since</dt>
                <dd class="mt-1.5">{{ $user->created_at->format('F Y') }}</dd>
            </div>
        </dl>
    </section>
</x-layouts.account>
