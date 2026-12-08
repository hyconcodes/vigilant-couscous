<?php

namespace Tests\Support;

final class AiFixtures
{
    /**
     * @return array<string, mixed>
     */
    public static function buildDraft(): array
    {
        return [
            'title' => 'Build a Todo App',
            'summary' => 'Create a small todo app with a form and a list.',
            'level' => 'beginner',
            'est_minutes' => 45,
            'steps' => [
                [
                    'title' => 'Create the page',
                    'est_minutes' => 10,
                    'blocks' => [
                        ['type' => 'text', 'data' => ['markdown' => 'Create an HTML page with a heading and a list.']],
                        ['type' => 'checkpoint', 'data' => ['kind' => 'reflect', 'prompt' => 'What did you create?', 'required' => true]],
                    ],
                ],
                [
                    'title' => 'Add a todo',
                    'est_minutes' => 15,
                    'blocks' => [
                        ['type' => 'code', 'data' => ['language' => 'javascript', 'code' => 'console.log("todo");']],
                        ['type' => 'callout', 'data' => ['tone' => 'tip', 'markdown' => 'Test in the browser.']],
                        ['type' => 'checkpoint', 'data' => ['kind' => 'short_answer', 'prompt' => 'How did you add a todo?', 'required' => true]],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function blocks(): array
    {
        return [
            ['type' => 'text', 'data' => ['markdown' => 'Rewrite this Step with a clearer example.']],
            ['type' => 'checkpoint', 'data' => ['kind' => 'reflect', 'prompt' => 'What changed?', 'required' => true]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function jobPlan(string $outputType = 'path'): array
    {
        $first = self::buildDraft();
        $second = self::buildDraft();
        $second['title'] = 'Ship the Todo App';
        $second['summary'] = 'Add persistence and polish to the todo app.';

        $builds = $outputType === 'build' ? [$first] : [$first, $second];

        return [
            'title' => 'Frontend Developer Plan',
            'summary' => 'A short plan to build the evidence a frontend role asks for.',
            'skills' => ['HTML', 'JavaScript', 'Accessibility'],
            'output_type' => $outputType,
            'builds' => $builds,
            'phases' => $outputType === 'path'
                ? [
                    ['title' => 'Start with the basics', 'description' => 'Prove the core UI skills.', 'build_indexes' => [0]],
                    ['title' => 'Ship something real', 'description' => 'Finish and share the project.', 'build_indexes' => [1]],
                ]
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function writeup(): array
    {
        return [
            'summary' => 'I built a todo app and learned how forms update a list.',
            'skills' => ['HTML', 'JavaScript'],
            'challenges' => 'The list did not refresh until I re-rendered it from the data.',
        ];
    }
}
