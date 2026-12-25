<?php

namespace App\Models;

use App\Enums\ActivityAction;
use App\Enums\ActivityModule;
use App\Models\Concerns\FiltersByPeriod;
use App\Models\Concerns\OrdersAlphabetically;
use App\Models\Concerns\Searchable;
use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Uma linha do log: quem fez o quê, e quando. Os textos são guardados prontos, então não mudam se o registro mudar ou for deletado.
 */
class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use FiltersByPeriod, HasFactory, OrdersAlphabetically, Searchable;

    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'user_name',
        'action',
        'module',
        'record_id',
        'description',
        'details',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
            'module' => ActivityModule::class,
        ];
    }

    /**
     * Registra uma mudança em um cadastro. Sem ninguém logado, quem fez foi um comando do servidor.
     */
    public static function logChange(ActivityAction $action, Model $record, ?string $details = null): void
    {
        self::log(auth()->user(), 'Sistema', [
            'action' => $action,
            'module' => ActivityModule::from($record->getTable()),
            'record_id' => $record->getKey(),
            'description' => "{$action->phrase()} {$record->activityName()}",
            'details' => $details,
        ]);
    }

    /**
     * Registra uma entrada, uma saída ou uma tentativa recusada. Se a senha está errada, não dá para saber quem é.
     */
    public static function logAccess(ActivityAction $action, ?User $user, ?string $details = null): void
    {
        self::log($user, 'Não identificado', [
            'action' => $action,
            'module' => ActivityModule::Access,
            'description' => $action->phrase(),
            'details' => implode("\n", array_filter([request()->is('api/*') ? 'Pela API' : null, $details])) ?: null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function log(?User $user, string $nameWithoutUser, array $data): void
    {
        self::create([
            ...$data,
            'user_id' => $user?->id,
            'user_name' => $user->name ?? $nameWithoutUser,
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Tudo o que aparece na tela pode ser buscado, inclusive a data.
     *
     * @return list<string>
     */
    protected function searchableColumns(): array
    {
        return ['user_name', 'description', 'details', 'ip_address', "to_char(created_at, 'DD/MM/YYYY HH24:MI')"];
    }
}
