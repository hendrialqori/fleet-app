import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { getInitials } from '@/lib/format';
import { cn } from '@/lib/utils';

type UserAvatarProps = {
    name: string;
    className?: string;
};

export function UserAvatar({ name, className }: UserAvatarProps) {
    return (
        <Avatar className={cn('size-10 after:border-transparent', className)}>
            <AvatarFallback>{getInitials(name)}</AvatarFallback>
        </Avatar>
    );
}
