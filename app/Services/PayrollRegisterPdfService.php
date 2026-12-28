<?php

namespace App\Services;

use App\Models\PayrollRun;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Dompdf\FontMetrics;

class PayrollRegisterPdfService
{
    /** Long bond paper (8.5 × 13 in) in landscape, in points. */
    private const PAGE_WIDTH = 936;

    private const PAGE_HEIGHT = 612;

    private const MARGIN = 17;

    /** A core PDF font: narrower than the bundled DejaVu, and covers ñ and accented letters. */
    private const FONT = 'Helvetica';

    private const MAX_FONT_SIZE = 7.0;

    /** Padding on each side of a cell, as a share of the font size. */
    private const CELL_PADDING = 0.25;

    private const BORDER_WIDTH = 0.5;

    /** Office and Name get at least this many ems, so they do not wrap one word per line. */
    private const MIN_TEXT_COLUMN_EMS = [0 => 6.5, 2 => 7.0];

    /** dompdf lays out the whole table in memory: 400 employees take about 390 MB and 10 seconds. */
    private const MEMORY_LIMIT = '512M';

    private const TIME_LIMIT_SECONDS = 120;

    public function __construct(private readonly PayrollRegisterService $register) {}

    /**
     * The register always fits one long bond page across: more or longer columns mean smaller text.
     *
     * @param  array{headers: array<int, string>, rows: array<int, array<int, mixed>>, totals: array<int, mixed>}  $data
     */
    public function generate(PayrollRun $run, array $data): string
    {
        $this->allowForLargeRegisters();

        $headings = $this->register->headings($data['headers']);
        $pdf = Pdf::setPaper([0, 0, self::PAGE_WIDTH, self::PAGE_HEIGHT]);

        $pdf->loadView('payroll-runs.register-pdf', [
            'run' => $run,
            'headings' => $headings,
            'rows' => $data['rows'],
            'totals' => $data['totals'],
            'margin' => self::MARGIN,
            'font' => self::FONT,
            'fontSize' => $this->fontSizeToFit($pdf->getDomPDF()->getFontMetrics(), $headings, $data['rows'], $data['totals']),
            'cellPadding' => self::CELL_PADDING,
            'minColumnEms' => self::MIN_TEXT_COLUMN_EMS,
        ]);
        $this->numberPages($pdf);

        return $pdf->output();
    }

    /** The page count is only known after layout, so it is stamped into the bottom margin. */
    private function numberPages(PdfDocument $pdf): void
    {
        $pdf->render();
        $document = $pdf->getDomPDF();

        $document->getCanvas()->page_text(
            self::PAGE_WIDTH - self::MARGIN - 50,
            self::PAGE_HEIGHT - 12,
            'Page {PAGE_NUM} of {PAGE_COUNT}',
            $document->getFontMetrics()->getFont(self::FONT, 'normal'),
            self::MAX_FONT_SIZE,
        );
    }

    /**
     * A column can be no narrower than its longest heading word, amount or name word. Text
     * widths grow in proportion to the font size, so measuring at 1pt gives the size that fits.
     *
     * @param  array<int, array{name: string, identifier: string, showsIdentifier: bool}>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, mixed>  $totals
     */
    private function fontSizeToFit(FontMetrics $metrics, array $headings, array $rows, array $totals): float
    {
        $regular = $metrics->getFont(self::FONT, 'normal');
        $bold = $metrics->getFont(self::FONT, 'bold');
        $widest = [];

        foreach ($headings as $column => $heading) {
            $label = $heading['name'].($heading['showsIdentifier'] ? $heading['identifier'] : '');
            /* Amounts and employee numbers stay on one line; other text wraps between words. */
            $wraps = $column < 4 && $column !== 1;
            $texts = array_map(fn (string $word): array => [$word, $bold], explode(' ', $label));

            foreach ([...array_column($rows, $column), $totals[$column]] as $index => $cell) {
                $cell = is_float($cell) ? number_format($cell, 2) : (string) $cell;
                $style = $index === count($rows) ? $bold : $regular;
                foreach ($wraps ? explode(' ', $cell) : [$cell] as $text) {
                    $texts[] = [$text, $style];
                }
            }

            $widest[$column] = max(array_map(fn (array $text): float => $metrics->getTextWidth($text[0], $text[1], 1.0), $texts));
            $widest[$column] = max($widest[$column], self::MIN_TEXT_COLUMN_EMS[$column] ?? 0);
        }

        $widthPerPoint = array_sum($widest) + count($widest) * 2 * self::CELL_PADDING;
        $available = self::PAGE_WIDTH - 2 * self::MARGIN - (count($widest) + 1) * self::BORDER_WIDTH;

        /* A 2% allowance for rounding in the PDF layout. */
        return min(self::MAX_FONT_SIZE, floor($available / $widthPerPoint * 0.98 * 10) / 10);
    }

    /** Raises this request's limits only; an unlimited or already higher setting is left alone. */
    private function allowForLargeRegisters(): void
    {
        $memory = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($memory > 0 && $memory < ini_parse_quantity(self::MEMORY_LIMIT)) {
            ini_set('memory_limit', self::MEMORY_LIMIT);
        }

        $seconds = (int) ini_get('max_execution_time');
        if ($seconds > 0 && $seconds < self::TIME_LIMIT_SECONDS) {
            set_time_limit(self::TIME_LIMIT_SECONDS);
        }
    }
}
