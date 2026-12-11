<?php

namespace Database\Seeders;

use App\Enums\AccessType;
use App\Enums\BuildOrigin;
use App\Enums\BuildStatus;
use App\Enums\CalloutTone;
use App\Enums\CheckpointKind;
use App\Enums\Level;
use App\Enums\Role;
use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Course;
use App\Models\CourseItem;
use App\Models\Step;
use App\Models\Topic;
use App\Models\User;
use App\Support\Content\BlockSchema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use RuntimeException;

class DemoContentSeeder extends Seeder
{
    /**
     * Seed two complete Courses for testing the learner experience.
     *
     * Run with: php artisan db:seed --class=DemoContentSeeder
     */
    public function run(): void
    {
        $this->call(TopicSeeder::class);

        $owner = User::query()
            ->where('role', Role::Superadmin->value)
            ->orderBy('id')
            ->first();

        if (! $owner) {
            throw new RuntimeException(
                'Create a superadmin first (set SUPERADMIN_EMAIL and SUPERADMIN_PASSWORD, then run php artisan db:seed) before seeding demo content.',
            );
        }

        $topics = Topic::query()
            ->whereIn('slug', ['software', 'ai'])
            ->pluck('id', 'slug');

        if ($topics->count() < 2) {
            throw new RuntimeException('The Software and AI topics are required for the demo Courses.');
        }

        foreach ($this->courses() as $courseData) {
            $this->seedCourse($owner, $topics, $courseData);
        }
    }

    /**
     * @param  Collection<string, int>  $topics
     * @param  array<string, mixed>  $data
     */
    private function seedCourse(User $owner, $topics, array $data): void
    {
        $course = Course::query()->updateOrCreate(
            ['slug' => $data['slug']],
            [
                'owner_id' => $owner->id,
                'title' => $data['title'],
                'summary' => $data['summary'],
                'intro' => $data['intro'],
                'level' => Level::Beginner,
                'topic_id' => $topics[$data['topic']],
                'access' => AccessType::Pass,
                'status' => BuildStatus::Published,
                'published_at' => now(),
                'submitted_at' => now(),
                'reviewed_at' => now(),
                'reviewed_by' => $owner->id,
            ],
        );

        $buildIds = [];

        foreach ($data['builds'] as $buildData) {
            $build = Build::query()->updateOrCreate(
                ['slug' => $buildData['slug']],
                [
                    'owner_id' => $owner->id,
                    'origin' => BuildOrigin::Mentor,
                    'title' => $buildData['title'],
                    'summary' => $buildData['summary'],
                    'level' => Level::Beginner,
                    'topic_id' => $topics[$data['topic']],
                    'access' => AccessType::Pass,
                    'status' => BuildStatus::Published,
                    'visibility' => Visibility::Public,
                    'ai_assisted' => false,
                    'published_at' => now(),
                    'submitted_at' => now(),
                    'reviewed_at' => now(),
                    'reviewed_by' => $owner->id,
                ],
            );

            $buildIds[] = $build->id;
            $this->seedSteps($build, $buildData['steps']);
        }

        CourseItem::query()
            ->where('course_id', $course->id)
            ->whereNotIn('build_id', $buildIds)
            ->delete();

        foreach ($buildIds as $index => $buildId) {
            CourseItem::query()->updateOrCreate(
                ['course_id' => $course->id, 'build_id' => $buildId],
                ['position' => $index + 1],
            );
        }
    }

    /**
     * @param  array<int, array{title: string, minutes: int, blocks: array<int, array<string, mixed>>}>  $steps
     */
    private function seedSteps(Build $build, array $steps): void
    {
        foreach ($steps as $index => $stepData) {
            $position = $index + 1;
            $blocks = [];

            foreach ($stepData['blocks'] as $blockIndex => $block) {
                $block['id'] = $build->slug.'-s'.$position.'-b'.($blockIndex + 1);
                $blocks[] = $block;
            }

            Step::query()->updateOrCreate(
                ['build_id' => $build->id, 'position' => $position],
                [
                    'title' => $stepData['title'],
                    'est_minutes' => $stepData['minutes'],
                    'is_free_preview' => false,
                    'blocks' => BlockSchema::validateOrFail($blocks),
                ],
            );
        }

        Step::query()
            ->where('build_id', $build->id)
            ->where('position', '>', count($steps))
            ->delete();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function courses(): array
    {
        return [
            [
                'title' => 'Git & GitHub — Version Control and Collaboration Basics',
                'slug' => 'git-and-github-basics',
                'topic' => 'software',
                'summary' => 'Learn how to save your work, share a project, and work with other people using Git and GitHub — one small step at a time.',
                'intro' => <<<'MD'
## What you will build

You will make three tiny projects:

1. A folder Git can remember.
2. The same project on GitHub.
3. A branch and a pull request, the way teams work together.

## What you need

- A computer with a terminal. On Windows, open **Git Bash**. On Mac, open **Terminal**.
- Git installed. We check this in the first Step.
- A free GitHub account. We make this in the second Build.

You do not need to know how to code. If you can make a folder and type a command, you can do this.
MD,
                'builds' => [
                    [
                        'title' => 'Your First Git Project',
                        'slug' => 'your-first-git-project',
                        'summary' => 'Turn a normal folder into a project Git can remember. Save your first version and look back at it.',
                        'steps' => [
                            [
                                'title' => 'Check that Git is ready',
                                'minutes' => 5,
                                'blocks' => [
                                    $this->text(<<<'MD'
Git is a tool that remembers changes to a folder. Think of it as a save button for a whole project.

First, we check if Git is already on your computer.

**Do this now:**

1. Open your terminal.
   - Windows: open **Git Bash**.
   - Mac: open **Terminal**.
2. Type this command and press Enter.
MD),
                                    $this->code('bash', 'git --version'),
                                    $this->text(<<<'MD'
You should see a line like `git version 2.43.0`.

The exact numbers do not matter. If you see `git version`, Git is ready.
MD),
                                    $this->callout(CalloutTone::Tip, <<<'MD'
If the terminal says "command not found", install Git from git-scm.com. Close the terminal, open it again, and run the check again.
MD),
                                    $this->confirm('Did you see a line that starts with `git version`?'),
                                ],
                            ],
                            [
                                'title' => 'Make a folder and go inside',
                                'minutes' => 5,
                                'blocks' => [
                                    $this->text(<<<'MD'
Every project lives in a folder. We will make one called `git-practice`.

**Do this now:**

In the terminal, type each line below. Press Enter after each line.
MD),
                                    $this->code('bash', <<<'CODE'
mkdir git-practice
cd git-practice
pwd
CODE),
                                    $this->text(<<<'MD'
`mkdir` means "make directory". `cd` means "change directory". `pwd` shows the folder you are inside.

The last line should end with `git-practice`.
MD),
                                    $this->callout(CalloutTone::Note, <<<'MD'
A terminal is just a text way to tell your computer what to do. You cannot break anything by typing these three commands.
MD),
                                    $this->confirm('Does the last line end with `git-practice`?'),
                                ],
                            ],
                            [
                                'title' => 'Tell Git to watch this folder',
                                'minutes' => 7,
                                'blocks' => [
                                    $this->text(<<<'MD'
Now we ask Git to start watching this folder.

**Do this now:** run this command.
MD),
                                    $this->code('bash', 'git init'),
                                    $this->text(<<<'MD'
You should see a line like `Initialized empty Git repository in ...`.

A "repository" is just a folder Git is watching. That is the only meaning for now.
MD),
                                    $this->callout(CalloutTone::Tip, <<<'MD'
If you see "Reinitialized existing Git repository", that is fine. Git is already watching the folder.
MD),
                                    $this->shortAnswer('Paste the line your terminal showed after you ran `git init`.'),
                                ],
                            ],
                            [
                                'title' => 'Save your first version',
                                'minutes' => 8,
                                'blocks' => [
                                    $this->text(<<<'MD'
A "commit" is a named save point. We will make one now.

**Do this now:**

1. Create a file called `hello.txt` inside the `git-practice` folder. You can use Notepad, TextEdit or VS Code.
2. Put this one line inside it: `My first Git project.`
3. Save the file.
4. Go back to the terminal and run these commands one by one.
MD),
                                    $this->code('bash', <<<'CODE'
git status
git add hello.txt
git status
git commit -m "My first save"
CODE),
                                    $this->text(<<<'MD'
The first `git status` should show `hello.txt` in red. That means Git sees the file but is not tracking it yet.

After `git add`, the file should turn green. That means it is ready to save.

After `git commit`, you should see something like `1 file changed, 1 insertion(+)`.
MD),
                                    $this->callout(CalloutTone::Tip, <<<'MD'
If Git asks for your name or email, run these two commands with your own details, then run the commit again:

`git config --global user.name "Your Name"`

`git config --global user.email "you@example.com"`
MD),
                                    $this->confirm('Run `git status`. Does Git say `nothing to commit, working tree clean`?'),
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Put Your Work on GitHub',
                        'slug' => 'put-your-work-on-github',
                        'summary' => 'Copy your local project to GitHub so you can share it and open it from another computer.',
                        'steps' => [
                            [
                                'title' => 'Make a GitHub repository',
                                'minutes' => 7,
                                'blocks' => [
                                    $this->text(<<<'MD'
GitHub is a website that stores Git projects online. A project on GitHub is also called a repository.

**Do this now:**

1. Go to github.com and sign in, or create a free account.
2. Click the **+** button at the top right, then **New repository**.
3. Name it `git-practice`.
4. Choose **Public**.
5. Do **not** tick "Add a README file". We already have files on your computer.
6. Click **Create repository**.
MD),
                                    $this->callout(CalloutTone::Note, <<<'MD'
Public means anyone can see the project. That is fine for practice. You can delete it later.
MD),
                                    $this->confirm('Did GitHub show you a page with setup commands and a repository address?'),
                                ],
                            ],
                            [
                                'title' => 'Connect your folder to GitHub',
                                'minutes' => 8,
                                'blocks' => [
                                    $this->text(<<<'MD'
GitHub gives you an address for your repository. It starts with `https://github.com/`.

**Do this now:**

1. Copy the repository address from GitHub.
2. In your terminal, make sure you are inside `git-practice`.
3. Run the commands below, one at a time. Replace `PASTE-YOUR-ADDRESS` with the address you copied.
MD),
                                    $this->code('bash', <<<'CODE'
git remote add origin PASTE-YOUR-ADDRESS
git branch -M main
git push -u origin main
CODE),
                                    $this->text(<<<'MD'
`git remote add origin` tells your folder where the online copy lives. `git push` sends your commits there.

If a browser opens and asks you to sign in to GitHub, finish signing in, then come back to the terminal.
MD),
                                    $this->callout(CalloutTone::Tip, <<<'MD'
If you see "remote origin already exists", run `git remote set-url origin PASTE-YOUR-ADDRESS`, then run the push command again.
MD),
                                    $this->confirm('Refresh your GitHub repository page. Can you see `hello.txt`?'),
                                ],
                            ],
                            [
                                'title' => 'Add a README',
                                'minutes' => 7,
                                'blocks' => [
                                    $this->text(<<<'MD'
A README is the front page of a project. It tells people what the project is.

**Do this now:**

1. In your `git-practice` folder, create a file called `README.md`.
2. Put this inside it:

`# My Git Practice`

`A tiny project I made while learning Git.`

3. Save the file.
4. Run these commands.
MD),
                                    $this->code('bash', <<<'CODE'
git status
git add README.md
git commit -m "Add README"
git push
CODE),
                                    $this->text('Refresh GitHub. The README should now appear under your files.'),
                                    $this->shortAnswer('Paste the first line of your README.'),
                                ],
                            ],
                            [
                                'title' => 'Clone your project like a teammate',
                                'minutes' => 7,
                                'blocks' => [
                                    $this->text(<<<'MD'
"Clone" means download a copy of a GitHub project, including its history.

**Do this now:**

1. Go up one folder: run `cd ..`
2. Clone your project into a new folder.
MD),
                                    $this->code('bash', <<<'CODE'
git clone PASTE-YOUR-ADDRESS git-practice-copy
cd git-practice-copy
ls
CODE),
                                    $this->text(<<<'MD'
On Windows Git Bash, `ls` lists files. You should see `README.md` and `hello.txt`.

You just did what a teammate does when they join a project.
MD),
                                    $this->confirm('Open the `git-practice-copy` folder. Do you see `hello.txt` and `README.md`?'),
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Work With Others Without Fear',
                        'slug' => 'work-with-others-in-git',
                        'summary' => 'Create a branch, make a change, open a pull request, and merge it — the everyday teamwork loop.',
                        'steps' => [
                            [
                                'title' => 'Make a branch',
                                'minutes' => 6,
                                'blocks' => [
                                    $this->text(<<<'MD'
A branch is a safe copy of your project where you can try changes. The main branch stays safe.

**Do this now:**

1. Go back to your first folder: `cd ../git-practice`
2. Create a branch called `add-my-name`.
MD),
                                    $this->code('bash', 'git switch -c add-my-name'),
                                    $this->text(<<<'MD'
You should see `Switched to a new branch 'add-my-name'`.

If your Git is older and says `switch` is not a command, use `git checkout -b add-my-name` instead.
MD),
                                    $this->confirm('Does your terminal say you are on a branch called `add-my-name`?'),
                                ],
                            ],
                            [
                                'title' => 'Make a small change on your branch',
                                'minutes' => 6,
                                'blocks' => [
                                    $this->text(<<<'MD'
Now we add one line to the README, but only on this branch.

**Do this now:**

1. Open `README.md`.
2. Add this line at the bottom: `Made by YOUR NAME.`
3. Save the file.
4. Run these commands.
MD),
                                    $this->code('bash', <<<'CODE'
git status
git add README.md
git commit -m "Add my name"
git push -u origin add-my-name
CODE),
                                    $this->text('The push sends your branch to GitHub. It does not change the main branch yet.'),
                                    $this->shortAnswer('What line did you add to the README?'),
                                ],
                            ],
                            [
                                'title' => 'Open a pull request',
                                'minutes' => 7,
                                'blocks' => [
                                    $this->text(<<<'MD'
A pull request is a request to add your branch to the main project. It lets other people see your change before it is merged.

**Do this now:**

1. Open your repository on GitHub.
2. You should see a yellow banner with a **Compare & pull request** button. Click it.
3. Title the pull request `Add my name`.
4. Click **Create pull request**.
MD),
                                    $this->callout(CalloutTone::Tip, <<<'MD'
If you do not see the banner, click the **Pull requests** tab, then **New pull request**, and choose `add-my-name`.
MD),
                                    $this->confirm('Is your pull request open with a green **Merge pull request** button?'),
                                ],
                            ],
                            [
                                'title' => 'Merge and clean up',
                                'minutes' => 6,
                                'blocks' => [
                                    $this->text(<<<'MD'
Merging means accepting the change into the main branch.

**Do this now:**

1. On GitHub, click **Merge pull request**.
2. Click **Confirm merge**.
3. Click **Delete branch**. The change is already safe in main.
4. Back in the terminal, run these commands.
MD),
                                    $this->code('bash', <<<'CODE'
git switch main
git pull
git branch -d add-my-name
CODE),
                                    $this->text(<<<'MD'
`git pull` brings the merged change to your computer. `git branch -d` removes the branch you no longer need.

You just completed the same loop teams use every day.
MD),
                                    $this->callout(CalloutTone::Tip, 'You got it. This is the real teamwork loop: branch, change, pull request, merge.'),
                                    $this->confirm('Does your `main` branch show the new line on GitHub?'),
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Prompt Engineering — Master AI Tools Like a Pro',
                'slug' => 'prompt-engineering-basics',
                'topic' => 'ai',
                'summary' => 'Learn how to ask AI tools for exactly what you want, test the answer, and turn a good prompt into a repeatable workflow.',
                'intro' => <<<'MD'
## What you will build

You will make three tiny things:

1. A prompt that gives a clear, useful answer.
2. A reusable prompt card with blanks you can fill in.
3. A small AI helper for one real job.

## What you need

- A phone, tablet or computer.
- One AI chat tool: ChatGPT, Claude, Gemini or another tool you already use.
- A free account on that tool.

You do not need to know how AI works inside. You only need to know how to ask for what you want.
MD,
                'builds' => [
                    [
                        'title' => 'Your First Great Prompt',
                        'slug' => 'your-first-great-prompt',
                        'summary' => 'Learn the four parts of a useful prompt and hear the difference in one minute.',
                        'steps' => [
                            [
                                'title' => 'Open one AI tool',
                                'minutes' => 5,
                                'blocks' => [
                                    $this->text(<<<'MD'
An AI chat tool is a program you talk to in a text box. It can explain, plan, rewrite and answer questions.

Pick one tool and open it: ChatGPT, Claude, Gemini or another tool you already have. Create a free account if needed.

**Do this now:** copy this message into the chat box and send it.
MD),
                                    $this->code('text', 'Hello! Please explain what you can help me with in 3 short bullet points.'),
                                    $this->text('Read the answer. It does not need to be perfect. We are only checking that the tool works.'),
                                    $this->confirm('Did the AI reply with a short list?'),
                                ],
                            ],
                            [
                                'title' => 'Give the AI a job, a task and a format',
                                'minutes' => 8,
                                'blocks' => [
                                    $this->text(<<<'MD'
A useful prompt has four simple parts:

- **Job:** who the AI should be.
- **Task:** what you want it to do.
- **Details:** what it needs to know about you.
- **Format:** how the answer should look.

**Do this now:** send this prompt without changing it.
MD),
                                    $this->code('text', <<<'TEXT'
You are a friendly teacher for complete beginners.

Task: Explain what a website is.

Details: I have never coded. Use everyday words. Keep it under 120 words.

Format: 3 short bullet points and one example.
TEXT),
                                    $this->text('Notice that the answer is short and easy. That happened because we asked for it.'),
                                    $this->shortAnswer('Paste the answer you got.'),
                                ],
                            ],
                            [
                                'title' => 'Add one detail and compare',
                                'minutes' => 8,
                                'blocks' => [
                                    $this->text(<<<'MD'
Small details change the answer a lot.

**Do this now:** send the same prompt again, but add this line under **Details**:

`I want to explain it to my 12-year-old cousin.`
MD),
                                    $this->text(<<<'MD'
Read both answers. Ask yourself:

- Which one sounds more like you?
- Which one is easier to understand?
MD),
                                    $this->callout(CalloutTone::Note, 'There is no single "best" prompt. A good prompt fits the person you are writing for.'),
                                    $this->reflect('What changed in the answer when you added the detail?'),
                                ],
                            ],
                            [
                                'title' => 'Ask the AI to check itself',
                                'minutes' => 6,
                                'blocks' => [
                                    $this->text(<<<'MD'
You can ask the AI to slow down and ask you a question first. This is useful when your request is not clear yet.

**Do this now:** send this prompt.
MD),
                                    $this->code('text', <<<'TEXT'
You are a careful helper.

Task: Help me plan a 30-minute study session.

Details: I get distracted by my phone.

Before you answer, ask me one question if anything is unclear.

Format: A short plan with 3 time blocks.
TEXT),
                                    $this->text('If the AI asks a question, answer it. Then read the plan.'),
                                    $this->confirm('Did the AI ask you a question before it gave the plan?'),
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Turn Prompts Into a Workflow',
                        'slug' => 'turn-prompts-into-a-workflow',
                        'summary' => 'Turn one good prompt into a reusable recipe you can run again and again.',
                        'steps' => [
                            [
                                'title' => 'Pick a task you repeat',
                                'minutes' => 5,
                                'blocks' => [
                                    $this->text(<<<'MD'
A workflow starts with a task you do more than once. Choose one small task you already do.

Examples:

- Summarize a long message.
- Rewrite a sentence in a kinder way.
- Turn notes into a to-do list.
- Plan three social posts.

**Do this now:** pick one task and write it down.
MD),
                                    $this->shortAnswer('What repeated task did you pick?'),
                                ],
                            ],
                            [
                                'title' => 'Write a reusable prompt with blanks',
                                'minutes' => 8,
                                'blocks' => [
                                    $this->text(<<<'MD'
A reusable prompt has blanks. You fill the blanks each time.

**Do this now:** copy this template into a note, then fill the blanks once.
MD),
                                    $this->code('text', <<<'TEXT'
You are a careful assistant.

Task: [WHAT YOU WANT DONE]

Details: This is for [AUDIENCE]. Keep it to [LENGTH].

Format: [FORMAT]

Important: Do not invent facts. If something is missing, ask me one question.

Text: [PASTE YOUR TEXT]
TEXT),
                                    $this->callout(CalloutTone::Tip, 'Keep the blanks in square brackets. They make it obvious what you need to change.'),
                                    $this->confirm('Did you fill every blank at least once?'),
                                ],
                            ],
                            [
                                'title' => 'Test it with three different inputs',
                                'minutes' => 8,
                                'blocks' => [
                                    $this->text(<<<'MD'
A prompt is only useful if it works more than once.

**Do this now:** use your template three times with three different inputs. Write one line after each test:

- Worked well
- Needed a change
- Failed
MD),
                                    $this->text('Do not change the template after every test. Run all three first, then change one thing.'),
                                    $this->reflect('Which input gave the weakest answer, and what one change would you make?'),
                                ],
                            ],
                            [
                                'title' => 'Save your prompt card',
                                'minutes' => 6,
                                'blocks' => [
                                    $this->text(<<<'MD'
A prompt card is a note you can reuse later. It has a name, when to use it, the prompt, and one example.

**Do this now:** create a note called `prompt-card.md` and add this.
MD),
                                    $this->code('text', <<<'TEXT'
# Prompt card: [NAME]

## When to use it

[ONE SENTENCE]

## Prompt

[YOUR PROMPT]

## Example input

[ONE SHORT EXAMPLE]

## What good looks like

[ONE SENTENCE]
TEXT),
                                    $this->text('Save it somewhere you can find again. This is your first reusable AI tool.'),
                                    $this->shortAnswer('Paste your prompt card title and the first line of the prompt.'),
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Build a Small AI Helper',
                        'slug' => 'build-a-small-ai-helper',
                        'summary' => 'Use your prompt card to finish one real job and check the result like a professional.',
                        'steps' => [
                            [
                                'title' => 'Choose a real job for today',
                                'minutes' => 5,
                                'blocks' => [
                                    $this->text(<<<'MD'
Now we use the prompt for something real. Pick one job you actually need to finish today.

Examples:

- Rewrite a message so it sounds calmer.
- Turn messy notes into a checklist.
- Explain a confusing word to a friend.
- Plan three posts for a small business.

**Do this now:** write the job in one sentence.
MD),
                                    $this->shortAnswer('What real job will you finish?'),
                                ],
                            ],
                            [
                                'title' => 'Give the AI your rules',
                                'minutes' => 8,
                                'blocks' => [
                                    $this->text(<<<'MD'
Good rules keep the answer useful. Send a prompt with a job, task, details, format and two rules:

1. Ask one question if something is missing.
2. Do not invent facts. If unsure, say so.

**Do this now:** fill this template and send it.
MD),
                                    $this->code('text', <<<'TEXT'
You are a careful assistant.

Task: [YOUR REAL JOB]

Details: This is for [PERSON]. Keep it [LENGTH].

Format: [FORMAT]

Rules:

- Ask me one question if something is missing.
- Do not invent facts. If you are not sure, say so.

Text: [PASTE WHAT YOU HAVE]
TEXT),
                                    $this->confirm('Does your prompt include a rule about not inventing facts?'),
                                ],
                            ],
                            [
                                'title' => 'Check the answer with three questions',
                                'minutes' => 7,
                                'blocks' => [
                                    $this->text(<<<'MD'
Do not copy an AI answer without checking it. Ask yourself:

1. Is it true?
2. Is it in the format I asked for?
3. Can I use it without rewriting everything?

If the answer fails one check, ask the AI to fix only that one thing.
MD),
                                    $this->callout(CalloutTone::Tip, '"Make it shorter" and "Use simpler words" are good fix requests. Ask for one fix at a time.'),
                                    $this->reflect('Which check failed, and what did you ask the AI to fix?'),
                                ],
                            ],
                            [
                                'title' => 'Save and reuse your helper',
                                'minutes' => 7,
                                'blocks' => [
                                    $this->text(<<<'MD'
Your helper is the final prompt plus one example that worked.

**Do this now:**

1. Save the final prompt in a note.
2. Add one good example answer.
3. Give it a short name, like "Calm message rewriter".
4. Next time you need it, copy the prompt and change only the blanks.
MD),
                                    $this->callout(CalloutTone::Tip, 'You got it. You now have a small AI tool you can use again.'),
                                    $this->confirm('Did you save the final prompt somewhere you can find it again?'),
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function text(string $markdown): array
    {
        return ['type' => 'text', 'data' => ['markdown' => $markdown]];
    }

    /**
     * @return array<string, mixed>
     */
    private function callout(CalloutTone $tone, string $markdown): array
    {
        return ['type' => 'callout', 'data' => ['tone' => $tone->value, 'markdown' => $markdown]];
    }

    /**
     * @return array<string, mixed>
     */
    private function code(string $language, string $code, ?string $filename = null): array
    {
        return ['type' => 'code', 'data' => ['language' => $language, 'filename' => $filename, 'code' => $code]];
    }

    /**
     * @return array<string, mixed>
     */
    private function confirm(string $prompt): array
    {
        return ['type' => 'checkpoint', 'data' => ['kind' => CheckpointKind::Confirm->value, 'prompt' => $prompt, 'required' => true]];
    }

    /**
     * @return array<string, mixed>
     */
    private function shortAnswer(string $prompt): array
    {
        return ['type' => 'checkpoint', 'data' => ['kind' => CheckpointKind::ShortAnswer->value, 'prompt' => $prompt, 'required' => true]];
    }

    /**
     * @return array<string, mixed>
     */
    private function reflect(string $prompt): array
    {
        return ['type' => 'checkpoint', 'data' => ['kind' => CheckpointKind::Reflect->value, 'prompt' => $prompt, 'required' => true]];
    }
}
