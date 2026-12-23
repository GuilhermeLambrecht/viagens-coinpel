<?php

namespace App\Http\Controllers;

use App\Enums\TripStatus;
use App\Http\Requests\StatisticsRequest;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class StatisticsController extends Controller
{
    private const RANKING_SIZE = 5;

    public function __invoke(StatisticsRequest $request): View
    {
        $year = $request->year();

        return view('statistics.index', [
            'year' => $year,
            'years' => $request->years(),
            'statuses' => $this->tripsByStatus($year),
            'months' => $this->tripsByMonth($year),
            'vehicles' => $this->ranking(Vehicle::query(), 'prefix', $year),
            'drivers' => $this->ranking(Driver::query(), 'name', $year),
        ]);
    }

    /**
     * Total de viagens por status, com zero nos que não têm nenhuma.
     *
     * @return Collection<string, int>
     */
    private function tripsByStatus(int $year): Collection
    {
        $totals = Trip::query()->departingIn($year)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(TripStatus::cases())
            ->mapWithKeys(fn (TripStatus $status) => [$status->value => $totals->get($status->value, 0)]);
    }

    /**
     * Total de viagens de cada mês, de janeiro (1) a dezembro (12).
     *
     * @return Collection<int, int>
     */
    private function tripsByMonth(int $year): Collection
    {
        $totals = Trip::query()->departingIn($year)->notCanceled()->toBase()
            ->selectRaw('extract(month from departure_at)::int as month, count(*) as total')
            ->groupBy('month')
            ->pluck('total', 'month');

        return collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => $totals->get($month, 0)]);
    }

    /**
     * Quem tem mais viagens no ano.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Collection<int, TModel>
     */
    private function ranking(Builder $query, string $tieBreaker, int $year): Collection
    {
        $trips = fn (Builder $query) => $query->departingIn($year)->notCanceled();

        return $query
            ->whereHas('trips', $trips)
            ->withCount(['trips' => $trips])
            ->orderByDesc('trips_count')
            ->orderBy($tieBreaker)
            ->orderBy('id')
            ->limit(self::RANKING_SIZE)
            ->get();
    }
}
