<div class="project-summary">
    @foreach(\App\Support\ProjectForm::STEPS as $number => $fields)
        @continue($number === 5)
        <section class="content-card">
            <h2>{{ __('submission.steps.'.$number) }}</h2>
            @foreach($fields as $name)
                @php
                    $value = $project->data[$name] ?? null;
                    $file = $project->files[$name] ?? null;
                @endphp
                @if($value !== null && $value !== [])
                    <p><strong>{{ __('submission.fields.'.$name) }}:</strong>
                        @if(is_array($value))
                            {{ implode(' · ', array_map(fn ($item) => __('submission.options.'.$item), $value)) }}
                        @elseif(isset(\App\Support\ProjectForm::OPTIONS[$name]))
                            {{ __('submission.options.'.$value) }}
                        @else
                            <span class="project-text">{{ $value }}</span>
                        @endif
                    </p>
                @elseif($file)
                    <p><strong>{{ __('submission.fields.'.$name) }}:</strong>
                        @foreach($name === 'screenshots' ? $file : [$file] as $index => $entry)
                            <a href="{{ route('submissions.download', ['locale' => app()->getLocale(), 'project' => $project, 'key' => $name === 'screenshots' ? 'screenshots-'.$index : $name]) }}">{{ $entry['name'] }}</a>
                        @endforeach
                    </p>
                @endif
            @endforeach
        </section>
    @endforeach
</div>
