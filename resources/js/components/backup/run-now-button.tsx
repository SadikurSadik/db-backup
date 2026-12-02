import { router } from '@inertiajs/react';
import { Play } from 'lucide-react';
import { useState } from 'react';
import BackupPlanController from '@/actions/App/Http/Controllers/BackupPlanController';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

export function RunNowButton({
    planId,
    disabled,
    size = 'sm',
    variant = 'outline',
}: {
    planId: number;
    disabled?: boolean;
    size?: 'sm' | 'default';
    variant?: 'outline' | 'default';
}) {
    const [processing, setProcessing] = useState(false);

    return (
        <Button
            size={size}
            variant={variant}
            disabled={disabled || processing}
            onClick={(event) => {
                event.preventDefault();
                router.post(
                    BackupPlanController.run.url(planId),
                    {},
                    {
                        preserveScroll: true,
                        onStart: () => setProcessing(true),
                        onFinish: () => setProcessing(false),
                    },
                );
            }}
        >
            {processing ? <Spinner /> : <Play className="size-4" />}
            Run now
        </Button>
    );
}
