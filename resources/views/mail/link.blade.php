<!doctype html><html lang="vi"><meta charset="utf-8"><body>
<h1>{{ $heading }}</h1>
@foreach($lines as $line)<p>{{ $line }}</p>@endforeach
<p><a href="{{ $url }}">{{ $action }}</a></p></body></html>
