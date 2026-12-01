<x-layouts.public
    title="About"
    description="Why the Global Scholars & Professionals Network exists, who it serves, how professionals take part, and how GSPN protects members’ data."
>
    <section class="section pt-12 md:pt-20">
        <div class="container-page">
            <div class="measure">
                <p class="eyebrow">About GSPN</p>
                <h1 class="mt-5 text-[2.5rem] leading-[1.1] md:text-[3.5rem]">A home for Adamawa’s talent, wherever it lives.</h1>
                <p class="mt-6 text-lg text-muted md:text-xl">
                    The Global Scholars &amp; Professionals Network identifies, documents and connects Adamawa indigenes living outside
                    the state, in other parts of Nigeria and abroad, together with those who studied abroad and have returned home.
                </p>
            </div>
        </div>
    </section>

    <section class="section bg-base-200">
        <div class="container-page grid gap-14 md:grid-cols-2 md:gap-20">
            <div>
                <h2 class="text-2xl md:text-3xl">Why GSPN was established</h2>
                <p class="mt-5 text-muted">
                    Adamawa has produced doctors, engineers, scientists, academics, lawyers, entrepreneurs and public servants who now
                    work across the world. Too often, when the state needs that kind of expertise, it has no simple way to find them.
                </p>
                <p class="mt-4 text-muted">
                    GSPN changes that. It builds a reliable record of Adamawa’s human capital, so that development projects can look
                    inward first, to people who know and care about home.
                </p>
            </div>
            <div>
                <h2 class="text-2xl md:text-3xl">What it sets out to do</h2>
                <ul class="mt-5 space-y-3 text-muted">
                    @foreach ([
                        'Identify and document Adamawa indigenes living outside the state',
                        'Record their qualifications, skills, experience and expertise',
                        'Let professionals say how they’re willing to contribute',
                        'Connect the right people to development initiatives when a need arises',
                        'Keep accurate, secure and up-to-date records',
                    ] as $objective)
                        <li class="flex gap-3">
                            <x-lucide-check class="mt-1.5 size-4 shrink-0 text-primary" stroke-width="2" />
                            <span>{{ $objective }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container-page grid gap-14 md:grid-cols-2 md:gap-20">
            <div>
                <p class="eyebrow">For professionals</p>
                <h2 class="mt-4 text-2xl md:text-3xl">How you take part</h2>
                <ol class="mt-6 space-y-5 text-muted">
                    <li><strong class="font-semibold text-base-content">Register.</strong> A short form: who you are, your Adamawa LGA of origin, where you live now and your field.</li>
                    <li><strong class="font-semibold text-base-content">Complete your profile.</strong> Add qualifications, skills, experience and the kinds of contribution you’re open to.</li>
                    <li><strong class="font-semibold text-base-content">Stay in control.</strong> Choose whether GSPN may contact you, update your details any time, or leave whenever you want.</li>
                </ol>
                <a href="{{ url('/register') }}" class="btn btn-primary mt-8 h-11 px-6">Register your profile</a>
            </div>
            <div>
                <p class="eyebrow">For institutions</p>
                <h2 class="mt-4 text-2xl md:text-3xl">How expertise is found</h2>
                <p class="mt-6 text-muted">
                    When a ministry, agency, institution or development initiative needs a specialist, GSPN’s administrators search the
                    network by sector, country, qualification, experience and availability, and contact suitable members directly.
                </p>
                <p class="mt-4 text-muted">
                    Members are only contacted if they have agreed to be. GSPN facilitates introductions; it doesn’t guarantee
                    appointments, contracts or engagements.
                </p>
                <a href="{{ route('contact') }}" class="link-quiet mt-6 inline-block">Get in touch about a need</a>
            </div>
        </div>
    </section>

    <section class="section border-t border-base-300/70 bg-base-200">
        <div class="container-page">
            <div class="measure">
                <p class="eyebrow">Privacy principles</p>
                <h2 class="mt-4 text-2xl md:text-3xl">Built around consent</h2>
                <ul class="mt-6 space-y-3 text-muted">
                    <li>Registration is voluntary, and nothing is collected without your informed consent.</li>
                    <li>We only ask for what we need. No ID numbers, no date of birth, no political information.</li>
                    <li>Phone numbers and email addresses are never shown publicly.</li>
                    <li>You can see, correct, download or delete your data at any time.</li>
                    <li>GSPN follows the Nigeria Data Protection Act 2023.</li>
                </ul>
                <a href="{{ route('privacy') }}" class="link-quiet mt-6 inline-block">Read the full privacy policy</a>
            </div>
        </div>
    </section>
</x-layouts.public>
