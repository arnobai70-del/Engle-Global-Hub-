{{-- Centred section title between two red lines. Words between *stars* are red. --}}
@props(['id', 'text'])
<h2 id="{{ $id }}" class="eh-heading"><span><x-site.accent :text="$text" /></span></h2>
