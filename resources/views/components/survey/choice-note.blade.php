@props(['question', 'option', 'answer' => null])

@php
    use App\Support\ChoiceNote;

    $isOpen = ChoiceNote::isTriggered($question, $answer);
    $isRequired = ChoiceNote::isRequired($question);
    $config = (array) $question->config;
    $isShort = ($config[ChoiceNote::CONFIG_INPUT] ?? null) === 'short';
    $placeholder = $config[ChoiceNote::CONFIG_PLACEHOLDER] ?? ChoiceNote::DEFAULT_PLACEHOLDER;
    $note = old("answers_note.{$question->id}");
@endphp

{{-- Muncul hanya saat pilihan ini dijawab; saat tersembunyi isiannya nonaktif sehingga tidak terkirim. --}}
<div class="choice-note" data-choice-note="answers[{{ $question->id }}]" data-note-value="{{ $option->id }}" @if(! $isOpen) hidden @endif>
    <label for="choice-note-{{ $question->id }}">{{ ChoiceNote::label($config) }} @if($isRequired)<span class="req">*</span>@else<small>(opsional)</small>@endif</label>
    @if($isShort)
        <input class="input" type="text" id="choice-note-{{ $question->id }}" name="answers_note[{{ $question->id }}]" value="{{ is_scalar($note) ? $note : '' }}" maxlength="{{ ChoiceNote::MAX_LENGTH }}" placeholder="{{ $placeholder }}" @disabled(! $isOpen) @required($isRequired)>
    @else
    <textarea class="textarea" id="choice-note-{{ $question->id }}" name="answers_note[{{ $question->id }}]" rows="3" maxlength="{{ ChoiceNote::MAX_LENGTH }}" placeholder="{{ $placeholder }}" @disabled(! $isOpen) @required($isRequired)>{{ is_scalar($note) ? $note : '' }}</textarea>
    @endif
</div>
