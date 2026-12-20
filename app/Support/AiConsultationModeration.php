<?php

namespace App\Support;

use App\Filament\Support\OperationsAudit;
use App\Filament\Support\ReportPeriod;
use App\Models\AiConsultation;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class AiConsultationModeration
{
    public function remove(User $staff, AiConsultation $consultation, mixed $reason): bool
    {
        abort_unless($staff->hasAnyRole(PostModeration::ROLES), 403);
        Gate::forUser($staff)->authorize('delete', $consultation);
        $reason = PostModeration::validateReason($reason);

        return $consultation->getConnection()->transaction(function () use ($staff, $consultation, $reason): bool {
            $record = $consultation->newQuery()->lockForUpdate()->find($consultation->getKey());
            if (! $record) {
                return false;
            }

            $owner = $record->user()->first();
            if (! $record->delete()) {
                throw new \RuntimeException('Konsultasi tidak dapat dihapus.');
            }

            if ($owner) {
                $date = $record->created_at?->copy()->timezone(ReportPeriod::TZ)->format('d/m/Y H:i');
                $when = $date === null ? '' : " pada $date WIB";
                $notice = new Notification([
                    'user_id' => $owner->getKey(),
                    'title' => 'Riwayat Analisis Foto Dihapus',
                    'message' => "Riwayat analisis foto Anda$when telah dihapus oleh admin.\n\nAlasan penghapusan: $reason",
                    'type' => 'moderasi_konsultasi_ai', 'reference_id' => null, 'is_read' => false,
                ]);
                $notice->setConnection($record->getConnectionName());
                if (! $notice->save()) {
                    throw new \RuntimeException('Pemberitahuan penghapusan tidak dapat disimpan.');
                }
            }

            OperationsAudit::record($staff, $record, 'konsultasi_ai', 'deleted', 'Tampil', 'Dihapus', $reason);

            return true;
        });
    }
}
