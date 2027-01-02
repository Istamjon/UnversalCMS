<section class="wrap section contact" id="contact">
    <div><h2>{{ ($b['title'] ?? '') ?: __('site.contacts') }}</h2>@if (!empty($b['text']))<p class="lead">{{ $b['text'] }}</p>@endif</div>
    <form class="form" method="post" action="{{ route('forms.contact', absolute: false) }}" data-sending="{{ __('site.form.sending') }}" data-network="{{ __('site.form.network') }}">
        <input type="hidden" name="locale" value="{{ $site->locale }}">
        <input type="hidden" name="page" value="{{ $seo['url'] ?? '' }}">
        <input type="hidden" name="_t" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) time()) }}">
        <p class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></p>
        <label><span>{{ __('site.form.name') }} <i aria-hidden="true">*</i></span><input name="name" required maxlength="150" autocomplete="name"></label>
        <div class="two"><label>{{ __('site.form.phone') }}<input name="phone" type="tel" maxlength="50" autocomplete="tel"></label>
        <label>{{ __('site.form.email') }}<input name="email" type="email" maxlength="190" autocomplete="email"></label></div>
        <p class="form-hint">{{ __('site.form.contact_hint') }}</p>
        <label><span>{{ __('site.form.message') }} <i aria-hidden="true">*</i></span><textarea name="message" rows="5" required maxlength="5000"></textarea></label>
        <button class="btn" type="submit">{{ __('site.form.send') }}</button>
        <p class="form-status" role="status"></p>
    </form>
</section>
