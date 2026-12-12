<?php

namespace App\Livewire\Materials;

use App\Actions\IngestMaterial;
use App\Enums\SourceType;
use App\Exceptions\UnreadableMaterial;
use App\Exceptions\UsageLimitReached;
use App\Models\Material;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads;

    public SourceType $source = SourceType::Pdf;

    public string $title = '';

    public ?TemporaryUploadedFile $pdf = null;

    public string $text = '';

    public function save(IngestMaterial $ingest): void
    {
        $this->validate();

        try {
            $material = $this->source === SourceType::Pdf
                ? $this->ingestPdf($ingest)
                : $ingest->fromText(Auth::user(), $this->title ?: __('My notes'), $this->text);
        } catch (UnreadableMaterial|UsageLimitReached $e) {
            $this->addError($this->source->value, $e->getMessage());

            return;
        }

        $this->redirectRoute('materials.show', $material, navigate: true);
    }

    /**
     * The uploaded file is always deleted, whether or not it could be read: only its text is kept.
     *
     * @throws UnreadableMaterial
     * @throws UsageLimitReached
     */
    private function ingestPdf(IngestMaterial $ingest): Material
    {
        /** @var TemporaryUploadedFile $pdf */
        $pdf = $this->pdf;
        $title = $this->title ?: pathinfo($pdf->getClientOriginalName(), PATHINFO_FILENAME);

        try {
            return $ingest->fromPdf(Auth::user(), Str::limit($title, 120), $pdf->getRealPath());
        } finally {
            // Livewire keeps the original file name in a .json file next to the upload.
            File::delete([$pdf->getRealPath(), $pdf->getRealPath().'.json']);
            $this->reset('pdf');
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'pdf' => [
                Rule::requiredIf($this->source === SourceType::Pdf),
                'nullable', 'file', 'mimes:pdf', 'max:'.config()->integer('groundwork.max_upload_kb'),
            ],
            'text' => [Rule::requiredIf($this->source === SourceType::Text), 'nullable', 'string'],
        ];
    }

    public function render(): View
    {
        return view('livewire.materials.create')->title(__('Add material'));
    }
}
