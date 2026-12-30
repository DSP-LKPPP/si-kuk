@props(['question', 'option', 'answer' => null])

@php
    use App\Support\ChoiceNote;

    $isOpen = ChoiceNote::isTriggered($question, $answer);
    $isRequired = ChoiceNote::isRequired($question);
    $note = old("answers_note.{$question->id}");
@endphp

{{-- Muncul hanya saat pilihan ini dijawab; saat tersembunyi isiannya nonaktif sehingga tidak terkirim. --}}
<div class="choice-note" data-choice-note="answers[{{ $question->id }}]" data-note-value="{{ $option->id }}" @if(! $isOpen) hidden @endif>
    <label for="choice-note-{{ $question->id }}">Mohon tambahkan catatan @if($isRequired)<span class="req">*</span>@else<small>(opsional)</small>@endif</label>
    <textarea class="textarea" id="choice-note-{{ $question->id }}" name="answers_note[{{ $question->id }}]" rows="3" maxlength="{{ ChoiceNote::MAX_LENGTH }}" placeholder="{{ $question->config[ChoiceNote::CONFIG_PLACEHOLDER] ?? ChoiceNote::DEFAULT_PLACEHOLDER }}" @disabled(! $isOpen) @required($isRequired)>{{ is_scalar($note) ? $note : '' }}</textarea>
</div>
