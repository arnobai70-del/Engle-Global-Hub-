{{-- Quotations and invoices of one enquiry or application. Expects $source. --}}
@can('billing.view')
@php
    $billingKey = ['source_type' => \App\Services\Billing\BillingSource::key($source), 'source_id' => $source->getKey()];
    $billingReady = auth()->user()->can('billing.manage') && \App\Services\Billing\BillingSource::isPriced(app(\App\Services\Billing\BillingSource::class)->prefill($source));
    $billingDocuments = \App\Models\BillingDocument::query()->visibleToStaff(auth()->user())->whereMorphedTo('source', $source)->latest('id')->get();
@endphp
<div class="egh-card admin-table-card"><h2>{{ __('Quotations and invoices') }}</h2>
@if($billingDocuments->isNotEmpty())<table class="stu-table"><thead><tr><th>{{ __('Number') }}</th><th>{{ __('Type') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th></tr></thead><tbody>
@foreach($billingDocuments as $billingDocument)<tr><td><a class="stu-link" href="{{ route('admin.billing.show', $billingDocument) }}">{{ $billingDocument->displayNumber() }}</a></td><td>{{ __($billingDocument->typeLabel()) }}</td><td>{{ \App\Services\Billing\Money::format($billingDocument->total, $billingDocument->currency) }}</td><td>{{ __($billingDocument->statusLabel()) }}</td></tr>@endforeach
</tbody></table>@endif
@if($billingReady)
<p class="stu-muted">{{ __('The prices are known, so one click makes the draft.') }}</p>
<div class="admin-form-actions">@foreach(['quotations' => __('Make quotation'), 'invoices' => __('Make invoice')] as $billingType => $billingLabel)<form method="POST" action="{{ route('admin.billing.quick', $billingType) }}">@csrf<input type="hidden" name="source_type" value="{{ $billingKey['source_type'] }}"><input type="hidden" name="source_id" value="{{ $billingKey['source_id'] }}"><button class="egh-button {{ $loop->first ? '' : 'secondary' }}">{{ $billingLabel }}</button></form>@endforeach</div>
@else
@can('billing.manage')<p><a class="egh-button" href="{{ route('admin.billing.create', ['type' => 'quotations', ...$billingKey]) }}">{{ __('New quotation') }}</a> <a class="egh-button secondary" href="{{ route('admin.billing.create', ['type' => 'invoices', ...$billingKey]) }}">{{ __('New invoice') }}</a></p>@endcan
@endif
</div>
@endcan
