<?php

namespace Tests\Feature;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/** The packages that make files: PDF, Excel, barcodes and QR codes. */
class DocumentsTest extends TestCase
{
    public function test_pdf_with_bangla()
    {
        $pdf = (new \App\Http\Controllers\Controller)->getMpdf();
        $pdf->WriteHTML('<h1>Invoice চালান ৳ ১২০</h1>');
        $this->assertStringStartsWith('%PDF', $pdf->Output('', 'S'));
    }

    public function test_excel_round_trip()
    {
        $raw = Excel::raw(new class implements FromArray {
            public function array(): array
            {
                return [['name', 'qty'], ['পাউরুটি', 5]];
            }
        }, \Maatwebsite\Excel\Excel::XLSX);
        $file = tempnam(sys_get_temp_dir(), 'xl').'.xlsx';
        file_put_contents($file, $raw);
        $rows = Excel::toArray(new class implements ToArray {
            public function array(array $array)
            {
            }
        }, $file);
        unlink($file);
        $this->assertSame('পাউরুটি', $rows[0][1][0]);
        $this->assertEquals(5, $rows[0][1][1]);
    }

    public function test_barcode_and_qr()
    {
        $this->assertNotEmpty((new \Milon\Barcode\DNS1D)->getBarcodePNG('12345678', 'C128'));
        $this->assertStringContainsString('<svg', (new \Milon\Barcode\DNS2D)->getBarcodeSVG('https://example.com', 'QRCODE'));
    }
}
