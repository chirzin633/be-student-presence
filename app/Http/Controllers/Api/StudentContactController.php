<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentContactRequest;
use App\Http\Requests\UpdateStudentContactRequest;
use App\Http\Resources\StudentContactResource;
use App\Models\Student;
use App\Models\StudentContact;
use App\Services\StudentContactService;

class StudentContactController extends Controller
{
    public function __construct(private StudentContactService $contactService) {}

    public function index(Student $student)
    {
        $contacts = $this->contactService->listContacts($student);

        return response()->json([
            'data' => StudentContactResource::collection($contacts),
        ]);
    }

    public function show(Student $student, StudentContact $contact)
    {
        // pastikan kontak milik siswa yang benar
        abort_unless($contact->student_id === $student->id, 404, 'Kontak tidak ditemukan.');

        return response()->json([
            'data' => new StudentContactResource($contact),
        ]);
    }

    public function store(StoreStudentContactRequest $request, Student $student)
    {
        $contact = $this->contactService->createContact($student, $request->validated());

        return response()->json([
            'message' => 'Kontak berhasil ditambahkan.',
            'data' => new StudentContactResource($contact),
        ], 201);
    }

    public function update(UpdateStudentContactRequest $request, Student $student, StudentContact $contact)
    {
        abort_unless($contact->student_id === $student->id, 404, 'Kontak tidak ditemukan.');

        $contact = $this->contactService->updateContact($contact, $request->validated());

        return response()->json([
            'message' => 'Kontak berhasil diperbarui.',
            'data' => new StudentContactResource($contact),
        ]);
    }

    public function destroy(Student $student, StudentContact $contact)
    {
        abort_unless($contact->student_id === $student->id, 404, 'Kontak tidak ditemukan.');

        $this->contactService->deleteContact($contact);

        return response()->json([
            'message' => 'Kontak berhasil dihapus.',
        ]);
    }
}
