<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class GitCommandGeneratorTool extends AbstractTool
{
    private const RECIPES = [
        'undo_last_soft' => [
            'label' => 'Undo last commit (keep changes staged)',
            'cmd' => 'git reset --soft HEAD~1',
            'danger' => false,
            'explain' => 'Moves HEAD back one commit while keeping all modified files staged.',
        ],
        'undo_last_hard' => [
            'label' => 'Discard last commit and all local changes (DESTRUCTIVE)',
            'cmd' => 'git reset --hard HEAD~1',
            'danger' => true,
            'explain' => 'Permanently deletes the last commit and uncommitted working-tree changes.',
        ],
        'amend_message' => [
            'label' => 'Update the last commit message',
            'cmd' => 'git commit --amend -m "{arg1}"',
            'danger' => false,
            'explain' => 'Rewrites the latest local commit message (avoid amending commits already pushed to shared branches).',
        ],
        'create_switch_branch' => [
            'label' => 'Create and switch to a new branch',
            'cmd' => 'git switch -c {arg1}',
            'danger' => false,
            'explain' => 'Creates a new branch from current HEAD and checks it out.',
        ],
        'squash_commits' => [
            'label' => 'Interactive rebase / squash last N commits',
            'cmd' => 'git rebase -i HEAD~{arg1}',
            'danger' => true,
            'explain' => 'Opens interactive rebase for the last N commits so you can squash or reorder them.',
        ],
        'cherry_pick' => [
            'label' => 'Apply a specific commit onto current branch',
            'cmd' => 'git cherry-pick {arg1}',
            'danger' => false,
            'explain' => 'Copies the changes from the given commit SHA onto the current branch.',
        ],
        'stash_named' => [
            'label' => 'Stash uncommitted changes with a label',
            'cmd' => 'git stash push -m "{arg1}"',
            'danger' => false,
            'explain' => 'Saves working directory and index modifications onto the stash stack.',
        ],
        'delete_merged_branches' => [
            'label' => 'Delete local branch safely',
            'cmd' => 'git branch -d {arg1}',
            'danger' => false,
            'explain' => 'Deletes the specified local branch only if it has already been merged.',
        ],
    ];

    public function getSlug(): string
    {
        return 'git-command-generator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Git Command Generator',
            'short_description' => 'Generate accurate, copy-ready Git commands for branching, undoing commits, rebasing, stashing, and cherry-picking with safety checks.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'git-branch',
            'methodology' => 'Maps common Git workflows to vetted CLI commands, substituting escaped branch names, commit SHAs, or counts and highlighting history-rewriting or destructive operations.',
            'example_input' => [
                'task' => 'create_switch_branch',
                'argument' => 'feat/phase-2-tools',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        $options = [];
        foreach (self::RECIPES as $k => $recipe) {
            $options[$k] = $recipe['label'];
        }

        return [
            ['name' => 'task', 'label' => 'Git Workflow Task', 'type' => 'select', 'options' => $options, 'default' => 'create_switch_branch', 'col' => 7, 'required' => true],
            ['name' => 'argument', 'label' => 'Branch / SHA / Message / Count', 'type' => 'text', 'default' => 'feat/new-branch', 'col' => 5, 'help' => 'Used for tasks that take a branch name, message, SHA, or commit count.'],
        ];
    }

    protected function rules(): array
    {
        return [
            'task' => ['required', 'in:'.implode(',', array_keys(self::RECIPES))],
            'argument' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function execute(array $input): array
    {
        $recipe = self::RECIPES[$input['task']];
        $arg = trim((string) ($input['argument'] ?? ''));
        if ($arg === '') {
            $arg = $input['task'] === 'squash_commits' ? '3' : 'main';
        }

        $safeArg = str_replace(['"', '`', '$', ';', '&', '|'], '', $arg);
        $command = str_replace('{arg1}', $safeArg, $recipe['cmd']);

        return [
            'task' => $recipe['label'],
            'command' => $command,
            'is_destructive' => $recipe['danger'],
            'explanation' => $recipe['explain'],
        ];
    }

    public function formatOutput(array $result): array
    {
        $warnings = $result['is_destructive']
            ? ['Caution: This command rewrites history or discards uncommitted changes. Verify with git status before running.']
            : [];

        return [
            'summary' => [
                ['label' => 'Safety Level', 'value' => $result['is_destructive'] ? 'Caution / Destructive' : 'Safe', 'accent' => $result['is_destructive'] ? 'warning' : 'success'],
                ['label' => 'Task', 'value' => $result['task'], 'accent' => 'primary'],
            ],
            'warnings' => $warnings,
            'code_output' => [
                'label' => 'Git CLI Command',
                'language' => 'bash',
                'content' => $result['command'],
            ],
            'notes' => [$result['explanation']],
        ];
    }
}
