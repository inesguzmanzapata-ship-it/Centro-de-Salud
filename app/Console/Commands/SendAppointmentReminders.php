<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('app:send-appointment-reminders')]
#[Description('Envía recordatorios de citas médicas 24 horas antes')]
class SendAppointmentReminders extends Command
{
    public function handle(PushNotificationService $pushService): int
    {
        $now = Carbon::now();

        $reminderStart = $now->copy()->addHours(24)->subMinute();
        $reminderEnd = $now->copy()->addHours(24)->addMinute();

        $appointments = Appointment::query()
            ->where('status', 'confirmed')
            ->whereNull('reminder_sent_at')
            ->whereBetween('appointment_date', [
                $reminderStart->toDateString(),
                $reminderEnd->toDateString()
            ])
            ->with(['patient', 'doctor.user'])
            ->get()
            ->filter(function (Appointment $appointment) use ($reminderStart, $reminderEnd): bool {
                $appointmentDateTime = Carbon::parse(
                    $appointment->appointment_date->toDateString().' '.$appointment->start_time
                );

                return $appointmentDateTime->between($reminderStart, $reminderEnd);
            });

        foreach ($appointments as $appointment) {
            $patient = $appointment->patient;

            if ($patient === null || !$patient->hasRole('patient')) {
                $this->warn("No se encontró un paciente válido para la cita {$appointment->booking_code}.");
                continue;
            }

            $doctorName = $appointment->doctor?->user?->name ?? 'No disponible';
            $date = $appointment->appointment_date->format('d/m/Y');
            $time = substr((string) $appointment->start_time, 0, 5);

            $title = 'Recordatorio de cita médica';
            $body = "Tienes una cita el {$date} a las {$time}. Médico: {$doctorName}.";

            // Notificación push para el paciente.
            $pushService->sendToPatient(
                $patient,
                $title,
                $body,
                '/mis-citas'
            );

            // Correo electrónico adicional, si el paciente tiene uno registrado.
            if (filled($patient->email)) {
                Mail::raw(
                    "Hola {$patient->name}, te recordamos que tienes una cita médica en el Centro de Salud San Juan.\n\n"
                    ."Médico: {$doctorName}\n"
                    ."Fecha: {$date}\n"
                    ."Hora: {$time}\n"
                    ."Código: {$appointment->booking_code}",
                    function ($message) use ($patient): void {
                        $message->to($patient->email)
                            ->subject('Recordatorio de cita médica - Centro de Salud San Juan');
                    }
                );
            }

            $appointment->update([
                'reminder_sent_at' => Carbon::now()
            ]);

            $this->info("Recordatorio procesado: {$appointment->booking_code}");
        }

        $this->info("Proceso finalizado. Citas revisadas: {$appointments->count()}");

        return self::SUCCESS;
    }
}
