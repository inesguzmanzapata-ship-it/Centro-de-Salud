<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\StaffProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InstitutionalReportController extends Controller
{
    public function index(Request $request): View
    {
        $month = $this->validatedMonth($request);
        $report = $this->reportData($month);

        return view('admin.reports.index', compact('month', 'report'));
    }

    public function export(Request $request): StreamedResponse
    {
        $month = $this->validatedMonth($request);
        $report = $this->reportData($month);
        $rows = [
            ['Reporte institucional del Centro de Salud San Juan', $month],
            ['Pacientes registrados en el mes', $report['patient_count']],
            ['Citas registradas en el mes', $report['appointment_count']],
            ['Citas pendientes', $report['appointment_counts']['pending']],
            ['Citas confirmadas', $report['appointment_counts']['confirmed']],
            ['Citas atendidas', $report['appointment_counts']['completed']],
            ['Citas canceladas', $report['appointment_counts']['cancelled']],
            [],
            ['Médico', 'Citas asignadas', 'Consultas completadas', 'Atención (%)'],
        ];

        foreach ($report['doctors'] as $doctor) {
            $rows[] = [
                $this->safeCsvValue($doctor->user->name),
                $doctor->appointments_count,
                $doctor->completed_appointments_count,
                $doctor->attendance_rate,
            ];
        }

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');

            //Permite que Excel reconozca las tildes y la ñ
             fwrite($stream, "\xEF\xBB\xBF");

            //Indica a Excel que las columnas estan separadas por un punto y coma.
             fwrite($stream, "sep=;\r\n");
    
             foreach ($rows as $row) {
                 fputcsv($stream, $row, ';', '"', '');
            }

             fclose($stream);
            }, 'reporte-institucional-'.$month.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validatedMonth(Request $request): string
    {
        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        return $data['month'] ?? now()->format('Y-m');
    }

    /**
     * @return array{
     *     patient_count: int,
     *     total_patients: int,
     *     appointments_today: int,
     *     appointment_count: int,
     *     appointment_counts: array{pending: int, confirmed: int, completed: int, cancelled: int},
     *     daily: array{labels: array<int, string>, data: array<int, int>},
     *     trend: array{labels: array<int, string>, data: array<int, int>},
     *     doctors: Collection<int, StaffProfile>
     * }
     */
    private function reportData(string $month): array
    {
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $period = [$start->toDateString(), $end->toDateString()];
        $appointmentQuery = Appointment::query()->whereBetween('appointment_date', $period);

        $patientCount = User::query()
            ->whereHas('role', fn (Builder $query) => $query->where('code', 'patient'))
            ->whereBetween('created_at', [$start, $end])
            ->count();

        // Total de pacientes registrados (sin límite de mes)
        $totalPatients = User::query()
            ->whereHas('role', fn (Builder $query) => $query->where('code', 'patient'))
            ->count();

        // Citas programadas para el día de hoy
        $appointmentsToday = Appointment::query()
            ->whereDate('appointment_date', today())
            ->count();

        $appointmentCounts = (clone $appointmentQuery)
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        // Actividad por día del mes seleccionado (los días sin citas cuentan 0)
        $perDay = (clone $appointmentQuery)
            ->selectRaw('DATE(appointment_date) as day, COUNT(*) as aggregate')
            ->groupBy('day')
            ->pluck('aggregate', 'day');

        $dailyLabels = [];
        $dailyData = [];
        for ($day = $start->copy(); $day <= $end; $day->addDay()) {
            $dailyLabels[] = $day->format('d');
            $dailyData[] = (int) ($perDay[$day->toDateString()] ?? 0);
        }

        // Tendencia: los 6 meses que terminan en el mes seleccionado
        $trendLabels = [];
        $trendData = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = $start->copy()->subMonths($i)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            $trendLabels[] = ucfirst($monthStart->copy()->locale('es')->translatedFormat('M'));
            $trendData[] = Appointment::query()
                ->whereBetween('appointment_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->count();
        }

        $doctors = StaffProfile::query()
            ->whereHas('user.role', fn (Builder $query) => $query->where('code', 'doctor'))
            ->with(['user', 'specialties'])
            ->withCount([
                'appointments' => fn (Builder $query) => $query->whereBetween('appointment_date', $period),
                'appointments as completed_appointments_count' => fn (Builder $query) => $query
                    ->whereBetween('appointment_date', $period)
                    ->where('status', 'completed'),
            ])
            ->orderBy('employee_number')
            ->get();

        $doctors->each(function (StaffProfile $doctor): void {
            $doctor->setAttribute(
                'attendance_rate',
                $doctor->appointments_count === 0
                    ? 0
                    : round($doctor->completed_appointments_count / $doctor->appointments_count * 100, 1),
            );
        });

        // Citas por especialidad: se suman las citas de cada médico a cada una de sus especialidades
        $bySpecialty = [];
        foreach ($doctors as $doctor) {
            foreach ($doctor->specialties as $specialty) {
                $bySpecialty[$specialty->name] = ($bySpecialty[$specialty->name] ?? 0) + $doctor->appointments_count;
            }
        }
        arsort($bySpecialty);
        $bySpecialty = array_slice($bySpecialty, 0, 8, true);

        return [
            'patient_count' => $patientCount,
            'total_patients' => $totalPatients,
            'appointments_today' => $appointmentsToday,
            'appointment_count' => (clone $appointmentQuery)->count(),
            'appointment_counts' => [
                'pending' => (int) $appointmentCounts->get('pending', 0),
                'confirmed' => (int) $appointmentCounts->get('confirmed', 0),
                'completed' => (int) $appointmentCounts->get('completed', 0),
                'cancelled' => (int) $appointmentCounts->get('cancelled', 0),
            ],
            'daily' => ['labels' => $dailyLabels, 'data' => $dailyData],
            'trend' => ['labels' => $trendLabels, 'data' => $trendData],
            'specialties' => ['labels' => array_keys($bySpecialty), 'data' => array_values($bySpecialty)],
            'doctors' => $doctors,
        ];
    }

    private function safeCsvValue(string $value): string
    {
        return preg_match('/^[\t\r ]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }
}