<?php

namespace App\Http\Requests\Admin;

use App\Models\ServiceBooking;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ServiceBookingStatusRequest extends FormRequest
{
    /**
     * Akses sudah dibatasi middleware auth + admin pada grup route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Status kosong atau sama dengan status sekarang = status tetap (hanya catatan yang diubah).
     */
    protected function prepareForValidation(): void
    {
        $status = $this->input('status');
        $status = blank($status) || $status === $this->serviceBooking()->status ? null : $status;
        $booking = $this->serviceBooking();
        $templates = $booking->noteTemplates();
        $template = is_string($status) ? ($templates[$status] ?? null) : null;

        $this->merge(['status' => $status]);

        // Tanpa JavaScript catatan bisa kosong: status lanjutan biasa memakai catatan otomatis
        // (yang berisi "…" tidak, karena alasannya wajib ditulis admin).
        if (blank($this->input('admin_note')) && $template !== null && ! str_contains($template, ServiceBooking::NOTE_PLACEHOLDER)) {
            $this->merge(['admin_note' => $template]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $booking = $this->serviceBooking();

        return [
            'status' => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail) use ($booking) {
                if (! is_string($value) || ! $booking->canTransitionTo($value)) {
                    $to = ServiceBooking::STATUS_LABELS[is_string($value) ? $value : ''] ?? 'status tersebut';
                    $fail("Status booking servis tidak bisa diubah dari {$booking->statusLabel()} ke {$to}.");
                }
            }],
            'admin_note' => [
                Rule::requiredIf(fn () => in_array($this->resultingStatus(), ServiceBooking::NOTE_REQUIRED_STATUSES, true)),
                'nullable', 'string', 'min:5', 'max:1000',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (is_string($value) && str_contains($value, ServiceBooking::NOTE_PLACEHOLDER)) {
                        $fail('Lengkapi catatan admin: ganti tanda '.ServiceBooking::NOTE_PLACEHOLDER.' dengan alasan untuk customer.');
                    }
                },
            ],
        ];
    }

    /**
     * Kendaraan baru bisa mulai dikerjakan pada/sesudah tanggal jadwalnya.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('status')) {
                    return;
                }

                $booking = $this->serviceBooking();

                if ($this->input('status') === ServiceBooking::STATUS_IN_PROGRESS) {
                    if ($booking->preferred_date->isAfter(today())) {
                        $validator->errors()->add('status', 'Servis belum bisa mulai dikerjakan sebelum tanggal jadwalnya ('.$booking->preferred_date->translatedFormat('d M Y').').');
                    } elseif (($earliest = $booking->earliestStartAt()) !== null && now()->lt($earliest)) {
                        $validator->errors()->add('status', 'Servis baru bisa mulai dikerjakan mendekati jadwal, paling cepat pukul '.$earliest->format('H:i').' WIB (1 jam sebelum jadwal '.$booking->timeLabel().' WIB).');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'status',
            'admin_note' => 'catatan admin',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'admin_note.required' => 'Catatan admin wajib diisi saat membatalkan booking servis (alasan untuk customer).',
        ];
    }

    private function serviceBooking(): ServiceBooking
    {
        return $this->route('serviceBooking');
    }

    /**
     * Status setelah disimpan: status baru, atau status sekarang bila tetap.
     */
    private function resultingStatus(): string
    {
        return $this->input('status') ?? $this->serviceBooking()->status;
    }
}
