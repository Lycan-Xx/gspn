<x-layouts.account title="Your account">
    @php
        $firstName = strtok($user->name, ' ');
        $status = $profile->verification_status;
        $primary = $profile->primarySector();
    @endphp

    <div class="mb-12 max-w-2xl">
        <p class="eyebrow">Your network profile</p>
        <h1 class="mt-3 text-3xl leading-tight md:text-[2.5rem]">Welcome, {{ $firstName }}.</h1>
        <p class="mt-3 text-muted">Thank you for adding your expertise to the network.</p>
    </div>

    @if ($profile->deletion_requested_at)
        <div class="mb-10 flex items-start gap-3 rounded-box border border-ochre-200 bg-ochre-50 p-5 text-ochre-800" role="status">
            <x-lucide-clock class="mt-0.5 size-5 shrink-0" stroke-width="1.75" />
            <p class="text-[15px]">You asked for your account to be deleted on {{ $profile->deletion_requested_at->format('j F Y') }}. An administrator will remove it within 30 days.</p>
        </div>
    @endif

    @if (session('onboarding.saved'))
        <div class="mb-8 flex items-start gap-3 rounded-box border border-green-200 bg-green-50 p-5 text-green-800" role="status">
            <x-lucide-check class="mt-0.5 size-5 shrink-0" stroke-width="2" />
            <p class="text-[15px]">Saved. Carry on whenever you like: we’ll keep your place.</p>
        </div>
    @endif

    {{-- Onboarding: until every step is done --}}
    @if ($onboardingStep)
        <div class="mb-10 flex flex-col gap-6 rounded-[1.75rem] bg-green-700 p-6 text-white md:flex-row md:items-center md:justify-between md:p-8">
            <div class="flex items-start gap-4">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-white/10 text-ochre-300">
                    <x-lucide-list-checks class="size-6" stroke-width="1.5" />
                </span>
                <div>
                    <h2 class="font-sans text-lg font-semibold tracking-normal text-white">Complete your profile</h2>
                    <p class="mt-1 text-[15px] text-green-100/85">
                        {{ $onboardingDone }} of {{ count($onboardingSteps) }} steps done. Next: {{ $onboardingSteps[$onboardingStep]['title'] }}.
                    </p>
                    <div class="mt-3 flex gap-1.5" aria-hidden="true">
                        @foreach ($onboardingSteps as $key => $item)
                            <span @class(['h-1.5 w-8 rounded-full', 'bg-ochre-300' => $loop->index < $onboardingDone, 'bg-white/20' => $loop->index >= $onboardingDone])></span>
                        @endforeach
                    </div>
                </div>
            </div>
            <a href="{{ route('account.onboarding') }}" class="btn btn-pill shrink-0 bg-base-100 text-green-800 hover:bg-green-50">
                {{ $onboardingDone ? 'Continue' : 'Start' }}
                <x-lucide-arrow-right class="size-4" stroke-width="2" />
            </a>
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
                <p class="mt-3 text-muted">Keep your details up to date so we can reach you when your expertise is needed.</p>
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
                <dd class="mt-1.5">{{ $profile->hometown ? $profile->hometown.', ' : '' }}{{ $profile->lga?->name }} LGA</dd>
            </div>
            <div>
                <dt class="text-sm text-muted">Lives in</dt>
                <dd class="mt-1.5">{{ $profile->city ? $profile->city.', ' : '' }}{{ $country }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted">We may contact you</dt>
                <dd class="mt-1.5">{{ $profile->contactable_by_gspn ? 'Yes' : 'No' }} · <a href="{{ route('account.privacy') }}" class="link-quiet text-[15px]">Change</a></dd>
            </div>
            <div>
                <dt class="text-sm text-muted">Member since</dt>
                <dd class="mt-1.5">{{ $user->created_at->format('F Y') }}</dd>
            </div>
        </dl>
    </section>

    {{-- Opens once per sign-in until the basics are in (see AccountController::overview) --}}
    @if ($promptOnboarding)
        <dialog id="onboarding-prompt" class="modal modal-bottom sm:modal-middle" aria-labelledby="onboarding-prompt-title">
            <div class="modal-box rounded-t-[1.75rem] p-7 sm:rounded-[1.75rem] sm:p-9">
                <span class="flex size-12 items-center justify-center rounded-full bg-green-50 text-primary">
                    <x-lucide-sparkles class="size-6" stroke-width="1.5" />
                </span>
                <h2 id="onboarding-prompt-title" class="mt-5 text-2xl md:text-[1.75rem]">Let’s complete your profile</h2>
                <p class="mt-3 text-[15px] text-muted">
                    You’re in. A few short steps let the network find you when your expertise is needed.
                    Each one saves as you go, so you can stop and come back any time.
                </p>
                <ol class="mt-6 grid gap-2.5 text-[15px] sm:grid-cols-2">
                    @foreach ($onboardingSteps as $key => $item)
                        <li class="flex items-center gap-2.5">
                            <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-4 shrink-0 text-accent" stroke-width="1.75" />
                            {{ $item['title'] }}
                        </li>
                    @endforeach
                </ol>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('account.onboarding') }}" class="btn btn-primary btn-pill">
                        Start now
                        <x-lucide-arrow-right class="size-4" stroke-width="2" />
                    </a>
                    <form method="dialog">
                        <button type="submit" class="btn btn-pill bg-base-200 hover:bg-base-300">Later</button>
                    </form>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop"><button type="submit">Close</button></form>
        </dialog>
        <script>document.getElementById('onboarding-prompt').showModal();</script>
    @endif
</x-layouts.account>
