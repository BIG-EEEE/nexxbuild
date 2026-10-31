import { type ProjectAssignmentRole } from '@/types/models';

/** Mirrors App\Enums\ProjectAssignmentRole (M9 §5). */
export const PROJECT_ASSIGNMENT_ROLES: ProjectAssignmentRole[] = ['manager', 'developer'];

export const PROJECT_ASSIGNMENT_ROLE_LABELS: Record<ProjectAssignmentRole, string> = {
    manager: 'Manager',
    developer: 'Developer',
};
