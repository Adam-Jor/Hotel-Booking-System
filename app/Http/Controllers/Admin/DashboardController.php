<?php

namespace App\Http\Controllers\Admin;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController
{
    public function index()
    {
        $stats = Cache::remember('admin.dashboard.stats', 300, function () {
            return [
                'bookings' => Booking::where('archived', 0)->count(),
                'rooms' => Room::where('archived', 0)->where('status', 'available')->count(),
                'hotels' => Hotel::where('archived', 0)->count(),
                'revenue' => (float) Payment::where('status', 'paid')->sum('amount'),
                'customers' => User::where('role', 'customer')->where('archived', 0)->count(),
                'needs_verification' => Payment::where('status', 'pending')->whereNotNull('proof_url')->count(),
            ];
        });

        $recent = Booking::query()
            ->select('tbl_bookings.*', 'tbl_rooms.room_number', 'tbl_hotels.name as hotel_name')
            ->join('tbl_rooms', 'tbl_rooms.id', '=', 'tbl_bookings.id_room')
            ->join('tbl_hotels', 'tbl_hotels.id', '=', 'tbl_rooms.id_hotel')
            ->with('room.roomType')
            ->where('tbl_bookings.archived', 0)
            ->latest('tbl_bookings.created_at')
            ->limit(8)
            ->get();

        $pendingPayments = Payment::with('booking.user')
            ->where('status', 'pending')
            ->whereNotNull('proof_url')
            ->latest()
            ->limit(5)
            ->get();

        $statusCounts = Booking::where('archived', 0)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.dashboard', [
            ...$this->revenueData(),
            'stats' => $stats,
            'recent' => $recent,
            'pendingPayments' => $pendingPayments,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function exportRevenue()
    {
        $data = $this->revenueData();
        $mode = $data['mode'];
        $labelHeader = $mode === 'month' ? 'Day' : 'Month';
        $filename = ($mode === 'month'
            ? 'revenue-'.$data['year'].'-'.str_pad((string) $data['month'], 2, '0', STR_PAD_LEFT)
            : 'revenue-'.$data['year'].'-first-'.$data['months'].'-months').'.xlsx';

        $xlsx = $this->buildRevenueXlsx($data['revenue'], $labelHeader, $data['periodLabel']);

        return response()->streamDownload(function () use ($xlsx) {
            echo $xlsx;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Build a real .xlsx workbook (a zip of OOXML parts) without any extra
     * dependency, so the file opens clean and formatted straight in Excel.
     */
    private function buildRevenueXlsx($revenue, string $labelHeader, string $periodLabel): string
    {
        $esc = fn ($value) => htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $rows = '<row r="1"><c r="A1" t="inlineStr" s="4"><is><t>'.$esc($periodLabel).'</t></is></c></row>';
        $rows .= '<row r="2"><c r="A2" t="inlineStr" s="1"><is><t>'.$esc($labelHeader).'</t></is></c>'
            .'<c r="B2" t="inlineStr" s="1"><is><t>Revenue (IDR)</t></is></c></row>';

        $rowIndex = 3;
        foreach ($revenue as $item) {
            $rows .= '<row r="'.$rowIndex.'">'
                .'<c r="A'.$rowIndex.'" t="inlineStr"><is><t>'.$esc($item['label']).'</t></is></c>'
                .'<c r="B'.$rowIndex.'" s="2"><v>'.(int) round($item['value']).'</v></c></row>';
            $rowIndex++;
        }

        $rows .= '<row r="'.$rowIndex.'">'
            .'<c r="A'.$rowIndex.'" t="inlineStr" s="3"><is><t>Total</t></is></c>'
            .'<c r="B'.$rowIndex.'" s="5"><v>'.(int) round($revenue->sum('value')).'</v></c></row>';

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0">'
            .'<pane ySplit="2" topLeftCell="A3" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols><col min="1" max="1" width="24" customWidth="1"/>'
            .'<col min="2" max="2" width="20" customWidth="1"/></cols>'
            .'<sheetData>'.$rows.'</sheetData>'
            .'<mergeCells count="1"><mergeCell ref="A1:B1"/></mergeCells>'
            .'</worksheet>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="4">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0194F3"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="6">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="3" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Revenue" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';

        $path = tempnam(sys_get_temp_dir(), 'revenue-xlsx');
        $zip = new \ZipArchive();

        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the spreadsheet file.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->close();

        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }

    /**
     * Revenue for the chart and CSV export, driven by the same filter.
     *
     * range: Jan..N months of the selected year (N = 3, 6, 9, 12)
     * month: every day of the selected month of the selected year
     */
    private function revenueData(): array
    {
        $currentYear = (int) now()->year;

        $range = Payment::where('status', 'paid')
            ->whereNotNull('payment_date')
            ->selectRaw('MIN(payment_date) as first_paid, MAX(payment_date) as last_paid')
            ->first();

        $firstYear = $range?->first_paid ? (int) Carbon::parse($range->first_paid)->year : $currentYear;
        $lastYear = max($currentYear, $range?->last_paid ? (int) Carbon::parse($range->last_paid)->year : $currentYear);
        $years = collect(range($lastYear, $firstYear));

        $year = (int) request('year', $currentYear);
        if (! $years->contains($year)) {
            $year = $currentYear;
        }

        $mode = request('mode') === 'month' ? 'month' : 'range';

        $months = (int) request('months', 6);
        if (! in_array($months, [3, 6, 9, 12], true)) {
            $months = 6;
        }

        $month = (int) request('month', now()->month);
        if ($month < 1 || $month > 12) {
            $month = (int) now()->month;
        }

        if ($mode === 'month') {
            $start = Carbon::create($year, $month, 1)->startOfDay();
            $end = $start->copy()->endOfMonth();

            $totals = Payment::where('status', 'paid')
                ->whereBetween('payment_date', [$start, $end])
                ->get(['payment_date', 'amount'])
                ->groupBy(fn (Payment $payment) => (int) $payment->payment_date->format('j'))
                ->map(fn ($rows) => (float) $rows->sum('amount'));

            $revenue = collect(range(1, $start->daysInMonth))->map(fn ($day) => [
                'label' => (string) $day,
                'value' => $totals->get($day, 0.0),
            ]);

            $periodLabel = $start->translatedFormat('F Y').' · daily revenue';
        } else {
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = $start->copy()->addMonths($months - 1)->endOfMonth();

            $totals = Payment::where('status', 'paid')
                ->whereBetween('payment_date', [$start, $end])
                ->get(['payment_date', 'amount'])
                ->groupBy(fn (Payment $payment) => (int) $payment->payment_date->format('n'))
                ->map(fn ($rows) => (float) $rows->sum('amount'));

            $revenue = collect(range(1, $months))->map(fn ($index) => [
                'label' => Carbon::create($year, $index, 1)->translatedFormat('M'),
                'value' => $totals->get($index, 0.0),
            ]);

            $periodLabel = Carbon::create($year, 1, 1)->translatedFormat('F').' – '.Carbon::create($year, $months, 1)->translatedFormat('F Y');
        }

        return [
            'mode' => $mode,
            'months' => $months,
            'month' => $month,
            'year' => $year,
            'years' => $years,
            'revenue' => $revenue,
            'periodLabel' => $periodLabel,
        ];
    }
}
