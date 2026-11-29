<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MahasiswaDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_page_can_be_accessed(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('mahasiswa.documents.index'))
            ->assertOk()
            ->assertSee('Upload Dokumen Mahasiswa')
            ->assertSee('KTP');
    }

    public function test_required_documents_match_the_new_checklist(): void
    {
        $this->assertSame(['khs', 'krs', 'ktp', 'pd_dikti', 'buku_rekening', 'pakta_integritas', 'surat_aktif'], \App\Enums\StudentDocumentType::values());
        $response = $this->actingAs(User::factory()->create())->get(route('mahasiswa.documents.index'))->assertOk();
        foreach (\App\Enums\StudentDocumentType::options() as $label) {
            $response->assertSee($label);
        }
        $response->assertSee('tanda tangani')->assertDontSee('value="kk"', false)->assertDontSee('value="ktm"', false);
    }

    public function test_new_document_types_can_be_uploaded_and_deleted(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        foreach (['krs', 'pd_dikti', 'pakta_integritas'] as $type) {
            $this->post(route('mahasiswa.documents.store'), [
                'document_type' => $type, 'document_file' => UploadedFile::fake()->create($type.'.pdf', 20, 'application/pdf'),
            ])->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.documents.index'));
            $this->assertDatabaseHas('mahasiswa_documents', ['document_type' => $type]);
            $this->delete(route('mahasiswa.documents.destroy', $type))->assertRedirect(route('mahasiswa.documents.index'));
            $this->assertDatabaseMissing('mahasiswa_documents', ['document_type' => $type]);
        }
        $this->post(route('mahasiswa.documents.store'), ['document_type' => 'kk', 'document_file' => UploadedFile::fake()->create('kk.pdf', 20, 'application/pdf')])->assertSessionHasErrors('document_type');
    }

    public function test_document_can_be_uploaded_and_deleted(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('ktp.jpg');

        $this->actingAs($user)
            ->post(route('mahasiswa.documents.store'), [
                'document_type' => 'ktp',
                'document_file' => $file,
            ])
            ->assertRedirect(route('mahasiswa.documents.index'));

        $document = $user->mahasiswaDocuments()->firstOrFail();

        Storage::disk('public')->assertExists($document->file_path);
        $this->assertDatabaseHas('mahasiswa_documents', [
            'user_id' => $user->id,
            'document_type' => 'ktp',
            'original_name' => 'ktp.jpg',
        ]);

        $this->actingAs($user)
            ->delete(route('mahasiswa.documents.destroy', 'ktp'))
            ->assertRedirect(route('mahasiswa.documents.index'));

        Storage::disk('public')->assertMissing($document->file_path);
        $this->assertDatabaseMissing('mahasiswa_documents', [
            'user_id' => $user->id,
            'document_type' => 'ktp',
        ]);
    }

    public function test_document_upload_validates_file_type(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())
            ->post(route('mahasiswa.documents.store'), [
                'document_type' => 'ktp',
                'document_file' => UploadedFile::fake()->create('script.exe', 10, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors('document_file');
    }
}
