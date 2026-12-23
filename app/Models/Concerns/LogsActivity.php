<?php

namespace App\Models\Concerns;

use App\Enums\ActivityAction;
use App\Models\Activity;
use Illuminate\Support\Facades\DB;

/**
 * Registra no log de atividade tudo o que é cadastrado, editado e deletado.
 */
trait LogsActivity
{
    /**
     * Como o registro aparece no log, com o artigo: "o motorista Carlos".
     */
    abstract public function activityName(): string;

    /**
     * Nome e valor de cada campo no log. Dado pessoal fica sem o valor, e o log diz só que ele mudou.
     *
     * @return array<string, array{0: string, 1?: string|int|null}>
     */
    abstract public function activityFields(): array;

    protected static function bootLogsActivity(): void
    {
        static::created(fn (self $record) => Activity::logChange(ActivityAction::Created, $record));

        static::updated(function (self $record) {
            if ($details = $record->activityDetails()) {
                Activity::logChange(ActivityAction::Updated, $record, $details);
            }
        });

        static::deleted(fn (self $record) => Activity::logChange(ActivityAction::Deleted, $record));
    }

    /**
     * A mudança e o registro dela são salvos juntos: se um falhar, o outro também não vale.
     *
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        return DB::transaction(fn () => parent::save($options));
    }

    public function delete(): ?bool
    {
        return DB::transaction(fn () => parent::delete());
    }

    /**
     * O que mudou, uma linha por campo. Os dados pessoais ficam juntos na última, sem o valor.
     */
    private function activityDetails(): ?string
    {
        $before = (new static)->setRawAttributes($this->getRawOriginal())->activityFields();
        $after = (new static)->setRawAttributes($this->getAttributes())->activityFields();

        $lines = [];
        $personal = [];

        foreach (array_intersect_key($after, $this->getChanges()) as $column => $field) {
            if (! array_key_exists(1, $field)) {
                $personal[] = $field[0];
            } elseif ($field !== $before[$column]) {
                $lines[] = "{$field[0]}: de ".$this->activityValue($before[$column][1]).' para '.$this->activityValue($field[1]);
            }
        }

        if ($personal) {
            $lines[] = 'Dados alterados: '.implode(', ', $personal);
        }

        return $lines ? implode("\n", $lines) : null;
    }

    private function activityValue(string|int|null $value): string
    {
        return blank($value) ? 'vazio' : (string) $value;
    }
}
