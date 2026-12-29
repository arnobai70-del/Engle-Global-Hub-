@extends('layouts.site')
@section('title', 'Request a Flight Fare')
@section('robots', 'noindex,follow')
@section('content')
<main class="v2-legal">
<div class="v2-shell v2-section-tight">
    <h1>Request a Flight Fare</h1>
    <p class="v2-lead v2-legal-body">We will check availability and send a final quotation. No seat is reserved or ticket issued when you submit this form. Prices will be quoted in BDT, including applicable airline taxes. Agency or payment charges, if any, will be shown separately.</p>
    @if($errors->any())<div role="alert" class="v2-errors"><strong>Please correct the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('flights.enquiries.store') }}" class="v2-form v2-form-card v2-legal-body">
        @csrf
        <label class="v2-field">Trip type <select name="trip_type" required><option value="one_way" @selected(old('trip_type',$criteria['trip_type']??'one_way')==='one_way')>One way</option><option value="round_trip" @selected(old('trip_type',$criteria['trip_type']??'')==='round_trip')>Round trip</option></select></label>
        <div class="v2-row-2">
            <label class="v2-field">From (IATA code) <input name="origin" maxlength="3" pattern="[A-Za-z]{3}" required placeholder="DAC" value="{{ old('origin',$criteria['origin']??'') }}"></label>
            <label class="v2-field">To (IATA code) <input name="destination" maxlength="3" pattern="[A-Za-z]{3}" required placeholder="KOL" value="{{ old('destination',$criteria['destination']??'') }}"></label>
        </div>
        <div class="v2-row-2">
            <label class="v2-field">Departure <input type="date" name="departure_date" min="{{ now()->toDateString() }}" required value="{{ old('departure_date',$criteria['departure_date']??'') }}"></label>
            <label class="v2-field">Return (round trip only) <input type="date" name="return_date" value="{{ old('return_date',$criteria['return_date']??'') }}"></label>
        </div>
        <div class="v2-row-2">
            <label class="v2-field">Adults <input type="number" name="adults" min="1" max="9" required value="{{ old('adults',$criteria['adults']??1) }}"></label>
            <label class="v2-field">Children <input type="number" name="children" min="0" max="8" required value="{{ old('children',$criteria['children']??0) }}"></label>
        </div>
        <div class="v2-row-2">
            <label class="v2-field">Infants <input type="number" name="infants" min="0" max="8" required value="{{ old('infants',$criteria['infants']??0) }}"></label>
            <label class="v2-field">Cabin <select name="cabin_class" required>@foreach(['economy'=>'Economy','premium_economy'=>'Premium Economy','business'=>'Business','first'=>'First Class'] as $value=>$label)<option value="{{ $value }}" @selected(old('cabin_class',$criteria['cabin_class']??'economy')===$value)>{{ $label }}</option>@endforeach</select></label>
        </div>
        <label class="v2-field">Contact name <input name="contact_name" maxlength="150" required value="{{ old('contact_name',auth()->user()->name) }}"></label>
        <div class="v2-row-2">
            <label class="v2-field">Contact email <input type="email" name="contact_email" required value="{{ old('contact_email',auth()->user()->email) }}"></label>
            <label class="v2-field">Phone number <input type="tel" name="contact_phone" maxlength="32" required value="{{ old('contact_phone') }}"></label>
        </div>
        <label class="v2-check"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> <span>I agree to be contacted about my flight enquiry. {{ __('This includes phone calls, email, SMS and WhatsApp.') }}</span></label>
        <button type="submit" class="v2-btn v2-btn-red">Submit Flight Enquiry</button>
    </form>
</div>
</main>
@endsection
