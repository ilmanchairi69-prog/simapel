<?php

namespace App\Http\Controllers;

use App\Application\Administration\DelegateDocument;
use App\Application\Administration\DocumentAccess;
use App\Application\Administration\UpdateDocument;
use App\Domain\Administration\DocumentStatus;
use App\Http\Requests\Training\DocumentRequest;
use App\Models\AdministrativeDocumentRecord;
use App\Models\TrainingRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AdministrativeDocumentController extends Controller
{
    public function edit(Request $request, TrainingRecord $training, AdministrativeDocumentRecord $document, DocumentAccess $access): View
    {
        $this->ensureBelongs($training, $document);
        abort_unless($access->updatableIn((int) $request->user()?->getAuthIdentifier(), $training->id)[$document->id] ?? false, 403);

        return view('trainings.document-form', [
            'training' => $training,
            'document' => $document,
            'statuses' => $document->status->allowedNextStatuses(),
        ]);
    }

    public function update(DocumentRequest $request, TrainingRecord $training, AdministrativeDocumentRecord $document, UpdateDocument $update): RedirectResponse
    {
        $this->ensureBelongs($training, $document);
        $input = $request->toInput();
        $isComplete = trim((string) ($input->number ?? '')) !== ''
            && trim((string) ($input->date ?? '')) !== ''
            && trim((string) ($input->fileUrl ?? '')) !== '';

        $hasAnyInput = trim((string) ($input->number ?? '')) !== ''
            || trim((string) ($input->date ?? '')) !== ''
            || trim((string) ($input->fileUrl ?? '')) !== '';

        // Auto-transition state machine:
        // 1) Belum + ada isian (status masih Belum) -> Dalam proses
        // 2) Dalam proses + lengkap -> Selesai
        if ($document->status === DocumentStatus::Belum && $hasAnyInput && ($input->status === DocumentStatus::Belum || $input->status === DocumentStatus::Belum->value)) {
            $nextStatus = DocumentStatus::DalamProses;
            $input = new \App\Application\Administration\DocumentInput(
                status: $nextStatus->value,
                number: $input->number,
                date: $input->date,
                fileUrl: $input->fileUrl,
            );
        } elseif ($document->status === DocumentStatus::DalamProses && $isComplete) {
            $nextStatus = DocumentStatus::Selesai;
            $input = new \App\Application\Administration\DocumentInput(
                status: $nextStatus->value,
                number: $input->number,
                date: $input->date,
                fileUrl: $input->fileUrl,
            );
        } else {
            $nextStatus = $input->status instanceof DocumentStatus
                ? $input->status
                : DocumentStatus::from((string) $input->status);
        }

        if (! $document->status->canTransitionTo($nextStatus)) {
            return back()
                ->withInput()
                ->withErrors(['status' => sprintf('Transisi status tidak valid: dari "%s" tidak bisa langsung ke "%s". Ikuti alur: Belum → Dalam proses → Selesai.', $document->status->label(), $nextStatus->label())]);
        }

        $changed = $update->handle((int) $request->user()?->getAuthIdentifier(), $document->id, $input);

        return redirect()->route('trainings.show', $training)
            ->with('success', $changed ? $document->type->label().' diperbarui.' : 'Tidak ada perubahan.');
    }

    public function delegate(Request $request, TrainingRecord $training, AdministrativeDocumentRecord $document, DelegateDocument $delegate): RedirectResponse
    {
        $this->ensureBelongs($training, $document);
        $data = $request->validate(['assignee_id' => ['nullable', 'integer']]);
        $assignee = isset($data['assignee_id']) ? (int) $data['assignee_id'] : null;

        $delegate->handle((int) $request->user()?->getAuthIdentifier(), $document->id, $assignee);
        if ($assignee !== null && $document->status === DocumentStatus::Belum) {
            \Illuminate\Support\Facades\DB::table('administrative_documents')
                ->where('id', $document->id)
                ->update(['status' => DocumentStatus::DalamProses->value]);
        }
        \Illuminate\Support\Facades\Cache::forget('simapel_doc_req_'.$document->id);

        return redirect()->route('trainings.show', $training)
            ->with('success', sprintf('Delegasi %s disimpan.', $document->type->label()));
    }

    public function requestDelegation(Request $request, TrainingRecord $training, AdministrativeDocumentRecord $document): RedirectResponse
    {
        $this->ensureBelongs($training, $document);
        \Illuminate\Support\Facades\Cache::forever('simapel_doc_req_'.$document->id, [
            'requested_by' => (int) $request->user()?->getAuthIdentifier(),
            'requested_at' => now()->toIso8601String(),
        ]);

        return redirect()->route('trainings.show', $training)
            ->with('success', sprintf('Pengajuan delegasi %s dikirim ke Ketua Tim & Super Admin.', $document->type->label()));
    }

    /**
     * Dokumen harus milik pelatihan pada URL (mencegah IDOR lewat id dokumen).
     */
    private function ensureBelongs(TrainingRecord $training, AdministrativeDocumentRecord $document): void
    {
        abort_unless($document->training_id === $training->id, 404);
    }
}
