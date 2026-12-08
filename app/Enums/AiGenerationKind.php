<?php

namespace App\Enums;

enum AiGenerationKind: string
{
    case LearnerBuild = 'learner_build';
    case JobPlan = 'job_plan';
    case ShowcaseWriteup = 'showcase_writeup';
    case PublisherDraft = 'publisher_draft';
    case PublisherStepBlocks = 'publisher_step_blocks';
    case PublisherRewrite = 'publisher_rewrite';
    case BethCompanion = 'beth_companion';

    public function label(): string
    {
        return match ($this) {
            self::LearnerBuild => 'Learner Build',
            self::JobPlan => 'Job-description plan',
            self::ShowcaseWriteup => 'Showcase write-up',
            self::PublisherDraft => 'Publisher Build draft',
            self::PublisherStepBlocks => 'Publisher Step blocks',
            self::PublisherRewrite => 'Publisher rewrite',
            self::BethCompanion => 'Learning companion',
        };
    }

    public function quotaGroup(): ?string
    {
        return match ($this) {
            self::LearnerBuild, self::JobPlan => 'learner_build',
            self::PublisherDraft, self::PublisherStepBlocks, self::PublisherRewrite => 'publisher_assist',
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $kind) => $kind->value, self::cases());
    }
}
