@php
    // The carriers' privacy policy as IziCarrier's admins published it
    // (admin panel → Settings). The text is the admins' Markdown; raw HTML in
    // it is stripped, so nothing they type runs in a reader's browser.
    use App\Domain\Carrier\Admin\CarrierPrivacyPolicy;
    use Illuminate\Support\Str;

    $locale = in_array(request('lang'), CarrierPrivacyPolicy::LOCALES, true) ? request('lang') : 'uz';
    $policy = CarrierPrivacyPolicy::settings();
    $body = Str::markdown((string) CarrierPrivacyPolicy::text($locale), ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    $titles = ['uz' => 'Maxfiylik siyosati', 'ru' => 'Политика конфиденциальности', 'en' => 'Privacy policy'];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="policy-version" content="{{ CarrierPrivacyPolicy::currentVersion() }}">
    <title>{{ $titles[$locale] }} — {{ config('app.name') }}</title>
    <style>
        body { margin: 0; background: #fff; color: #0f1b26; font: 15px/1.65 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; }
        main { max-width: 760px; margin: 0 auto; padding: 32px 20px 64px; }
        h1 { color: #083451; font-size: 26px; margin: 0 0 4px; }
        .meta { color: #5b6b7a; font-size: 13px; margin-bottom: 24px; }
        nav a { color: #083451; margin-right: 12px; font-size: 13px; }
        h2, h3 { color: #083451; margin-top: 28px; }
        a { color: #083451; }
    </style>
</head>
<body>
<main>
    <nav>
        @foreach (CarrierPrivacyPolicy::LOCALES as $lang)
            <a href="?lang={{ $lang }}">{{ strtoupper($lang) }}</a>
        @endforeach
    </nav>
    <h1>{{ $titles[$locale] }}</h1>
    @if (! empty($policy['published_at']))
        <div class="meta">{{ \Illuminate\Support\Carbon::parse($policy['published_at'])->format('Y-m-d') }}</div>
    @endif
    {!! $body !!}
</main>
</body>
</html>
