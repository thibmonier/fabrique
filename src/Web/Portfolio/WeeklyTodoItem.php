<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** One line of "À faire cette semaine": what to do, on which project, by when (null when nothing fixes a date), and where to do it. */
final readonly class WeeklyTodoItem
{
    public function __construct(
        public string $projectId,
        public string $projectName,
        public string $title,
        public string $detail,
        public ?\DateTimeImmutable $dueOn,
        public string $actionLabel,
        public string $actionPath,
    ) {}
}
