<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DoctorHoliday;
use App\Models\Service;
use App\Models\WeekDay;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use App\Services\ScheduleAvailability;
use App\Models\DoctorSession;

class FrontCompatibilityController extends AppBaseController
{
    public function getService(Request $request): JsonResponse
    {
        $doctorId = $request->get('appointmentDoctorId');

        $services = Service::query()
            ->where('status', Service::ACTIVE)
            ->whereHas('serviceDoctors', fn ($query) =>
                $query->where('doctors.id', $doctorId)
            )
            ->whereIn('id', DoctorSession::query()
                ->where('doctor_id', $doctorId)
                ->whereHas('sessionWeekDays')
                ->select('service_id')
            )
            ->get();

        return $this->sendResponse(
            $services,
            __('messages.flash.retrieve')
        );
    }

    public function getCharge(Request $request): JsonResponse
    {
        $charge = Service::find($request->get('chargeId'));

        return $this->sendResponse($charge, __('messages.flash.retrieve'));
    }

    public function getDoctorSession(Request $request): JsonResponse
    {
        $data = $request->validate([
            'adminAppointmentDoctorId' => 'required|integer|exists:doctors,id',
            'service_id' => 'required|integer|exists:services,id',
            'date' => 'required|date_format:Y-m-d',
        ]);

        $slots = ScheduleAvailability::getSlots(
            (int) $data['adminAppointmentDoctorId'],
            $data['date'],
            (int) $data['service_id']
        );

        if ($slots['is_holiday'] ?? false) {
            return $this->sendError(
                __('messages.flash.doctor_not_available')
            );
        }

        if ($slots['is_clinic_closed'] ?? false) {
            return $this->sendError(
                __('messages.appointment.clinic_closed')
            );
        }

        $formatSlot = function (string $slot): string {
            [$start, $end] = explode(' - ', $slot);

            return Carbon::parse($start)->format('g:i A')
                . ' - '
                . Carbon::parse($end)->format('g:i A');
        };

        return $this->sendResponse([
            'slots' => array_map($formatSlot, $slots['all_slots']),

            'bookedSlot' => empty($slots['booked_slots'])
                ? null
                : array_map($formatSlot, $slots['booked_slots']),
        ], __('messages.flash.retrieve'));
    }

    /**
     * @throws Exception
     */
    protected function getTimeSlot($interval, $startTime, $endTime): array
    {
        $start = new DateTime($startTime);
        $end = new DateTime($endTime);
        $carbonStart = Carbon::createFromFormat('H:i', $startTime);
        $carbonEnd = Carbon::createFromFormat('H:i', $endTime);
        $currentStartTime = $start->format('H:i');
        $currentEndTime = $originalEndTime = $end->format('H:i');
        $i = 0;
        $time = [];

        while (strtotime($currentStartTime) <= strtotime($currentEndTime)) {
            $slotStart = $currentStartTime;
            $slotEnd = date('H:i', strtotime('+' . $interval . ' minutes', strtotime($currentStartTime)));
            $currentStartTime = date('H:i', strtotime('+' . $interval . ' minutes', strtotime($currentStartTime)));

            if (! Carbon::createFromFormat('H:i', $slotStart)->isBetween($carbonStart, $carbonEnd)
                || ! Carbon::createFromFormat('H:i', $slotEnd)->isBetween($carbonStart, $carbonEnd)) {
                break;
            }

            $i++;

            if (strtotime($currentStartTime) <= strtotime($currentEndTime)) {
                $time[$i][] = $slotStart;
                $time[$i][] = $slotEnd;
            }

            if (strtotime($currentStartTime) >= strtotime($originalEndTime) || strtotime($slotStart) >= strtotime($slotEnd)) {
                break;
            }
        }

        return $time;
    }
}
