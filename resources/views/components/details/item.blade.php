@props(['label'])

<div class="break-words">
    <dt class="inline font-medium">{{ $label }}:</dt>
    <dd class="inline">{{ $slot }}</dd>
</div>
