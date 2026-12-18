<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use App\Services\Payroll\AttendanceSpreadsheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class PayrollAttendanceImportTest extends TestCase
{
    use RefreshDatabase;

    private function workspace(): array
    {
        $owner = Customer::create(['mobile' => '09125550991', 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'Attendance Import Test', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        $token = $owner->createToken('attendance-import-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];
        $employee = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees', [
            'first_name' => 'مینا', 'last_name' => 'رضایی',
        ])->assertCreated();
        $employeeId = (int) $employee->json('data.id');
        $rules = [];
        for ($day = 1; $day <= 7; $day++) $rules[(string) $day] = ['working' => true, 'minutes' => 480];
        $schedule = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/work-schedules', [
            'employee_id' => $employeeId, 'title' => 'برنامه تست', 'effective_from' => '2027-01-01',
            'weekly_rules' => $rules, 'daily_minutes' => 480,
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/work-schedules/'.$schedule->json('data.id').'/approve')
            ->assertOk();
        return [$token, $headers, $employeeId];
    }

    public function test_csv_upload_previews_and_commits_attendance_as_draft_records(): void
    {
        [$token, $headers, $employeeId] = $this->workspace();
        $csv = "employee_code,work_date,worked_minutes,overtime_minutes\\nEMP-000001,2027-01-03,450,30\\n";
        $file = UploadedFile::fake()->createWithContent('attendance.csv', $csv);
        $preview = $this->withToken($token)->withHeaders($headers)->post('/api/v1/payroll/attendance-imports/preview', ['file' => $file])
            ->assertCreated()->assertJsonPath('summary.total', 1)->assertJsonPath('summary.valid', 1);
        $batchId = (int) $preview->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/attendance-imports/'.$batchId.'/commit')
            ->assertOk()->assertJsonPath('data.status', 'committed');
        $this->assertDatabaseHas('payroll_attendance_records', [
            'business_id' => (int) str_replace('', '', $headers['X-Business-Id']),
            'employee_id' => $employeeId, 'work_date' => '2027-01-03',
            'source' => 'excel_import', 'status' => 'draft',
        ]);
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/attendance-imports/'.$batchId.'/commit')
            ->assertStatus(409);
    }

    public function test_xlsx_reader_extracts_first_sheet_and_excel_serial_dates(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'payroll-xlsx-');
        $zip = new ZipArchive();
        $this->assertSame(true, $zip->open($path, ZipArchive::OVERWRITE));
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Attendance" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>employee_code</t></is></c><c r="B1" t="inlineStr"><is><t>work_date</t></is></c><c r="C1" t="inlineStr"><is><t>worked_minutes</t></is></c></row><row r="2"><c r="A2" t="inlineStr"><is><t>EMP-000001</t></is></c><c r="B2"><v>46390</v></c><c r="C2"><v>450</v></c></row></sheetData></worksheet>');
        $zip->close();
        try {
            $file = new UploadedFile($path, 'attendance.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
            $rows = (new AttendanceSpreadsheetReader())->read($file);
            $this->assertSame('EMP-000001', $rows[0]['employee_code']);
            $this->assertSame('2027-01-08', $rows[0]['work_date']);
            $this->assertSame(450, $rows[0]['worked_minutes']);
        } finally {
            @unlink($path);
        }
    }
}
