{{--
    Hero for the Study in Malaysia planning tools (eligibility, course finder, cost calculator).
    @var string $title
    @var string $lead
    @var string $id  heading id
    @var string $photo  the page's own photo, for example "courses.hero"
--}}
<x-site.page-hero :id="$id" :photo="$photo" :title="$title" :lead="$lead" :crumbs="[[__('Home'), route('home')], [__('Study in Malaysia'), route('consultancy.malaysia')]]" />
