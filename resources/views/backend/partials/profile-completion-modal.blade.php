{{-- "Complete your profile" for a student, teacher / tutor or institution (on the backend and frontend
     layouts): on their dashboard right after they sign up, then on the first page they see after
     signing in, once a session, while the main parts of their profile are still missing --}}
@php
    $profilePopup = \App\Support\ProfileCompletion::popup(auth()->user());
@endphp

@if ($profilePopup)
    @php
        $isStudentPopup = $profilePopup['role'] === 'student';
        $popupTitle = $profilePopup['welcome']
            ? 'Welcome to SoilnWater, '.$profilePopup['name'].'!'
            : ($isStudentPopup ? 'Complete your profile' : 'Complete your public profile');
        $popupText = match (true) {
            $isStudentPopup => 'Add your class, board, school and subjects, so we can show you the right notes, papers and teachers.',
            $profilePopup['role'] === 'teacher' => 'Your profile is live on the Education Hub. Students and parents choose teachers by their profile: add the details below so they can find you and trust you.',
            default => 'Your page is live on the Education Hub. Students and parents compare institutions by their page: add the details below so they can find you and choose you.',
        };
        if ($profilePopup['welcome']) {
            $popupText = 'Your account is ready. '.$popupText;
        }
    @endphp

    <div class="modal fade pc-modal" id="profileCompletionModal" tabindex="-1" aria-labelledby="profileCompletionTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <button type="button" class="btn-close pc-modal__close" data-bs-dismiss="modal" aria-label="Close"></button>

                <div class="pc-modal__head">
                    <span class="pc-modal__icon" aria-hidden="true">
                        <i class="fa-solid {{ $profilePopup['welcome'] ? 'fa-hands-clapping' : 'fa-user-pen' }}"></i>
                    </span>
                    <h2 class="pc-modal__title" id="profileCompletionTitle">{{ $popupTitle }}</h2>
                    <p class="pc-modal__text">{{ $popupText }}</p>
                </div>

                <div class="pc-modal__body">
                    <div class="pc-modal__progress-label">
                        <span>Profile complete</span>
                        <strong>{{ $profilePopup['percent'] }}%</strong>
                    </div>
                    <div class="pc-modal__progress" role="progressbar" aria-label="Profile complete" aria-valuenow="{{ $profilePopup['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                        <span style="width: {{ max(4, $profilePopup['percent']) }}%"></span>
                    </div>

                    @if ($profilePopup['missing'] !== [])
                        <p class="pc-modal__list-title">Still to add</p>
                        <ul class="pc-modal__list">
                            @foreach ($profilePopup['missing'] as $item)
                                <li><i class="fa-regular fa-circle" aria-hidden="true"></i> {{ $item }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="pc-modal__actions">
                    <a href="{{ $profilePopup['edit_url'] }}" class="btn pc-modal__primary">
                        <i class="fa-solid fa-pen-to-square me-1" aria-hidden="true"></i> {{ $isStudentPopup ? 'Complete my profile' : 'Complete my public profile' }}
                    </a>
                    <button type="button" class="btn pc-modal__later" data-bs-dismiss="modal">Later</button>
                </div>

                @if ($profilePopup['public_url'])
                    <p class="pc-modal__foot"><a href="{{ $profilePopup['public_url'] }}" target="_blank" rel="noopener">See my public page <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a></p>
                @endif
            </div>
        </div>
    </div>

    <style>
        .pc-modal .modal-content {
            position: relative;
            overflow: hidden;
            border: 0;
            border-radius: 18px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
        }

        .pc-modal__close {
            position: absolute;
            top: 14px;
            right: 14px;
            z-index: 1;
        }

        .pc-modal__head {
            padding: 1.75rem 1.5rem 1.25rem;
            background: linear-gradient(135deg, #f0fdf4 0%, #ecfeff 100%);
            border-bottom: 1px solid #d9efe2;
            text-align: center;
        }

        .pc-modal__icon {
            display: inline-grid;
            place-items: center;
            width: 58px;
            height: 58px;
            margin-bottom: 0.75rem;
            border-radius: 50%;
            background: #15803d;
            color: #fff;
            font-size: 1.5rem;
            box-shadow: 0 8px 18px rgba(21, 128, 61, 0.3);
        }

        .pc-modal__title {
            margin: 0 0 0.4rem;
            color: #0b2a6b;
            font-size: 1.3rem;
            font-weight: 800;
            line-height: 1.3;
        }

        .pc-modal__text {
            margin: 0;
            color: #475569;
            font-size: 0.92rem;
            line-height: 1.55;
        }

        .pc-modal__body {
            padding: 1.25rem 1.5rem 0.5rem;
        }

        .pc-modal__progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.35rem;
            color: #334155;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .pc-modal__progress-label strong {
            color: #15803d;
        }

        .pc-modal__progress {
            height: 9px;
            overflow: hidden;
            border-radius: 999px;
            background: #e2e8f0;
        }

        .pc-modal__progress span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, #22c55e, #15803d);
        }

        .pc-modal__list-title {
            margin: 1.1rem 0 0.5rem;
            color: #0f172a;
            font-size: 0.88rem;
            font-weight: 700;
        }

        .pc-modal__list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.45rem 0.9rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .pc-modal__list li {
            display: flex;
            align-items: flex-start;
            gap: 0.45rem;
            color: #334155;
            font-size: 0.86rem;
            line-height: 1.35;
        }

        .pc-modal__list i {
            margin-top: 0.15rem;
            color: #f59e0b;
            font-size: 0.8rem;
        }

        .pc-modal__actions {
            display: flex;
            gap: 0.6rem;
            padding: 1.25rem 1.5rem 1.1rem;
        }

        .pc-modal__primary {
            flex: 1 1 auto;
            padding: 0.7rem 1rem;
            border-radius: 10px;
            background: #15803d;
            color: #fff;
            font-weight: 700;
        }

        .pc-modal__primary:hover,
        .pc-modal__primary:focus-visible {
            background: #166534;
            color: #fff;
        }

        .pc-modal__later {
            flex: 0 0 auto;
            padding: 0.7rem 1.1rem;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #fff;
            color: #475569;
            font-weight: 600;
        }

        .pc-modal__later:hover {
            background: #f1f5f9;
        }

        .pc-modal__foot {
            margin: -0.35rem 0 1.1rem;
            text-align: center;
            font-size: 0.85rem;
        }

        .pc-modal__foot a {
            color: #15803d;
            font-weight: 600;
            text-decoration: none;
        }

        @media (max-width: 575.98px) {
            .pc-modal__list {
                grid-template-columns: 1fr;
            }

            .pc-modal__actions {
                flex-direction: column;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modalElement = document.getElementById('profileCompletionModal');

            if (!modalElement || typeof bootstrap === 'undefined') {
                return;
            }

            bootstrap.Modal.getOrCreateInstance(modalElement).show();
        });
    </script>
@endif
