<?php

declare(strict_types=1);

namespace App\Acces\Domain;

/**
 * Every operation the rights table of docs/01 talks about. An operation that is not listed here
 * cannot be authorised: refusal is the default (NFR-005).
 */
enum Action: string
{
    case ProjectView = 'project.view';
    case ProjectMarginView = 'project.margin.view';
    case DailyCostView = 'cost.daily.view';
    case RemainingWorkRead = 'remaining_work.read';
    case RemainingWorkEnter = 'remaining_work.enter';
    case RemainingWorkAdjust = 'remaining_work.adjust';
    case WeeklyPointRead = 'weekly_point.read';
    case WeeklyPointEnter = 'weekly_point.enter';
    case NoteRead = 'note.read';
    case NoteWrite = 'note.write';
    case ArbitrationRequest = 'arbitration.request';
    case ArbitrationAnswer = 'arbitration.answer';
    case StaffingView = 'staffing.view';
    case EntityFinanceView = 'entity_finance.view';
    /** Importing CSV data (US-003). Not in the table of docs/01: see AccessPolicy. */
    case ImportData = 'import.run';
}
