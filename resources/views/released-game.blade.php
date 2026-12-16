<!doctype html>
<html lang="fa" dir="rtl">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width, initial-scale=1">
 <title>{{ $profile['title'] ?? 'بازی‌های منتشرشده' }} | هیواد پلی</title>
 <link rel="icon" href="/hivad-mark.png">
 @vite('resources/js/landing.js')
</head>
<body class="landing">
 <header class="lp-header"><div class="lp-container lp-nav">
  <a href="/" class="lp-brand"><img src="/hivad-mark.png" alt="" width="42" height="42"><b dir="ltr">HIVAD PLAY</b></a>
  @isset($profile)<a href="{{ route('games.index') }}">بازی‌های منتشرشده</a>@endisset
 </div></header>
 <main class="lp-container" style="padding-block:3rem">
  @isset($profile)
   <h1>{{ $profile['title'] }}</h1>
   @if(!empty($profile['version']))<p>نسخه {{ $profile['version'] }}</p>@endif
   <p style="white-space:pre-line">{{ $profile['description'] }}</p>
   <div style="display:flex;flex-wrap:wrap;gap:12px">
    @foreach($profile['links'] ?? [] as $link)
     @if(str_starts_with($link['url'], 'https://'))
      <a class="lp-button lp-outline" href="{{ $link['url'] }}" rel="noopener noreferrer">{{ $link['label'] }}</a>
     @endif
    @endforeach
   </div>
   @foreach($profile['media'] ?? [] as $media)
    @php($url = $media['external_url'] ?? route('games.release.media', ['project'=>$project->id,'media'=>$media['id']]))
    @if(empty($media['external_url']) || str_starts_with($url, 'https://'))
     <figure style="margin:24px 0">
      @if($media['kind'] === 'image')
       <img src="{{ $url }}" alt="{{ $media['caption'] ?? 'تصویر بازی' }}" loading="lazy" style="max-width:100%;height:auto">
      @else
       <video src="{{ $url }}" controls playsinline preload="metadata" style="max-width:100%"></video>
      @endif
      @if(!empty($media['caption']))<figcaption>{{ $media['caption'] }}</figcaption>@endif
     </figure>
    @endif
   @endforeach
  @else
   <h1>بازی‌های منتشرشده</h1>
   <ul>
    @forelse($games as $game)
     <li><a href="{{ route('games.release', $game) }}">{{ $game->release_profile['title'] ?? $game->title }}</a></li>
    @empty
     <li>هنوز بازی‌ای منتشر نشده است.</li>
    @endforelse
   </ul>
   {{ $games->links() }}
  @endisset
 </main>
</body>
</html>
