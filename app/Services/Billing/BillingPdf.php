<?php

namespace App\Services\Billing;

use App\Models\BillingDocument;
use App\Models\MoneyReceipt;
use App\Services\SettingService;
use App\Services\SiteFacts;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Localizable;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the quotation, invoice and money receipt PDFs. A PDF that has gone to a
 * customer is kept on a private disk, so later setting changes do not alter it.
 */
class BillingPdf
{
    use Localizable;

    public const DISK = 'billing_documents';

    public function __construct(private SiteFacts $facts, private SettingService $settings) {}

    public function document(BillingDocument $document): string
    {
        $make = fn (): string => $this->render('pdf.billing-document', $document->locale, [
            'document' => $document->loadMissing('lines'),
        ], match ($document->status) {
            BillingDocument::DRAFT => 'DRAFT',
            BillingDocument::CANCELLED => 'CANCELLED',
            default => null,
        });

        return $document->isDraft() ? $make() : $this->stored($document, $document->type.'s', $make);
    }

    public function receipt(MoneyReceipt $receipt): string
    {
        return $this->stored($receipt, 'receipts', fn (): string => $this->render('pdf.money-receipt', $receipt->locale, [
            'receipt' => $receipt->loadMissing(['payment', 'issuedBy:id,name']),
        ], null));
    }

    public static function fileName(BillingDocument|MoneyReceipt $record): string
    {
        return ($record instanceof MoneyReceipt ? $record->number : ($record->number ?? 'draft-'.$record->getKey())).'.pdf';
    }

    /** Opens in the browser for printing, or downloads. Never cached by a proxy or shared computer. */
    public static function response(string $pdf, string $name, bool $download): Response
    {
        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @param callable(): string $make */
    private function stored(Model $record, string $folder, callable $make): string
    {
        $disk = Storage::disk(self::DISK);
        if ($record->pdf_path !== null && $disk->exists($record->pdf_path)) {
            return (string) $disk->get($record->pdf_path);
        }

        $pdf = $make();
        $path = $folder.'/'.$record->created_at->format('Y').'/'.Str::uuid()->toString().'.pdf';
        $disk->put($path, $pdf);
        $record->newQuery()->whereKey($record->getKey())->toBase()->update(['pdf_path' => $path]);
        $record->pdf_path = $path;
        $record->syncOriginalAttribute('pdf_path');

        return $pdf;
    }

    /** @param array<string, mixed> $data */
    private function render(string $view, string $locale, array $data, ?string $watermark): string
    {
        $html = $this->withLocale($locale, fn (): string => view($view, [...$data, 'company' => $this->company()])->render());

        $directories = (new ConfigVariables)->getDefaults()['fontDir'];
        $fonts = (new FontVariables)->getDefaults()['fontdata'];
        $temporary = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($temporary);

        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $temporary,
            'fontDir' => [...$directories, resource_path('fonts')],
            // useOTL joins Bengali letters correctly.
            'fontdata' => [...$fonts, 'hindsiliguri' => ['R' => 'HindSiliguri-Regular.ttf', 'B' => 'HindSiliguri-Bold.ttf', 'useOTL' => 0xFF]],
            'default_font' => 'hindsiliguri',
            'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 14, 'margin_bottom' => 20,
        ]);
        if ($watermark !== null) {
            $pdf->SetWatermarkText($watermark, 0.08);
            $pdf->showWatermarkText = true;
        }
        $pdf->WriteHTML($html);

        return $pdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * @return array{name: string, address: string, phone: ?string, email: string, trade_licence: ?string, logo: ?string}
     */
    private function company(): array
    {
        $address = trim((string) $this->settings->get('contact', 'address'));
        $email = trim((string) $this->settings->get('contact', 'email'));

        return [
            'name' => $this->facts->companyName(),
            'address' => $address !== '' ? $address : 'Mysha Chowdhury Tower, Ga-30/B, Pragati Sharani, Shahjadpur, Gulshan, Dhaka-1212',
            'phone' => $this->facts->phoneDisplay(),
            'email' => $email !== '' ? $email : 'info@eagleglobalhub.com',
            'trade_licence' => $this->facts->credentials()['trade_licence'],
            'logo' => $this->logo(),
        ];
    }

    /** Only a local file: the PDF never fetches a picture from the internet. */
    private function logo(): ?string
    {
        $path = ltrim(trim((string) $this->settings->get('general', 'logo_path')), '/');
        if ($path !== '' && ! str_contains($path, '..') && ! str_contains($path, '://')) {
            foreach ([Storage::disk('public')->path($path), public_path($path)] as $file) {
                if (is_file($file) && preg_match('/\.(png|jpe?g|webp)$/i', $file) === 1) {
                    return $file;
                }
            }
        }

        $default = public_path('images/eagle-global-hub-logo.png');

        return is_file($default) ? $default : null;
    }
}
