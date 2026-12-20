<?php

namespace App\Filament\Support;

use App\Models\FishType;
use App\Models\Post;
use App\Models\TpiVerification;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

final class OperationsAudit
{
    public const PREFIX = 'operasional:';
    public const MODULES = ['berita' => 'Berita & Informasi', 'ikan' => 'Jenis Ikan', 'forum' => 'Forum', 'pasar' => 'Pasar', 'sos' => 'SOS Bahari', 'tpi' => 'Verifikasi Koordinat TPI', 'konsultasi_ai' => 'Konsultasi AI'];
    public const ACTIONS = ['created' => 'Tambah', 'updated' => 'Ubah', 'deleted' => 'Hapus', 'moderated' => 'Moderasi', 'status_changed' => 'Ubah status', 'assigned' => 'Tetapkan penanggung jawab', 'verified' => 'Catat keputusan koordinat'];

    public static function record(User $actor, Model $subject, string $module, string $action, ?string $before = null, ?string $after = null, ?string $reason = null): void
    {
        $log = activity(self::PREFIX.$module)->causedBy($actor)->performedOn($subject)->event($action)
            ->withProperties(['admin_role' => PanelAdminRole::forUser($actor), 'before_status' => $before, 'after_status' => $after]
                + ($reason === null ? [] : ['reason' => $reason]))
            ->tap(fn (Activity $log) => $log->setConnection($subject->getConnectionName()))
            ->log(self::ACTIONS[$action]);
        if ($reason !== null && ! $log?->exists) {
            throw new \RuntimeException('Moderation audit could not be saved.');
        }
    }

    public function creating(Model $record): void
    {
        if ($record instanceof TpiVerification && PanelAdminRole::allows()) {
            $record->setRelation('auditPriorDecision', TpiVerification::query()->where('facility', $record->facility)->latest('id')->first(['id', 'published']));
        }
    }

    public function created(Model $record): void
    {
        if ($record instanceof TpiVerification) {
            if (PanelAdminRole::allows() && (int) $record->verified_by === (int) Filament::auth()->id()) {
                self::record(Filament::auth()->user(), $record, 'tpi', 'verified', TpiWork::STATUS[TpiWork::status($record->getRelation('auditPriorDecision'))], TpiWork::STATUS[TpiWork::status($record)]);
            }
            $record->unsetRelation('auditPriorDecision');

            return;
        }
        $this->crud($record, 'created');
    }

    public function updated(Model $record): void
    {
        if (array_diff(array_keys($record->getChanges()), ['updated_at']) !== []) {
            $this->crud($record, 'updated');
        }
    }

    public function deleted(Model $record): void
    {
        $this->crud($record, 'deleted');
    }

    private function crud(Model $record, string $event): void
    {
        if (PanelAdminRole::allows() && ($record instanceof Post || $record instanceof FishType)) {
            self::record(Filament::auth()->user(), $record, $record instanceof Post ? 'berita' : 'ikan', $event);
        }
    }
}