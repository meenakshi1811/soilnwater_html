{{-- "Please sign in first": shown (edu-exchange.js) when a visitor who is not signed in submits a form,
     or presses Save / Report. Params: text (optional) --}}
@guest
    <div class="modal fade" id="exSignInModal" tabindex="-1" aria-labelledby="exSignInTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content ex-signin">
                <button type="button" class="btn-close ex-signin__close" data-bs-dismiss="modal" aria-label="Close"></button>
                <span class="ex-signin__icon"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i></span>
                <h2 class="ex-signin__title" id="exSignInTitle">Please sign in first</h2>
                <p class="ex-signin__text">{{ $text ?? 'Sign in to your SoilnWater account to continue. You will come back to this page after signing in.' }}</p>
                <div class="ex-signin__actions">
                    <a href="{{ route('login') }}" class="ex-btn ex-btn--green ex-btn--lg"><i class="fa-solid fa-right-to-bracket"></i>Sign In</a>
                    <a href="{{ route('register') }}" class="ex-btn ex-btn--outline-green ex-btn--lg"><i class="fa-solid fa-user-plus"></i>Create Account</a>
                </div>
            </div>
        </div>
    </div>
@endguest
