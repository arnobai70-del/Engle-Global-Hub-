{{-- A text whose *marked words* are red. Staff can move the stars in Admin › Website pages. --}}
@props(['text'])
{!! preg_replace('/\*([^*]+)\*/u', '<span class="eh-accent">$1</span>', e($text)) !!}
