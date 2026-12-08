<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevenueExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_revenue_export_is_a_valid_xlsx_workbook(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $response = $this->get(route('admin.revenue.export', [
            'mode' => 'range',
            'months' => 6,
            'year' => now()->year,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));

        $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
        file_put_contents($path, $response->streamedContent());

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true, 'Export is not a valid zip/xlsx package.');
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($path);

        $this->assertIsString($sheet);
        $this->assertStringContainsString('Revenue (IDR)', $sheet);
        $this->assertStringContainsString('Total', $sheet);
    }
}
