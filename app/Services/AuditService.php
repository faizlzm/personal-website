<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\{ActivityLog, User};
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

final class AuditService
{
    /** Internal action codes only; never log form contents or credentials. */
    public function record(User $actor, string $action, Model $subject): ActivityLog
    {
        AdminGuard::authorize($actor);
        if (!in_array($action, ['create_content', 'update_content', 'create_draft', 'save_draft', 'publish', 'unpublish', 'delete', 'upload', 'delete_media', 'create_resume', 'activate_resume', 'deactivate_resume', 'section_visibility', 'update_media', 'update_gallery', 'delete_resume', 'update_site_settings', 'update_section'], true)) {
            throw new InvalidArgumentException('Unknown audit action.');
        }
        return ActivityLog::create([
            'user_id' => $actor->getKey(), 'action' => $action,
            'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(),
            'summary' => null,
        ]);
    }
}
