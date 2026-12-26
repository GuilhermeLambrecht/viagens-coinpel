<?php

namespace App\Http\Controllers;

use App\Enums\TripStatus;
use App\Http\Requests\StatisticsRequest;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Services\TripBalance;
use Closure;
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
        $statuses = $this->tripsByStatus($year);
        $trips = Trip::query()->select('id', 'status', 'departure_at')->departingIn($year)->withBalance()->get();

        return view('statistics.index', [
            'year' => $year,
            'years' => $request->years(),
            'statuses' => $statuses,
            'percentages' => $this->percentages($statuses),
            'balance' => TripBalance::of($trips),
            'monthlyBalances' => $this->balancesByMonth($trips),
            'months' => $this->tripsByMonth($year),
            'vehicles' => $this->ranking(Vehicle::query(), fn (Builder $query) => $query->orderBy('prefix'), $year),
            'drivers' => $this->ranking(Driver::query(), fn (Builder $query) => $query->orderAlphabetically(), $year),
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
     * A parte de cada status, em números inteiros que somam 100. O que falta com o arredondamento vai para quem tem a maior sobra.
     *
     * @param  Collection<string, int>  $totals
     * @return Collection<string, int|null>
     */
    private function percentages(Collection $totals): Collection
    {
        $sum = $totals->sum();

        if ($sum === 0) {
            return $totals->map(fn () => null);
        }

        $percentages = $totals->map(fn (int $total) => intdiv($total * 100, $sum));
        $roundedUp = $totals->sortByDesc(fn (int $total) => $total * 100 % $sum)->take(100 - $percentages->sum());

        return $percentages->map(fn (int $percentage, string $status) => $percentage + ($roundedUp->has($status) ? 1 : 0));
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
     * As contas de cada mês, de janeiro (1) a dezembro (12). Vale o mês da saída, e não o do pagamento, para o dinheiro ficar junto dos custos da viagem.
     *
     * @param  Collection<int, Trip>  $trips
     * @return Collection<int, TripBalance>
     */
    private function balancesByMonth(Collection $trips): Collection
    {
        $byMonth = $trips->groupBy(fn (Trip $trip) => $trip->departure_at->month);

        return collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => TripBalance::of($byMonth->get($month, collect()))]);
    }

    /**
     * Quem tem mais viagens no ano. Em um empate, vale a ordem que vem em $breakTies.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Collection<int, TModel>
     */
    private function ranking(Builder $query, Closure $breakTies, int $year): Collection
    {
        $trips = fn (Builder $query) => $query->departingIn($year)->notCanceled();

        return $query
            ->whereHas('trips', $trips)
            ->withCount(['trips' => $trips])
            ->orderByDesc('trips_count')
            ->tap($breakTies)
            ->orderBy('id')
            ->limit(self::RANKING_SIZE)
            ->get();
    }
}
