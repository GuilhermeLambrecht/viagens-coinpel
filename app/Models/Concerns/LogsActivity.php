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
     * Como cada coluna aparece no log: loggedField() mostra o valor, e personalField() diz só que ele mudou.
     *
     * @return array<string, array{label: string, value: string|int|null, isPersonal: bool}>
     */
    abstract public function activityFields(): array;

    /**
     * @return array{label: string, value: string|int|null, isPersonal: bool}
     */
    private function loggedField(string $label, string|int|null $value): array
    {
        return ['label' => $label, 'value' => $value, 'isPersonal' => false];
    }

    /**
     * Um dado pessoal. O valor nem é recebido aqui, então não há como ele ir parar no log.
     *
     * @return array{label: string, value: null, isPersonal: bool}
     */
    private function personalField(string $label): array
    {
        return ['label' => $label, 'value' => null, 'isPersonal' => true];
    }

    protected static function bootLogsActivity(): void
    {
        static::created(fn (self $record) => Activity::logChange(ActivityAction::Created, $record));

        static::updated(function (self $record) {
            if ($details = $record->activityDetails()) {
                Activity::logChange(ActivityAction::Updated, $record, $details);
            }
        });

        static::deleted(fn (self $record) => Activity::logChange(ActivityAction::Deleted, $record, $record->lastValues()));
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
            $value = $field['value'];

            // Dois motoristas podem ter o mesmo nome.
            if (str_ends_with($column, '_id') && $value === $before[$column]['value']) {
                $value = 'outro com o mesmo nome';
            }

            if ($field['isPersonal']) {
                $personal[] = $field['label'];
            } elseif ($value !== $before[$column]['value']) {
                $lines[] = "{$field['label']}: de ".$this->activityValue($before[$column]['value']).' para '.$this->activityValue($value);
            }
        }

        if ($personal) {
            $lines[] = 'Dados alterados: '.implode(', ', $personal);
        }

        return $lines ? implode("\n", $lines) : null;
    }

    /**
     * O que havia no registro deletado, menos os dados pessoais. Depois disso, só o log sabe dizer.
     */
    private function lastValues(): string
    {
        return collect($this->activityFields())
            ->reject(fn (array $field) => $field['isPersonal'])
            ->map(fn (array $field) => "{$field['label']}: ".$this->activityValue($field['value']))
            ->join("\n");
    }

    private function activityValue(string|int|null $value): string
    {
        return blank($value) ? 'vazio' : (string) $value;
    }
}
