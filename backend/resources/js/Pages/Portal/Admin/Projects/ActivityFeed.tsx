import { type ProjectActivityItem } from '@/types/models';

export function ActivityFeed({ activities }: { activities: ProjectActivityItem[] }) {
    if (activities.length === 0) {
        return <p className="neu rounded-[16px] p-5 text-sm text-muted">No activity recorded yet.</p>;
    }

    return (
        <div className="neu flex flex-col divide-y divide-divider rounded-[16px]">
            {activities.map((activity) => (
                <div key={activity.id} className="flex items-center justify-between gap-4 p-4">
                    <p className="text-sm text-ink">{activity.description}</p>
                    <div className="flex shrink-0 items-center gap-2 text-xs text-dim">
                        {activity.causer && <span>{activity.causer.name}</span>}
                        <span>{new Date(activity.created_at).toLocaleString()}</span>
                    </div>
                </div>
            ))}
        </div>
    );
}
