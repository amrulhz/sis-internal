@props(['text', 'label' => 'Bantuan'])

<span class="help-tip-wrap">
    <button
        type="button"
        class="help-tip"
        aria-label="{{ $label }}: {{ $text }}"
        aria-expanded="false"
    >?</button>
    <span class="help-tip-box" role="tooltip">{{ $text }}</span>
</span>
