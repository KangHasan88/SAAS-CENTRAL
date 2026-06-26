<?php

namespace App\Services\Central;

use App\Models\Central\Invoice;
use App\Models\Central\InvoiceItem;

class InvoicePdfRenderer
{
    private const PAGE_WIDTH = 595;

    public function __construct(private readonly CentralSettings $settings) {}

    public function render(Invoice $invoice): string
    {
        $invoice->loadMissing(['tenant', 'subscription.plan', 'items.module']);

        $context = $this->context($invoice);
        $content = '';

        $this->paintBackground($content);
        $this->paintHeader($content, $invoice, $context);
        $this->paintParties($content, $invoice, $context);
        $this->paintItems($content, $invoice);
        $this->paintSummary($content, $invoice, $context);
        $this->paintFooter($content, $context);

        return $this->pdf($content);
    }

    /**
     * @return array<string, mixed>
     */
    private function context(Invoice $invoice): array
    {
        $billingSettings = $this->settings->billing();
        $legal = $invoice->metadata['legal_entity'] ?? $billingSettings['legal_entity'];
        $tax = $invoice->metadata['tax'] ?? [
            'enabled' => (bool) ($billingSettings['tax']['enabled'] ?? false),
            'label' => $billingSettings['tax']['label'] ?? 'PPN',
            'rate' => (float) ($billingSettings['tax']['rate'] ?? 0),
            'amount_cents' => $invoice->tax_cents,
        ];
        $bankAccount = $invoice->metadata['bank_account'] ?? $billingSettings['bank_account'];
        $invoiceMeta = $invoice->metadata['invoice'] ?? $billingSettings['invoice'];
        $customer = $invoice->metadata['customer'] ?? [
            'type' => $invoice->tenant->customer_type ?? 'company',
            'tax_treatment' => $invoice->tenant->tax_treatment ?? 'standard',
            'tax_identifier' => $invoice->tenant->tax_identifier,
            'billing_address' => $invoice->tenant->billing_address,
        ];

        $taxTreatmentLabels = [
            'standard' => 'Kena pajak standar',
            'non_pkp' => 'Customer non-PKP',
            'non_taxable' => 'Tidak kena pajak',
            'exempt' => 'Dibebaskan pajak',
        ];

        return [
            'legal' => $legal,
            'tax' => $tax,
            'bank_account' => $bankAccount,
            'invoice' => $invoiceMeta,
            'customer' => $customer,
            'customer_type_label' => ($customer['type'] ?? 'company') === 'individual' ? 'Perorangan' : 'Perusahaan',
            'tax_treatment_label' => $taxTreatmentLabels[$customer['tax_treatment'] ?? 'standard'] ?? 'Kena pajak standar',
        ];
    }

    private function paintBackground(string &$content): void
    {
        $this->fill($content, 0.96, 0.98, 1);
        $this->rect($content, 0, 0, self::PAGE_WIDTH, 842, true);
        $this->fill($content, 1, 1, 1);
        $this->rect($content, 38, 44, 519, 754, true);
        $this->stroke($content, 0.86, 0.9, 0.96);
        $this->rect($content, 38, 44, 519, 754);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function paintHeader(string &$content, Invoice $invoice, array $context): void
    {
        $legal = $context['legal'];

        $this->fill($content, 0.04, 0.16, 0.35);
        $this->rect($content, 38, 720, 519, 78, true);

        $this->text($content, 62, 776, $this->clip($legal['name'] ?? 'Nama Badan Hukum', 34), 13, 'F2', [1, 1, 1]);
        $this->text($content, 62, 759, 'NPWP: '.($legal['tax_id'] ?? '-'), 8, 'F1', [0.86, 0.92, 1]);
        $this->text($content, 62, 746, $this->clip($legal['address'] ?? 'Alamat penerbit belum diatur', 58), 8, 'F1', [0.86, 0.92, 1]);

        $this->text($content, 420, 774, 'INVOICE', 22, 'F2', [1, 1, 1]);
        $this->text($content, 420, 754, $invoice->number, 10, 'F2', [0.86, 0.92, 1]);
        $this->pill($content, 420, 728, strtoupper($invoice->status), [0.99, 0.93, 0.84], [0.75, 0.28, 0.02]);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function paintParties(string &$content, Invoice $invoice, array $context): void
    {
        $customer = $context['customer'];

        $this->sectionTitle($content, 62, 684, 'Ditagihkan kepada');
        $this->text($content, 62, 664, $invoice->tenant->name, 13, 'F2');
        $this->text($content, 62, 648, 'Tenant ID: '.$invoice->tenant->slug, 9, 'F1', [0.28, 0.36, 0.48]);
        $this->text($content, 62, 634, 'Customer: '.$context['customer_type_label'].' | Pajak: '.$context['tax_treatment_label'], 9, 'F1', [0.28, 0.36, 0.48]);
        $this->text($content, 62, 620, 'Tax ID: '.($customer['tax_identifier'] ?: '-'), 9, 'F1', [0.28, 0.36, 0.48]);
        $this->text($content, 62, 606, $this->clip('Alamat billing: '.($customer['billing_address'] ?: '-'), 72), 9, 'F1', [0.28, 0.36, 0.48]);

        $this->sectionTitle($content, 350, 684, 'Detail invoice');
        $this->detailRow($content, 350, 664, 'Tanggal invoice', $invoice->issued_on?->format('d M Y') ?? '-');
        $this->detailRow($content, 350, 646, 'Jatuh tempo', $invoice->due_on?->format('d M Y') ?? '-');
        $this->detailRow($content, 350, 628, 'Plan', $invoice->subscription?->plan?->name ?? '-', 22, true);
        $this->detailRow($content, 350, 602, 'Currency', $invoice->currency);
    }

    private function paintItems(string &$content, Invoice $invoice): void
    {
        $this->sectionTitle($content, 62, 572, 'Rincian tagihan');
        $this->fill($content, 0.95, 0.97, 1);
        $this->rect($content, 62, 538, 471, 24, true);
        $this->stroke($content, 0.84, 0.89, 0.96);
        $this->rect($content, 62, 538, 471, 24);

        $this->text($content, 74, 547, 'No', 8, 'F2', [0.28, 0.36, 0.48]);
        $this->text($content, 104, 547, 'Deskripsi', 8, 'F2', [0.28, 0.36, 0.48]);
        $this->text($content, 318, 547, 'Komponen', 8, 'F2', [0.28, 0.36, 0.48]);
        $this->text($content, 392, 547, 'Qty', 8, 'F2', [0.28, 0.36, 0.48]);
        $this->text($content, 426, 547, 'Unit', 8, 'F2', [0.28, 0.36, 0.48]);
        $this->text($content, 486, 547, 'Amount', 8, 'F2', [0.28, 0.36, 0.48]);

        $y = 513;

        if ($invoice->items->isEmpty()) {
            $this->text($content, 74, $y, 'Belum ada line item.', 9);

            return;
        }

        foreach ($invoice->items->take(8) as $index => $item) {
            $this->paintItemRow($content, $item, $index + 1, $y);
            $y -= 42;
        }

        if ($invoice->items->count() > 8) {
            $this->text($content, 74, $y, '+ '.($invoice->items->count() - 8).' item lain ditampilkan di detail sistem.', 8, 'F1', [0.28, 0.36, 0.48]);
        }
    }

    private function paintItemRow(string &$content, InvoiceItem $item, int $number, int $y): void
    {
        $component = ucwords(str_replace('_', ' ', (string) data_get($item->metadata, 'component', 'item')));
        $description = $item->description.($item->module?->name ? ' - '.$item->module->name : '');

        $this->stroke($content, 0.91, 0.94, 0.98);
        $this->line($content, 62, $y - 20, 533, $y - 20);
        $this->text($content, 74, $y + 4, (string) $number, 9, 'F2');
        $this->text($content, 104, $y + 4, $this->clip($description, 34), 8, 'F2');
        $this->text($content, 104, $y - 10, $this->clip($item->notes ?: 'Subscription module service', 44), 8, 'F1', [0.4, 0.48, 0.6]);
        $this->text($content, 318, $y + 4, $this->clip($component, 14), 8);
        $this->text($content, 394, $y + 4, (string) $item->quantity, 8);
        $this->text($content, 426, $y + 4, $this->clip(money_idr($item->unit_amount_cents), 12), 8);
        $this->text($content, 486, $y + 4, $this->clip(money_idr($item->amount_cents), 12), 8, 'F2');
    }

    /**
     * @param array<string, mixed> $context
     */
    private function paintSummary(string &$content, Invoice $invoice, array $context): void
    {
        $tax = $context['tax'];
        $taxRate = isset($tax['rate']) ? ((float) $tax['rate'] * 100).'%' : '-';
        $taxLabel = ($tax['label'] ?? 'Tax').' ('.($tax['enabled'] ?? false ? $taxRate : 'nonaktif').')';

        $this->fill($content, 0.98, 0.99, 1);
        $this->rect($content, 326, 238, 207, 208, true);
        $this->stroke($content, 0.84, 0.89, 0.96);
        $this->rect($content, 326, 238, 207, 208);
        $this->sectionTitle($content, 346, 420, 'Ringkasan');

        $this->moneyRow($content, 346, 396, 'Subtotal', $invoice->subtotal_cents);
        $this->moneyRow($content, 346, 377, 'Discount', $invoice->discount_cents);
        $this->moneyRow($content, 346, 358, $taxLabel, $invoice->tax_cents);

        $this->stroke($content, 0.84, 0.89, 0.96);
        $this->line($content, 346, 332, 513, 332);

        $this->moneyRow($content, 346, 310, 'Total', $invoice->total_cents, true);
        $this->moneyRow($content, 346, 290, 'Paid', $invoice->paid_cents);
        $this->moneyRow($content, 346, 274, 'Outstanding', $invoice->balanceCents(), true, [0.75, 0.28, 0.02]);
    }

    private function paintFooter(string &$content, array $context): void
    {
        $bank = $context['bank_account'];
        $invoice = $context['invoice'];
        $bankText = 'Pembayaran: '.($bank['bank_name'] ?? '-').' '.($bank['account_number'] ?? '-').' a/n '.($bank['account_name'] ?? '-');
        $note = $invoice['notes'] ?? 'Invoice ini dibuat otomatis dari Central Billing.';

        $this->fill($content, 0.95, 0.97, 1);
        $this->rect($content, 62, 142, 471, 58, true);
        $this->stroke($content, 0.84, 0.89, 0.96);
        $this->rect($content, 62, 142, 471, 58);
        $this->text($content, 82, 176, 'Catatan', 10, 'F2');
        $this->text($content, 82, 162, $this->clip($note, 86), 8, 'F1', [0.28, 0.36, 0.48]);
        $this->text($content, 82, 148, $this->clip($bankText, 86), 8, 'F1', [0.28, 0.36, 0.48]);
        $this->text($content, 62, 92, 'Generated by Central SaaS Billing', 8, 'F1', [0.45, 0.53, 0.64]);
    }

    private function sectionTitle(string &$content, int $x, int $y, string $text): void
    {
        $this->text($content, $x, $y, strtoupper($text), 9, 'F2', [0.04, 0.16, 0.35]);
    }

    private function detailRow(string &$content, int $x, int $y, string $label, string $value, int $length = 24, bool $wrap = false, int $valueOffset = 96): void
    {
        $this->text($content, $x, $y, $label, 8, 'F1', [0.45, 0.53, 0.64]);

        if ($wrap && strlen($value) > $length) {
            $lines = $this->wrapWords($value, $length, 2);

            foreach ($lines as $index => $line) {
                $this->text($content, $x + $valueOffset, $y - ($index * 12), $line, 8, 'F2');
            }

            return;
        }

        $this->text($content, $x + $valueOffset, $y, $this->clip($value, $length), 9, 'F2');
    }

    /**
     * @param array<int, float>|null $color
     */
    private function moneyRow(string &$content, int $x, int $y, string $label, int $amount, bool $bold = false, ?array $color = null): void
    {
        $this->text($content, $x, $y, $this->clip($label, 22), 8, $bold ? 'F2' : 'F1', $color ?? [0.28, 0.36, 0.48]);
        $this->text($content, $x + 92, $y, $this->clip(money_idr($amount), 16), $bold ? 10 : 8, $bold ? 'F2' : 'F1', $color);
    }

    /**
     * @param array<int, float> $fill
     * @param array<int, float> $textColor
     */
    private function pill(string &$content, int $x, int $y, string $text, array $fill, array $textColor): void
    {
        $this->fill($content, $fill[0], $fill[1], $fill[2]);
        $this->rect($content, $x, $y, 66, 16, true);
        $this->text($content, $x + 9, $y + 5, $this->clip($text, 12), 7, 'F2', $textColor);
    }

    /**
     * @param array<int, float>|null $color
     */
    private function text(string &$content, int $x, int $y, string $text, int $size = 10, string $font = 'F1', ?array $color = null): void
    {
        $color ??= [0.02, 0.07, 0.15];
        $content .= sprintf("%.3F %.3F %.3F rg\n", $color[0], $color[1], $color[2]);
        $content .= "BT\n/{$font} {$size} Tf\n{$x} {$y} Td\n(".$this->escape($text).") Tj\nET\n";
    }

    private function line(string &$content, int $x1, int $y1, int $x2, int $y2): void
    {
        $content .= "{$x1} {$y1} m {$x2} {$y2} l S\n";
    }

    private function rect(string &$content, int $x, int $y, int $width, int $height, bool $fill = false): void
    {
        $content .= "{$x} {$y} {$width} {$height} re ".($fill ? 'f' : 'S')."\n";
    }

    private function fill(string &$content, float $r, float $g, float $b): void
    {
        $content .= sprintf("%.3F %.3F %.3F rg\n", $r, $g, $b);
    }

    private function stroke(string &$content, float $r, float $g, float $b): void
    {
        $content .= sprintf("%.3F %.3F %.3F RG\n", $r, $g, $b);
    }

    private function pdf(string $content): string
    {
        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>\nendobj\n",
            "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n",
            "6 0 obj\n<< /Length ".strlen($content)." >>\nstream\n{$content}endstream\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    private function clip(?string $value, int $length): string
    {
        $value = trim((string) $value);

        if (strlen($value) <= $length) {
            return $value;
        }

        return substr($value, 0, max(0, $length - 3)).'...';
    }

    /**
     * @return list<string>
     */
    private function wrapWords(string $value, int $length, int $maxLines): array
    {
        $words = preg_split('/\s+/', trim($value)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;

            if (strlen($candidate) <= $length) {
                $current = $candidate;
                continue;
            }

            if ($current !== '') {
                $lines[] = $current;
            }

            $current = $word;

            if (count($lines) >= $maxLines - 1) {
                break;
            }
        }

        if ($current !== '' && count($lines) < $maxLines) {
            $lines[] = $current;
        }

        if (count($lines) === $maxLines && count($words) > 0) {
            $usedText = implode(' ', $lines);

            if (strlen($usedText) < strlen(trim($value))) {
                $lines[$maxLines - 1] = $this->clip($lines[$maxLines - 1], $length);
            }
        }

        return $lines ?: ['-'];
    }

    private function escape(string $value): string
    {
        $value = preg_replace('/[^\x20-\x7E]/', ' ', $value) ?? $value;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }
}
