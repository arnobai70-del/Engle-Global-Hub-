{{--
    A heart beside a card link: keeps the item in the visitor's own browser (public/js/egh-motion.js).
    It works only with JavaScript, so it stays hidden until the script has checked the browser's storage.
    @var string $type  tour | place | course
--}}
@props(['type', 'id', 'name', 'url'])
<button type="button" class="eh-heart" data-save data-type="{{ $type }}" data-id="{{ $id }}" data-title="{{ $name }}" data-url="{{ $url }}" aria-pressed="false" aria-label="{{ __('Save :name', ['name' => $name]) }}" hidden><x-site.line-icon name="heart" size="24" /><span class="eh-heart-fill" aria-hidden="true"></span></button>
