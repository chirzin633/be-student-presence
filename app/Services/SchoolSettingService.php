<?php

namespace App\Services;

use App\Models\ConfigurationHistory;
use App\Models\SchoolSetting;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SchoolSettingService
{
    public function getSettings()
    {
        return SchoolSetting::getActive();
    }

    public function updateSettings($data)
    {
        return DB::transaction(function () use ($data) {
            $setting = SchoolSetting::getActive();

            if (!$setting) {
                throw new DomainException('Pengaturan sekolah belum diinisialisasi. Jalankan seeder terlebih dahulu.');
            }

            $oldAttributes = $setting->getRawOriginal();
            $setting->update($data);
            $changes = $setting->getChanges();

            // catat setiap perubahan field di configuration_histories
            foreach ($changes as $field => $newValue) {
                if (in_array($field, ['updated_at', 'deleted_at'])) {
                    continue;
                }

                ConfigurationHistory::create([
                    'user_id' => Auth::id(),
                    'config_item' => $field,
                    'previous_value' => $oldAttributes[$field] ?? null,
                    'new_value' => $newValue,
                    'reason' => $data['notes'] ?? null,
                    'changed_at' => now(),
                ]);
            }

            activity()
                ->performedOn($setting)
                ->causedBy(Auth::user())
                ->withProperties([
                    'old' => array_intersect_key($oldAttributes, $changes),
                    'attributes' => $changes,
                ])
                ->log('School settings updated');

            return $setting->fresh();
        });
    }
}
