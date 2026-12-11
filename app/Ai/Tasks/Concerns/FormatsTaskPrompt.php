<?php

namespace App\Ai\Tasks\Concerns;

use Illuminate\Support\Facades\File;

trait FormatsTaskPrompt
{
    protected function systemPrompt(string $file): string
    {
        return File::get(resource_path('prompts/'.$file));
    }

    protected function noviceSystemPrompt(string $file): string
    {
        return File::get(resource_path('prompts/novice-voice.system.md'))
            ."\n\n"
            .$this->systemPrompt($file);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    protected function context(array $input): string
    {
        return "Context:\n```json\n".json_encode($input, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n```\n\nReturn only the structured object requested.";
    }
}
