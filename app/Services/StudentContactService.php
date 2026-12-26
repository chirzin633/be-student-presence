<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentContact;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentContactService
{
    public function listContacts(Student $student)
    {
        return $student->contacts()
            ->orderByDesc('is_primary')
            ->orderBy('full_name')
            ->get();
    }

    public function createContact(Student $student, $data)
    {
        return DB::transaction(function () use ($student, $data) {
            $isPrimary = filter_var($data['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($isPrimary) {
                $student->contacts()
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);
            }

            $contact = $student->contacts()->create($data);

            activity()
                ->performedOn($student)
                ->causedBy(Auth::user())
                ->withProperties([
                    'action' => 'contact_created',
                    'contact_name' => $contact->full_name,
                    'relationship' => $contact->relationship,
                    'is_primary' => $contact->is_primary,
                ])
                ->log('Student contact created');

            return $contact;
        });
    }

    public function updateContact(StudentContact $contact, $data)
    {
        return DB::transaction(function () use ($contact, $data) {
            $oldAttributes = $contact->getOriginal();

            $isPrimary = filter_var($data['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($isPrimary && !$contact->is_primary) {
                $contact->student->contacts()
                    ->where('id', '!=', $contact->id)
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);
            }

            $contact->update($data);
            $changes = $contact->getChanges();

            activity()
                ->performedOn($contact->student)
                ->causedBy(Auth::user())
                ->withProperties([
                    'action' => 'contact_updated',
                    'contact_id' => $contact->id,
                    'old' => array_intersect_key($oldAttributes, $changes),
                    'attributes' => $changes,
                ])
                ->log('Student contact updated');

            return $contact->fresh();
        });
    }

    public function deleteContact(StudentContact $contact)
    {
        DB::transaction(function () use ($contact) {
            // cegah penghapusan primary contact jika masih ada kontak lain
            if ($contact->is_primary && $contact->student->contacts()->where('id', '!=', $contact->id)->exists()) {
                throw new \DomainException(
                    'Tidak dapat menghapus kontak utama. Tunjuk kontak lain sebagai utama terlebih dahulu.'
                );
            }

            $contact->delete();

            activity()
                ->performedOn($contact->student)
                ->causedBy(Auth::user())
                ->withProperties([
                    'action' => 'contact_deleted',
                    'contact_name' => $contact->full_name,
                    'was_primary' => $contact->is_primary,
                ])
                ->log('Student contact deleted');
        });
    }
}
