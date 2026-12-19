<?php

namespace App\Services;

use App\Models\RefereeProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Saves referee profiles and keeps the certificate / verification status in step.
 *
 * Certificates contain personal data (name, IC number), so they live on the private
 * "local" disk and are only served to the owner and admins through a controller.
 */
class RefereeProfileService
{
    public const DISK = 'local';

    public function save(User $user, RefereeProfile $profile, array $data, ?UploadedFile $certificate): RefereeProfile
    {
        $oldClass = $profile->exists ? $profile->fam_class : null;
        $newFile = null;

        if ($certificate && $data['fam_class'] !== RefereeProfile::UNCERTIFIED) {
            $newFile = $certificate->store('certificates', self::DISK);
        }

        $oldFile = $profile->certificate_path;

        try {
            $this->persist($user, $profile, $data, $oldClass, $newFile);
        } catch (\Throwable $e) {
            if ($newFile) {
                Storage::disk(self::DISK)->delete($newFile); // no orphaned uploads
            }
            throw $e;
        }

        if ($oldFile && $oldFile !== $profile->certificate_path) {
            Storage::disk(self::DISK)->delete($oldFile);
        }

        return $profile;
    }

    private function persist(User $user, RefereeProfile $profile, array $data, ?string $oldClass, ?string $newFile): void
    {
        DB::transaction(function () use ($user, $profile, $data, $oldClass, $newFile) {
            $profile->fill([
                'fam_class' => $data['fam_class'],
                'coverage_state' => $data['coverage_state'],
                'coverage_district' => trim($data['coverage_district']),
                'match_fee' => $data['match_fee'] ?? null,
                'telegram_handle' => $data['telegram_handle'] ?? null,
            ]);
            $profile->user_id = $user->id;

            if ($data['fam_class'] === RefereeProfile::UNCERTIFIED) {
                // Nothing to verify for an uncertified referee.
                $profile->certificate_path = null;
                $this->setStatus($profile, RefereeProfile::STATUS_NONE);
            } elseif ($newFile) {
                $profile->certificate_path = $newFile;
                $this->setStatus($profile, RefereeProfile::STATUS_PENDING);
            } elseif ($oldClass !== $data['fam_class']) {
                // Class changed: the old approval no longer applies.
                $this->setStatus($profile, $profile->certificate_path ? RefereeProfile::STATUS_PENDING : RefereeProfile::STATUS_NONE);
            }

            $profile->save();

            // WhatsApp is the main coordination channel, kept on the account.
            $user->update(['whatsapp_number' => trim($data['whatsapp_number'])]);
        });
    }

    public function delete(RefereeProfile $profile): void
    {
        if ($profile->certificate_path) {
            Storage::disk(self::DISK)->delete($profile->certificate_path);
        }

        $profile->delete();
    }

    public function approve(RefereeProfile $profile, User $admin): void
    {
        $profile->forceFill([
            'verification_status' => RefereeProfile::STATUS_VERIFIED,
            'rejection_reason' => null,
            'verified_at' => now(),
            'verified_by' => $admin->id,
        ])->save();
    }

    /**
     * Reject a waiting certificate, or revoke an approved one.
     */
    public function reject(RefereeProfile $profile, User $admin, string $reason): void
    {
        $profile->forceFill([
            'verification_status' => RefereeProfile::STATUS_REJECTED,
            'rejection_reason' => $reason,
            'verified_at' => now(),
            'verified_by' => $admin->id,
        ])->save();
    }

    private function setStatus(RefereeProfile $profile, string $status): void
    {
        $profile->forceFill([
            'verification_status' => $status,
            'rejection_reason' => null,
            'verified_at' => null,
            'verified_by' => null,
        ]);
    }
}
