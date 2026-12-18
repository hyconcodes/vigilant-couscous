<?php

namespace App\Ai;

use Illuminate\Support\Str;

final class BethConversationTitle
{
    public static function from(string $action, string $selection, string $question): string
    {
        $source = match ($action) {
            'explain' => 'Explain: '.$selection,
            'break_down' => 'Break down: '.$selection,
            'step_by_step' => 'Step by step: '.$selection,
            default => $question !== '' ? $question : $selection,
        };

        $source = Str::squish($source);

        return $source !== '' ? Str::limit($source, 70, '…') : 'New conversation';
    }
}
