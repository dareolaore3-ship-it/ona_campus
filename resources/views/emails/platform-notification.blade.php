<!doctype html>
<html lang="en"><body style="font-family:Arial,sans-serif;color:#1c2321;line-height:1.6">
<h2 style="margin:0 0 12px">{{ $heading }}</h2>
<p>{{ $body }}</p>
@if($url)<p><a href="{{ $url }}">Open in {{ config('brand.name', 'Ona Campus') }}</a></p>@endif
<p style="color:#6b7280;font-size:12px">You can change which emails you receive under Notifications → Preferences.</p>
</body></html>
