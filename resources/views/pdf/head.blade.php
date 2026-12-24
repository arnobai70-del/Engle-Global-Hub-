<htmlpagefooter name="foot"><div class="small" style="border-top:0.2mm solid #dbe2ee;padding-top:4px;text-align:center">{{ $company['name'] }} · {{ $company['phone'] }} · {{ $company['email'] }} · {{ __('Page') }} {PAGENO}/{nbpg}</div></htmlpagefooter>
<sethtmlpagefooter name="foot" value="on" show-this-page="1" />
<table class="head"><tr>
<td width="16%">@if($company['logo'])<img src="{{ $company['logo'] }}" style="width:22mm" alt="">@endif</td>
<td width="50%"><div class="company">{{ $company['name'] }}</div><div class="small">{{ $company['address'] }}<br>{{ __('Phone') }}: {{ $company['phone'] }}<br>{{ __('Email') }}: {{ $company['email'] }}@if($company['trade_licence'])<br>{{ __('Trade licence') }}: {{ $company['trade_licence'] }}@endif</div></td>
<td width="34%" class="right"><div class="title">{{ $title }}</div><div><b>{{ $number }}</b></div>@foreach($facts as $label => $value)<div class="small">{{ $label }}: {{ $value }}</div>@endforeach</td>
</tr></table>
<br>
