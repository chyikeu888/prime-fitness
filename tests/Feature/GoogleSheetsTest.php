<?php

namespace Tests\Feature;

use App\Services\GoogleSheetsService;
use Mockery;
use Tests\TestCase;

class GoogleSheetsTest extends TestCase
{
    public function test_spreadsheet_id_can_be_read_from_id_or_full_url(): void
    {
        $service = new GoogleSheetsService();

        config(['services.google_sheets.spreadsheet_id' => '13o1n1YZcLyvNevBbharFWgXqYsIGe4c960gg6N_Ky3k']);
        $this->assertSame('13o1n1YZcLyvNevBbharFWgXqYsIGe4c960gg6N_Ky3k', $service->getSpreadsheetId());

        config(['services.google_sheets.spreadsheet_id' => 'https://docs.google.com/spreadsheets/d/13o1n1YZcLyvNevBbharFWgXqYsIGe4c960gg6N_Ky3k/edit#gid=0']);
        $this->assertSame('13o1n1YZcLyvNevBbharFWgXqYsIGe4c960gg6N_Ky3k', $service->getSpreadsheetId());
    }

    public function test_google_sheets_page_reports_missing_credentials_clearly(): void
    {
        config(['services.google_sheets.credentials_path' => 'storage/app/google/nonexistent-credentials.json']);

        $response = $this->get('/google-sheets');
        $response->assertStatus(200);
        $response->assertSee('File kredensial tidak ditemukan');

        $jsonResponse = $this->getJson('/google-sheets?format=json');
        $jsonResponse->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('diagnostics.credentials_exists', false);
    }

    public function test_google_sheets_page_renders_table_when_service_returns_data(): void
    {
        $mock = Mockery::mock(GoogleSheetsService::class);
        $mock->shouldReceive('getCredentialsDiagnostics')->andReturn([
            'exists' => true,
            'valid' => true,
            'path' => storage_path('app/google/credentials.json'),
            'client_email' => 'bot@example.iam.gserviceaccount.com',
            'project_id' => 'demo-project',
            'error' => null,
        ]);
        $mock->shouldReceive('readRange')->andReturn([
            'spreadsheet_id' => '13o1n1YZcLyvNevBbharFWgXqYsIGe4c960gg6N_Ky3k',
            'spreadsheet_title' => 'Data Member',
            'sheets' => [['id' => 0, 'title' => 'Sheet1', 'index' => 0]],
            'range' => 'Sheet1!A1:B2',
            'headers' => ['Nama', 'Status'],
            'rows' => [['Caya', 'Aktif']],
            'raw_values' => [['Nama', 'Status'], ['Caya', 'Aktif']],
            'total_rows' => 2,
        ]);

        $this->app->instance(GoogleSheetsService::class, $mock);

        $response = $this->get('/google-sheets');
        $response->assertStatus(200);
        $response->assertSee('Data Member');
        $response->assertSee('Caya');
        $response->assertSee('Aktif');
    }
}
