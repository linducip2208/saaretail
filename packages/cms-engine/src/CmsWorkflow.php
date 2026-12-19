<?php

namespace SaasCore\CmsEngine;

use RuntimeException;

/**
 * Workflow konten CMS: draft→review→approved→scheduled/published→archived,
 * publication role guard, revision append-only + rollback aman.
 */
final class CmsWorkflow
{
    private const TRANSITIONS = [
        'draft' => ['review', 'archived'],
        'review' => ['approved', 'draft', 'rejected'],
        'approved' => ['scheduled', 'published', 'draft'],
        'scheduled' => ['published', 'draft'],
        'published' => ['archived', 'draft'],
        'rejected' => ['draft'],
        'archived' => [],
    ];

    /** @var array<int,array{revision:int,status:string,content:string,actor:string}> */
    private array $revisions = [];

    public function transition(string $from, string $to, string $role, string $actor, string $content): string
    {
        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new RuntimeException('INVALID_CMS_TRANSITION: '.$from.'->'.$to);
        }
        $requiresEditor = in_array($to, ['approved', 'scheduled', 'published', 'archived', 'rejected'], true);
        if ($requiresEditor && ! in_array($role, ['editor', 'admin', 'owner'], true)) {
            throw new RuntimeException('CMS_ROLE_FORBIDDEN');
        }
        if ($to === 'published' && trim($content) === '') {
            throw new RuntimeException('CMS_CONTENT_EMPTY');
        }
        $this->revisions[] = ['revision' => count($this->revisions) + 1, 'status' => $to,
            'content' => $content, 'actor' => $actor];

        return $to;
    }

    /** @return array<int,array{revision:int,status:string,content:string,actor:string}> */
    public function revisions(): array
    {
        return $this->revisions;
    }

    /** Rollback = revisi baru dari konten lama (riwayat tetap utuh), bukan hapus. */
    public function rollback(int $revision, string $role, string $actor): string
    {
        if (! in_array($role, ['editor', 'admin', 'owner'], true)) {
            throw new RuntimeException('CMS_ROLE_FORBIDDEN');
        }
        foreach ($this->revisions as $r) {
            if ($r['revision'] === $revision) {
                $this->revisions[] = ['revision' => count($this->revisions) + 1, 'status' => 'draft',
                    'content' => $r['content'], 'actor' => $actor.' (rollback #'.$revision.')'];

                return $r['content'];
            }
        }
        throw new RuntimeException('CMS_REVISION_NOT_FOUND');
    }
}
