<?php

namespace App\Support;

use App\Models\LaporDarurat;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SosFollowUp
{
    public function __construct(private SosEvidence $evidence) {}

    public function update(LaporDarurat $report, User $officer, array $input): LaporDarurat
    {
        Gate::forUser($officer)->authorize('update', $report);
        $data = Validator::make($input, [
            'status_laporan' => ['required', Rule::in(array_keys(LaporDarurat::STATUS_OPTIONS))],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'bukti' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ])->validate();
        $photo = $data['bukti'] ?? null;
        $note = isset($data['catatan']) ? trim($data['catatan']) : '';

        $uploaded = [];
        try {
            return DB::transaction(function () use ($report, $officer, $data, $photo, $note, &$uploaded) {
                $locked = LaporDarurat::query()->lockForUpdate()->findOrFail($report->id);
                $before = $locked->status_laporan;
                $previousAdmin = $locked->admin_id;
                if ($locked->status_laporan === $data['status_laporan']) {
                    if ($note !== '' || $photo !== null) {
                        throw ValidationException::withMessages(['status_laporan' => 'Pilih status yang berbeda untuk mencatat tindak lanjut baru.']);
                    }
                } else {
                    if ($photo instanceof UploadedFile) {
                        try {
                            $uploaded = $this->evidence->store($photo);
                        } catch (RuntimeException) {
                            throw ValidationException::withMessages(['bukti' => 'Foto tindak lanjut gagal diunggah. Status belum berubah.']);
                        }
                    }
                    $event = $locked->statusEvents()->create([
                        'status_laporan' => $data['status_laporan'],
                        'officer_id' => $officer->id,
                        'changed_at' => now(),
                        'catatan' => $note === '' ? null : $note,
                        ...$uploaded,
                    ]);
                    $label = $data['status_laporan'] === 'Pending' ? 'Menunggu' : $data['status_laporan'];
                    InboxNotifications::send($locked->user_id, 'sos_bahari', $locked->id,
                        'status:'.$event->id, 'Pembaruan SOS Bahari', "Laporan #{$locked->id}: status berubah menjadi {$label}.");
                }
                $locked->update(['status_laporan' => $data['status_laporan'], 'admin_id' => $officer->id]);
                if ($before !== $locked->status_laporan || (int) $previousAdmin !== (int) $officer->id) {
                    $label = fn (string $status): string => $status === 'Pending' ? 'Menunggu' : $status;
                    \App\Filament\Support\OperationsAudit::record($officer, $locked, 'sos',
                        $before !== $locked->status_laporan ? 'status_changed' : 'assigned', $label($before), $label($locked->status_laporan));
                }

                return $locked;
            });
        } catch (Throwable $error) {
            if (isset($uploaded['evidence_id'])) {
                $this->evidence->discard($uploaded['evidence_id']);
            }
            throw $error;
        }
    }
}
