import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ROLE_LABELS } from '@/lib/roles';
import type { Role } from '@/types';

type Props = {
    id: string;
    roles: Role[];
    defaultValue: Role;
};

export default function RoleSelect({ id, roles, defaultValue }: Props) {
    return (
        <Select name="role" defaultValue={defaultValue}>
            <SelectTrigger id={id} className="w-40">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {roles.map((role) => (
                    <SelectItem key={role} value={role}>
                        {ROLE_LABELS[role]}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
