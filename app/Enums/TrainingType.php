<?php

namespace App\Enums;

enum TrainingType: string
{
    case Reindex = 'reindex';
    case Finetune = 'finetune';

    public function label(): string
    {
        return match ($this) {
            self::Reindex => 'Reindex Knowledge Base',
            self::Finetune => 'Fine-tune',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Reindex => 'Membangun ulang indeks vektor dari dokumen. Cepat, tidak mengubah model LLM.',
            self::Finetune => 'Melatih ulang model dengan data akademik. Lebih lama dan membutuhkan GPU.',
        };
    }
}
