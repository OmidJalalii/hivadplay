@extends('layouts.app')
@section('title', __('submission.title'))
@section('content')
@php
    $loc = app()->getLocale();
    $parameters = ['locale' => $loc, 'project' => $project];
    $fields = \App\Support\ProjectForm::STEPS[$step];
    $options = \App\Support\ProjectForm::OPTIONS;
    if (($project->data['kind'] ?? null) === 'game') $options['release_status'] = ['prototype','early_access','released'];
    elseif (($project->data['kind'] ?? null) === 'idea') $options['release_status'] = ['concept','prototype'];
@endphp
<section class="section"><div class="container project-flow">
    <a href="{{ route('submissions.create', ['locale' => $loc]) }}">{{ __('submission.title') }}</a>
    <h1>{{ __('submission.steps.'.$step) }}</h1>
    <nav class="project-steps" aria-label="{{ __('submission.title') }}">
        @foreach(range(1,5) as $number)
            <a @if($number === $step) aria-current="step" @endif href="{{ route('submissions.step', $parameters + ['step' => $number]) }}">{{ $number }}. {{ __('submission.steps.'.$number) }}</a>
        @endforeach
    </nav>
    <p class="project-status">{{ __('submission.status.'.$project->status) }}</p>
    @if($project->status === 'changes_requested' && $project->review_note)
        <p class="alert">{{ $project->review_note }}</p>
    @endif
    @if($errors->any())
        <div class="alert" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if($step === 5 || $locked)
        @include('submissions.summary')
        @unless($locked)
            <form method="post" action="{{ route('submissions.save', $parameters + ['step' => 5]) }}">@csrf
                <p>{{ __('submission.send_note') }}</p>
                <button class="button button-primary">{{ __('submission.send') }}</button>
            </form>
        @endunless
    @else
        @if($step === 3)<p>{{ __('submission.media_help') }}</p>@endif
        <form class="content-card project-fields" method="post" enctype="multipart/form-data" action="{{ route('submissions.save', $parameters + ['step' => $step]) }}">
            @csrf
            @foreach($fields as $name)
                @php($value = old($name, $project->data[$name] ?? null))
                @if($name === 'platforms')
                    <fieldset><legend>{{ __('submission.fields.platforms') }}</legend><input type="hidden" name="_platforms" value="1">
                    @foreach($options[$name] as $option)
                        <label><input type="checkbox" name="platforms[]" value="{{ $option }}" @checked(in_array($option, (array) $value, true))> {{ __('submission.options.'.$option) }}</label>
                    @endforeach</fieldset>
                @elseif(isset($options[$name]))
                    <label class="field"><span>{{ __('submission.fields.'.$name) }}</span>
                        <select name="{{ $name }}"><option value="">—</option>
                        @foreach($options[$name] as $option)
                            <option value="{{ $option }}" @selected($value === $option)>{{ __('submission.options.'.$option) }}</option>
                        @endforeach</select>
                    </label>
                @elseif(isset(\App\Support\ProjectForm::FILES[$name]) || $name === 'screenshots')
                    <div><label class="field"><span>{{ __('submission.fields.'.$name) }}</span>
                        <input type="file" name="{{ $name === 'screenshots' ? 'screenshots[]' : $name }}" @if($name === 'screenshots') multiple @endif
                            accept="{{ match($name) { 'video' => '.mp4,.webm', 'installer' => '.apk,.zip,.exe,.msi,.dmg', 'design' => '.pdf', default => '.jpg,.jpeg,.png,.webp' } }}">
                    </label>
                    @if(!empty($project->files[$name]))
                        <label><input type="checkbox" name="remove_{{ $name }}" value="1"> {{ __('submission.remove') }}</label>
                        <small>{{ $name === 'screenshots' ? count($project->files[$name]) : $project->files[$name]['name'] }}</small>
                    @endif</div>
                @elseif(in_array($name, \App\Support\ProjectForm::LONG, true))
                    <label class="field"><span>{{ __('submission.fields.'.$name) }}</span><textarea name="{{ $name }}" rows="3">{{ is_scalar($value) ? $value : '' }}</textarea></label>
                @else
                    <label class="field"><span>{{ __('submission.fields.'.$name) }}</span><input type="{{ match($name) { 'contact_email' => 'email', 'contact_phone' => 'tel', 'amount' => 'number', 'website','play_url','market_url','trailer_url','private_demo' => 'url', default => 'text' } }}" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}"></label>
                @endif
            @endforeach
            <div class="project-actions">
                <button class="button button-primary" name="action" value="next">{{ __('submission.next') }}</button>
                <button class="button button-secondary" name="action" value="stay">{{ __('submission.save') }}</button>
            </div>
        </form>
    @endif
</div></section>
@endsection
