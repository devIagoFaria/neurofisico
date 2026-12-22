<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicSchedule;
use App\Models\Doctor;
use App\Models\DoctorHoliday;
use App\Models\Service;
use App\Models\WeekDay;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class ScheduleAvailability
{
    public static function getSlots(
        ?int $doctorId,
        ?string $date,
        ?int $serviceId
    ): array {
        $empty = [
            'all_slots' => [],
            'booked_slots' => [],
        ];

        if (! $doctorId || ! $date || ! $serviceId) {
            return $empty;
        }

        $day = CarbonImmutable::parse($date)->startOfDay();
        $now = CarbonImmutable::now();
        $date = $day->toDateString();

        if ($day->lt($now->startOfDay())) {
            return $empty;
        }

        $serviceExists = Service::whereKey($serviceId)
            ->where('status', Service::ACTIVE)
            ->whereHas('serviceDoctors', fn ($query) =>
                $query->where('doctors.id', $doctorId)
            )
            ->exists();

        if (! $serviceExists) {
            return $empty;
        }

        if (DoctorHoliday::where('doctor_id', $doctorId)
            ->where('date', $date)
            ->exists()) {
            return $empty + ['is_holiday' => true];
        }

        $clinic = ClinicSchedule::where(
            'day_of_week',
            $day->dayOfWeek
        )->first();

        if (! $clinic) {
            return $empty + ['is_clinic_closed' => true];
        }

        // Disponibilidade específica do médico e do serviço.
        $sessions = WeekDay::where('doctor_id', $doctorId)
            ->where('day_of_week', $day->dayOfWeek)
            ->whereHas('doctorSession', fn ($query) =>
                $query->where('service_id', $serviceId)
                    ->where('doctor_id', $doctorId)
            )
            ->with('doctorSession')
            ->get();

        // Ocupação do médico, independentemente do serviço.
        $appointments = Appointment::where('doctor_id', $doctorId)
            ->where('date', $date)
            ->whereIn('status', [
                Appointment::BOOKED,
                Appointment::CHECK_IN,
                Appointment::CHECK_OUT,
            ])
            ->get();

        $clinicStart = $day->setTimeFromTimeString(
            self::normalizeTime($clinic->start_time)
        );

        $clinicEnd = $day->setTimeFromTimeString(
            self::normalizeTime($clinic->end_time)
        );

        $allSlots = [];
        $bookedSlots = [];

        foreach ($sessions as $session) {
            $duration = (int) $session->doctorSession->session_meeting_time;
            $gap = (int) $session->doctorSession->session_gap;

            if ($duration <= 0 || $gap < 0) {
                continue;
            }

            $start = $day->setTimeFromTimeString(
                self::normalizeTime($session->full_start_time)
            );

            $end = $day->setTimeFromTimeString(
                self::normalizeTime($session->full_end_time)
            );

            for (
                $slotStart = $start;
                $slotStart->addMinutes($duration)->lte($end);
                $slotStart = $slotStart->addMinutes($duration + $gap)
            ) {
                $slotEnd = $slotStart->addMinutes($duration);

                if (
                    $slotStart->lte($now) ||
                    $slotStart->lt($clinicStart) ||
                    $slotEnd->gt($clinicEnd)
                ) {
                    continue;
                }

                $slot = $slotStart->format('H:i')
                    . ' - '
                    . $slotEnd->format('H:i');

                $allSlots[] = $slot;

                foreach ($appointments as $appointment) {
                    $bookedStart = self::normalizeTime(
                        $appointment->from_time . ' ' .
                        $appointment->from_time_type
                    );

                    $bookedEnd = self::normalizeTime(
                        $appointment->to_time . ' ' .
                        $appointment->to_time_type
                    );

                    if (
                        $slotStart->format('H:i') < $bookedEnd &&
                        $slotEnd->format('H:i') > $bookedStart
                    ) {
                        $bookedSlots[] = $slot;
                        break;
                    }
                }
            }
        }

        $allSlots = array_values(array_unique($allSlots));
        $bookedSlots = array_values(array_unique($bookedSlots));

        sort($allSlots);
        sort($bookedSlots);

        return [
            'all_slots' => $allSlots,
            'booked_slots' => $bookedSlots,
        ];
    }

    public static function normalizeTime(string $time): string
    {
        return CarbonImmutable::parse(trim($time))->format('H:i');
    }

    public static function assertAvailable(
        array $data,
        string $errorField = 'from_time'
    ): void {
        $doctorId = (int) ($data['doctor_id'] ?? 0);
        $serviceId = (int) ($data['service_id'] ?? 0);
        $date = $data['date'] ?? null;

        // Executar dentro de uma transação.
        Doctor::whereKey($doctorId)->lockForUpdate()->firstOrFail();

        $slots = self::getSlots($doctorId, $date, $serviceId);

        $selectedSlot = self::normalizeTime($data['from_time'])
            . ' - '
            . self::normalizeTime($data['to_time']);

        if (
            ! in_array($selectedSlot, $slots['all_slots'], true) ||
            in_array($selectedSlot, $slots['booked_slots'], true)
        ) {
            throw ValidationException::withMessages([
                $errorField => 'O horário não está mais disponível para este serviço.',
            ]);
        }
    }
}
