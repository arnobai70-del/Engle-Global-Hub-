{{-- Quotations and invoices of one enquiry or application. Expects $source. --}}
@can('billing.view')
@php
    $billingKey = ['source_type' => \App\Services\Billing\BillingSource::key($source), 'source_id' => $source->getKey()];
    $billingDocuments = \App\Models\BillingDocument::query()->visibleToStaff(auth()->user())->whereMorphedTo('source', $source)->latest('id')->get();
@endphp
<div class="egh-card admin-table-card"><h2>{{ __('Quotations and invoices') }}</h2>
@if($billingDocuments->isNotEmpty())<table class="stu-table"><thead><tr><th>{{ __('Number') }}</th><th>{{ __('Type') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th></tr></thead><tbody>
@foreach($billingDocuments as $billingDocument)<tr><td><a class="stu-link" href="{{ route('admin.billing.show', $billingDocument) }}">{{ $billingDocument->displayNumber() }}</a></td><td>{{ __($billingDocument->typeLabel()) }}</td><td>{{ \App\Services\Billing\Money::format($billingDocument->total, $billingDocument->currency) }}</td><td>{{ __($billingDocument->statusLabel()) }}</td></tr>@endforeach
</tbody></table>@endif
@can('billing.manage')<p><a class="egh-button" href="{{ route('admin.billing.create', ['type' => 'quotations', ...$billingKey]) }}">{{ __('New quotation') }}</a> <a class="egh-button secondary" href="{{ route('admin.billing.create', ['type' => 'invoices', ...$billingKey]) }}">{{ __('New invoice') }}</a></p>@endcan
</div>
@endcan
