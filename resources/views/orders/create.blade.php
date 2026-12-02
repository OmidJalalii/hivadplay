@extends('layouts.app')
@section('title', __('ui.order_title').' | '.$game->localized_title)
@section('content')
@php($typeLabel = $type === 'investment_intro' ? 'investment' : ($type === 'ad' ? 'ads' : ($type === 'campaign' ? 'campaigns' : 'customization')))
<section class="form-page"><div class="container order-layout"><div class="form-intro"><span class="eyebrow"><i></i>{{ __('ui.your_request_for') }}</span><h1>{{ __('ui.order_title') }}</h1><p>{{ $game->localized_title }} · {{ __('ui.'.$typeLabel) }}</p></div>
    @if($errors->any())<div class="alert error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="order-grid"><form class="form-card" method="post" action="{{ route('inquiries.store',['locale'=>app()->getLocale(),'game'=>$game,'type'=>$type]) }}">@csrf
        <div class="form-grid"><label class="field"><span>{{ __('ui.name') }}</span><input name="name" value="{{ old('name',auth()->user()->name) }}" required></label><label class="field"><span>{{ __('ui.company') }}</span><input name="company" value="{{ old('company') }}"></label><label class="field"><span>{{ __('ui.phone') }}</span><input name="phone" value="{{ old('phone',auth()->user()->phone) }}" required></label><label class="field"><span>{{ __('ui.email') }}</span><input type="email" name="email" value="{{ old('email',auth()->user()->email) }}" required></label><label class="field"><span>{{ __('ui.budget_min') }}</span><input type="number" name="budget_min" min="0"></label><label class="field"><span>{{ __('ui.budget_max') }}</span><input type="number" name="budget_max" min="0"></label><label class="field full-span"><span>{{ __('ui.desired_date') }}</span><input type="date" name="desired_start_at"></label></div>
        @php($items = $type === 'ad' ? $game->adSlots : ($type === 'customization' ? $game->customizationOptions : ($type === 'campaign' ? $game->campaignPackages : collect())))
        @if($items->count())<fieldset class="item-selector"><legend>{{ __('ui.select_items') }}</legend>@foreach($items as $item)<label><input type="checkbox" name="selected_items[]" value="{{ class_basename($item) }}:{{ $item->id }}"><span><strong>{{ $item->localized_title }}</strong>@if(isset($item->placement))<small>{{ $item->placement }}</small>@endif</span></label>@endforeach</fieldset>@endif
        <label class="field"><span>{{ __('ui.message') }}</span><textarea name="message" rows="5">{{ old('message') }}</textarea></label><button class="button button-primary" type="submit">{{ __('ui.send_request') }}</button>
    </form><aside class="order-summary"><img src="{{ asset($game->cover_path ?: 'assets/images/game-default.svg') }}" alt="{{ $game->localized_title }}"><h3>{{ $game->localized_title }}</h3><p>{{ $game->localized_short_description }}</p><div class="safe-note"><strong>{{ __('ui.controlled_intro') }}</strong><p>{{ __('ui.privacy_request_note') }}</p></div></aside></div>
</div></section>
@endsection

