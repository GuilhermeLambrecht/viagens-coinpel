<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\ListActivitiesRequest;
use App\Models\Activity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

class ActivityController extends Controller
{
    use PaginatesLists;

    private const PER_PAGE = 20;

    /**
     * Mostra o log, do mais novo para o mais antigo.
     */
    public function __invoke(ListActivitiesRequest $request): View
    {
        $query = Activity::query()
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            ->when($request->validated('user'), fn ($query, $user) => $query->where('user_id', $user))
            ->when($request->validated('action'), fn ($query, $action) => $query->where('action', $action))
            ->when($request->validated('module'), fn ($query, $module) => $query->where('module', $module))
            ->when($request->validated('from'), fn ($query, $day) => $query->where('created_at', '>=', $day))
            ->when($request->validated('until'), fn ($query, $day) => $query->where('created_at', '<', Carbon::parse($day)->addDay()))
            ->orderByDesc('id');

        return view('activities.index', [
            'activities' => $this->paginate($query, 'activities.index', self::PER_PAGE),
            'users' => $this->users(),
            'activeFilters' => $request->activeFilters(),
        ]);
    }

    /**
     * Quem já fez alguma coisa, com o nome mais recente de cada um, mesmo que o usuário não exista mais.
     *
     * @return array<int, string>
     */
    private function users(): array
    {
        $latestNames = Activity::query()
            ->selectRaw('distinct on (user_id) user_id, user_name')
            ->whereNotNull('user_id')
            ->orderBy('user_id')
            ->orderByDesc('id');

        return Activity::query()->fromSub($latestNames, 'activities')->orderAlphabetically('user_name')->pluck('user_name', 'user_id')->all();
    }
}
