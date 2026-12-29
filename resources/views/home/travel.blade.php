{{-- Travel services. --}}
@pageblock('home.travel', 'Travel Your Way')
<section class="eh-section" aria-labelledby="travel-title">
    <x-site.section-heading id="travel-title" :text="__('Travel *Your Way*')" />
    <div class="eh-travel">
        <a class="eh-tile" href="@pagelink('home.holiday-packages', route('services.show', 'holiday-packages'), 'Holiday Packages')"><x-site.photo photo="home.travel-holiday" width="900" height="600" position="60% 50%" /><h3><x-site.line-icon name="tree-palm" size="25" />{{ __('Holiday Packages') }}</h3></a>
        <a class="eh-tile" href="@pagelink('home.business-class', route('services.show', 'business-class'), 'Business Class')"><x-site.photo photo="home.travel-business-class" width="900" height="600" position="50% 60%" small /><h3><x-site.line-icon name="armchair" size="25" />{{ __('Business Class') }}</h3></a>
        <a class="eh-tile" href="@pagelink('home.group-tours', route('services.show', 'group-tours'), 'Group Tours')"><x-site.photo photo="home.travel-group" width="900" height="600" position="45% 50%" small /><h3><x-site.line-icon name="users" size="25" />{{ __('Group Tours') }}</h3></a>
        <a class="eh-tile" href="@pagelink('home.private-tours', route('services.show', 'private-tours'), 'Private Tours')"><x-site.photo photo="home.travel-private" width="900" height="600" position="60% 70%" small /><h3><x-site.line-icon name="car" size="25" />{{ __('Private Tours') }}</h3></a>
        <a class="eh-tile" href="@pagelink('home.transport', route('travel-services.index').'#transport', 'Trains, Bus, Cars & Bike')"><x-site.photo photo="home.travel-transport" width="900" height="600" position="20% 50%" small /><h3><x-site.line-icon name="train-front" size="25" />{{ __('Trains, Bus, Cars & Bike') }}</h3></a>
        @feature('hotels')
        <a class="eh-tile" href="@pagelink('home.hotels', route('hotels.index'), 'Hotels')"><x-site.photo photo="home.travel-hotels" width="900" height="600" position="50% 65%" small /><h3><x-site.line-icon name="bed-double" size="25" />{{ __('Hotels') }}</h3></a>
        @endfeature
        <a class="eh-tile" href="@pagelink('home.foreigner-support', route('services.show', 'foreigner-support'), 'Foreigner Support')"><x-site.photo photo="home.travel-foreigner" width="900" height="600" position="50% 62%" small /><h3><x-site.line-icon name="life-buoy" size="25" />{{ __('Foreigner Support') }}</h3></a>
    </div>
</section>
@endpageblock
