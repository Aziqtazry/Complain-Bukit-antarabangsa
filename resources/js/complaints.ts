import { CheckCircle, ClipboardText, PaperPlaneTilt } from '@phosphor-icons/react';

export const categories = {
    roads: 'Jalan berlubang',
    streetlights: 'Lampu jalan rosak',
    drainage: 'Longkang dan saliran',
    waste: 'Sampah dan kebersihan',
    facilities: 'Kemudahan awam',
    other: 'Lain-lain',
};

export const statuses = [
    { key: 'sent', name: 'Dihantar', description: 'Kami telah menerima aduan anda.', icon: PaperPlaneTilt },
    { key: 'verified', name: 'Disahkan', description: 'Petugas telah menyemak aduan anda.', icon: ClipboardText },
    { key: 'action_taken', name: 'Tindakan diambil', description: 'Petugas telah merekodkan tindakan.', icon: CheckCircle },
] as const;

export type Category = keyof typeof categories;
export type Status = (typeof statuses)[number]['key'];

export type TrackingReport = {
    reference: string;
    category: Category;
    status: Status;
    created_at: string;
    updates: { status: Status; created_at: string }[];
};

export type StaffReport = Omit<TrackingReport, 'updates'> & {
    id: number;
    location: string;
    description: string;
};

export function statusName(status: Status) {
    return statuses.find((stage) => stage.key === status)?.name;
}

const localDate = new Intl.DateTimeFormat('ms-MY', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Kuala_Lumpur',
});

export function dateTime(date: string) {
    return localDate.format(new Date(date));
}
